<?php

namespace App\Filament\Resources\RejectionReasons\Pages;

use App\Filament\Resources\RejectionReasons\RejectionReasonsResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRejectionReason extends EditRecord
{
    protected static string $resource = RejectionReasonsResource::class;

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
