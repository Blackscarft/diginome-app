<?php

namespace App\Filament\Resources\FundSources;

use App\Filament\Resources\FundSources\Pages\CreateFundSources;
use App\Filament\Resources\FundSources\Pages\EditFundSources;
use App\Filament\Resources\FundSources\Pages\ListFundSources;
use App\Filament\Resources\FundSources\Schemas\FundSourcesForm;
use App\Filament\Resources\FundSources\Tables\FundSourcesTable;
use App\Models\FundSource;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FundSourcesResource extends Resource
{
    protected static ?string $model = FundSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'FundSource';

    protected static string|UnitEnum|null $navigationGroup = 'Master';

    public static function form(Schema $schema): Schema
    {
        return FundSourcesForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FundSourcesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFundSources::route('/'),
            'create' => CreateFundSources::route('/create'),
            'edit' => EditFundSources::route('/{record}/edit'),
        ];
    }
}
