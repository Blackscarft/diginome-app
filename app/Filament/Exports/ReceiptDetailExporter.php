<?php

namespace App\Filament\Exports;

use App\Models\ReceiptDetail;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class ReceiptDetailExporter extends Exporter
{
    protected static ?string $model = ReceiptDetail::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('receipt.receipt_number')
                ->label('Nomor Kwitansi'),
            ExportColumn::make('receipt.transaction_date')
                ->label('Tanggal Transaksi')
                ->formatStateUsing(fn ($state) => $state
                    ? \Carbon\Carbon::parse($state)->format('Y-m-d')
                    : null),
            ExportColumn::make('fundSource.fund_source_name')
                ->label('Sumber Dana'),
            ExportColumn::make('donor_snapshot_name')
                ->label('Nama Donor'),
            ExportColumn::make('amount')
                ->label('Jumlah')
                ->formatStateUsing(fn ($state) => (float) $state),
            ExportColumn::make('external_receipt_detail_id')
                ->label('External Detail ID'),
            ExportColumn::make('external_donor_id')
                ->label('External Donor ID'),
            ExportColumn::make('external_fund_source_id')
                ->label('External Fund Source ID'),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export rincian penerimaan telah selesai dan ' . Str::of('row')->counted($export->successful_rows) . ' berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Str::of('row')->counted($failedRowsCount) . ' gagal diexport.';
        }

        return $body;
    }
}
