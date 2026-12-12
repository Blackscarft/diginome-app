<?php

namespace App\Filament\Resources\VerificationTransactions\Tables;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\VerificationTransactions\Actions\VerificationActions;
use App\Models\AccountTransaction;
use App\Models\Receipt;
use App\Models\VerificationTransaction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VerificationTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->heading('Daftar Verifikasi Transaksi')
            ->description('Verifikasi transaksi sebelum diajukan ke tahap approval.')
            ->columns([
                TextColumn::make('verification_number')
                    ->label('Nomor Verifikasi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('transaction_label')
                    ->label('Transaksi')
                    ->badge()
                    ->color('primary')
                    ->wrap(),

                TextColumn::make('verification_method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => VerificationTransaction::methodOptions()[$state] ?? '-'),

                TextColumn::make('expected_amount')
                    ->label('Nominal Transaksi')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('verified_amount')
                    ->label('Nominal Terverifikasi')
                    ->money('IDR')
                    ->alignEnd()
                    ->placeholder('-'),

                TextColumn::make('difference_amount')
                    ->label('Selisih')
                    ->money('IDR')
                    ->alignEnd()
                    ->placeholder('-')
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        (float) $state === 0.0 => 'success',
                        default => 'danger',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => VerificationTransaction::statusOptions()[$state] ?? '-')
                    ->color(fn (?string $state): string => match ($state) {
                        VerificationTransaction::STATUS_ACCEPTED => 'success',
                        VerificationTransaction::STATUS_REVISION => 'warning',
                        VerificationTransaction::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('verifiedBy.name')
                    ->label('Diverifikasi Oleh')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('verified_at')
                    ->label('Waktu Verifikasi')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Diajukan Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(VerificationTransaction::statusOptions()),

                SelectFilter::make('verification_method')
                    ->label('Metode')
                    ->options(VerificationTransaction::methodOptions()),

                SelectFilter::make('transactionable_type')
                    ->label('Jenis Transaksi')
                    ->options([
                        Receipt::class => 'Penerimaan',
                        AccountTransaction::class => 'Mutasi / Pengeluaran',
                    ]),

                Filter::make('created_at')
                    ->label('Tanggal Pengajuan')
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
                                fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                OpenTransactionWorkflowAction::makeFromVerification(),
                ...VerificationActions::make(),
            ]);
    }
}
