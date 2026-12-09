<?php

namespace App\Filament\Resources\Reconciliations\Pages;

use App\Filament\Resources\Reconciliations\ReconciliationsResource;
use App\Services\ReconciliationMatcher;
use Filament\Resources\Pages\CreateRecord;

class CreateReconciliation extends CreateRecord
{
    protected static string $resource = ReconciliationsResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        app(ReconciliationMatcher::class)->validateSelections($data);

        unset(
            $data[ReconciliationMatcher::MUTATIONS],
            $data[ReconciliationMatcher::TRANSACTIONS],
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        $matcher = app(ReconciliationMatcher::class);
        $matcher->sync($this->record, $this->data ?? []);

        if ($this->record->status === 'completed') {
            $matcher->markSelectionsAsMatched($this->record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
