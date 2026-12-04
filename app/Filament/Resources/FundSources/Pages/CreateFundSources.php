<?php

namespace App\Filament\Resources\FundSources\Pages;

use App\Filament\Resources\FundSources\FundSourcesResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFundSources extends CreateRecord
{
    protected static string $resource = FundSourcesResource::class;

    // Redirect ke tabel List setelah berhasil simpan (Create)
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
