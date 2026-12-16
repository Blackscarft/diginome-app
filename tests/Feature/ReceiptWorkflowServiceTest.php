<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\User;
use App\Models\VerificationTransaction;
use App\Services\Workflows\ReceiptWorkflowService;
use App\Workflows\TransactionTypeResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\Feature\Concerns\CreatesWorkflowData;
use Tests\TestCase;

class ReceiptWorkflowServiceTest extends TestCase
{
    use CreatesWorkflowData;
    use DatabaseTransactions;

    private ReceiptWorkflowService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpWorkflowData();

        $this->service = app(ReceiptWorkflowService::class);
    }

    public function test_resolver_rejects_unregistered_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TransactionTypeResolver::class)->find('unknown', 1);
    }

    public function test_transfer_receipt_is_submitted_to_reconciliation(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $result = $this->service->submit($receipt, $this->admin->id);

        $this->assertSame(Receipt::STATUS_PENDING_RECONCILIATION, $result->fresh()->status);
        $this->assertDatabaseHas('transaction_workflow_logs', [
            'transactionable_type' => $receipt->getMorphClass(),
            'transactionable_id' => $receipt->id,
            'action' => 'submitted',
            'new_state' => Receipt::STATUS_PENDING_RECONCILIATION,
        ]);
    }

    public function test_cash_receipt_skips_reconciliation(): void
    {
        $receipt = $this->makeReceipt('cash');

        $result = $this->service->submit($receipt, $this->admin->id);

        $this->assertSame(Receipt::STATUS_PENDING_VERIFICATION, $result->fresh()->status);
    }

    public function test_incomplete_receipt_cannot_be_submitted(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_DRAFT, withDetail: false);

        $this->expectException(ValidationException::class);

        $this->service->submit($receipt, $this->admin->id);
    }

    public function test_submit_requires_permission(): void
    {
        $receipt = $this->makeReceipt('transfer');
        $stranger = User::factory()->create();

        $this->expectException(AuthorizationException::class);

        $this->service->submit($receipt, $stranger->id);
    }

    public function test_start_verification_moves_matched_receipt_to_pending_verification(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_MATCHED);

        $verification = $this->service->startVerification($receipt, $this->admin->id);

        $this->assertSame(Receipt::STATUS_PENDING_VERIFICATION, $receipt->fresh()->status);
        $this->assertSame(VerificationTransaction::STATUS_PENDING, $verification->status);
        $this->assertSame($receipt->id, (int) $verification->transactionable_id);
    }

    public function test_accept_verification_marks_receipt_verified(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_PENDING_VERIFICATION);

        $verification = $this->service->startVerification($receipt, $this->admin->id);

        $this->service->acceptVerification($receipt, $verification, 100000, 'Sesuai', $this->admin->id);

        $this->assertSame(Receipt::STATUS_VERIFIED, $receipt->fresh()->status);
        $this->assertSame(VerificationTransaction::STATUS_ACCEPTED, $verification->fresh()->status);
    }

    public function test_revise_verification_keeps_receipt_in_verification(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_PENDING_VERIFICATION);

        $verification = $this->service->startVerification($receipt, $this->admin->id);

        $this->service->reviseVerification($receipt, $verification, 'Nominal perlu dicek ulang.', $this->admin->id);

        $this->assertSame(VerificationTransaction::STATUS_REVISION, $verification->fresh()->status);
        $this->assertSame(Receipt::STATUS_PENDING_VERIFICATION, $receipt->fresh()->status);
    }

    public function test_verification_cannot_be_processed_twice(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_PENDING_VERIFICATION);

        $verification = $this->service->startVerification($receipt, $this->admin->id);

        $this->service->acceptVerification($receipt, $verification, 100000, null, $this->admin->id);

        $this->expectException(ValidationException::class);

        $this->service->acceptVerification($receipt->fresh(), $verification->fresh(), 100000, null, $this->admin->id);
    }

    public function test_timeline_reflects_actual_status(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $timeline = $this->service->timeline($receipt);

        $stages = collect($timeline)->keyBy('key');

        $this->assertSame('done', $stages['input']['state']);
        $this->assertSame('pending', $stages['reconciliation']['state']);
        $this->assertSame('pending', $stages['verification']['state']);
        $this->assertSame('pending', $stages['approval']['state']);
        $this->assertSame('unavailable', $stages['posting']['state']);

        $this->service->submit($receipt, $this->admin->id);

        $stages = collect($this->service->timeline($receipt->fresh()))->keyBy('key');

        $this->assertSame('in_progress', $stages['reconciliation']['state']);
    }

    public function test_cash_timeline_skips_reconciliation(): void
    {
        $receipt = $this->makeReceipt('cash');

        $stages = collect($this->service->timeline($receipt))->keyBy('key');

        $this->assertSame('skipped', $stages['reconciliation']['state']);
    }

    public function test_history_contains_submit_event_with_actor(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $this->service->submit($receipt, $this->admin->id);

        $history = $this->service->history($receipt->fresh());

        $submit = collect($history)->firstWhere('title', 'Transaksi diajukan');

        $this->assertNotNull($submit);
        $this->assertSame($this->admin->name, $submit['actor']);
    }

    public function test_posting_accounts_map_cash_bank_and_fund_source(): void
    {
        $receipt = $this->makeReceipt('transfer');
        [$bankCoa, $fundCoa] = $this->attachPostingAccounts($receipt);

        $posting = $this->service->postingAccounts($receipt->fresh());

        $this->assertTrue($posting['is_complete']);
        $this->assertSame($bankCoa->account_code, $posting['cash_bank']['code']);
        $this->assertSame('Debit', $posting['cash_bank']['role']);
        $this->assertSame(100000.0, $posting['cash_bank']['amount']);

        $this->assertCount(1, $posting['fund_sources']);
        $this->assertSame($fundCoa->account_code, $posting['fund_sources'][0]['code']);
        $this->assertSame('Kredit', $posting['fund_sources'][0]['role']);
        $this->assertSame(100000.0, $posting['fund_sources'][0]['amount']);
    }

    public function test_posting_accounts_flags_missing_mapping(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $posting = $this->service->postingAccounts($receipt);

        $this->assertFalse($posting['is_complete']);
        $this->assertNull($posting['cash_bank']['code']);
        $this->assertCount(2, $posting['missing']);
    }
}
