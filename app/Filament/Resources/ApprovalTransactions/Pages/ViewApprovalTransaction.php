<?php

namespace App\Filament\Resources\ApprovalTransactions\Pages;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\ApprovalTransactions\Actions\ApprovalActions;
use App\Filament\Resources\ApprovalTransactions\ApprovalTransactionsResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewApprovalTransaction extends ViewRecord
{
    protected static string $resource = ApprovalTransactionsResource::class;

    public function getTitle(): string
    {
        return 'Detail Persetujuan - ' . ($this->record->approval_number ?? '-');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openTransactionWorkflow')
                ->label('Buka Workflow')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(fn (): bool => $this->record->transactionable !== null
                    && OpenTransactionWorkflowAction::urlFor($this->record->transactionable) !== null)
                ->url(function (): ?string {
                    $transaction = $this->record->transactionable;

                    return $transaction ? OpenTransactionWorkflowAction::urlFor($transaction) : null;
                }),
            ...ApprovalActions::make(),
            Action::make('back')
                ->label('Daftar Persetujuan')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url($this->getResource()::getUrl('index')),
        ];
    }
}
