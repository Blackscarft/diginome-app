<?php

namespace App\Filament\Resources\ApprovalTransactions\Pages;

use App\Filament\Resources\ApprovalTransactions\ApprovalTransactionsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovalTransactions extends ListRecords
{
    protected static string $resource = ApprovalTransactionsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Persetujuan Baru')
                ->icon('heroicon-o-plus')
                ->color('primary'),
        ];
    }
}
