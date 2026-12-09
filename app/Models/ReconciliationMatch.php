<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReconciliationMatch extends Model
{
    use SoftDeletes;

    protected $table = 'reconciliation_matches';

    protected $fillable = [
        'account_transaction_id',
        'reconciliation_id',
        'transactionable_type',
        'transactionable_id',
        'matched_amount',
        'matching_type',
        'matching_method',
        'status',
        'matched_by',
        'matched_at',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'matched_amount' => 'decimal:2',
        'matched_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $match): void {
            $match->matched_by ??= auth()->id();
            $match->matched_at ??= now();
            $match->status ??= 'pending';
        });

        static::saving(function (self $match): void {
            if ($match->status === 'cancelled') {
                $match->cancelled_by ??= auth()->id();
                $match->cancelled_at ??= now();
            }
        });

        static::saved(function (self $match): void {
            $match->reconciliation?->recalculateTotals();
        });

        static::deleted(function (self $match): void {
            $match->reconciliation?->recalculateTotals();
        });
    }

    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(Reconciliation::class);
    }

    public function accountTransaction(): BelongsTo
    {
        return $this->belongsTo(AccountTransaction::class);
    }

    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function matchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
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
}
