<?php

namespace App\Filament\Exports;

use App\Models\RejectionReason;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class RejectionReasonExporter extends Exporter
{
    protected static ?string $model = RejectionReason::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')
                ->label('Kode'),
            ExportColumn::make('description')
                ->label('Deskripsi'),
            ExportColumn::make('category')
                ->label('Kategori'),
            ExportColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Tidak Aktif'),
            ExportColumn::make('created_at')
                ->label('Dibuat'),
            ExportColumn::make('updated_at')
                ->label('Terakhir Diubah'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export alasan penolakan selesai. '
            . $export->successful_rows
            . ' baris berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . $failedRowsCount . ' baris gagal diexport.';
        }

        return $body;
    }
}
