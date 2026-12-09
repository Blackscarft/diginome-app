<?php

namespace App\Filament\Resources\Reconciliations;

use App\Filament\Resources\Reconciliations\Pages\CreateReconciliation;
use App\Filament\Resources\Reconciliations\Pages\EditReconciliation;
use App\Filament\Resources\Reconciliations\Pages\ListReconciliations;
use App\Filament\Resources\Reconciliations\Pages\ViewReconciliation;
use App\Filament\Resources\Reconciliations\RelationManagers\LogsRelationManager;
use App\Filament\Resources\Reconciliations\RelationManagers\MatchesRelationManager;
use App\Filament\Resources\Reconciliations\Schemas\ReconciliationForm;
use App\Filament\Resources\Reconciliations\Schemas\ReconciliationInfolist;
use App\Filament\Resources\Reconciliations\Tables\ReconciliationsTable;
use App\Models\Reconciliation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ReconciliationsResource extends Resource
{
    protected static ?string $model = Reconciliation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Kas & Bank';

    protected static ?string $navigationLabel = 'Rekonsiliasi';

    protected static ?string $modelLabel = 'Rekonsiliasi';

    protected static ?string $pluralModelLabel = 'Rekonsiliasi';

    protected static ?string $recordTitleAttribute = 'reconciliation_number';

    public static function form(Schema $schema): Schema
    {
        return ReconciliationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReconciliationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReconciliationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MatchesRelationManager::class,
            LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReconciliations::route('/'),
            'create' => CreateReconciliation::route('/create'),
            'view' => ViewReconciliation::route('/{record}'),
            'edit' => EditReconciliation::route('/{record}/edit'),
        ];
    }
}
