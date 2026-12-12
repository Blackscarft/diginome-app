<?php

namespace App\Filament\Resources\VerificationTransactions\Pages;

use App\Filament\Resources\VerificationTransactions\VerificationTransactionsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVerificationTransactions extends ListRecords
{
    protected static string $resource = VerificationTransactionsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Verifikasi Baru')
                ->icon('heroicon-o-plus')
                ->color('primary'),
        ];
    }
}
