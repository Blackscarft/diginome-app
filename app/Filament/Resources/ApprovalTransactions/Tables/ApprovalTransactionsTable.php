<?php

namespace App\Filament\Resources\ApprovalTransactions\Tables;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\ApprovalTransactions\Actions\ApprovalActions;
use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApprovalTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->heading('Daftar Persetujuan Transaksi')
            ->description('Persetujuan transaksi yang sudah lolos verifikasi.')
            ->columns([
                TextColumn::make('approval_number')
                    ->label('Nomor Persetujuan')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('transaction_label')
                    ->label('Transaksi')
                    ->badge()
                    ->color('primary')
                    ->wrap(),

                TextColumn::make('approval_method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ApprovalTransaction::methodOptions()[$state] ?? '-'),

                TextColumn::make('expected_amount')
                    ->label('Nominal Transaksi')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('approved_amount')
                    ->label('Nominal Disetujui')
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
                    ->formatStateUsing(fn (?string $state): string => ApprovalTransaction::statusOptions()[$state] ?? '-')
                    ->color(fn (?string $state): string => match ($state) {
                        ApprovalTransaction::STATUS_APPROVED => 'success',
                        ApprovalTransaction::STATUS_REJECTED => 'danger',
                        ApprovalTransaction::STATUS_CANCELLED => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('approvedBy.name')
                    ->label('Diputuskan Oleh')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('approved_at')
                    ->label('Waktu Keputusan')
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
                    ->options(ApprovalTransaction::statusOptions()),

                SelectFilter::make('approval_method')
                    ->label('Metode')
                    ->options(ApprovalTransaction::methodOptions()),

                SelectFilter::make('transactionable_type')
                    ->label('Jenis Transaksi')
                    ->options([
                        Receipt::class => 'Penerimaan',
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
                OpenTransactionWorkflowAction::makeFromApproval(),
                ...ApprovalActions::make(),
            ]);
    }
}
