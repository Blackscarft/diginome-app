<?php

namespace App\Filament\Resources\ApprovalTransactions;

use App\Filament\Resources\ApprovalTransactions\Pages\CreateApprovalTransaction;
use App\Filament\Resources\ApprovalTransactions\Pages\ListApprovalTransactions;
use App\Filament\Resources\ApprovalTransactions\Pages\ViewApprovalTransaction;
use App\Filament\Resources\ApprovalTransactions\RelationManagers\LogsRelationManager;
use App\Filament\Resources\ApprovalTransactions\Schemas\ApprovalTransactionForm;
use App\Filament\Resources\ApprovalTransactions\Schemas\ApprovalTransactionInfolist;
use App\Filament\Resources\ApprovalTransactions\Tables\ApprovalTransactionsTable;
use App\Models\ApprovalTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApprovalTransactionsResource extends Resource
{
    protected static ?string $model = ApprovalTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Kas & Bank';

    protected static ?string $navigationLabel = 'Persetujuan Transaksi';

    protected static ?string $modelLabel = 'Persetujuan Transaksi';

    protected static ?string $pluralModelLabel = 'Persetujuan Transaksi';

    protected static ?string $recordTitleAttribute = 'approval_number';

    public static function form(Schema $schema): Schema
    {
        return ApprovalTransactionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApprovalTransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalTransactionsTable::configure($table);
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
            'index' => ListApprovalTransactions::route('/'),
            'create' => CreateApprovalTransaction::route('/create'),
            'view' => ViewApprovalTransaction::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = ApprovalTransaction::query()
            ->where('status', ApprovalTransaction::STATUS_PENDING)
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
