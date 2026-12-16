<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\TransactionType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountTransactionFilterTest extends TestCase
{
    use DatabaseTransactions;

    private BankAccount $bankA;

    private BankAccount $bankB;

    private TransactionType $transactionType;

    private TransactionType $otherTransactionType;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = Str::upper(Str::random(6));

        $this->bankA = $this->makeBankAccount('A', $suffix);
        $this->bankB = $this->makeBankAccount('B', $suffix);

        $this->transactionType = TransactionType::create([
            'type_code' => 'TT-' . $suffix,
            'type_name' => 'Tipe Uji ' . $suffix,
            'category' => 'income',
            'is_active' => true,
        ]);

        $this->otherTransactionType = TransactionType::create([
            'type_code' => 'TO-' . $suffix,
            'type_name' => 'Tipe Lain ' . $suffix,
            'category' => 'expense',
            'is_active' => true,
        ]);
    }

    public function test_index_filters_by_bank_account_number(): void
    {
        $mutationA = $this->makeMutation($this->bankA, 100000, 'Mutasi Bank A');
        $this->makeMutation($this->bankB, 200000, 'Mutasi Bank B');

        $response = $this->getApi([
            'account_number' => $this->bankA->account_number,
            'is_matched' => 'false',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 1)
            ->assertJsonPath('data.0.id', $mutationA->id)
            ->assertJsonPath('data.0.account_number', $this->bankA->account_number)
            ->assertJsonPath('data.0.bank_code', $this->bankA->bank_code)
            ->assertJsonPath('data.0.bank_name', $this->bankA->bank_name)
            ->assertJsonPath('filters.account_number', $this->bankA->account_number);
    }

    public function test_index_returns_empty_when_account_number_not_found(): void
    {
        $this->makeMutation($this->bankA, 100000, 'Mutasi Bank A');

        $response = $this->getApi(['account_number' => 'TIDAK-ADA-999']);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 0)
            ->assertJsonPath('message', 'Data mutasi bank tidak ditemukan.');
    }

    public function test_index_still_filters_by_bank_code(): void
    {
        $mutationA = $this->makeMutation($this->bankA, 100000, 'Mutasi Bank A');
        $this->makeMutation($this->bankB, 200000, 'Mutasi Bank B');

        $response = $this->getApi(['bank_code' => $this->bankA->bank_code]);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 1)
            ->assertJsonPath('data.0.id', $mutationA->id);
    }

    public function test_index_filters_by_transaction_type_code(): void
    {
        $mutationA = $this->makeMutation($this->bankA, 100000, 'Mutasi Tipe A', $this->transactionType);
        $this->makeMutation($this->bankB, 200000, 'Mutasi Tipe Lain', $this->otherTransactionType);

        $response = $this->getApi(['transaction_type' => $this->transactionType->type_code]);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 1)
            ->assertJsonPath('data.0.id', $mutationA->id)
            ->assertJsonPath('data.0.transaction_type_code', $this->transactionType->type_code)
            ->assertJsonPath('data.0.transaction_type_name', $this->transactionType->type_name)
            ->assertJsonPath('filters.transaction_type', $this->transactionType->type_code);
    }

    public function test_index_filters_by_transaction_type_id(): void
    {
        $mutationA = $this->makeMutation($this->bankA, 100000, 'Mutasi Tipe A', $this->transactionType);
        $this->makeMutation($this->bankB, 200000, 'Mutasi Tipe Lain', $this->otherTransactionType);

        $response = $this->getApi(['transaction_type' => (string) $this->transactionType->id]);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 1)
            ->assertJsonPath('data.0.id', $mutationA->id);
    }

    public function test_index_returns_empty_for_unknown_transaction_type(): void
    {
        $this->makeMutation($this->bankA, 100000, 'Mutasi Tipe A', $this->transactionType);

        $response = $this->getApi(['transaction_type' => 'TIPE-TIDAK-ADA']);

        $response
            ->assertOk()
            ->assertJsonPath('total_records', 0)
            ->assertJsonPath('message', 'Data mutasi bank tidak ditemukan.');
    }

    private function makeBankAccount(string $label, string $suffix): BankAccount
    {
        $account = Account::create([
            'parent_id' => -1,
            'order' => 1,
            'account_code' => 'TMP-' . $label . '-' . $suffix,
            'account_name' => 'Akun Bank ' . $label . ' ' . $suffix,
            'normal_balance' => 'debit',
            'is_postable' => true,
            'is_active' => true,
        ]);

        return BankAccount::create([
            'account_id' => $account->id,
            'bank_code' => 'BNK-' . $label . '-' . $suffix,
            'bank_name' => 'Bank ' . $label . ' ' . $suffix,
            'account_number' => '00' . $label . random_int(100000000, 999999999),
            'account_holder' => 'Yayasan Uji',
            'initial_balance' => 0,
            'is_active' => true,
        ]);
    }

    private function makeMutation(
        BankAccount $bank,
        float $debit,
        string $description,
        ?TransactionType $transactionType = null,
    ): AccountTransaction {
        return AccountTransaction::create([
            'accountable_type' => BankAccount::class,
            'accountable_id' => $bank->id,
            'transaction_types' => ($transactionType ?? $this->transactionType)->id,
            'debit' => $debit,
            'credit' => 0,
            'transaction_date' => now()->toDateString(),
            'description' => $description,
            'reference' => 'REF-' . Str::upper(Str::random(8)),
            'is_matched' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function getApi(array $query = [])
    {
        return $this
            ->withHeader('X-API-KEY', (string) env('INTERNAL_API_KEY'))
            ->getJson('/api/account-transactions?' . http_build_query($query));
    }
}
