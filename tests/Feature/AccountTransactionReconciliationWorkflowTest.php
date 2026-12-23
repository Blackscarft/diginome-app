<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ApprovalTransaction;
use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\ExternalAccountMapping;
use App\Models\Receipt;
use App\Models\ReconciliationMatch;
use App\Models\TransactionType;
use App\Models\User;
use App\Models\VerificationTransaction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\CreatesWorkflowData;
use Tests\TestCase;

class AccountTransactionReconciliationWorkflowTest extends TestCase
{
    use CreatesWorkflowData;
    use DatabaseTransactions;

    private BankAccount $bankAccount;

    private CashAccount $cashAccount;

    private TransactionType $transactionType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpWorkflowData();

        $suffix = Str::upper(Str::random(6));

        $this->bankAccount = BankAccount::create([
            'account_id' => $this->makeAccount('BANK', $suffix)->id,
            'bank_code' => 'BNK-' . $suffix,
            'bank_name' => 'Bank Uji ' . $suffix,
            'account_number' => '8800' . random_int(10000000, 99999999),
            'account_holder' => 'Yayasan Uji',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $this->cashAccount = CashAccount::create([
            'account_id' => $this->makeAccount('CASH', $suffix)->id,
            'branch_id' => $this->branch->id,
            'cash_account_code' => 'CASH-' . $suffix,
            'cash_account_name' => 'Kas Uji ' . $suffix,
            'custodian_name' => 'Petugas Kas',
            'initial_balance' => 0,
            'is_active' => true,
        ]);

        $this->transactionType = TransactionType::create([
            'type_code' => 'TT-' . $suffix,
            'type_name' => 'Tipe Uji ' . $suffix,
            'category' => 'income',
            'is_active' => true,
        ]);

        $this->fundSource->update([
            'external_source_id' => 6001,
        ]);

        ExternalAccountMapping::create([
            'provider' => 'digimone',
            'accountable_type' => BankAccount::class,
            'accountable_id' => $this->bankAccount->id,
            'external_account_id' => 5001,
            'is_active' => true,
        ]);

        ExternalAccountMapping::create([
            'provider' => 'digimone',
            'accountable_type' => CashAccount::class,
            'accountable_id' => $this->cashAccount->id,
            'external_account_id' => 5002,
            'is_active' => true,
        ]);
    }

    public function test_api_matches_bank_mutation_and_advances_receipt_to_pending_approval(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.receipt.status', Receipt::STATUS_PENDING_APPROVAL)
            ->assertJsonPath('data.workflow.status', Receipt::STATUS_PENDING_APPROVAL)
            ->assertJsonPath('data.verification.status', VerificationTransaction::STATUS_ACCEPTED)
            ->assertJsonPath('data.approval.status', ApprovalTransaction::STATUS_PENDING)
            ->assertJsonPath('data.reconciliation.status', 'completed');

        $receiptId = (int) $response->json('data.receipt.id');

        $this->assertGreaterThan(0, $receiptId);
        $this->assertTrue($mutation->fresh()->is_matched);

        $this->assertDatabaseHas('receipts', [
            'id' => $receiptId,
            'receipt_number' => $payload['receipt']['receipt_number'],
            'settlement_number' => $payload['receipt']['settlement_number'],
            'payment_method' => 'transfer',
            'accountable_type' => BankAccount::class,
            'accountable_id' => $this->bankAccount->id,
            'gross_amount' => 100000,
            'status' => Receipt::STATUS_PENDING_APPROVAL,
            'external_receipt_id' => 9001,
        ]);

        $this->assertDatabaseHas('receipt_details', [
            'receipt_id' => $receiptId,
            'donor_snapshot_name' => 'Donatur Uji',
            'amount' => 100000,
            'fund_source_id' => $this->fundSource->id,
            'external_receipt_detail_id' => 7001,
            'external_donor_id' => 8001,
            'external_fund_source_id' => 6001,
        ]);

        $reconciliationId = (int) $response->json('data.reconciliation.id');

        $this->assertDatabaseHas('reconciliations', [
            'id' => $reconciliationId,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('reconciliation_matches', [
            'reconciliation_id' => $reconciliationId,
            'account_transaction_id' => $mutation->id,
            'transactionable_type' => (new Receipt())->getMorphClass(),
            'transactionable_id' => $receiptId,
            'matched_by' => $this->admin->id,
        ]);

        $receiptMorph = (new Receipt())->getMorphClass();

        foreach (['created', 'submitted', 'verification_started', 'verification_accepted', 'approval_submitted'] as $action) {
            $this->assertDatabaseHas('transaction_workflow_logs', [
                'transactionable_type' => $receiptMorph,
                'transactionable_id' => $receiptId,
                'action' => $action,
                'performed_by' => $this->admin->id,
            ]);
        }

        $this->assertDatabaseHas('verification_transactions', [
            'transactionable_type' => $receiptMorph,
            'transactionable_id' => $receiptId,
            'status' => VerificationTransaction::STATUS_ACCEPTED,
            'verified_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('approval_transactions', [
            'transactionable_type' => $receiptMorph,
            'transactionable_id' => $receiptId,
            'status' => ApprovalTransaction::STATUS_PENDING,
        ]);

        $stages = collect($response->json('data.workflow.timeline'))->keyBy('key');

        $this->assertSame('done', $stages['reconciliation']['state']);
        $this->assertSame('done', $stages['verification']['state']);
        $this->assertSame('in_progress', $stages['approval']['state']);
    }

    public function test_api_can_auto_approve_when_requested(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
            'auto_approve' => true,
            'approval_note' => 'Disetujui otomatis untuk uji.',
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertOk()
            ->assertJsonPath('data.receipt.status', Receipt::STATUS_APPROVED)
            ->assertJsonPath('data.workflow.status', Receipt::STATUS_APPROVED)
            ->assertJsonPath('data.approval.status', ApprovalTransaction::STATUS_APPROVED)
            ->assertJsonPath('data.approval.approved_by', $this->admin->id);

        $receiptId = (int) $response->json('data.receipt.id');

        $this->assertDatabaseHas('approval_transactions', [
            'transactionable_type' => (new Receipt())->getMorphClass(),
            'transactionable_id' => $receiptId,
            'status' => ApprovalTransaction::STATUS_APPROVED,
            'approved_by' => $this->admin->id,
            'approval_note' => 'Disetujui otomatis untuk uji.',
        ]);

        $this->assertDatabaseHas('transaction_workflow_logs', [
            'transactionable_type' => (new Receipt())->getMorphClass(),
            'transactionable_id' => $receiptId,
            'action' => 'approval_approved',
            'performed_by' => $this->admin->id,
        ]);
    }

    public function test_api_can_process_cash_receipt_without_bank_mutation(): void
    {
        $payload = $this->payload([
            'receipt' => [
                'payment_method' => 'cash',
                'external_accountable_id' => 5002,
            ],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertOk()
            ->assertJsonPath('data.receipt.status', Receipt::STATUS_PENDING_APPROVAL)
            ->assertJsonPath('data.reconciliation', null)
            ->assertJsonPath('data.workflow.status', Receipt::STATUS_PENDING_APPROVAL);

        $receiptId = (int) $response->json('data.receipt.id');

        $this->assertSame(0, ReconciliationMatch::query()
            ->where('transactionable_type', (new Receipt())->getMorphClass())
            ->where('transactionable_id', $receiptId)
            ->count());

        $stages = collect($response->json('data.workflow.timeline'))->keyBy('key');
        $this->assertSame('skipped', $stages['reconciliation']['state']);
        $this->assertSame('done', $stages['verification']['state']);
        $this->assertSame('in_progress', $stages['approval']['state']);
    }

    public function test_api_rejects_already_matched_mutation(): void
    {
        $mutation = $this->makeMutation(100000, isMatched: true);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account_transaction_ids']);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
    }

    public function test_api_rejects_mismatched_mutation_and_receipt_amount(): void
    {
        $mutation = $this->makeMutation(90000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);

        $response = $this->postApi($payload);

        $response->assertStatus(422);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_rejects_detail_total_not_equal_to_gross_amount(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
            'receipt_details' => [
                [
                    'donor_snapshot_name' => 'Donatur Uji',
                    'amount' => 80000,
                    'fund_source_id' => $this->fundSource->id,
                ],
            ],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt_details']);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
    }

    public function test_api_requires_actor_with_workflow_permissions(): void
    {
        $mutation = $this->makeMutation(100000);
        $stranger = User::factory()->create(['is_active' => true]);

        $payload = $this->payload([
            'performed_by' => $stranger->id,
            'account_transaction_ids' => [$mutation->id],
        ]);

        $response = $this->postApi($payload);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_prevents_duplicate_processing_of_same_receipt_number(): void
    {
        $firstMutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$firstMutation->id],
        ]);

        $this->postApi($payload)->assertOk();

        $secondMutation = $this->makeMutation(100000);
        $payload['account_transaction_ids'] = [$secondMutation->id];

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt.receipt_number', 'receipt.settlement_number']);

        $this->assertFalse($secondMutation->fresh()->is_matched);
        $this->assertSame(1, Receipt::query()
            ->where('receipt_number', $payload['receipt']['receipt_number'])
            ->count());
    }

    public function test_api_validates_required_receipt_payload(): void
    {
        $response = $this->postApi([]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'performed_by',
                'receipt.transaction_date',
                'receipt.branch_id',
                'receipt.receipt_number',
                'receipt.settlement_number',
                'receipt.payment_method',
                'receipt.external_accountable_id',
                'receipt.gross_amount',
                'receipt_details',
            ]);
    }

    public function test_api_requires_receipt_details(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);

        unset($payload['receipt_details']);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt_details']);

        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_rejects_unknown_external_account_mapping(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
            'receipt' => [
                'external_accountable_id' => 999999,
            ],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt.external_accountable_id']);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_rejects_inactive_external_account_mapping(): void
    {
        ExternalAccountMapping::query()
            ->where('external_account_id', 5001)
            ->update(['is_active' => false]);

        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt.external_accountable_id']);

        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_requires_provider_when_external_account_mapping_is_ambiguous(): void
    {
        ExternalAccountMapping::create([
            'provider' => 'provider-lain',
            'accountable_type' => CashAccount::class,
            'accountable_id' => $this->cashAccount->id,
            'external_account_id' => 5001,
            'is_active' => true,
        ]);

        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);
        unset($payload['receipt']['provider']);

        $this->postApi($payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt.external_accountable_id']);

        $this->postApi($this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]))->assertOk();
    }

    public function test_api_rejects_unknown_external_fund_source(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
            'receipt_details' => [
                [
                    'external_fund_source_id' => 999999,
                ],
            ],
        ]);

        $response = $this->postApi($payload);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt_details.0.external_fund_source_id']);

        $this->assertDatabaseMissing('receipts', [
            'receipt_number' => $payload['receipt']['receipt_number'],
        ]);
        $this->assertFalse($mutation->fresh()->is_matched);
    }

    public function test_api_matches_fund_source_id_input_as_external_fund_source_id(): void
    {
        $mutation = $this->makeMutation(100000);
        $payload = $this->payload([
            'account_transaction_ids' => [$mutation->id],
        ]);
        $payload['receipt_details'] = [
            [
                'donor_snapshot_name' => 'Donatur Uji',
                'amount' => 100000,
                'fund_source_id' => 6001,
            ],
        ];

        $response = $this->postApi($payload);

        $response
            ->assertOk()
            ->assertJsonPath('data.receipt_details.0.fund_source_id', $this->fundSource->id)
            ->assertJsonPath('data.receipt_details.0.external_fund_source_id', 6001);
    }

    private function makeAccount(string $label, string $suffix): Account
    {
        return Account::create([
            'parent_id' => -1,
            'order' => 1,
            'account_code' => 'TMP-' . $label . '-' . $suffix,
            'account_name' => 'Akun ' . $label . ' Uji ' . $suffix,
            'normal_balance' => 'debit',
            'is_postable' => true,
            'is_active' => true,
        ]);
    }

    private function makeMutation(float $debit, bool $isMatched = false): AccountTransaction
    {
        return AccountTransaction::create([
            'accountable_type' => BankAccount::class,
            'accountable_id' => $this->bankAccount->id,
            'transaction_types' => $this->transactionType->id,
            'debit' => $debit,
            'credit' => 0,
            'transaction_date' => now()->toDateString(),
            'description' => 'Mutasi Uji ' . Str::upper(Str::random(6)),
            'reference' => 'REF-' . Str::upper(Str::random(10)),
            'is_matched' => $isMatched,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $suffix = Str::upper(Str::random(8));

        return array_replace_recursive([
            'performed_by' => $this->admin->id,
            'account_transaction_ids' => [],
            'receipt' => [
                'transaction_date' => now()->toDateString(),
                'branch_id' => $this->branch->id,
                'receipt_number' => 'KW-T-' . $suffix,
                'settlement_number' => 'ST-T-' . $suffix,
                'payment_method' => 'transfer',
                'provider' => 'digimone',
                'gross_amount' => 100000,
                'external_receipt_id' => 9001,
                'external_branch_id' => 101,
                'external_accountable_id' => 5001,
            ],
            'receipt_details' => [
                [
                    'donor_snapshot_name' => 'Donatur Uji',
                    'amount' => 100000,
                    'external_receipt_detail_id' => 7001,
                    'external_donor_id' => 8001,
                    'external_fund_source_id' => 6001,
                ],
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postApi(array $payload)
    {
        return $this
            ->withHeader('X-API-KEY', (string) env('INTERNAL_API_KEY'))
            ->postJson('/api/account-transactions/reconciliation-match', $payload);
    }
}
