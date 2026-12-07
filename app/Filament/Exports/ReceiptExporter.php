<?php

namespace App\Filament\Exports;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use App\Models\Receipt;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class ReceiptExporter extends Exporter
{
    protected static ?string $model = Receipt::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('receipt_number')
                ->label('Nomor Kwitansi'),
            ExportColumn::make('settlement_number')
                ->label('Nomor Settlement'),
            ExportColumn::make('transaction_date')
                ->label('Tanggal Transaksi')
                ->formatStateUsing(fn ($state) => $state
                    ? \Carbon\Carbon::parse($state)->format('Y-m-d')
                    : null),
            ExportColumn::make('branch.branch_name')
                ->label('Cabang'),
            ExportColumn::make('payment_method')
                ->label('Metode Pembayaran')
                ->formatStateUsing(fn ($state) => match ($state) {
                    'cash' => 'Tunai',
                    'transfer' => 'Transfer',
                    'fintech' => 'Fintech',
                    'goods' => 'Barang',
                    default => $state,
                }),
            ExportColumn::make('accountable_type')
                ->label('Jenis Akun')
                ->formatStateUsing(fn ($state) => match ($state) {
                    BankAccount::class => 'Bank',
                    CashAccount::class => 'Kas',
                    FintechAccount::class => 'Fintech',
                    default => $state,
                }),
            ExportColumn::make('accountable_name')
                ->label('Nama Akun')
                ->state(function (Receipt $record) {
                    $accountable = $record->accountable;

                    if (! $accountable) {
                        return '-';
                    }

                    return match (class_basename($accountable)) {
                        'BankAccount' => $accountable->bank_name . ' - ' . ($accountable->account_number ?? '-'),
                        'CashAccount' => $accountable->cash_account_name,
                        'FintechAccount' => $accountable->fintech_account_name . ' - ' . ($accountable->merchant_id ?? '-'),
                        default => '-',
                    };
                }),
            ExportColumn::make('gross_amount')
                ->label('Jumlah Bruto')
                ->formatStateUsing(fn ($state) => (float) $state),
            ExportColumn::make('status')
                ->label('Status')
                ->formatStateUsing(fn ($state) => $state
                    ? str($state)->replace('_', ' ')->title()->toString()
                    : null),
            ExportColumn::make('external_receipt_id')
                ->label('External Receipt ID'),
            ExportColumn::make('external_branch_id')
                ->label('External Branch ID'),
            ExportColumn::make('external_accountable_id')
                ->label('External Accountable ID'),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export penerimaan telah selesai dan ' . Str::of('row')->counted($export->successful_rows) . ' berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Str::of('row')->counted($failedRowsCount) . ' gagal diexport.';
        }

        return $body;
    }
}
