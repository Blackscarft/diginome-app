<?php

namespace App\Services\Shared;

use App\Models\Reconciliation;
use App\Models\ReconciliationMatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Akses data rekonsiliasi untuk sebuah transaksi sumber.
 *
 * Proses pencocokan tetap dijalankan oleh ReconciliationMatcher; service ini
 * hanya menyediakan query yang dipakai halaman workflow agar tidak menduplikasi
 * logika matching.
 */
class ReconciliationService
{
    /**
     * @return Collection<int, ReconciliationMatch>
     */
    public function matchesFor(Model $transaction): Collection
    {
        return $transaction->reconciliationMatches()
            ->with(['reconciliation', 'accountTransaction', 'matchedBy', 'cancelledBy'])
            ->orderByDesc('matched_at')
            ->get();
    }

    public function latestFor(Model $transaction): ?Reconciliation
    {
        return $transaction->reconciliationMatches()
            ->where('status', '!=', 'cancelled')
            ->with('reconciliation')
            ->orderByDesc('matched_at')
            ->first()
            ?->reconciliation;
    }
}
