<?php

namespace Tests\Feature;

use App\Filament\Resources\ApprovalTransactions\ApprovalTransactionsResource;
use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use App\Services\Workflows\ReceiptWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Concerns\CreatesWorkflowData;
use Tests\TestCase;

class ApprovalTransactionsPageTest extends TestCase
{
    use CreatesWorkflowData;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->setUpWorkflowData();
    }

    public function test_list_page_renders_for_authorized_user(): void
    {
        $this->actingAs($this->admin)
            ->get(ApprovalTransactionsResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Daftar Persetujuan Transaksi');
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->admin)
            ->get(ApprovalTransactionsResource::getUrl('create'))
            ->assertOk();
    }

    public function test_view_page_renders_and_links_to_workflow(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = app(ReceiptWorkflowService::class)->submitApproval($receipt, $this->admin->id);

        $this->actingAs($this->admin)
            ->get(ApprovalTransactionsResource::getUrl('view', ['record' => $approval]))
            ->assertOk()
            ->assertSee($approval->approval_number)
            ->assertSee('Buka Workflow');
    }

    public function test_pending_approval_workflow_shows_approval_action(): void
    {
        $receipt = $this->makeReceipt('transfer', Receipt::STATUS_VERIFIED);
        $approval = app(ReceiptWorkflowService::class)->submitApproval($receipt, $this->admin->id);

        $this->assertInstanceOf(ApprovalTransaction::class, $approval);

        $url = \App\Filament\Pages\TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Persetujuan')
            ->assertSee($approval->approval_number);
    }
}
