<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reconciliation extends Model
{
    use SoftDeletes;

    protected $table = 'reconciliations';

    protected $fillable = [
        'reconciliation_number',
        'period_start',
        'period_end',
        'reconciliation_date',
        'total_transactions',
        'total_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'reconciliation_date' => 'date',
        'total_transactions' => 'integer',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $reconciliation): void {
            $reconciliation->total_transactions ??= 0;
            $reconciliation->total_amount ??= 0;
            $reconciliation->status ??= 'draft';
        });

        static::created(function (self $reconciliation): void {
            $reconciliation->writeLog('created', null, $reconciliation->status);
        });

        static::updated(function (self $reconciliation): void {
            if (! $reconciliation->wasChanged('status')) {
                return;
            }

            $reconciliation->writeLog(
                'status_changed',
                $reconciliation->getOriginal('status'),
                $reconciliation->status,
            );
        });
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ReconciliationMatch::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ReconciliationLog::class);
    }

    /**
     * Hitung ulang ringkasan dari detail pencocokan yang tidak dibatalkan.
     */
    public function recalculateTotals(): void
    {
        $matches = $this->matches()->where('status', '!=', 'cancelled');

        $this->forceFill([
            'total_transactions' => (clone $matches)->count(),
            'total_amount' => (clone $matches)->sum('matched_amount') ?? 0,
        ])->saveQuietly();
    }

    public function writeLog(string $action, ?string $oldState, ?string $newState): void
    {
        $userId = auth()->id();

        if (! $userId) {
            return;
        }

        $this->logs()->create([
            'action' => $action,
            'old_state' => $oldState,
            'new_state' => $newState,
            'performed_by_type' => 'user',
            'performed_by' => $userId,
            'performed_at' => now(),
        ]);
    }
}
