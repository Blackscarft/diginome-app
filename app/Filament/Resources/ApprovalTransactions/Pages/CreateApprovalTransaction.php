<?php

namespace App\Filament\Resources\ApprovalTransactions\Pages;

use App\Filament\Resources\ApprovalTransactions\ApprovalTransactionsResource;
use App\Models\Receipt;
use App\Services\Shared\TransactionApprovalService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateApprovalTransaction extends CreateRecord
{
    protected static string $resource = ApprovalTransactionsResource::class;

    /**
     * Pembuatan sesi persetujuan harus melalui service agar transaksi sumber
     * ikut berpindah ke status pending_approval secara konsisten.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $type = $data['transactionable_type'] ?? null;
        $transactionId = $data['transactionable_id'] ?? null;

        if (blank($type) || blank($transactionId)) {
            throw ValidationException::withMessages([
                'transactionable' => 'Transaksi wajib dipilih.',
            ]);
        }

        if ($type !== Receipt::class) {
            throw ValidationException::withMessages([
                'transactionable' => 'Jenis transaksi belum didukung untuk persetujuan.',
            ]);
        }

        $transaction = $type::query()->findOrFail($transactionId);

        return app(TransactionApprovalService::class)->openOrCreate(
            $transaction,
            (int) auth()->id(),
            [
                'approval_method' => $data['approval_method'] ?? 'manual',
                'approval_note' => $data['approval_note'] ?? null,
            ],
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
