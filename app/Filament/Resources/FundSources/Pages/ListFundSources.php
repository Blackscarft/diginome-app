<?php

namespace App\Filament\Resources\FundSources\Pages;

use App\Filament\Resources\FundSources\FundSourcesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFundSources extends ListRecords
{
    protected static string $resource = FundSourcesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Source')->icon('heroicon-o-plus'),
        ];
    }
}
