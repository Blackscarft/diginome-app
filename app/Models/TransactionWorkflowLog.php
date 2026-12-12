<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionWorkflowLog extends Model
{
    use SoftDeletes;

    protected $table = 'transaction_workflow_logs';

    protected $fillable = [
        'transactionable_type',
        'transactionable_id',
        'action',
        'old_state',
        'new_state',
        'performed_by',
        'performed_at',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
