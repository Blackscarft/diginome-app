<?php

namespace App\Filament\Exports;

use App\Models\FundSource;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class FundSourceExporter extends Exporter
{
    protected static ?string $model = FundSource::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('parent_id'),
            ExportColumn::make('fund.fund_name')
                ->label('Jenis Sumber'),
            ExportColumn::make('account.account_code')
                ->label('Kode Akun COA'),
            ExportColumn::make('account.account_name')
                ->label('Akun COA'),
            ExportColumn::make('external_source_id')
                ->label('ID Sumber External'),
            ExportColumn::make('fund_source_code')
                ->label('Kode Sumber Dana'),
            ExportColumn::make('fund_source_name')
                ->label('Nama Sumber Dana'),
            ExportColumn::make('description')
                ->label('Deskripsi'),
            ExportColumn::make('initial_balance')
                ->label('Saldo Initial'),
            ExportColumn::make('is_restricted')
                ->label('Jenis Sumber'),
            ExportColumn::make('is_active')
                ->label('Status'),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at')
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export fund source telah selesai dan ' . Str::of('row')->counted($export->successful_rows) . ' berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Str::of('row')->counted($failedRowsCount) . ' gagal diexport.';
        }

        return $body;
    }
}
