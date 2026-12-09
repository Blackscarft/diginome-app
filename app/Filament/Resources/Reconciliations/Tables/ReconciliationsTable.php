<?php

namespace App\Filament\Resources\Reconciliations\Tables;

use App\Filament\Resources\Reconciliations\ReconciliationsResource;
use App\Models\Reconciliation;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReconciliationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('matches'))
            ->defaultSort('reconciliation_date', 'desc')
            ->heading('Daftar Rekonsiliasi')
            ->description('Kelola rekonsiliasi transaksi historis.')
            ->columns([
                TextColumn::make('reconciliation_number')
                    ->label('Nomor Rekonsiliasi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('reconciliation_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('period_start')
                    ->label('Periode Awal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('period_end')
                    ->label('Periode Akhir')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('matches_count')
                    ->label('Pencocokan')
                    ->badge()
                    ->alignCenter(),

                TextColumn::make('total_transactions')
                    ->label('Total Transaksi')
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('total_amount')
                    ->label('Total Nominal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? '-')->replace('_', ' ')->title())
                    ->color(fn (?string $state): string => match ($state) {
                        'draft' => 'gray',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Dibatalkan',
                    ]),

                Filter::make('reconciliation_date')
                    ->label('Tanggal Rekonsiliasi')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal'),

                        DatePicker::make('until')
                            ->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('reconciliation_date', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('reconciliation_date', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Reconciliation $record): string => ReconciliationsResource::getUrl('view', ['record' => $record])),
                EditAction::make()
                    ->url(fn (Reconciliation $record): string => ReconciliationsResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
