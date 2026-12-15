<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder; 

class FundSource extends Model
{
    protected $table = 'fund_sources';

    protected $fillable = [
        'parent_id',
        'fund_id',
        'account_id',
        'external_source_id',
        'fund_source_code',
        'fund_source_name',
        'description',
        'initial_balance',
        'is_active',
        'is_restricted',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_restricted' => 'boolean',
        'initial_balance' => 'decimal:2',
    ];

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function getAccountLabelAttribute(): ?string
    {
        return $this->account
            ? "{$this->account->account_code} - {$this->account->account_name}"
            : null;
    }

    public function parent()
    {
        return $this->belongsTo(FundSource::class, 'parent_id');
    }

    // Scope to get only root accounts (is_postable = false)
    public function scopeRootAccounts(Builder $query)
    {
        return $query->where('parent_id', -1);
    }
}
