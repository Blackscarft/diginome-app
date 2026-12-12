<?php

namespace App\Filament\Resources\Reconciliations\RelationManagers;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\Reconciliations\Pages\ViewReconciliation;
use App\Filament\Resources\Reconciliations\Schemas\ReconciliationMatchFields;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'matches';

    protected static ?string $title = 'Rincian Pencocokan';

    protected static ?string $modelLabel = 'Pencocokan';

    protected static ?string $pluralModelLabel = 'Pencocokan';

    /**
     * Rincian sudah dikelola lewat checklist mutasi/transaksi pada halaman
     * Create/Edit, jadi relation manager hanya ditampilkan pada halaman View.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($pageClass !== ViewReconciliation::class) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(ReconciliationMatchFields::make());
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->heading('Rincian Pencocokan')
            ->columns([
                TextColumn::make('accountTransaction.description')
                    ->label('Mutasi Bank')
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('transaction_label')
                    ->label('Transaksi')
                    ->badge()
                    ->color('info'),

                TextColumn::make('matched_amount')
                    ->label('Nominal Cocok')
                    ->money('IDR')
                    ->alignEnd(),

                TextColumn::make('matching_type')
                    ->label('Tipe')
                    ->badge(),

                TextColumn::make('matching_method')
                    ->label('Metode')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => str($state ?? '-')->replace('_', ' ')->title())
                    ->color(fn (?string $state): string => match ($state) {
                        'pending' => 'warning',
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('matchedBy.name')
                    ->label('Dicocokkan Oleh')
                    ->placeholder('-'),

                TextColumn::make('matched_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

                TextColumn::make('cancel_reason')
                    ->label('Alasan Pembatalan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                OpenTransactionWorkflowAction::makeFromMatch(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
