<?php

namespace Tests\Feature\Concerns;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Fund;
use App\Models\FundSource;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait CreatesWorkflowData
{
    protected Branch $branch;

    protected FundSource $fundSource;

    protected User $admin;

    protected function setUpWorkflowData(): void
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('super_admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $suffix = Str::upper(Str::random(8));

        $this->branch = Branch::create([
            'parent_id' => -1,
            'order' => 1,
            'branch_code' => 'BR-' . $suffix,
            'branch_name' => 'Cabang Uji ' . $suffix,
            'is_active' => true,
        ]);

        $fund = Fund::create([
            'parent_id' => -1,
            'order' => 1,
            'fund_code' => 'FD-' . $suffix,
            'fund_name' => 'Fund Uji ' . $suffix,
            'is_active' => true,
        ]);

        $this->fundSource = FundSource::create([
            'parent_id' => -1,
            'fund_id' => $fund->id,
            'fund_source_code' => 'FS-' . $suffix,
            'fund_source_name' => 'Sumber Uji ' . $suffix,
            'is_active' => true,
        ]);
    }

    protected function makeReceipt(
        string $paymentMethod = 'transfer',
        string $status = Receipt::STATUS_DRAFT,
        bool $withDetail = true,
    ): Receipt {
        $suffix = Str::upper(Str::random(8));

        $receipt = Receipt::create([
            'transaction_date' => now()->toDateString(),
            'branch_id' => $this->branch->id,
            'receipt_number' => 'KW-' . $suffix,
            'settlement_number' => 'ST-' . $suffix,
            'payment_method' => $paymentMethod,
            'accountable_type' => BankAccount::class,
            'accountable_id' => 999999,
            'gross_amount' => 100000,
            'status' => $status,
        ]);

        if ($withDetail) {
            $receipt->details()->create([
                'donor_snapshot_name' => 'Donatur Uji',
                'amount' => 100000,
                'fund_source_id' => $this->fundSource->id,
            ]);
        }

        return $receipt->fresh();
    }

    /**
     * Petakan akun COA untuk rekening bank & sumber dana pada receipt.
     *
     * @return array{0: Account, 1: Account}
     */
    protected function attachPostingAccounts(Receipt $receipt): array
    {
        $suffix = Str::upper(Str::random(6));

        $bankCoa = Account::create([
            'parent_id' => -1,
            'order' => 1,
            'account_code' => 'TMP-BANK-' . $suffix,
            'account_name' => 'Akun Bank Uji ' . $suffix,
            'normal_balance' => 'debit',
            'is_postable' => true,
            'is_active' => true,
        ]);

        $bank = BankAccount::create([
            'account_id' => $bankCoa->id,
            'bank_code' => 'BNK-' . $suffix,
            'bank_name' => 'Bank Uji ' . $suffix,
            'account_number' => '000' . random_int(1000000000, 9999999999),
            'account_holder' => 'Yayasan Uji',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $fundCoa = Account::create([
            'parent_id' => -1,
            'order' => 1,
            'account_code' => 'TMP-FUND-' . $suffix,
            'account_name' => 'Akun Dana Uji ' . $suffix,
            'normal_balance' => 'credit',
            'is_postable' => true,
            'is_active' => true,
        ]);

        $this->fundSource->update(['account_id' => $fundCoa->id]);

        $receipt->forceFill([
            'accountable_type' => BankAccount::class,
            'accountable_id' => $bank->id,
        ])->save();

        return [$bankCoa->fresh(), $fundCoa->fresh()];
    }
}
