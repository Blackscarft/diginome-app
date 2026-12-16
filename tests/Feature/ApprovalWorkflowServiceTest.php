<?php

namespace Tests\Feature;

use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use App\Models\User;
use App\Services\Workflows\ReceiptWorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\CreatesWorkflowData;
use Tests\TestCase;

class ApprovalWorkflowServiceTest extends TestCase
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

    public function test_verified_receipt_can_be_submitted_for_approval(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);

        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->assertSame(Receipt::STATUS_PENDING_APPROVAL, $receipt->fresh()->status);
        $this->assertSame(ApprovalTransaction::STATUS_PENDING, $approval->fresh()->status);
        $this->assertSame((float) $receipt->gross_amount, (float) $approval->fresh()->expected_amount);
        $this->assertDatabaseHas('transaction_workflow_logs', [
            'transactionable_type' => $receipt->getMorphClass(),
            'transactionable_id' => $receipt->id,
            'action' => 'approval_submitted',
            'new_state' => Receipt::STATUS_PENDING_APPROVAL,
        ]);
    }

    public function test_submitting_approval_twice_returns_active_session(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);

        $first = $this->service->submitApproval($receipt, $this->admin->id);
        $second = $this->service->submitApproval($receipt->fresh(), $this->admin->id);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, ApprovalTransaction::query()
            ->where('transactionable_type', $receipt->getMorphClass())
            ->where('transactionable_id', $receipt->id)
            ->count());
    }

    public function test_receipt_must_be_verified_before_approval(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_DRAFT);

        $this->expectException(ValidationException::class);

        $this->service->submitApproval($receipt, $this->admin->id);
    }

    public function test_approve_marks_approval_and_receipt_approved(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->service->approve($receipt->fresh(), $approval, 100000, 'Sesuai', $this->admin->id);

        $approval->refresh();
        $receipt->refresh();

        $this->assertSame(ApprovalTransaction::STATUS_APPROVED, $approval->status);
        $this->assertSame($this->admin->id, (int) $approval->approved_by);
        $this->assertSame(0.0, (float) $approval->difference_amount);
        $this->assertSame(Receipt::STATUS_APPROVED, $receipt->status);
        $this->assertDatabaseHas('approval_transaction_logs', [
            'approval_transaction_id' => $approval->id,
            'action' => 'approved',
            'performed_by' => $this->admin->id,
        ]);
    }

    public function test_reject_requires_reason(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->expectException(ValidationException::class);

        $this->service->reject($receipt->fresh(), $approval, '   ', $this->admin->id);
    }

    public function test_reject_returns_receipt_to_draft(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->service->reject($receipt->fresh(), $approval, 'Dokumen kurang lengkap.', $this->admin->id);

        $this->assertSame(ApprovalTransaction::STATUS_REJECTED, $approval->fresh()->status);
        $this->assertSame(Receipt::STATUS_DRAFT, $receipt->fresh()->status);
        $this->assertDatabaseHas('transaction_workflow_logs', [
            'transactionable_type' => $receipt->getMorphClass(),
            'transactionable_id' => $receipt->id,
            'action' => 'approval_rejected',
            'new_state' => Receipt::STATUS_DRAFT,
        ]);
    }

    public function test_cancel_returns_receipt_to_verified(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->service->cancelApproval($receipt->fresh(), $approval, 'Dibatalkan oleh admin.', $this->admin->id);

        $this->assertSame(ApprovalTransaction::STATUS_CANCELLED, $approval->fresh()->status);
        $this->assertSame(Receipt::STATUS_VERIFIED, $receipt->fresh()->status);
    }

    public function test_approval_cannot_be_processed_twice(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->service->approve($receipt->fresh(), $approval, 100000, null, $this->admin->id);

        $this->expectException(ValidationException::class);

        $this->service->approve($receipt->fresh(), $approval->fresh(), 100000, null, $this->admin->id);
    }

    public function test_approval_requires_permission(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $stranger = User::factory()->create();

        $this->expectException(AuthorizationException::class);

        $this->service->submitApproval($receipt, $stranger->id);
    }

    public function test_timeline_reflects_approval_state(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);

        $stages = collect($this->service->timeline($receipt))->keyBy('key');
        $this->assertSame('pending', $stages['approval']['state']);

        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $stages = collect($this->service->timeline($receipt->fresh()))->keyBy('key');
        $this->assertSame('in_progress', $stages['approval']['state']);

        $this->service->approve($receipt->fresh(), $approval, 100000, null, $this->admin->id);

        $stages = collect($this->service->timeline($receipt->fresh()))->keyBy('key');
        $this->assertSame('done', $stages['approval']['state']);
    }

    public function test_history_contains_approval_event_with_actor(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = $this->service->submitApproval($receipt, $this->admin->id);

        $this->service->approve($receipt->fresh(), $approval, 100000, null, $this->admin->id);

        $history = $this->service->history($receipt->fresh());

        $approved = collect($history)->firstWhere('title', 'Persetujuan: Disetujui');

        $this->assertNotNull($approved);
        $this->assertSame($this->admin->name, $approved['actor']);
        $this->assertSame('approval', $approved['source']);
    }
}
