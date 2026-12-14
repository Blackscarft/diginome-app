<?php

namespace App\Filament\Resources\RejectionReasons\Pages;

use App\Filament\Resources\RejectionReasons\RejectionReasonsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRejectionReasons extends ListRecords
{
    protected static string $resource = RejectionReasonsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Alasan Baru')
                ->icon('heroicon-o-plus')
                ->color('primary'),
        ];
    }
}
