<?php

namespace App\Imports;

use App\Models\RejectionReason;
use App\Models\User;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;
use Maatwebsite\Excel\Row;
use Throwable;

class RejectionReasonsImport implements 
    OnEachRow,
    WithHeadingRow,
    SkipsOnFailure,
    SkipsOnError,
    WithChunkReading,
    ShouldQueue,
    WithEvents
{
    use RegistersEventListeners;
    use SkipsFailures;

    public function __construct(
        public int $importRecordId,
        public int $userId,
    ) {}

    /**
     * Simpan data gagal beserta pesan error.
     */
    private function saveFailedRow(array $row, string $message): void
    {
        FailedImportRow::create([
            'import_id'        => $this->importRecordId,
            'data'             => $row,
            'validation_error' => $message,
        ]);

        DB::table('imports')
            ->where('id', $this->importRecordId)
            ->increment('processed_rows');
    }

    public function onRow(Row $excelRow): void
    {
        $row = $excelRow->toArray();

        try {
            // Validasi.
            $validator = Validator::make($row, [
                'kode' => [
                    'required',
                    'unique:rejection_reasons,code'
                ],

                'deskripsi' => [
                    'nullable',
                    'string',
                ],

                'kategori' => [
                    'required',
                    'string'
                ],

                'status_aktif' => [
                    'required',
                    'boolean',
                ],
            ], [
                'kode.required' =>
                    'Kode wajib diisi.',

                'kode.unique' =>
                    'Kode sudah digunakan. Silakan gunakan kode lain.',

                'kategori.required' =>
                    'Kategori wajib diisi.',

                'status_aktif.required' =>
                    'Status aktif wajib diisi.',

                'status_aktif.boolean' =>
                    'Status aktif hanya boleh bernilai 1 atau 0.',
            ]);

            if ($validator->fails()) {
                $this->saveFailedRow(
                    $row,
                    implode('; ', $validator->errors()->all())
                );

                return;
            }

            // Simpan data.
            DB::transaction(function () use ($row) {

                RejectionReason::create([
                    'code'              => $row['kode'],
                    'description'       => $row['deskripsi'] ?? null,
                    'category'          => $row['kategori'],
                    'is_active'         => (bool) $row['status_aktif'],
                ]);

                DB::table('imports')
                    ->where('id', $this->importRecordId)
                    ->increment('successful_rows');

                DB::table('imports')
                    ->where('id', $this->importRecordId)
                    ->increment('processed_rows');
            });

        } catch (Throwable $e) {

            report($e);

            $this->saveFailedRow(
                $row,
                'Import Error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Error dari Laravel Excel.
     */
    public function onError(Throwable $e): void
    {
        report($e);

        $this->saveFailedRow(
            [],
            'Excel Error: ' . $e->getMessage()
        );
    }

    public function beforeImport(BeforeImport $event): void
    {
        $import = Import::find($this->importRecordId);

        if (! $import) {
            return;
        }

        $rows = $event->getReader()->getTotalRows();

        $totalRows = max(
            0,
            (array_values($rows)[0] ?? 0) - 1
        );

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
                    : 'Import Program Dana Berhasil'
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
                ->title('Import Program Dana Gagal')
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
