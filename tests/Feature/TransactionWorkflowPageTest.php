<?php

namespace Tests\Feature;

use App\Filament\Pages\TransactionWorkflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Concerns\CreatesWorkflowData;
use Tests\TestCase;

class TransactionWorkflowPageTest extends TestCase
{
    use CreatesWorkflowData;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->setUpWorkflowData();
    }

    public function test_page_renders_for_authorized_user(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $url = TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee($receipt->receipt_number)
            ->assertSee('Timeline Workflow')
            ->assertSee('Riwayat Aktivitas')
            ->assertSee('Ajukan');
    }

    public function test_page_returns_404_for_unknown_type(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $url = TransactionWorkflow::getUrl([
            'type' => 'bogus',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)->get($url)->assertNotFound();
    }

    public function test_page_returns_404_for_missing_record(): void
    {
        $url = TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => 999999,
        ]);

        $this->actingAs($this->admin)->get($url)->assertNotFound();
    }

    public function test_verified_receipt_shows_submit_approval_action(): void
    {
        $receipt = $this->makeReceipt('transfer', \App\Models\Receipt::STATUS_VERIFIED);

        $url = TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Ajukan Persetujuan');
    }

    public function test_page_shows_posting_accounts_section_with_mapped_accounts(): void
    {
        $receipt = $this->makeReceipt('transfer');
        [$bankCoa, $fundCoa] = $this->attachPostingAccounts($receipt);

        $url = TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Akun untuk Posting Jurnal')
            ->assertSee($bankCoa->account_code)
            ->assertSee($fundCoa->account_code)
            ->assertSee('Debit')
            ->assertSee('Kredit')
            ->assertDontSee('Belum dipetakan');
    }

    public function test_page_flags_unmapped_posting_accounts(): void
    {
        $receipt = $this->makeReceipt('transfer');

        $url = TransactionWorkflow::getUrl([
            'type' => 'receipt',
            'record' => $receipt->id,
        ]);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Akun untuk Posting Jurnal')
            ->assertSee('Pemetaan akun belum lengkap')
            ->assertSee('Belum dipetakan');
    }
}
