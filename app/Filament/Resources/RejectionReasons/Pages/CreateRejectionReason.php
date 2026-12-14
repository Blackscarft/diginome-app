<?php

namespace App\Filament\Resources\RejectionReasons\Pages;

use App\Filament\Resources\RejectionReasons\RejectionReasonsResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRejectionReason extends CreateRecord
{
    protected static string $resource = RejectionReasonsResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
