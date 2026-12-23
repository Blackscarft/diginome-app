<?php

namespace App\Filament\Resources\ExternalAccountMappings;

use App\Filament\Resources\ExternalAccountMappings\Pages\CreateExternalAccountMapping;
use App\Filament\Resources\ExternalAccountMappings\Pages\EditExternalAccountMapping;
use App\Filament\Resources\ExternalAccountMappings\Pages\ListExternalAccountMappings;
use App\Filament\Resources\ExternalAccountMappings\Schemas\ExternalAccountMappingForm;
use App\Filament\Resources\ExternalAccountMappings\Tables\ExternalAccountMappingsTable;
use App\Models\ExternalAccountMapping;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ExternalAccountMappingsResource extends Resource
{
    protected static ?string $model = ExternalAccountMapping::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'provider';

    protected static string|UnitEnum|null $navigationGroup = 'Master';

    protected static ?string $navigationLabel = 'Mapping Akun External';

    protected static ?string $modelLabel = 'Mapping Akun External';

    protected static ?string $pluralModelLabel = 'Mapping Akun External';

    public static function form(Schema $schema): Schema
    {
        return ExternalAccountMappingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExternalAccountMappingsTable::configure($table);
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
            'index' => ListExternalAccountMappings::route('/'),
            'create' => CreateExternalAccountMapping::route('/create'),
            'edit' => EditExternalAccountMapping::route('/{record}/edit'),
        ];
    }
}
