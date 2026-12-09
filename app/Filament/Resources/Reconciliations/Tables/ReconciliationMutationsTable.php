<?php

namespace App\Filament\Resources\Reconciliations\Tables;

use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use App\Models\TransactionType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReconciliationMutationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                AccountTransaction::query()
                    ->with(['accountable', 'transactionType'])
                    ->whereIn('accountable_type', [
                        BankAccount::class,
                        CashAccount::class,
                        FintechAccount::class,
                    ])
                    ->where('is_matched', false)
            )
            ->defaultSort('transaction_date', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada mutasi bank')
            ->emptyStateDescription('Ubah filter atau import mutasi bank terlebih dahulu.')
            ->columns([
                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('accountable_name')
                    ->label('Akun')
                    ->state(fn (AccountTransaction $record): string => self::accountLabel($record))
                    ->wrap(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->wrap()
                    ->limit(50),

                TextColumn::make('reference')
                    ->label('Referensi')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->state(fn (AccountTransaction $record): float => (float) ($record->debit > 0 ? $record->debit : $record->credit))
                    ->money('IDR')
                    ->color(fn (AccountTransaction $record): string =>
                        $record->debit > 0 ? 'success' : 'danger'
                    )
                    ->alignEnd(),
                
                TextColumn::make('transaction_type')
                    ->label('Jenis Transaksi')
                    ->state(fn (AccountTransaction $record): string => $record->transactionType->type_name ?? '-')
                    ->badge()
                    ->color('gray')
                    ->wrap(),

                TextColumn::make('is_matched')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Sudah dicocokkan' : 'Belum dicocokkan')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('accountable_type')
                    ->label('Jenis Akun')
                    ->options([
                        BankAccount::class => 'Bank',
                        CashAccount::class => 'Kas',
                        FintechAccount::class => 'Fintech',
                    ]),

                Filter::make('account')
                    ->label('Nama Akun')
                    ->schema([
                        Select::make('account')
                            ->label('Nama Akun')
                            ->options(self::accountOptions())
                            ->searchable(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $account = $data['account'] ?? null;

                        if (blank($account)) {
                            return $query;
                        }

                        [$type, $id] = explode(':', (string) $account, 2);

                        return $query
                            ->where('accountable_type', $type)
                            ->where('accountable_id', (int) $id);
                    }),

                SelectFilter::make('transaction_type')
                    ->label('Jenis Transaksi')
                    ->options(fn (): array => TransactionType::query()
                        ->orderBy('type_name')
                        ->pluck('type_name', 'id')
                        ->toArray()
                    )
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'] ?? null,
                            fn (Builder $q, $typeId) => $q->where(
                                'transaction_types',
                                (int) $typeId
                            )
                        );
                    }),

                Filter::make('transaction_date')
                    ->label('Tanggal Mutasi')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->native(false),

                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '<=', $date)
                            );
                    }),
            ]);
    }

    /**
     * @return array<string, string>
     */
    protected static function accountOptions(): array
    {
        $options = [];

        BankAccount::query()
            ->orderBy('bank_name')
            ->get()
            ->each(function (BankAccount $account) use (&$options): void {
                $options[BankAccount::class . ':' . $account->getKey()] = 'Bank • ' . trim(
                    ($account->bank_name ?? '-') . ' - ' . ($account->account_number ?? '-')
                );
            });

        CashAccount::query()
            ->orderBy('cash_account_name')
            ->get()
            ->each(function (CashAccount $account) use (&$options): void {
                $options[CashAccount::class . ':' . $account->getKey()] = 'Kas • ' . ($account->cash_account_name ?? '-');
            });

        FintechAccount::query()
            ->orderBy('fintech_account_name')
            ->get()
            ->each(function (FintechAccount $account) use (&$options): void {
                $options[FintechAccount::class . ':' . $account->getKey()] = 'Fintech • ' . trim(
                    ($account->fintech_account_name ?? '-') . ' - ' . ($account->merchant_id ?? '-')
                );
            });

        return $options;
    }

    protected static function accountLabel(AccountTransaction $record): string
    {
        $account = $record->accountable;

        return match (true) {
            $account instanceof BankAccount => trim(
                ($account->bank_name ?? '-') . ' - ' . ($account->account_number ?? '-')
            ),
            $account instanceof CashAccount => $account->cash_account_name ?? '-',
            $account instanceof FintechAccount => trim(
                ($account->fintech_account_name ?? '-') . ' - ' . ($account->merchant_id ?? '-')
            ),
            default => class_basename($record->accountable_type) ?: '-',
        };
    }
}
