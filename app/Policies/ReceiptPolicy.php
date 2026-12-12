<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

/**
 * Otorisasi untuk transaksi penerimaan.
 *
 * Permission memakai konvensi Filament Shield (Pascal + pemisah ":"),
 * contoh: View:Receipt, Submit:Receipt, Verify:Receipt, Approve:Receipt, Post:Receipt.
 */
class ReceiptPolicy
{
    /**
     * Super admin selalu diizinkan agar tidak terkunci saat permission
     * belum di-seed / dikonfigurasi.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('super_admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Receipt');
    }

    public function view(User $user, Receipt $receipt): bool
    {
        return $user->can('View:Receipt');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Receipt');
    }

    public function update(User $user, Receipt $receipt): bool
    {
        return $user->can('Update:Receipt');
    }

    public function delete(User $user, Receipt $receipt): bool
    {
        return $user->can('Delete:Receipt');
    }

    public function restore(User $user, Receipt $receipt): bool
    {
        return $user->can('Restore:Receipt');
    }

    public function forceDelete(User $user, Receipt $receipt): bool
    {
        return $user->can('ForceDelete:Receipt');
    }

    /**
     * Ajukan transaksi ke tahap berikutnya.
     */
    public function submit(User $user, Receipt $receipt): bool
    {
        return $user->can('Submit:Receipt');
    }

    /**
     * Proses verifikasi (buka sesi, terima, kembalikan).
     */
    public function verify(User $user, Receipt $receipt): bool
    {
        return $user->can('Verify:Receipt');
    }

    /**
     * Approval belum diimplementasikan; disiapkan untuk tahap berikutnya.
     */
    public function approve(User $user, Receipt $receipt): bool
    {
        return $user->can('Approve:Receipt');
    }

    /**
     * Posting jurnal belum diimplementasikan; disiapkan untuk tahap berikutnya.
     */
    public function post(User $user, Receipt $receipt): bool
    {
        return $user->can('Post:Receipt');
    }
}
