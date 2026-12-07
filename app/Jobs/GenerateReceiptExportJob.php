<?php

namespace App\Jobs;

use App\Filament\Exports\ReceiptDetailExporter;
use App\Filament\Exports\ReceiptExporter;
use App\Models\Receipt;
use App\Models\ReceiptDetail;
use App\Models\User;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\File;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class GenerateReceiptExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $userId,
        public string $startDate,
        public string $endDate,
        public string $exportType,
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        if ($this->exportType !== 'detail') {
            $this->exportReceipts($user);
        }

        if ($this->exportType !== 'receipt') {
            $this->exportDetails($user);
        }

        Notification::make()
            ->title('Export penerimaan selesai')
            ->body('File export sudah tersedia dan dapat diunduh dari halaman Riwayat Ekspor.')
            ->success()
            ->sendToDatabase($user, isEventDispatched: true);
    }

    protected function exportReceipts(User $user): void
    {
        $query = Receipt::query()
            ->with(['branch', 'accountable'])
            ->whereDate('transaction_date', '>=', $this->startDate)
            ->whereDate('transaction_date', '<=', $this->endDate)
            ->orderBy('transaction_date')
            ->orderBy('id');

        $this->writeExport(
            user: $user,
            exporterClass: ReceiptExporter::class,
            fileName: 'receipts-' . now()->format('Ymd_His'),
            records: $query->lazy(500),
        );
    }

    protected function exportDetails(User $user): void
    {
        $query = ReceiptDetail::query()
            ->with(['receipt', 'fundSource'])
            ->whereHas('receipt', function ($query): void {
                $query
                    ->whereDate('transaction_date', '>=', $this->startDate)
                    ->whereDate('transaction_date', '<=', $this->endDate);
            })
            ->orderBy('receipt_id')
            ->orderBy('id');

        $this->writeExport(
            user: $user,
            exporterClass: ReceiptDetailExporter::class,
            fileName: 'receipt-details-' . now()->format('Ymd_His'),
            records: $query->lazy(500),
        );
    }

    /**
     * @param  class-string<Exporter>  $exporterClass
     */
    protected function writeExport(
        User $user,
        string $exporterClass,
        string $fileName,
        iterable $records,
    ): void {
        $columns = $exporterClass::getColumns();

        $columnMap = collect($columns)
            ->mapWithKeys(fn ($column): array => [
                $column->getName() => $column->getLabel(),
            ])
            ->all();

        $export = Export::create([
            'completed_at' => null,
            'file_disk' => $this->resolveFileDisk(),
            'file_name' => $fileName,
            'exporter' => $exporterClass,
            'processed_rows' => 0,
            'total_rows' => 0,
            'successful_rows' => 0,
            'user_id' => $user->id,
        ]);

        $export->deleteFileDirectory();

        $exporter = $export->getExporter($columnMap, [
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
        ]);

        $writer = new Writer();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'receipt-export-');
        $writer->openToFile($temporaryFile);

        $writer->addRow(Row::fromValues(
            array_values($columnMap),
            (new Style())->setFontBold(),
        ));

        $successfulRows = 0;

        foreach ($records as $record) {
            $writer->addRow(Row::fromValues($exporter($record)));
            $successfulRows++;
        }

        $writer->close();

        $export->getFileDisk()->putFileAs(
            $export->getFileDirectory(),
            new File($temporaryFile),
            "{$fileName}.xlsx",
            Filesystem::VISIBILITY_PRIVATE,
        );

        unlink($temporaryFile);

        $export->update([
            'completed_at' => now(),
            'processed_rows' => $successfulRows,
            'total_rows' => $successfulRows,
            'successful_rows' => $successfulRows,
        ]);
    }

    protected function resolveFileDisk(): string
    {
        $disk = config('filament.default_filesystem_disk');

        if (($disk === 'public') && array_key_exists('local', config('filesystems.disks'))) {
            return 'local';
        }

        return $disk ?? 'local';
    }
}
