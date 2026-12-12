<?php

namespace App\Filament\Resources\VerificationTransactions;

use App\Filament\Resources\VerificationTransactions\Pages\CreateVerificationTransaction;
use App\Filament\Resources\VerificationTransactions\Pages\ListVerificationTransactions;
use App\Filament\Resources\VerificationTransactions\Pages\ViewVerificationTransaction;
use App\Filament\Resources\VerificationTransactions\RelationManagers\LogsRelationManager;
use App\Filament\Resources\VerificationTransactions\Schemas\VerificationTransactionForm;
use App\Filament\Resources\VerificationTransactions\Schemas\VerificationTransactionInfolist;
use App\Filament\Resources\VerificationTransactions\Tables\VerificationTransactionsTable;
use App\Models\VerificationTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class VerificationTransactionsResource extends Resource
{
    protected static ?string $model = VerificationTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kas & Bank';

    protected static ?string $navigationLabel = 'Verifikasi Transaksi';

    protected static ?string $modelLabel = 'Verifikasi Transaksi';

    protected static ?string $pluralModelLabel = 'Verifikasi Transaksi';

    protected static ?string $recordTitleAttribute = 'verification_number';

    public static function form(Schema $schema): Schema
    {
        return VerificationTransactionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return VerificationTransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VerificationTransactionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVerificationTransactions::route('/'),
            'create' => CreateVerificationTransaction::route('/create'),
            'view' => ViewVerificationTransaction::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = VerificationTransaction::query()
            ->where('status', VerificationTransaction::STATUS_PENDING)
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
