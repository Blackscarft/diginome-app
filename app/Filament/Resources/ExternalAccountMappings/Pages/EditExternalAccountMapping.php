<?php

namespace App\Filament\Resources\ExternalAccountMappings\Pages;

use App\Filament\Resources\ExternalAccountMappings\ExternalAccountMappingsResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExternalAccountMapping extends EditRecord
{
    protected static string $resource = ExternalAccountMappingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
