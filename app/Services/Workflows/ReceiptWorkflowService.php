<?php

namespace App\Services\Workflows;

use App\Models\AccountTransaction;
use App\Models\ApprovalTransaction;
use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use App\Models\Reconciliation;
use App\Models\Receipt;
use App\Models\User;
use App\Models\VerificationTransaction;
use App\Services\ReconciliationMatcher;
use App\Services\Shared\ReconciliationService;
use App\Services\Shared\TransactionApprovalService;
use App\Services\Shared\TransactionVerificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orkestrasi alur kerja penerimaan (Receipt).
 *
 * Mengatur urutan proses bisnis: pengajuan, rekonsiliasi, verifikasi, dan
 * persetujuan. Posting jurnal belum diimplementasikan karena struktur
 * akuntansi (tabel jurnal & mapping akun) belum tersedia.
 */
class ReceiptWorkflowService
{
    public function __construct(
        private readonly TransactionVerificationService $verification,
        private readonly ReconciliationService $reconciliation,
        private readonly TransactionApprovalService $approval,
        private readonly ReconciliationMatcher $matcher,
    ) {
    }

    /**
     * Whitelist tipe akun polimorfik yang dapat dipakai pada Receipt.
     *
     * @return array<string, class-string<BankAccount|CashAccount|FintechAccount>>
     */
    public static function accountableTypeMap(): array
    {
        return [
            'bank' => BankAccount::class,
            'bank_account' => BankAccount::class,
            'cash' => CashAccount::class,
            'cash_account' => CashAccount::class,
            'fintech' => FintechAccount::class,
            'fintech_account' => FintechAccount::class,
        ];
    }

    /**
     * Ubah alias/FQCN tipe akun menjadi class model yang terdaftar di whitelist.
     *
     * @return class-string<BankAccount|CashAccount|FintechAccount>|null
     */
    public static function resolveAccountableType(?string $type): ?string
    {
        if (blank($type)) {
            return null;
        }

        $map = self::accountableTypeMap();
        $alias = strtolower(trim($type));

        if (isset($map[$alias])) {
            return $map[$alias];
        }

        return in_array($type, array_values($map), true) ? $type : null;
    }

    /* ---------------------------------------------------------------------
     | Integrasi API: buat Receipt, cocokkan mutasi, jalankan workflow
     | --------------------------------------------------------------------- */

    /**
     * Terima payload Receipt + rincian dari integrasi, cocokkan dengan mutasi
     * bank, lalu jalankan workflow sampai tahap persetujuan.
     *
     * Secara default berhenti pada status `pending_approval` agar keputusan
     * setuju/tolak tetap dilakukan oleh pemberi persetujuan. Kirim opsi
     * `auto_approve = true` (dengan permission Approve:Receipt) bila transaksi
     * ingin langsung ditandai `approved`.
     *
     * @param  array<string, mixed>  $receiptData
     * @param  array<int, array<string, mixed>>  $detailsData
     * @param  array<int, int>  $mutationIds
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function reconcileAndAdvance(
        array $receiptData,
        array $detailsData,
        array $mutationIds,
        int $performedBy,
        array $options = [],
    ): array {
        $actor = User::query()->find($performedBy);

        if (! $actor) {
            throw new AuthorizationException('Pengguna yang melakukan aksi tidak ditemukan.');
        }

        if (! $actor->is_active) {
            throw new AuthorizationException('Pengguna yang melakukan aksi tidak aktif.');
        }

        $accountableClass = self::resolveAccountableType((string) ($receiptData['accountable_type'] ?? ''));

        if ($accountableClass === null) {
            throw ValidationException::withMessages([
                'receipt.accountable_type' => 'Jenis akun penerimaan tidak dikenali.',
            ]);
        }

        $accountableId = (int) ($receiptData['accountable_id'] ?? 0);

        if ($accountableId <= 0 || ! $accountableClass::query()->whereKey($accountableId)->exists()) {
            throw ValidationException::withMessages([
                'receipt.accountable_id' => 'Akun penerimaan tidak ditemukan.',
            ]);
        }

        $grossAmount = round((float) ($receiptData['gross_amount'] ?? 0), 2);
        $detailTotal = round(
            collect($detailsData)->sum(fn (array $detail): float => (float) ($detail['amount'] ?? 0)),
            2,
        );

        if ($grossAmount <= 0) {
            throw ValidationException::withMessages([
                'receipt.gross_amount' => 'Nominal bruto harus lebih besar dari nol.',
            ]);
        }

        if (abs($grossAmount - $detailTotal) >= 0.01) {
            throw ValidationException::withMessages([
                'receipt_details' => sprintf(
                    'Total rincian penerimaan (Rp %s) harus sama dengan nominal bruto (Rp %s).',
                    number_format($detailTotal, 2, ',', '.'),
                    number_format($grossAmount, 2, ',', '.'),
                ),
            ]);
        }

        $mutationIds = collect($mutationIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $isCashLike = in_array($receiptData['payment_method'] ?? null, ['cash', 'goods'], true);

        if ($isCashLike && $mutationIds !== []) {
            throw ValidationException::withMessages([
                'account_transaction_ids' => 'Transaksi tunai/barang tidak memerlukan pencocokan mutasi bank.',
            ]);
        }

        if (! $isCashLike && $mutationIds === []) {
            throw ValidationException::withMessages([
                'account_transaction_ids' => 'Mutasi bank wajib dipilih untuk transaksi transfer/fintech.',
            ]);
        }

        $autoApprove = (bool) ($options['auto_approve'] ?? false);
        $probe = new Receipt(['status' => Receipt::STATUS_DRAFT]);

        if (! $actor->can('submit', $probe)) {
            throw new AuthorizationException('Anda tidak berwenang mengajukan transaksi.');
        }

        if (! $actor->can('verify', $probe)) {
            throw new AuthorizationException('Anda tidak berwenang memverifikasi transaksi.');
        }

        if ($autoApprove && ! $actor->can('approve', $probe)) {
            throw new AuthorizationException('Anda tidak berwenang menyetujui transaksi.');
        }

        // Hook model (log workflow, matched_by) membutuhkan auth user aktif.
        auth()->setUser($actor);

        return DB::transaction(function () use (
            $receiptData,
            $detailsData,
            $mutationIds,
            $performedBy,
            $options,
            $accountableClass,
            $accountableId,
            $grossAmount,
            $isCashLike,
            $autoApprove,
        ): array {
            $lockedMutations = collect();

            if (! $isCashLike) {
                $lockedMutations = AccountTransaction::query()
                    ->whereIn('id', $mutationIds)
                    ->lockForUpdate()
                    ->get();

                if ($lockedMutations->count() !== count($mutationIds)) {
                    throw ValidationException::withMessages([
                        'account_transaction_ids' => 'Sebagian mutasi bank tidak ditemukan.',
                    ]);
                }

                $alreadyMatched = $lockedMutations->firstWhere('is_matched', true);

                if ($alreadyMatched) {
                    throw ValidationException::withMessages([
                        'account_transaction_ids' => 'Mutasi bank #' . $alreadyMatched->id . ' sudah dicocokkan sebelumnya.',
                    ]);
                }
            }

            $receipt = Receipt::create([
                'transaction_date' => $receiptData['transaction_date'],
                'branch_id' => (int) $receiptData['branch_id'],
                'receipt_number' => $receiptData['receipt_number'],
                'settlement_number' => $receiptData['settlement_number'],
                'payment_method' => $receiptData['payment_method'],
                'accountable_type' => $accountableClass,
                'accountable_id' => $accountableId,
                'gross_amount' => $grossAmount,
                'status' => Receipt::STATUS_DRAFT,
                'external_receipt_id' => $receiptData['external_receipt_id'] ?? null,
                'external_branch_id' => $receiptData['external_branch_id'] ?? null,
                'external_accountable_id' => $receiptData['external_accountable_id'] ?? null,
            ]);

            foreach ($detailsData as $detail) {
                $receipt->details()->create([
                    'donor_snapshot_name' => $detail['donor_snapshot_name'],
                    'amount' => round((float) $detail['amount'], 2),
                    'fund_source_id' => (int) $detail['fund_source_id'],
                    'external_receipt_detail_id' => $detail['external_receipt_detail_id'] ?? null,
                    'external_donor_id' => $detail['external_donor_id'] ?? null,
                    'external_fund_source_id' => $detail['external_fund_source_id'] ?? null,
                ]);
            }

            $this->submit($receipt, $performedBy);

            $reconciliation = null;
            $matches = collect();

            if (! $isCashLike) {
                $reconciliationOptions = is_array($options['reconciliation'] ?? null)
                    ? $options['reconciliation']
                    : [];

                $dates = collect([$receipt->transaction_date])
                    ->merge($lockedMutations->pluck('transaction_date'))
                    ->filter()
                    ->map(fn ($date): string => Carbon::parse($date)->toDateString())
                    ->sort()
                    ->values();

                $periodStart = $reconciliationOptions['period_start']
                    ?? $dates->first()
                    ?? now()->toDateString();
                $periodEnd = $reconciliationOptions['period_end']
                    ?? $dates->last()
                    ?? $periodStart;

                if (Carbon::parse($periodEnd)->lt(Carbon::parse($periodStart))) {
                    throw ValidationException::withMessages([
                        'reconciliation.period_end' => 'Tanggal akhir periode tidak boleh lebih awal dari tanggal awal periode.',
                    ]);
                }

                $reconciliation = Reconciliation::create([
                    'reconciliation_number' => $reconciliationOptions['reconciliation_number']
                        ?? 'REC-' . now()->format('Ymd-His') . '-' . Str::upper(Str::random(6)),
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'reconciliation_date' => $reconciliationOptions['reconciliation_date'] ?? now()->toDateString(),
                    'total_transactions' => 0,
                    'total_amount' => 0,
                    'status' => 'completed',
                    'notes' => $reconciliationOptions['notes'] ?? 'Pencocokan otomatis melalui API mutasi bank.',
                ]);

                $this->matcher->sync($reconciliation, [
                    ReconciliationMatcher::MUTATIONS => $mutationIds,
                    ReconciliationMatcher::TRANSACTIONS => ['receipt-' . $receipt->getKey()],
                ]);

                $this->matcher->markSelectionsAsMatched($reconciliation);

                $receipt->refresh();
                $reconciliation->refresh();
                $matches = $reconciliation->matches()
                    ->where('status', '!=', 'cancelled')
                    ->with('accountTransaction')
                    ->get();
            }

            $receipt->refresh();
            $verification = $this->startVerification($receipt, $performedBy);

            $this->acceptVerification(
                $receipt,
                $verification,
                $grossAmount,
                $options['verification_note'] ?? 'Verifikasi otomatis melalui API.',
                $performedBy,
            );

            $receipt->refresh();
            $approval = $this->submitApproval($receipt, $performedBy);

            if ($autoApprove) {
                $this->approve(
                    $receipt,
                    $approval,
                    $grossAmount,
                    $options['approval_note'] ?? 'Disetujui otomatis melalui API.',
                    $performedBy,
                );
            }

            $receipt->refresh()->load(['details', 'accountable', 'branch']);
            $verification->refresh();
            $approval->refresh();

            return [
                'receipt' => $receipt,
                'reconciliation' => $reconciliation?->fresh(),
                'reconciliation_matches' => $matches,
                'verification' => $verification,
                'approval' => $approval,
                'timeline' => $this->timeline($receipt),
                'history' => $this->history($receipt),
            ];
        });
    }

    /* ---------------------------------------------------------------------
     | Transisi status
     | --------------------------------------------------------------------- */

    /**
     * Ajukan transaksi draft ke tahap berikutnya.
     *
     * Transfer/fintech -> pending_reconciliation
     * Tunai/barang     -> pending_verification (rekonsiliasi bank dilewati)
     */
    public function submit(Receipt $receipt, int $performedBy): Receipt
    {
        $this->authorize($receipt, 'submit', $performedBy);

        return DB::transaction(function () use ($receipt, $performedBy): Receipt {
            $receipt = $this->lock($receipt);

            if ($receipt->status !== Receipt::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi berstatus draft yang dapat diajukan. Status saat ini: ' . ($receipt->status ?? '-') . '.',
                ]);
            }

            $errors = $this->submissionErrors($receipt);

            if ($errors !== []) {
                throw ValidationException::withMessages(['receipt' => $errors]);
            }

            $oldStatus = $receipt->status;
            $target = $this->submissionTarget($receipt);

            $receipt->status = $target;
            $receipt->saveQuietly();

            $receipt->writeWorkflowLog(
                action: 'submitted',
                oldState: $oldStatus,
                newState: $target,
                notes: $receipt->isCashLike()
                    ? 'Transaksi tunai/barang diajukan langsung ke verifikasi.'
                    : 'Transaksi diajukan untuk rekonsiliasi bank.',
                performedBy: $performedBy,
            );

            return $receipt;
        });
    }

    public function startVerification(Receipt $receipt, int $performedBy): VerificationTransaction
    {
        return $this->verification->openOrCreate($receipt, $performedBy);
    }

    public function acceptVerification(
        Receipt $receipt,
        VerificationTransaction $verification,
        float $verifiedAmount,
        ?string $note,
        int $performedBy,
    ): void {
        $this->assertVerificationBelongsTo($receipt, $verification);
        $this->verification->accept($verification, $verifiedAmount, $note, $performedBy);
    }

    public function reviseVerification(
        Receipt $receipt,
        VerificationTransaction $verification,
        string $note,
        int $performedBy,
    ): void {
        $this->assertVerificationBelongsTo($receipt, $verification);
        $this->verification->revise($verification, $note, $performedBy);
    }

    public function cancelVerification(
        Receipt $receipt,
        VerificationTransaction $verification,
        ?string $note,
        int $performedBy,
    ): void {
        $this->assertVerificationBelongsTo($receipt, $verification);
        $this->verification->cancel($verification, $note, $performedBy);
    }

    public function submitApproval(Receipt $receipt, int $performedBy): ApprovalTransaction
    {
        return $this->approval->openOrCreate($receipt, $performedBy);
    }

    public function approve(
        Receipt $receipt,
        ApprovalTransaction $approval,
        float $approvedAmount,
        ?string $note,
        int $performedBy,
    ): void {
        $this->assertApprovalBelongsTo($receipt, $approval);
        $this->approval->approve($approval, $approvedAmount, $note, $performedBy);
    }

    public function reject(
        Receipt $receipt,
        ApprovalTransaction $approval,
        string $note,
        int $performedBy,
    ): void {
        $this->assertApprovalBelongsTo($receipt, $approval);
        $this->approval->reject($approval, $note, $performedBy);
    }

    public function cancelApproval(
        Receipt $receipt,
        ApprovalTransaction $approval,
        ?string $note,
        int $performedBy,
    ): void {
        $this->assertApprovalBelongsTo($receipt, $approval);
        $this->approval->cancel($approval, $note, $performedBy);
    }

    /* ---------------------------------------------------------------------
     | Aturan pengajuan
     | --------------------------------------------------------------------- */

    public function submissionTarget(Receipt $receipt): string
    {
        return $receipt->isCashLike()
            ? Receipt::STATUS_PENDING_VERIFICATION
            : Receipt::STATUS_PENDING_RECONCILIATION;
    }

    /**
     * @return array<int, string>
     */
    public function submissionErrors(Receipt $receipt): array
    {
        $errors = [];

        if (blank($receipt->receipt_number)) {
            $errors[] = 'Nomor kwitansi belum tersedia.';
        }

        if (blank($receipt->branch_id)) {
            $errors[] = 'Cabang belum dipilih.';
        }

        if ((float) $receipt->gross_amount <= 0) {
            $errors[] = 'Nominal bruto harus lebih besar dari nol.';
        }

        if (blank($receipt->accountable_type) || blank($receipt->accountable_id)) {
            $errors[] = 'Akun kas/bank belum dipilih.';
        }

        if (! $receipt->details()->exists()) {
            $errors[] = 'Transaksi harus memiliki minimal satu rincian penerimaan.';
        }

        return $errors;
    }

    /* ---------------------------------------------------------------------
     | Pembacaan data workflow
     | --------------------------------------------------------------------- */

    public function latestReconciliation(Receipt $receipt): ?Reconciliation
    {
        return $this->reconciliation->latestFor($receipt);
    }

    public function activeVerification(Receipt $receipt): ?VerificationTransaction
    {
        return $receipt->verificationTransactions()
            ->whereIn('status', [
                VerificationTransaction::STATUS_PENDING,
                VerificationTransaction::STATUS_REVISION,
            ])
            ->latest('id')
            ->first();
    }

    public function latestVerification(Receipt $receipt): ?VerificationTransaction
    {
        return $receipt->verificationTransactions()->latest('id')->first();
    }

    public function activeApproval(Receipt $receipt): ?ApprovalTransaction
    {
        return $receipt->approvalTransactions()
            ->where('status', ApprovalTransaction::STATUS_PENDING)
            ->latest('id')
            ->first();
    }

    public function latestApproval(Receipt $receipt): ?ApprovalTransaction
    {
        return $receipt->approvalTransactions()->latest('id')->first();
    }

    /**
     * Pemetaan akun COA yang akan dipakai saat jurnal penerimaan diposting.
     *
     * Sisi debit  : akun COA dari rekening kas/bank (accountable).
     * Sisi kredit : akun COA dari sumber dana tiap rincian penerimaan.
     *
     * Method ini hanya membaca data (belum memposting apa pun) sehingga bisa
     * dipakai halaman workflow maupun ReceiptJournalBuilder nanti.
     *
     * @return array{
     *     cash_bank: array<string, mixed>,
     *     fund_sources: array<int, array<string, mixed>>,
     *     missing: array<int, string>,
     *     is_complete: bool
     * }
     */
    public function postingAccounts(Receipt $receipt): array
    {
        $receipt->loadMissing(['details.fundSource.account']);

        $accountable = $receipt->accountable;
        $accountable?->loadMissing('account');
        $cashBankAccount = $accountable?->account;

        $cashBank = [
            'role' => 'Debit',
            'source' => 'Akun Kas/Bank',
            'source_name' => $receipt->accountableName(),
            'code' => $cashBankAccount?->account_code,
            'name' => $cashBankAccount?->account_name,
            'amount' => (float) $receipt->gross_amount,
        ];

        $fundSources = $receipt->details
            ->groupBy('fund_source_id')
            ->map(function ($details): array {
                $fundSource = $details->first()?->fundSource;
                $account = $fundSource?->account;

                return [
                    'role' => 'Kredit',
                    'source' => 'Akun Sumber Dana',
                    'source_name' => $fundSource?->fund_source_name ?? '-',
                    'code' => $account?->account_code,
                    'name' => $account?->account_name,
                    'amount' => (float) $details->sum('amount'),
                ];
            })
            ->values()
            ->all();

        $missing = [];

        if (blank($cashBank['code'])) {
            $missing[] = 'Akun COA rekening kas/bank belum dipetakan. Atur pada master rekening bank/kas/fintech.';
        }

        foreach ($fundSources as $fund) {
            if (blank($fund['code'])) {
                $missing[] = 'Akun COA sumber dana "' . $fund['source_name'] . '" belum dipetakan. Atur pada master sumber dana.';
            }
        }

        return [
            'cash_bank' => $cashBank,
            'fund_sources' => $fundSources,
            'missing' => $missing,
            'is_complete' => $missing === [],
        ];
    }

    /**
     * Timeline workflow berdasarkan status aktual di database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function timeline(Receipt $receipt): array
    {
        $status = $receipt->status;
        $latestReconciliation = $this->latestReconciliation($receipt);
        $latestVerification = $this->latestVerification($receipt);
        $latestApproval = $this->latestApproval($receipt);

        return [
            $this->stage(
                key: 'input',
                label: 'Input Receipt',
                state: 'done',
                description: 'Dibuat pada ' . ($receipt->created_at?->format('d M Y H:i') ?? '-'),
            ),
            $this->reconciliationStage($receipt, $status, $latestReconciliation),
            $this->verificationStage($status, $latestVerification),
            $this->approvalStage($status, $latestApproval),
            $this->stage(
                key: 'posting',
                label: 'Posting Jurnal',
                state: 'unavailable',
                description: $this->postingAccounts($receipt)['is_complete']
                    ? 'Akun COA sudah dipetakan. Posting otomatis menunggu modul jurnal tersedia.'
                    : 'Akun COA belum lengkap. Lengkapi pemetaan akun rekening kas/bank dan sumber dana sebelum posting.',
            ),
        ];
    }

    /**
     * Riwayat aktivitas gabungan: log workflow, pencocokan, dan verifikasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function history(Receipt $receipt): array
    {
        $history = [];

        $receipt->workflowLogs()
            ->with('performedBy')
            ->get()
            ->each(function ($log) use (&$history): void {
                $history[] = [
                    'at' => $log->performed_at,
                    'title' => $this->workflowActionLabel($log->action),
                    'description' => $log->notes,
                    'actor' => $log->performedBy?->name ?? 'Sistem',
                    'color' => $this->workflowActionColor($log->action),
                    'source' => 'workflow',
                ];
            });

        $receipt->reconciliationMatches()
            ->with(['reconciliation', 'accountTransaction', 'matchedBy'])
            ->get()
            ->each(function ($match) use (&$history): void {
                $history[] = [
                    'at' => $match->matched_at,
                    'title' => 'Pencocokan rekonsiliasi',
                    'description' => trim(implode(' • ', array_filter([
                        $match->reconciliation?->reconciliation_number,
                        'Rp ' . number_format((float) $match->matched_amount, 0, ',', '.'),
                        $match->accountTransaction?->description,
                        'Status: ' . str($match->status ?? '-')->title(),
                    ]))),
                    'actor' => $match->matchedBy?->name ?? 'Sistem',
                    'color' => $match->status === 'cancelled' ? 'danger' : 'info',
                    'source' => 'reconciliation',
                ];
            });

        $receipt->verificationTransactions()
            ->with(['logs.performedBy'])
            ->get()
            ->each(function (VerificationTransaction $verification) use (&$history): void {
                $verification->logs->each(function ($log) use (&$history, $verification): void {
                    $history[] = [
                        'at' => $log->performed_at,
                        'title' => 'Verifikasi: ' . $this->verificationActionLabel($log->action),
                        'description' => trim(implode(' • ', array_filter([
                            $verification->verification_number,
                            $log->notes,
                        ]))),
                        'actor' => $log->performedBy?->name ?? 'Sistem',
                        'color' => $this->verificationActionColor($log->action),
                        'source' => 'verification',
                    ];
                });
            });

        $receipt->approvalTransactions()
            ->with(['logs.performedBy'])
            ->get()
            ->each(function (ApprovalTransaction $approval) use (&$history): void {
                $approval->logs->each(function ($log) use (&$history, $approval): void {
                    $history[] = [
                        'at' => $log->performed_at,
                        'title' => 'Persetujuan: ' . $this->approvalActionLabel($log->action),
                        'description' => trim(implode(' • ', array_filter([
                            $approval->approval_number,
                            $log->notes,
                        ]))),
                        'actor' => $log->performedBy?->name ?? 'Sistem',
                        'color' => $this->approvalActionColor($log->action),
                        'source' => 'approval',
                    ];
                });
            });

        return collect($history)
            ->filter(fn (array $item): bool => $item['at'] !== null)
            ->sortByDesc(fn (array $item): int => $item['at'] instanceof Carbon ? $item['at']->getTimestamp() : 0)
            ->values()
            ->all();
    }

    /* ---------------------------------------------------------------------
     | Helper tampilan
     | --------------------------------------------------------------------- */

    /**
     * @return array<string, mixed>
     */
    protected function reconciliationStage(Receipt $receipt, ?string $status, ?Reconciliation $reconciliation): array
    {
        if ($receipt->isCashLike()) {
            return $this->stage(
                key: 'reconciliation',
                label: 'Rekonsiliasi Bank',
                state: 'skipped',
                description: 'Tidak diperlukan untuk penerimaan tunai/barang.',
            );
        }

        if (in_array($status, [
            Receipt::STATUS_MATCHED,
            Receipt::STATUS_PENDING_VERIFICATION,
            Receipt::STATUS_VERIFIED,
            Receipt::STATUS_PENDING_APPROVAL,
            Receipt::STATUS_APPROVED,
        ], true)) {
            return $this->stage(
                key: 'reconciliation',
                label: 'Rekonsiliasi Bank',
                state: 'done',
                description: $reconciliation
                    ? 'Rekonsiliasi ' . $reconciliation->reconciliation_number . ' selesai.'
                    : 'Transaksi sudah dicocokkan dengan mutasi bank.',
            );
        }

        if ($status === Receipt::STATUS_PENDING_RECONCILIATION) {
            return $this->stage(
                key: 'reconciliation',
                label: 'Rekonsiliasi Bank',
                state: 'in_progress',
                description: 'Menunggu pencocokan dengan mutasi bank.',
            );
        }

        return $this->stage(
            key: 'reconciliation',
            label: 'Rekonsiliasi Bank',
            state: 'pending',
            description: 'Belum diajukan.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function verificationStage(?string $status, ?VerificationTransaction $verification): array
    {
        if (in_array($status, [
            Receipt::STATUS_VERIFIED,
            Receipt::STATUS_PENDING_APPROVAL,
            Receipt::STATUS_APPROVED,
        ], true)) {
            return $this->stage(
                key: 'verification',
                label: 'Verifikasi',
                state: 'done',
                description: $verification
                    ? 'Diterima oleh ' . ($verification->verifiedBy?->name ?? 'verifikator') . ' pada ' . ($verification->verified_at?->format('d M Y H:i') ?? '-') . '.'
                    : 'Transaksi sudah terverifikasi.',
            );
        }

        if ($verification && $verification->status === VerificationTransaction::STATUS_REVISION) {
            return $this->stage(
                key: 'verification',
                label: 'Verifikasi',
                state: 'returned',
                description: 'Dikembalikan untuk revisi: ' . ($verification->verification_note ?? '-'),
            );
        }

        if ($status === Receipt::STATUS_PENDING_VERIFICATION) {
            return $this->stage(
                key: 'verification',
                label: 'Verifikasi',
                state: 'in_progress',
                description: $verification
                    ? 'Menunggu hasil verifikasi (' . $verification->verification_number . ').'
                    : 'Siap diverifikasi.',
            );
        }

        return $this->stage(
            key: 'verification',
            label: 'Verifikasi',
            state: 'pending',
            description: 'Menunggu tahap sebelumnya selesai.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function approvalStage(?string $status, ?ApprovalTransaction $approval): array
    {
        if ($status === Receipt::STATUS_APPROVED) {
            return $this->stage(
                key: 'approval',
                label: 'Persetujuan',
                state: 'done',
                description: $approval
                    ? 'Disetujui oleh ' . ($approval->approvedBy?->name ?? 'pemberi persetujuan') . ' pada ' . ($approval->approved_at?->format('d M Y H:i') ?? '-') . '.'
                    : 'Transaksi sudah disetujui.',
            );
        }

        if ($approval && $approval->status === ApprovalTransaction::STATUS_REJECTED) {
            return $this->stage(
                key: 'approval',
                label: 'Persetujuan',
                state: 'rejected',
                description: 'Ditolak: ' . ($approval->approval_note ?? '-'),
            );
        }

        if ($status === Receipt::STATUS_PENDING_APPROVAL) {
            return $this->stage(
                key: 'approval',
                label: 'Persetujuan',
                state: 'in_progress',
                description: $approval
                    ? 'Menunggu keputusan persetujuan (' . $approval->approval_number . ').'
                    : 'Siap diproses oleh pemberi persetujuan.',
            );
        }

        if ($status === Receipt::STATUS_VERIFIED) {
            return $this->stage(
                key: 'approval',
                label: 'Persetujuan',
                state: 'pending',
                description: 'Siap diajukan untuk persetujuan.',
            );
        }

        return $this->stage(
            key: 'approval',
            label: 'Persetujuan',
            state: 'pending',
            description: 'Menunggu tahap sebelumnya selesai.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function stage(string $key, string $label, string $state, string $description): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'state' => $state,
            'state_label' => match ($state) {
                'done' => 'Selesai',
                'in_progress' => 'Sedang diproses',
                'returned' => 'Dikembalikan',
                'rejected' => 'Ditolak',
                'cancelled' => 'Dibatalkan',
                'skipped' => 'Dilewati',
                'unavailable' => 'Belum tersedia',
                default => 'Menunggu proses',
            },
            'color' => match ($state) {
                'done' => 'success',
                'in_progress' => 'info',
                'returned', 'skipped' => 'warning',
                'rejected', 'cancelled' => 'danger',
                default => 'gray',
            },
            'description' => $description,
        ];
    }

    protected function workflowActionLabel(?string $action): string
    {
        return match ($action) {
            'created' => 'Transaksi dibuat',
            'updated' => 'Data transaksi diperbarui',
            'status_changed' => 'Perubahan status',
            'submitted' => 'Transaksi diajukan',
            'verification_started' => 'Verifikasi dimulai',
            'verification_accepted' => 'Verifikasi diterima',
            'approval_submitted' => 'Diajukan untuk persetujuan',
            'approval_approved' => 'Persetujuan disetujui',
            'approval_rejected' => 'Persetujuan ditolak',
            'approval_cancelled' => 'Persetujuan dibatalkan',
            'deleted' => 'Transaksi dihapus',
            default => str($action ?? '-')->replace('_', ' ')->title()->toString(),
        };
    }

    protected function workflowActionColor(?string $action): string
    {
        return match ($action) {
            'submitted', 'verification_accepted', 'approval_submitted', 'approval_approved' => 'success',
            'verification_started' => 'info',
            'approval_rejected', 'approval_cancelled', 'deleted' => 'danger',
            default => 'gray',
        };
    }

    protected function verificationActionLabel(?string $action): string
    {
        return match ($action) {
            'created' => 'Dibuat',
            'accepted' => 'Diterima',
            'revised' => 'Dikembalikan untuk revisi',
            'cancelled' => 'Dibatalkan',
            default => str($action ?? '-')->replace('_', ' ')->title()->toString(),
        };
    }

    protected function verificationActionColor(?string $action): string
    {
        return match ($action) {
            'accepted' => 'success',
            'revised' => 'warning',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    protected function approvalActionLabel(?string $action): string
    {
        return match ($action) {
            'created' => 'Dibuat',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => str($action ?? '-')->replace('_', ' ')->title()->toString(),
        };
    }

    protected function approvalActionColor(?string $action): string
    {
        return match ($action) {
            'approved' => 'success',
            'rejected' => 'danger',
            'cancelled' => 'warning',
            default => 'gray',
        };
    }

    /* ---------------------------------------------------------------------
     | Guard
     | --------------------------------------------------------------------- */

    protected function assertVerificationBelongsTo(Receipt $receipt, VerificationTransaction $verification): void
    {
        if (
            $verification->transactionable_type !== $receipt->getMorphClass()
            || (int) $verification->transactionable_id !== (int) $receipt->getKey()
        ) {
            throw ValidationException::withMessages([
                'verification' => 'Data verifikasi tidak sesuai dengan transaksi.',
            ]);
        }
    }

    protected function assertApprovalBelongsTo(Receipt $receipt, ApprovalTransaction $approval): void
    {
        if (
            $approval->transactionable_type !== $receipt->getMorphClass()
            || (int) $approval->transactionable_id !== (int) $receipt->getKey()
        ) {
            throw ValidationException::withMessages([
                'approval' => 'Data persetujuan tidak sesuai dengan transaksi.',
            ]);
        }
    }

    protected function lock(Receipt $receipt): Receipt
    {
        return Receipt::query()
            ->whereKey($receipt->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function authorize(Receipt $receipt, string $ability, int $performedBy): void
    {
        $actor = User::query()->find($performedBy);

        if (! $actor) {
            throw new AuthorizationException('Pengguna yang melakukan aksi tidak ditemukan.');
        }

        if (! $actor->can($ability, $receipt)) {
            throw new AuthorizationException('Anda tidak berwenang melakukan aksi ini.');
        }
    }
}
