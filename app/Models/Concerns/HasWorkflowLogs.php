<?php

namespace App\Models\Concerns;

use App\Models\TransactionWorkflowLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Mencatat perubahan data transaksi ke tabel transaction_workflow_logs.
 *
 * Log status yang dilakukan oleh action/service ditulis secara eksplisit
 * (biasanya memakai saveQuietly()), sedangkan perubahan data dari form
 * tetap tercatat otomatis lewat model event.
 */

/**
 * @method static void created(\Closure $callback)
 * @method static void updated(\Closure $callback)
 * @method static void deleted(\Closure $callback)
 * @var \Illuminate\Contracts\Auth\Guard auth()
 */
trait HasWorkflowLogs
{
    protected static function bootHasWorkflowLogs(): void
    {
        static::created(function (Model $model): void {
            $model->writeWorkflowLog(
                action: 'created',
                oldState: null,
                newState: $model->workflowLogState(),
                notes: 'Transaksi dibuat.',
            );
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $oldState = $model->getOriginal('status');
            $newState = $model->workflowLogState();
            $statusChanged = array_key_exists('status', $changes);

            $model->writeWorkflowLog(
                action: $statusChanged ? 'status_changed' : 'updated',
                oldState: $oldState,
                newState: $newState,
                notes: $statusChanged
                    ? 'Status transaksi berubah dari ' . ($oldState ?? '-') . ' menjadi ' . ($newState ?? '-') . '.'
                    : 'Data transaksi diperbarui.',
                metadata: ['changed' => array_keys($changes)],
            );
        });

        static::deleted(function (Model $model): void {
            $model->writeWorkflowLog(
                action: 'deleted',
                oldState: $model->workflowLogState(),
                newState: null,
                notes: 'Transaksi dihapus.',
            );
        });
    }

    public function workflowLogs(): MorphMany
    {
        return $this->morphMany(TransactionWorkflowLog::class, 'transactionable');
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function writeWorkflowLog(
        string $action,
        ?string $oldState,
        ?string $newState,
        ?string $notes = null,
        ?array $metadata = null,
        ?int $performedBy = null,
    ): ?TransactionWorkflowLog {
        return $this->workflowLogs()->create([
            'action' => $action,
            'old_state' => $oldState,
            'new_state' => $newState,
            'performed_by' => $performedBy ?? auth()->id(),
            'performed_at' => now(),
            'notes' => $notes,
            'metadata' => $metadata,
        ]);
    }

    public function workflowLogState(): ?string
    {
        return $this->getAttribute('status');
    }
}
