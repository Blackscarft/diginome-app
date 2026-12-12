<?php

namespace Tests\Feature\Concerns;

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
}
