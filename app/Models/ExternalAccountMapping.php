<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExternalAccountMapping extends Model
{
    protected $table = 'external_account_mappings';

    protected $fillable = [
        'provider',
        'accountable_type',
        'accountable_id',
        'external_account_id',
        'is_active',
    ];

    protected $casts = [
        'accountable_id' => 'integer',
        'external_account_id' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi polimorfik ke akun internal (BankAccount, CashAccount, FintechAccount).
     */
    public function accountable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getAccountableTypeLabelAttribute(): string
    {
        return match ($this->accountable_type) {
            BankAccount::class => 'Bank',
            CashAccount::class => 'Kas',
            FintechAccount::class => 'Fintech',
            default => $this->accountable_type ? class_basename($this->accountable_type) : '-',
        };
    }

    public function getAccountableLabelAttribute(): string
    {
        $accountable = $this->accountable;

        return match (true) {
            $accountable instanceof BankAccount => trim(
                ($accountable->bank_name ?? '-') . ' - ' . ($accountable->account_number ?? '-')
            ),
            $accountable instanceof CashAccount => $accountable->cash_account_name ?? '-',
            $accountable instanceof FintechAccount => trim(
                ($accountable->fintech_account_name ?? '-') . ' - ' . ($accountable->merchant_id ?? '-')
            ),
            default => '-',
        };
    }
}
