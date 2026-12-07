<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receipt extends Model
{
    use SoftDeletes;

    protected $table = 'receipts';

    protected $fillable = [
        'transaction_date',
        'branch_id',
        'receipt_number',
        'settlement_number',
        'payment_method',
        'accountable_type',
        'accountable_id',
        'gross_amount',
        'status',
        'external_receipt_id',
        'external_branch_id',
        'external_accountable_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'gross_amount' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relasi polimorfik ke model akun (Bank, Cash, Fintech, dll).
     */
    public function accountable(): MorphTo
    {
        return $this->morphTo();
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReceiptDetail::class);
    }
}
