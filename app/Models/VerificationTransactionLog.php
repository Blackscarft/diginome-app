<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VerificationTransactionLog extends Model
{
    use SoftDeletes;

    protected $table = 'verification_transaction_logs';

    protected $fillable = [
        'verification_transaction_id',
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

    public function verificationTransaction(): BelongsTo
    {
        return $this->belongsTo(VerificationTransaction::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
