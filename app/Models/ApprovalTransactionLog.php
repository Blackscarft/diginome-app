<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalTransactionLog extends Model
{
    use SoftDeletes;

    protected $table = 'approval_transaction_logs';

    protected $fillable = [
        'approval_transaction_id',
        'action',
        'old_state',
        'new_state',
        'performed_by_type',
        'performed_by',
        'performed_at',
        'notes',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
    ];

    public function approvalTransaction(): BelongsTo
    {
        return $this->belongsTo(ApprovalTransaction::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
