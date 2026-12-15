<?php

namespace App\Services\Shared;

use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mekanisme umum persetujuan transaksi.
 *
 * Service ini tidak menyentuh logika akuntansi. Tugasnya:
 * - membuka / melanjutkan sesi persetujuan,
 * - memvalidasi otorisasi dan state transition,
 * - mengunci baris (row lock) agar tidak terjadi double processing.
 *
 * Detail perubahan status transaksi sumber diserahkan ke model
 * (ApprovalTransaction::approve()/reject()/cancel()) agar tetap satu
 * sumber kebenaran, sama seperti pola verifikasi.
 */
class TransactionApprovalService
{
    /**
     * Buka sesi persetujuan baru, atau kembalikan sesi pending yang sudah ada.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function openOrCreate(Model $transaction, int $performedBy, array $attributes = []): ApprovalTransaction
    {
        $this->authorize($transaction, 'submit', $performedBy);

        return DB::transaction(function () use ($transaction, $performedBy, $attributes): ApprovalTransaction {
            $transaction = $this->lock($transaction);

            $active = $transaction->approvalTransactions()
                ->where('status', ApprovalTransaction::STATUS_PENDING)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($active) {
                return $active;
            }

            $this->assertApprovableStatus($transaction, $performedBy);

            $data = array_merge([
                'approval_method' => 'manual',
                'expected_amount' => $this->expectedAmount($transaction),
            ], $attributes);

            $data['status'] = ApprovalTransaction::STATUS_PENDING;
            $data['approval_method'] ??= 'manual';

            $approval = $transaction->approvalTransactions()->create($data);

            // Pastikan log "created" tetap tercatat walau aksi dijalankan
            // tanpa sesi auth (mis. dari command/queue dengan performedBy eksplisit).
            if (! auth()->check()) {
                $approval->writeLog('created', null, $approval->status, null, $performedBy);
            }

            return $approval;
        });
    }

    public function approve(
        ApprovalTransaction $approval,
        float $approvedAmount,
        ?string $note,
        int $performedBy,
    ): void {
        if ($approvedAmount <= 0) {
            throw ValidationException::withMessages([
                'approved_amount' => 'Nominal persetujuan harus lebih besar dari nol.',
            ]);
        }

        $this->process($approval, $performedBy, function (ApprovalTransaction $locked) use ($approvedAmount, $note, $performedBy): void {
            $locked->approve($approvedAmount, $note, $performedBy);
        });
    }

    public function reject(
        ApprovalTransaction $approval,
        string $note,
        int $performedBy,
    ): void {
        if (blank($note)) {
            throw ValidationException::withMessages([
                'note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        $this->process($approval, $performedBy, function (ApprovalTransaction $locked) use ($note, $performedBy): void {
            $locked->reject($note, $performedBy);
        });
    }

    public function cancel(
        ApprovalTransaction $approval,
        ?string $note,
        int $performedBy,
    ): void {
        $this->process($approval, $performedBy, function (ApprovalTransaction $locked) use ($note, $performedBy): void {
            $locked->cancel($note, $performedBy);
        });
    }

    /**
     * Jalankan aksi persetujuan dengan row lock pada sesi dan transaksi sumber.
     *
     * @param  callable(ApprovalTransaction): void  $callback
     */
    protected function process(ApprovalTransaction $approval, int $performedBy, callable $callback): void
    {
        $source = $approval->transactionable;

        if (! $source) {
            throw ValidationException::withMessages([
                'approval' => 'Transaksi sumber tidak ditemukan.',
            ]);
        }

        $this->authorize($source, 'approve', $performedBy);

        DB::transaction(function () use ($approval, $callback): void {
            $locked = ApprovalTransaction::query()
                ->whereKey($approval->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeProcessed()) {
                throw ValidationException::withMessages([
                    'approval' => 'Persetujuan berstatus ' . $locked->status_label . ' sehingga tidak dapat diproses lagi.',
                ]);
            }

            $source = $locked->transactionable;

            if ($source instanceof Receipt && $source->status !== Receipt::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages([
                    'approval' => 'Transaksi tidak berada pada tahap persetujuan (status: ' . ($source->status ?? '-') . ').',
                ]);
            }

            // Kunci transaksi sumber agar perubahan status bersamaan tidak saling menimpa.
            if ($source) {
                $locked->setRelation('transactionable', $this->lock($source));
            }

            $callback($locked);
        });
    }

    /**
     * Pastikan transaksi boleh masuk tahap persetujuan dan ubah statusnya bila perlu.
     */
    protected function assertApprovableStatus(Model $transaction, int $performedBy): void
    {
        if (! $transaction instanceof Receipt) {
            return;
        }

        $oldStatus = $transaction->status;

        if ($oldStatus === Receipt::STATUS_VERIFIED) {
            $transaction->status = Receipt::STATUS_PENDING_APPROVAL;
            $transaction->saveQuietly();

            $transaction->writeWorkflowLog(
                action: 'approval_submitted',
                oldState: $oldStatus,
                newState: Receipt::STATUS_PENDING_APPROVAL,
                notes: 'Transaksi diajukan untuk persetujuan.',
                performedBy: $performedBy,
            );

            return;
        }

        if ($oldStatus !== Receipt::STATUS_PENDING_APPROVAL) {
            throw ValidationException::withMessages([
                'status' => 'Transaksi berstatus ' . ($oldStatus ?? '-') . ' tidak dapat diajukan untuk persetujuan.',
            ]);
        }
    }

    protected function expectedAmount(Model $transaction): float
    {
        if ($transaction instanceof Receipt) {
            return (float) $transaction->gross_amount;
        }

        return 0.0;
    }

    protected function lock(Model $model): Model
    {
        return $model->newQuery()
            ->whereKey($model->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function authorize(Model $transaction, string $ability, int $performedBy): User
    {
        $actor = User::query()->find($performedBy);

        if (! $actor) {
            throw new AuthorizationException('Pengguna yang melakukan aksi tidak ditemukan.');
        }

        if (! $actor->can($ability, $transaction)) {
            throw new AuthorizationException('Anda tidak berwenang melakukan aksi ini.');
        }

        return $actor;
    }
}
