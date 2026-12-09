<?php

namespace App\Filament\Resources\Reconciliations\Tables;

use App\Models\ReconciliationTransaction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReconciliationTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(ReconciliationTransaction::query())
            ->defaultSort('transaction_date', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada transaksi')
            ->emptyStateDescription('Ubah filter jenis transaksi atau tanggal untuk melihat data lain.')
            ->columns([
                TextColumn::make('transaction_type')
                    ->label('Jenis Transaksi')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Penerimaan' => 'success',
                        'Transfer' => 'info',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->wrap()
                    ->limit(50),

                TextColumn::make('branch.branch_name')
                    ->label('Cabang')
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('reference')
                    ->label('Referensi')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('is_matched')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Sudah dicocokkan' : 'Belum dicocokkan')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Jenis Transaksi')
                    ->options([
                        'receipt' => 'Penerimaan (Receipt)',
                        'expense' => 'Pengeluaran',
                        'transfer' => 'Transfer',
                    ]),

                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'branch_name')
                    ->searchable(),

                Filter::make('transaction_date')
                    ->label('Tanggal Transaksi')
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
}
