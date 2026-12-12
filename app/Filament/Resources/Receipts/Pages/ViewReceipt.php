<?php

namespace App\Filament\Resources\Receipts\Pages;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\Receipts\ReceiptsResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewReceipt extends ViewRecord
{
    protected static string $resource = ReceiptsResource::class;

    public function getTitle(): string
    {
        return 'Detail Penerimaan - ' . ($this->record->receipt_number ?? '-');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openTransactionWorkflow')
                ->label('Buka Workflow')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): ?string => OpenTransactionWorkflowAction::urlFor($this->record)),
            EditAction::make(),
            Action::make('back')
                ->label('List Penerimaan')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url($this->getResource()::getUrl('index')),
        ];
    }
}
