<?php

namespace App\Imports;

use App\Models\User;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\Import as ExcelImport;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;

class ExternalAccountMappingsSheetImport implements
    ExcelImport,
    WithMultipleSheets,
    ShouldQueue,
    WithChunkReading,
    WithEvents
{
    use RegistersEventListeners;

    public function __construct(
        public int $importRecordId,
        public int $userId,
    ) {}

    public function sheets(): array
    {
        return [
            'Mappings' => new ExternalAccountMappingsImport(
                $this->importRecordId,
                $this->userId,
            ),
        ];
    }

    public function beforeImport(BeforeImport $event): void
    {
        $import = Import::find($this->importRecordId);

        if (! $import) {
            return;
        }

        $rows = $event->getReader()->getTotalRows();
        $totalRows = max(0, ($rows['Mappings'] ?? (array_values($rows)[0] ?? 0)) - 1);

        $import->update([
            'total_rows' => $totalRows,
        ]);
    }

    public function afterImport(AfterImport $event): void
    {
        $importRecord = Import::find($this->importRecordId);

        if (! $importRecord) {
            return;
        }

        $failedCount = FailedImportRow::where(
            'import_id',
            $this->importRecordId
        )->count();

        $importRecord->refresh();

        $importRecord->update([
            'processed_rows' => $importRecord->successful_rows + $failedCount,
            'completed_at'   => now(),
        ]);

        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        Notification::make()
            ->title(
                $failedCount > 0
                    ? 'Import Selesai dengan Catatan'
                    : 'Import Mapping Akun External Berhasil'
            )
            ->body(
                "File {$importRecord->file_name} selesai diproses " .
                "({$importRecord->successful_rows} berhasil, " .
                "{$failedCount} gagal)."
            )
            ->color($failedCount > 0 ? 'warning' : 'success')
            ->sendToDatabase($user);
    }

    public function importFailed(ImportFailed $event): void
    {
        $importRecord = Import::find($this->importRecordId);

        if (! $importRecord) {
            return;
        }

        $importRecord->update([
            'completed_at' => now(),
        ]);

        report($event->getException());

        $user = User::find($this->userId);

        if ($user) {
            Notification::make()
                ->title('Import Mapping Akun External Gagal')
                ->body(
                    'Error: ' . $event->getException()->getMessage()
                )
                ->danger()
                ->sendToDatabase($user);
        }
    }

    public function chunkSize(): int
    {
        return 1000;
    }
}
