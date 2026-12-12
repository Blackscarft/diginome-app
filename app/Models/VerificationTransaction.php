<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class VerificationTransaction extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_REVISION = 'revision';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'verification_transactions';

    protected $fillable = [
        'verification_number',
        'transactionable_type',
        'transactionable_id',
        'verification_method',
        'status',
        'expected_amount',
        'verified_amount',
        'difference_amount',
        'verified_at',
        'verified_by',
        'verification_note',
    ];

    protected $casts = [
        'expected_amount' => 'decimal:2',
        'verified_amount' => 'decimal:2',
        'difference_amount' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $verification): void {
            $verification->status ??= self::STATUS_PENDING;
            $verification->verification_method ??= 'manual';

            if (blank($verification->verification_number)) {
                $verification->verification_number = 'VER-'
                    . now()->format('Ymd-His')
                    . '-'
                    . strtoupper(Str::random(4));
            }

            if ($verification->expected_amount === null) {
                $verification->expected_amount = $verification->transactionAmount();
            }
        });

        static::created(function (self $verification): void {
            $verification->writeLog('created', null, $verification->status);
        });
    }

    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VerificationTransactionLog::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_REVISION => 'Revisi',
            self::STATUS_ACCEPTED => 'Diterima',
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
        return self::methodOptions()[$this->verification_method] ?? Str::title($this->verification_method ?? '-');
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
     * Nominal acuan dari transaksi yang diverifikasi.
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
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_REVISION], true);
    }

    /**
     * Terima hasil verifikasi. Transaksi penerimaan ditandai verified agar
     * dapat diajukan ke tahap approval berikutnya.
     */
    public function accept(float $verifiedAmount, ?string $note = null, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;
        $expectedAmount = (float) ($this->expected_amount ?? $this->transactionAmount());

        $this->forceFill([
            'verified_amount' => $verifiedAmount,
            'difference_amount' => round($verifiedAmount - $expectedAmount, 2),
            'status' => self::STATUS_ACCEPTED,
            'verified_at' => now(),
            'verified_by' => $performedBy,
            'verification_note' => $note,
        ])->save();

        $this->writeLog('accepted', $oldStatus, self::STATUS_ACCEPTED, $note, $performedBy);

        if ($this->transactionable instanceof Receipt) {
            $receipt = $this->transactionable;
            $oldReceiptStatus = $receipt->status;

            $receipt->status = Receipt::STATUS_VERIFIED;
            $receipt->saveQuietly();

            $receipt->writeWorkflowLog(
                action: 'verification_accepted',
                oldState: $oldReceiptStatus,
                newState: Receipt::STATUS_VERIFIED,
                notes: $note,
                metadata: [
                    'verification_id' => $this->getKey(),
                    'verification_number' => $this->verification_number,
                    'verified_amount' => $verifiedAmount,
                ],
                performedBy: $performedBy,
            );
        }
    }

    /**
     * Kembalikan transaksi ke pengaju untuk direvisi.
     */
    public function revise(string $note, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;

        $this->forceFill([
            'status' => self::STATUS_REVISION,
            'verification_note' => $note,
        ])->save();

        $this->writeLog('revised', $oldStatus, self::STATUS_REVISION, $note, $performedBy);
    }

    /**
     * Batalkan proses verifikasi.
     */
    public function cancel(?string $note = null, ?int $performedBy = null): void
    {
        $performedBy ??= auth()->id();
        $oldStatus = $this->status;

        $this->forceFill([
            'status' => self::STATUS_CANCELLED,
            'verification_note' => $note,
        ])->save();

        $this->writeLog('cancelled', $oldStatus, self::STATUS_CANCELLED, $note, $performedBy);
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
