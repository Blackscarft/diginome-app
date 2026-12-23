<?php

namespace App\Filament\Resources\ExternalAccountMappings\Pages;

use App\Filament\Resources\ExternalAccountMappings\ExternalAccountMappingsResource;
use Filament\Resources\Pages\CreateRecord;

class CreateExternalAccountMapping extends CreateRecord
{
    protected static string $resource = ExternalAccountMappingsResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
