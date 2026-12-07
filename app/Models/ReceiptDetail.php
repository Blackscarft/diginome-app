<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceiptDetail extends Model
{
    use SoftDeletes;

    protected $table = 'receipt_details';

    protected $fillable = [
        'receipt_id',
        'donor_snapshot_name',
        'amount',
        'fund_source_id',
        'external_receipt_detail_id',
        'external_donor_id',
        'external_fund_source_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class);
    }
}
