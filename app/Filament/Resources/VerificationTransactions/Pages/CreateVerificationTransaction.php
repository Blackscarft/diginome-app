<?php

namespace App\Filament\Resources\VerificationTransactions\Pages;

use App\Filament\Resources\VerificationTransactions\VerificationTransactionsResource;
use App\Models\AccountTransaction;
use App\Models\Receipt;
use App\Models\VerificationTransaction;
use Filament\Resources\Pages\CreateRecord;

class CreateVerificationTransaction extends CreateRecord
{
    protected static string $resource = VerificationTransactionsResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = VerificationTransaction::STATUS_PENDING;
        $data['expected_amount'] = $this->resolveExpectedAmount(
            $data['transactionable_type'] ?? null,
            $data['transactionable_id'] ?? null,
        );

        return $data;
    }

    protected function resolveExpectedAmount(?string $type, mixed $id): float
    {
        if (blank($type) || blank($id)) {
            return 0.0;
        }

        $transaction = $type::query()->find($id);

        return match (true) {
            $transaction instanceof Receipt => (float) $transaction->gross_amount,
            $transaction instanceof AccountTransaction => (float) (($transaction->debit > 0) ? $transaction->debit : $transaction->credit),
            default => 0.0,
        };
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
