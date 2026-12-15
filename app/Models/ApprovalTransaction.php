<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ApprovalTransaction extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'approval_transactions';

    protected $fillable = [
        'approval_number',
        'transactionable_type',
        'transactionable_id',
        'approval_method',
        'status',
        'expected_amount',
        'approved_amount',
        'difference_amount',
        'approved_at',
        'approved_by',
        'approval_note',
    ];

    protected $casts = [
        'expected_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'difference_amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $approval): void {
            $approval->status ??= self::STATUS_PENDING;
            $approval->approval_method ??= 'manual';

            if (blank($approval->approval_number)) {
                $approval->approval_number = 'APV-'
                    . now()->format('Ymd-His')
                    . '-'
                    . strtoupper(Str::random(4));
            }

            if ($approval->expected_amount === null) {
                $approval->expected_amount = $approval->transactionAmount();
            }
        });

        static::created(function (self $approval): void {
            $approval->writeLog('created', null, $approval->status);
        });
    }

    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ApprovalTransactionLog::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function methodOptions(): array
    {
        return [
            'manual' => 'Manual',
            'system' => 'Sistem',
            'import' => 'Import',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? Str::title($this->status ?? '-');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::methodOptions()[$this->approval_method] ?? Str::title($this->approval_method ?? '-');
    }

    public function getTransactionLabelAttribute(): string
    {
        $transaction = $this->transactionable;

        return match (true) {
            $transaction instanceof Receipt => 'Penerimaan: ' . $transaction->receipt_number,
            $transaction instanceof AccountTransaction => 'Transaksi: ' . str($transaction->description)->limit(40),
            default => '-',
        };
    }

    /**
     * Nominal acuan dari transaksi yang diajukan untuk persetujuan.
     */
    public function transactionAmount(): float
    {
        $transaction = $this->transactionable;

        if ($transaction instanceof Receipt) {
            return (float) $transaction->gross_amount;
        }

        if ($transaction instanceof AccountTransaction) {
            return (float) (($transaction->debit > 0) ? $transaction->debit : $transaction->credit);
        }

        return 0.0;
    }

    public function canBeProcessed(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Setujui transaksi. Transaksi penerimaan ditandai approved agar siap
     * masuk ke tahap posting jurnal.
     */
    public function approve(float $approvedAmount, ?string $note = null, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;
        $expectedAmount = (float) ($this->expected_amount ?? $this->transactionAmount());

        $this->forceFill([
            'approved_amount' => $approvedAmount,
            'difference_amount' => round($approvedAmount - $expectedAmount, 2),
            'status' => self::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $performedBy,
            'approval_note' => $note,
        ])->save();

        $this->writeLog('approved', $oldStatus, self::STATUS_APPROVED, $note, $performedBy);

        if ($this->transactionable instanceof Receipt) {
            $receipt = $this->transactionable;
            $oldReceiptStatus = $receipt->status;

            $receipt->status = Receipt::STATUS_APPROVED;
            $receipt->saveQuietly();

            $receipt->writeWorkflowLog(
                action: 'approval_approved',
                oldState: $oldReceiptStatus,
                newState: Receipt::STATUS_APPROVED,
                notes: $note,
                metadata: [
                    'approval_id' => $this->getKey(),
                    'approval_number' => $this->approval_number,
                    'approved_amount' => $approvedAmount,
                ],
                performedBy: $performedBy,
            );
        }
    }

    /**
     * Tolak transaksi. Transaksi penerimaan dikembalikan ke draft agar dapat
     * diperbaiki dan diajukan ulang melalui workflow normal.
     */
    public function reject(string $note, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;

        $this->forceFill([
            'status' => self::STATUS_REJECTED,
            'approved_at' => now(),
            'approved_by' => $performedBy,
            'approval_note' => $note,
        ])->save();

        $this->writeLog('rejected', $oldStatus, self::STATUS_REJECTED, $note, $performedBy);

        if ($this->transactionable instanceof Receipt) {
            $receipt = $this->transactionable;
            $oldReceiptStatus = $receipt->status;

            $receipt->status = Receipt::STATUS_DRAFT;
            $receipt->saveQuietly();

            $receipt->writeWorkflowLog(
                action: 'approval_rejected',
                oldState: $oldReceiptStatus,
                newState: Receipt::STATUS_DRAFT,
                notes: $note,
                metadata: [
                    'approval_id' => $this->getKey(),
                    'approval_number' => $this->approval_number,
                ],
                performedBy: $performedBy,
            );
        }
    }

    /**
     * Batalkan sesi persetujuan. Transaksi penerimaan dikembalikan ke status
     * verified agar dapat diajukan ulang.
     */
    public function cancel(?string $note = null, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;

        $this->forceFill([
            'status' => self::STATUS_CANCELLED,
            'approval_note' => $note,
        ])->save();

        $this->writeLog('cancelled', $oldStatus, self::STATUS_CANCELLED, $note, $performedBy);

        if ($this->transactionable instanceof Receipt) {
            $receipt = $this->transactionable;

            if ($receipt->status === Receipt::STATUS_PENDING_APPROVAL) {
                $oldReceiptStatus = $receipt->status;

                $receipt->status = Receipt::STATUS_VERIFIED;
                $receipt->saveQuietly();

                $receipt->writeWorkflowLog(
                    action: 'approval_cancelled',
                    oldState: $oldReceiptStatus,
                    newState: Receipt::STATUS_VERIFIED,
                    notes: $note,
                    metadata: [
                        'approval_id' => $this->getKey(),
                        'approval_number' => $this->approval_number,
                    ],
                    performedBy: $performedBy,
                );
            }
        }
    }

    public function writeLog(
        string $action,
        ?string $oldState,
        ?string $newState,
        ?string $notes = null,
        ?int $performedBy = null,
    ): void {
        $performedBy ??= auth()->id();

        if (! $performedBy) {
            return;
        }

        $this->logs()->create([
            'action' => $action,
            'old_state' => $oldState,
            'new_state' => $newState,
            'performed_by_type' => 'user',
            'performed_by' => $performedBy,
            'performed_at' => now(),
            'notes' => $notes,
        ]);
    }
}
