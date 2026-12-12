<?php

namespace App\Filament\Resources\VerificationTransactions\RelationManagers;

use App\Filament\Resources\VerificationTransactions\Pages\ViewVerificationTransaction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LogsRelationManager extends RelationManager
{
    protected static string $relationship = 'logs';

    protected static ?string $title = 'Riwayat Log';

    protected static ?string $modelLabel = 'Log';

    protected static ?string $pluralModelLabel = 'Log';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($pageClass !== ViewVerificationTransaction::class) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('action')
            ->defaultSort('performed_at', 'desc')
            ->heading('Riwayat Log')
            ->columns([
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => str($state ?? '-')->replace('_', ' ')->title()),

                TextColumn::make('old_state')
                    ->label('Status Lama')
                    ->placeholder('-'),

                TextColumn::make('new_state')
                    ->label('Status Baru')
                    ->placeholder('-'),

                TextColumn::make('performedBy.name')
                    ->label('Dilakukan Oleh')
                    ->placeholder('-'),

                TextColumn::make('performed_by_type')
                    ->label('Tipe Pelaku')
                    ->badge(),

                TextColumn::make('performed_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->wrap(),
            ]);
    }
}
