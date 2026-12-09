<?php

namespace App\Filament\Resources\Reconciliations\Pages;

use App\Filament\Resources\Reconciliations\ReconciliationsResource;
use App\Services\ReconciliationMatcher;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditReconciliation extends EditRecord
{
    protected static string $resource = ReconciliationsResource::class;

    /**
     * Isi state checklist dari rincian pencocokan yang sudah tersimpan.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge(
            $data,
            app(ReconciliationMatcher::class)->hydrate($this->getRecord()),
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        app(ReconciliationMatcher::class)->validateSelections($data);

        unset(
            $data[ReconciliationMatcher::MUTATIONS],
            $data[ReconciliationMatcher::TRANSACTIONS],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        $matcher = app(ReconciliationMatcher::class);
        $matcher->sync($this->record, $this->data ?? []);

        if ($this->record->status === 'completed') {
            $matcher->markSelectionsAsMatched($this->record);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->url(fn (): string => $this->getResource()::getUrl('view', ['record' => $this->getRecord()])),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
