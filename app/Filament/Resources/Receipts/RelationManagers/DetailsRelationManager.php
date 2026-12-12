<?php

namespace App\Filament\Resources\Receipts\RelationManagers;

use App\Filament\Resources\Receipts\Pages\ViewReceipt;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    protected static ?string $title = 'Rincian Penerimaan';

    protected static ?string $modelLabel = 'Rincian';

    protected static ?string $pluralModelLabel = 'Rincian';

    /**
     * Rincian sudah dikelola lewat Repeater pada halaman Create/Edit,
     * jadi relation manager hanya ditampilkan pada halaman View.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($pageClass !== ViewReceipt::class) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('donor_snapshot_name')
            ->heading('Rincian Penerimaan')
            ->columns([
                TextColumn::make('fundSource.fund_source_name')
                    ->label('Sumber Dana')
                    ->placeholder('-'),

                TextColumn::make('donor_snapshot_name')
                    ->label('Nama Donor')
                    ->searchable(),

                TextColumn::make('amount')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->alignEnd(),

                TextColumn::make('external_receipt_detail_id')
                    ->label('External Detail ID')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('external_donor_id')
                    ->label('External Donor ID')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('external_fund_source_id')
                    ->label('External Fund Source ID')
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
