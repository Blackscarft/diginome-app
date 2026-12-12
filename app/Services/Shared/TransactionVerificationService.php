<?php

namespace App\Services\Shared;

use App\Models\Receipt;
use App\Models\User;
use App\Models\VerificationTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mekanisme umum verifikasi transaksi.
 *
 * Service ini tidak menyentuh logika akuntansi. Tugasnya:
 * - membuka / melanjutkan sesi verifikasi,
 * - memvalidasi otorisasi dan state transition,
 * - mengunci baris (row lock) agar tidak terjadi double processing.
 *
 * Detail perubahan status transaksi sumber diserahkan ke model
 * (VerificationTransaction::accept()) agar tetap satu sumber kebenaran.
 */
class TransactionVerificationService
{
    /**
     * Buka sesi verifikasi baru, atau kembalikan sesi aktif yang sudah ada.
     */
    public function openOrCreate(Model $transaction, int $performedBy): VerificationTransaction
    {
        $this->authorize($transaction, 'verify', $performedBy);

        return DB::transaction(function () use ($transaction, $performedBy): VerificationTransaction {
            $transaction = $this->lock($transaction);

            $active = $transaction->verificationTransactions()
                ->whereIn('status', [
                    VerificationTransaction::STATUS_PENDING,
                    VerificationTransaction::STATUS_REVISION,
                ])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($active) {
                return $active;
            }

            $this->assertVerifiableStatus($transaction, $performedBy);

            return $transaction->verificationTransactions()->create([
                'verification_method' => 'manual',
                'status' => VerificationTransaction::STATUS_PENDING,
                'expected_amount' => $this->expectedAmount($transaction),
            ]);
        });
    }

    public function accept(
        VerificationTransaction $verification,
        float $verifiedAmount,
        ?string $note,
        int $performedBy,
    ): void {
        $this->process($verification, $performedBy, function (VerificationTransaction $locked) use ($verifiedAmount, $note, $performedBy): void {
            $locked->accept($verifiedAmount, $note, $performedBy);
        });
    }

    public function revise(
        VerificationTransaction $verification,
        string $note,
        int $performedBy,
    ): void {
        if (blank($note)) {
            throw ValidationException::withMessages([
                'note' => 'Catatan alasan pengembalian wajib diisi.',
            ]);
        }

        $this->process($verification, $performedBy, function (VerificationTransaction $locked) use ($note, $performedBy): void {
            $locked->revise($note, $performedBy);
        });
    }

    public function cancel(
        VerificationTransaction $verification,
        ?string $note,
        int $performedBy,
    ): void {
        $this->process($verification, $performedBy, function (VerificationTransaction $locked) use ($note, $performedBy): void {
            $locked->cancel($note, $performedBy);
        });
    }

    /**
     * Jalankan aksi verifikasi dengan row lock pada sesi verifikasi dan sumbernya.
     *
     * @param  callable(VerificationTransaction): void  $callback
     */
    protected function process(VerificationTransaction $verification, int $performedBy, callable $callback): void
    {
        $source = $verification->transactionable;

        if (! $source) {
            throw ValidationException::withMessages([
                'verification' => 'Transaksi sumber tidak ditemukan.',
            ]);
        }

        $this->authorize($source, 'verify', $performedBy);

        DB::transaction(function () use ($verification, $callback): void {
            $locked = VerificationTransaction::query()
                ->whereKey($verification->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeProcessed()) {
                throw ValidationException::withMessages([
                    'verification' => 'Verifikasi berstatus ' . $locked->status_label . ' sehingga tidak dapat diproses lagi.',
                ]);
            }

            $source = $locked->transactionable;

            if ($source instanceof Receipt && $source->status !== Receipt::STATUS_PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'verification' => 'Transaksi tidak berada pada tahap verifikasi (status: ' . ($source->status ?? '-') . ').',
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
     * Pastikan transaksi boleh masuk tahap verifikasi dan ubah statusnya bila perlu.
     */
    protected function assertVerifiableStatus(Model $transaction, int $performedBy): void
    {
        if (! $transaction instanceof Receipt) {
            return;
        }

        $oldStatus = $transaction->status;

        if ($oldStatus === Receipt::STATUS_MATCHED) {
            $transaction->status = Receipt::STATUS_PENDING_VERIFICATION;
            $transaction->saveQuietly();

            $transaction->writeWorkflowLog(
                action: 'verification_started',
                oldState: $oldStatus,
                newState: Receipt::STATUS_PENDING_VERIFICATION,
                notes: 'Verifikasi dimulai.',
                performedBy: $performedBy,
            );

            return;
        }

        if ($oldStatus !== Receipt::STATUS_PENDING_VERIFICATION) {
            throw ValidationException::withMessages([
                'status' => 'Transaksi berstatus ' . ($oldStatus ?? '-') . ' tidak dapat diverifikasi.',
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
