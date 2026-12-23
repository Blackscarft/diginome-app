<?php

namespace App\Filament\Resources\ExternalAccountMappings\Pages;

use App\Filament\Resources\ExternalAccountMappings\ExternalAccountMappingsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExternalAccountMappings extends ListRecords
{
    protected static string $resource = ExternalAccountMappingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Mapping Baru')
                ->icon('heroicon-o-plus')
                ->color('primary'),
        ];
    }
}
