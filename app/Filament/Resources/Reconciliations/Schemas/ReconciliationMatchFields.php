<?php

namespace App\Filament\Resources\Reconciliations\Schemas;

use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use App\Models\Receipt;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ReconciliationMatchFields
{
    /**
     * Field yang dipakai bersama oleh Repeater (Create/Edit) dan Relation Manager (View).
     *
     * Layout 2 kolom: kiri Mutasi Bank, kanan Transaksi.
     *
     * @return array<int, mixed>
     */
    public static function make(): array
    {
        return [
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    Section::make('Mutasi Bank')
                        ->description('Filter lalu pilih mutasi bank yang akan direkonsiliasi.')
                        ->columns(2)
                        ->schema(self::mutationFields()),

                    Section::make('Transaksi')
                        ->description('Pilih transaksi penerimaan atau pengeluaran/transfer yang cocok.')
                        ->columns(2)
                        ->schema(self::transactionFields()),
                ]),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected static function mutationFields(): array
    {
        return [
            Select::make('mutation_account_type')
                ->label('Filter Jenis Akun')
                ->options([
                    BankAccount::class => 'Bank',
                    CashAccount::class => 'Kas',
                    FintechAccount::class => 'Fintech',
                ])
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(function (Set $set): void {
                    $set('mutation_account_id', null);
                    $set('account_transaction_id', null);
                }),

            Select::make('mutation_account_id')
                ->label('Filter Nama Akun')
                ->options(fn (Get $get): array => self::accountOptions($get('mutation_account_type')))
                ->searchable()
                ->live()
                ->dehydrated(false)
                ->disabled(fn (Get $get): bool => blank($get('mutation_account_type')))
                ->afterStateUpdated(fn (Set $set) => $set('account_transaction_id', null)),

            DatePicker::make('mutation_date_from')
                ->label('Dari Tanggal Mutasi')
                ->native(false)
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(fn (Set $set) => $set('account_transaction_id', null)),

            DatePicker::make('mutation_date_to')
                ->label('Sampai Tanggal Mutasi')
                ->native(false)
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(fn (Set $set) => $set('account_transaction_id', null)),

            Select::make('account_transaction_id')
                ->label('Mutasi Bank')
                ->relationship(
                    name: 'accountTransaction',
                    titleAttribute: 'description',
                    modifyQueryUsing: function (Builder $query, Get $get): Builder {
                        $accountType = $get('mutation_account_type');
                        $accountId = $get('mutation_account_id');
                        $dateFrom = $get('mutation_date_from');
                        $dateTo = $get('mutation_date_to');

                        return $query
                            ->when(
                                $accountType,
                                fn (Builder $q, $type) => $q->where('accountable_type', $type)
                            )
                            ->when(
                                $accountId,
                                fn (Builder $q, $id) => $q->where('accountable_id', $id)
                            )
                            ->when(
                                $dateFrom,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '>=', $date)
                            )
                            ->when(
                                $dateTo,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '<=', $date)
                            );
                    },
                )
                ->getOptionLabelFromRecordUsing(
                    fn (AccountTransaction $record): string => trim(
                        ($record->transaction_date?->format('d M Y') ?? '-')
                        . ' • ' . Str::limit($record->description ?? '-', 50)
                        . ' • Rp ' . number_format((float) ($record->debit ?: $record->credit), 0, ',', '.')
                    )
                )
                ->searchable()
                ->required()
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected static function transactionFields(): array
    {
        return [
            Select::make('transactionable_type')
                ->label('Jenis Transaksi')
                ->options(self::transactionableTypes())
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('transactionable_id', null))
                ->required()
                ->columnSpanFull(),

            Select::make('transactionable_id')
                ->label('Transaksi')
                ->options(fn (Get $get): array => self::transactionOptions($get('transactionable_type')))
                ->searchable()
                ->required()
                ->columnSpanFull(),

            TextInput::make('matched_amount')
                ->label('Nominal Cocok')
                ->numeric()
                ->prefix('Rp')
                ->required(),

            Select::make('matching_type')
                ->label('Tipe Pencocokan')
                ->options([
                    'manual' => 'Manual',
                    'automatic' => 'Otomatis',
                ])
                ->default('manual')
                ->required(),

            Select::make('matching_method')
                ->label('Metode Pencocokan')
                ->options([
                    'exact' => 'Exact',
                    'partial' => 'Partial',
                    'manual' => 'Manual',
                ])
                ->default('exact')
                ->required(),

            Select::make('status')
                ->label('Status')
                ->options([
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'cancelled' => 'Dibatalkan',
                ])
                ->default('pending')
                ->live()
                ->required(),

            Textarea::make('cancel_reason')
                ->label('Alasan Pembatalan')
                ->visible(fn (Get $get): bool => $get('status') === 'cancelled')
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected static function accountOptions(?string $type): array
    {
        return match ($type) {
            BankAccount::class => BankAccount::query()
                ->orderBy('bank_name')
                ->get()
                ->mapWithKeys(fn (BankAccount $account): array => [
                    $account->id => $account->bank_name . ' - ' . ($account->account_number ?? '-'),
                ])
                ->all(),

            CashAccount::class => CashAccount::query()
                ->orderBy('cash_account_name')
                ->pluck('cash_account_name', 'id')
                ->all(),

            FintechAccount::class => FintechAccount::query()
                ->orderBy('fintech_account_name')
                ->get()
                ->mapWithKeys(fn (FintechAccount $account): array => [
                    $account->id => $account->fintech_account_name . ' - ' . ($account->merchant_id ?? '-'),
                ])
                ->all(),

            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function transactionableTypes(): array
    {
        return [
            Receipt::class => 'Penerimaan (Receipt)',
            AccountTransaction::class => 'Pengeluaran / Transfer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function transactionOptions(?string $type): array
    {
        return match ($type) {
            Receipt::class => Receipt::query()
                ->where('payment_method', 'transfer')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->mapWithKeys(fn (Receipt $receipt): array => [
                    $receipt->id => trim(
                        $receipt->receipt_number
                        . ' • ' . ($receipt->transaction_date?->format('d M Y') ?? '-')
                        . ' • Rp ' . number_format((float) $receipt->gross_amount, 0, ',', '.')
                    ),
                ])
                ->all(),

            AccountTransaction::class => AccountTransaction::query()
                ->whereHas(
                    'transactionType',
                    fn ($query) => $query->whereIn('category', ['expense', 'transfer'])
                )
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->mapWithKeys(fn (AccountTransaction $transaction): array => [
                    $transaction->id => trim(
                        ($transaction->transaction_date?->format('d M Y') ?? '-')
                        . ' • ' . Str::limit($transaction->description ?? '-', 40)
                        . ' • Rp ' . number_format((float) ($transaction->debit ?: $transaction->credit), 0, ',', '.')
                    ),
                ])
                ->all(),

            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function statusColors(): array
    {
        return [
            'pending' => 'warning',
            'confirmed' => 'success',
            'cancelled' => 'danger',
        ];
    }
}
