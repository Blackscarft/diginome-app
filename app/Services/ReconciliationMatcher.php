<?php

namespace App\Services;

use App\Models\AccountTransaction;
use App\Models\Receipt;
use App\Models\Reconciliation;
use App\Models\ReconciliationMatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ReconciliationMatcher
{
    public const MUTATIONS = 'selected_mutations';

    /**
     * Satu daftar transaksi gabungan (receipt & account transaction) dari
     * checklist kanan. Nilai disimpan dengan prefiks, contoh: "receipt-12",
     * "expense-34", agar ID dari dua tabel tidak bentrok.
     */
    public const TRANSACTIONS = 'selected_transactions';

    /**
     * Cache ringkasan per kombinasi pilihan agar tidak query berulang kali saat form dirender.
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $summaryCache = [];

    /**
     * Ambil model dari ID yang dipilih pada checklist.
     *
     * @return array{mutations: Collection<int, AccountTransaction>, transactions: Collection<int, Receipt|AccountTransaction>}
     */
    public function resolveSelections(array $data): array
    {
        $mutationIds = $this->ids($data[self::MUTATIONS] ?? []);
        $transactionIds = $this->transactionIds($data[self::TRANSACTIONS] ?? []);

        $receiptIds = $transactionIds['receipts'];
        $expenseIds = $transactionIds['expenses'];

        $mutations = AccountTransaction::query()
            ->whereIn('id', $mutationIds)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $transactions = Receipt::query()
            ->whereIn('id', $receiptIds)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get()
            ->concat(
                AccountTransaction::query()
                    ->whereIn('id', $expenseIds)
                    ->orderBy('transaction_date')
                    ->orderBy('id')
                    ->get()
            );

        return [
            'mutations' => $mutations->values(),
            'transactions' => $transactions->values(),
        ];
    }

    /**
     * Pastikan kedua sisi dipilih dan totalnya seimbang.
     */
    public function validateSelections(array $data): void
    {
        $selections = $this->resolveSelections($data);

        $mutations = $selections['mutations'];
        $transactions = $selections['transactions'];

        if ($mutations->isEmpty() && $transactions->isEmpty()) {
            return;
        }

        if ($mutations->isEmpty() || $transactions->isEmpty()) {
            throw ValidationException::withMessages([
                'data.' . self::MUTATIONS => 'Pilih minimal satu mutasi bank dan satu transaksi.',
            ]);
        }

        $mutationCents = $this->sumMutationCents($mutations);
        $transactionCents = $this->sumTransactionCents($transactions);

        if ($mutationCents !== $transactionCents) {
            throw ValidationException::withMessages([
                'data.' . self::MUTATIONS => sprintf(
                    'Total mutasi (Rp %s) harus sama dengan total transaksi (Rp %s). Selisih: Rp %s.',
                    number_format($mutationCents / 100, 0, ',', '.'),
                    number_format($transactionCents / 100, 0, ',', '.'),
                    number_format(abs($mutationCents - $transactionCents) / 100, 0, ',', '.'),
                ),
            ]);
        }
    }

    /**
     * Buat pasangan mutasi-transaksi. Nominal tiap baris memakai nilai terkecil
     * dari sisa nominal kedua sisi, sehingga:
     * - satu transaksi dengan banyak mutasi -> nominal mengikuti mutasi;
     * - satu mutasi dengan banyak transaksi -> nominal mengikuti transaksi.
     *
     * @return array<int, array{mutation: AccountTransaction, transaction: Receipt|AccountTransaction, amount: float, method: string}>
     */
    public function buildPairs(array $data): array
    {
        $selections = $this->resolveSelections($data);

        $mutations = $selections['mutations']->values();
        $transactions = $selections['transactions']->values();

        $mutationCents = $mutations
            ->map(fn (AccountTransaction $mutation): int => $this->mutationCents($mutation))
            ->all();

        $transactionCents = $transactions
            ->map(fn (Model $transaction): int => $this->transactionCents($transaction))
            ->all();

        $pairs = [];

        $mutationIndex = 0;
        $transactionIndex = 0;

        $mutationCount = count($mutationCents);
        $transactionCount = count($transactionCents);

        while ($mutationIndex < $mutationCount && $transactionIndex < $transactionCount) {
            $remainingMutation = $mutationCents[$mutationIndex];
            $remainingTransaction = $transactionCents[$transactionIndex];

            $amount = min($remainingMutation, $remainingTransaction);

            if ($amount <= 0) {
                if ($remainingMutation <= 0) {
                    $mutationIndex++;
                }

                if ($remainingTransaction <= 0) {
                    $transactionIndex++;
                }

                continue;
            }

            $pairs[] = [
                'mutation' => $mutations[$mutationIndex],
                'transaction' => $transactions[$transactionIndex],
                'amount' => $amount / 100,
                'method' => ($amount === $remainingMutation && $amount === $remainingTransaction)
                    ? 'exact'
                    : 'partial',
            ];

            $mutationCents[$mutationIndex] -= $amount;
            $transactionCents[$transactionIndex] -= $amount;

            if ($mutationCents[$mutationIndex] <= 0) {
                $mutationIndex++;
            }

            if ($transactionCents[$transactionIndex] <= 0) {
                $transactionIndex++;
            }
        }

        return $pairs;
    }

    /**
     * Ganti seluruh rincian pencocokan dengan hasil checklist terbaru.
     */
    public function sync(Reconciliation $reconciliation, array $data): void
    {
        $this->validateSelections($data);

        $pairs = $this->buildPairs($data);

        $reconciliation->matches()
            ->where('status', '!=', 'cancelled')
            ->get()
            ->each(fn (ReconciliationMatch $match) => $match->delete());

        foreach ($pairs as $pair) {
            /** @var Receipt|AccountTransaction $transaction */
            $transaction = $pair['transaction'];

            $reconciliation->matches()->create([
                'account_transaction_id' => $pair['mutation']->getKey(),
                'transactionable_type' => $transaction->getMorphClass(),
                'transactionable_id' => $transaction->getKey(),
                'matched_amount' => $pair['amount'],
                'matching_type' => 'manual',
                'matching_method' => $pair['method'],
                'status' => 'pending',
            ]);
        }

        $reconciliation->recalculateTotals();
    }

    /**
     * Tandai mutasi bank dan transaksi terpilih sebagai sudah dicocokkan.
     * Dipanggil ketika rekonsiliasi berstatus "completed".
     *
     * - Mutasi bank (account_transactions) -> is_matched = true
     * - Penerimaan (receipts) -> status = matched
     * - Pengeluaran/transfer (account_transactions) -> is_matched = true
     */
    public function markSelectionsAsMatched(Reconciliation $reconciliation): void
    {
        $matches = $reconciliation->matches()
            ->where('status', '!=', 'cancelled')
            ->get();

        $mutationIds = $matches
            ->pluck('account_transaction_id')
            ->unique()
            ->filter()
            ->values();

        if ($mutationIds->isNotEmpty()) {
            AccountTransaction::query()
                ->whereIn('id', $mutationIds)
                ->update(['is_matched' => true]);
        }

        $receiptIds = $matches
            ->where('transactionable_type', (new Receipt)->getMorphClass())
            ->pluck('transactionable_id')
            ->unique()
            ->filter()
            ->values();

        if ($receiptIds->isNotEmpty()) {
            Receipt::query()
                ->whereIn('id', $receiptIds)
                ->update(['status' => 'matched']);
        }

        $expenseIds = $matches
            ->where('transactionable_type', (new AccountTransaction)->getMorphClass())
            ->pluck('transactionable_id')
            ->unique()
            ->filter()
            ->values();

        if ($expenseIds->isNotEmpty()) {
            AccountTransaction::query()
                ->whereIn('id', $expenseIds)
                ->update(['is_matched' => true]);
        }
    }

    /**
     * Isi ulang state checklist dari rincian yang sudah tersimpan.
     *
     * @return array<string, array<int, string>>
     */
    public function hydrate(Reconciliation $reconciliation): array
    {
        $matches = $reconciliation->matches()
            ->where('status', '!=', 'cancelled')
            ->get();

        return [
            self::MUTATIONS => $this->stringIds($matches->pluck('account_transaction_id')),
            self::TRANSACTIONS => array_merge(
                $this->prefixedIds(
                    $matches
                        ->where('transactionable_type', (new Receipt)->getMorphClass())
                        ->pluck('transactionable_id'),
                    'receipt',
                ),
                $this->prefixedIds(
                    $matches
                        ->where('transactionable_type', (new AccountTransaction)->getMorphClass())
                        ->pluck('transactionable_id'),
                    'expense',
                ),
            ),
        ];
    }

    /**
     * @return array{mutation_cents: int, transaction_cents: int, mutation_total: float, transaction_total: float, has_selection: bool, balanced: bool}
     */
    public function summary(array $data): array
    {
        $cacheKey = md5(serialize([
            $data[self::MUTATIONS] ?? [],
            $data[self::TRANSACTIONS] ?? [],
        ]));

        if (isset(static::$summaryCache[$cacheKey])) {
            return static::$summaryCache[$cacheKey];
        }

        $selections = $this->resolveSelections($data);

        $mutationCents = $this->sumMutationCents($selections['mutations']);
        $transactionCents = $this->sumTransactionCents($selections['transactions']);

        return static::$summaryCache[$cacheKey] = [
            'mutation_cents' => $mutationCents,
            'transaction_cents' => $transactionCents,
            'mutation_total' => $mutationCents / 100,
            'transaction_total' => $transactionCents / 100,
            'has_selection' => $selections['mutations']->isNotEmpty()
                || $selections['transactions']->isNotEmpty(),
            'balanced' => $mutationCents === $transactionCents,
        ];
    }

    /**
     * @param  Collection<int, AccountTransaction>  $mutations
     */
    protected function sumMutationCents(Collection $mutations): int
    {
        return (int) $mutations->sum(
            fn (AccountTransaction $mutation): int => $this->mutationCents($mutation)
        );
    }

    /**
     * @param  Collection<int, Receipt|AccountTransaction>  $transactions
     */
    protected function sumTransactionCents(Collection $transactions): int
    {
        return (int) $transactions->sum(
            fn (Model $transaction): int => $this->transactionCents($transaction)
        );
    }

    protected function mutationCents(AccountTransaction $mutation): int
    {
        return $this->toCents(
            (float) $mutation->debit > 0
                ? $mutation->debit
                : $mutation->credit
        );
    }

    protected function transactionCents(Model $transaction): int
    {
        if ($transaction instanceof Receipt) {
            return $this->toCents($transaction->gross_amount);
        }

        if ($transaction instanceof AccountTransaction) {
            return $this->mutationCents($transaction);
        }

        return 0;
    }

    protected function toCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * @return array<int, int>
     */
    protected function ids(mixed $ids): array
    {
        return collect((array) $ids)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pisahkan nilai checklist transaksi berprefiks ("receipt-1", "expense-2")
     * menjadi daftar ID receipt dan account transaction.
     *
     * @return array{receipts: array<int, int>, expenses: array<int, int>}
     */
    protected function transactionIds(mixed $values): array
    {
        $receipts = [];
        $expenses = [];

        foreach ((array) $values as $value) {
            if (! is_string($value) || ! str_contains($value, '-')) {
                continue;
            }

            [$type, $id] = explode('-', $value, 2);

            $id = (int) $id;

            if ($id <= 0) {
                continue;
            }

            if ($type === 'receipt') {
                $receipts[] = $id;
            } elseif ($type === 'expense') {
                $expenses[] = $id;
            }
        }

        return [
            'receipts' => array_values(array_unique($receipts)),
            'expenses' => array_values(array_unique($expenses)),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function prefixedIds(Collection $ids, string $prefix): array
    {
        return $ids
            ->unique()
            ->values()
            ->map(fn ($id): string => $prefix . '-' . $id)
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function stringIds(Collection $ids): array
    {
        return $ids
            ->unique()
            ->values()
            ->map(fn ($id): string => (string) $id)
            ->all();
    }
}
