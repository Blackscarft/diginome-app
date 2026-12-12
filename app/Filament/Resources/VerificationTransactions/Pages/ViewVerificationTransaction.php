<?php

namespace App\Filament\Resources\VerificationTransactions\Pages;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Filament\Resources\VerificationTransactions\Actions\VerificationActions;
use App\Filament\Resources\VerificationTransactions\VerificationTransactionsResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewVerificationTransaction extends ViewRecord
{
    protected static string $resource = VerificationTransactionsResource::class;

    public function getTitle(): string
    {
        return 'Detail Verifikasi - ' . ($this->record->verification_number ?? '-');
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
            ...VerificationActions::make(),
            Action::make('back')
                ->label('Daftar Verifikasi')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url($this->getResource()::getUrl('index')),
        ];
    }
}
