<?php

namespace App\Filament\Exports;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\ExternalAccountMapping;
use App\Models\FintechAccount;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class ExternalAccountMappingExporter extends Exporter
{
    protected static ?string $model = ExternalAccountMapping::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('provider')
                ->label('Provider'),

            ExportColumn::make('accountable_type')
                ->label('Jenis Akun')
                ->formatStateUsing(fn ($state) => match ($state) {
                    BankAccount::class => 'Bank',
                    CashAccount::class => 'Kas',
                    FintechAccount::class => 'Fintech',
                    default => $state,
                }),

            ExportColumn::make('kode_akun_internal')
                ->label('Kode Akun Internal')
                ->state(function (ExternalAccountMapping $record): ?string {
                    $accountable = $record->accountable;

                    return match (true) {
                        $accountable instanceof BankAccount => $accountable->bank_code,
                        $accountable instanceof CashAccount => $accountable->cash_account_code,
                        $accountable instanceof FintechAccount => $accountable->fintech_account_code,
                        default => null,
                    };
                }),

            ExportColumn::make('nama_akun_internal')
                ->label('Nama Akun Internal')
                ->state(fn (ExternalAccountMapping $record): string => $record->accountable_label),

            ExportColumn::make('external_account_id')
                ->label('External Account ID'),

            ExportColumn::make('is_active')
                ->label('Status Aktif')
                ->formatStateUsing(fn ($state): int => $state ? 1 : 0),

            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export mapping akun external telah selesai dan ' . Str::of('row')->counted($export->successful_rows) . ' berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Str::of('row')->counted($failedRowsCount) . ' gagal diexport.';
        }

        return $body;
    }
}
