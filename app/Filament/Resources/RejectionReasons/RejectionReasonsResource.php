<?php

namespace App\Filament\Resources\RejectionReasons;

use App\Filament\Resources\RejectionReasons\Pages\CreateRejectionReason;
use App\Filament\Resources\RejectionReasons\Pages\EditRejectionReason;
use App\Filament\Resources\RejectionReasons\Pages\ListRejectionReasons;
use App\Filament\Resources\RejectionReasons\Schemas\RejectionReasonForm;
use App\Filament\Resources\RejectionReasons\Tables\RejectionReasonsTable;
use App\Models\RejectionReason;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RejectionReasonsResource extends Resource
{
    protected static ?string $model = RejectionReason::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedXCircle;

    protected static ?string $recordTitleAttribute = 'description';

    protected static string|UnitEnum|null $navigationGroup = 'Master';

    protected static ?string $navigationLabel = 'Alasan Penolakan';

    protected static ?string $modelLabel = 'Alasan Penolakan';

    protected static ?string $pluralModelLabel = 'Alasan Penolakan';

    public static function form(Schema $schema): Schema
    {
        return RejectionReasonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RejectionReasonsTable::configure($table);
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
            'index' => ListRejectionReasons::route('/'),
            'create' => CreateRejectionReason::route('/create'),
            'edit' => EditRejectionReason::route('/{record}/edit'),
        ];
    }
}
