<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\ExternalAccountMapping;
use App\Models\FundSource;
use App\Models\Receipt;
use App\Services\Workflows\ReceiptWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * @group Manajemen Transaksi Akun
 * 
 * Endpoint untuk mengelola dan melihat data transaksi akun serta proses rekonsiliasi.
 */
class AccountTransactionController extends Controller
{

    /**
     * Ambil Daftar Mutasi Bank
     * 
     * Menampilkan data mutasi bank yang belum dicocokkan (is_matched = false) 
     * dengan opsi filter berdasarkan kode bank, nomor rekening bank, jenis
     * transaksi, dan rentang tanggal transaksi. Filter bank diambil dari relasi
     * polimorfik ke master rekening bank (`bank_accounts`).
     * 
     * @queryParam is_matched string Status penyesuaian (true atau false). Example: false
     * @queryParam bank_code string Kode bank pada master rekening bank (bank_accounts.bank_code). Example: 0002
     * @queryParam account_number string Nomor rekening bank pada master rekening (bank_accounts.account_number). Example: 1234567890
     * @queryParam transaction_type string Kode jenis transaksi (transaction_types.type_code) atau ID jenis transaksi. Example: PHP
     * @queryParam start_date string Tanggal awal transaksi dengan format YYYY-MM-DD. Example: 2026-01-01
     * @queryParam end_date string Tanggal akhir transaksi dengan format YYYY-MM-DD. Example: 2026-01-02
     * 
     * @response 200 {
     *  "status": true,
     *  "status": true,
     *  "message": "Data mutasi bank berhasil diambil.",
     *  "filters": {
     *      "is_matched": null,
     *      "bank_code": null,
     *      "account_number": null,
     *      "transaction_type": "PHP",
     *      "start_date": null,
     *      "end_date": null
     *  },
     *  "total_records": 50,
     *  "data": [
     *      {
     *      "id": 68,
     *      "accountable_type": "App\\Models\\BankAccount",
     *      "accountable_id": 6,
     *      "transaction_types": 1,
     *      "debit": "100000.00",
     *      "credit": "0.00",
     *      "transaction_date": "2026-10-03",
     *      "transaction_time": "12:30:00",
     *      "description": "test 3",
     *      "reference": "123",
     *      "fee_amount": "0.00",
     *      "is_matched": false,
     *      "created_at": "2026-11-04",
     *      "updated_at": "2026-11-04",
     *      "deleted_at": null,
     *      "bank_account_id": 6,
     *      "bank_code": "BS-BCA-999",
     *      "bank_name": "BCA Syariah",
     *      "account_number": "480888999",
     *      "transaction_type_code": "PHP",
     *      "transaction_type_name": "PHP"
     *      },
     *      {
     *      "id": 71,
     *      "accountable_type": "App\\Models\\BankAccount",
     *      "accountable_id": 18,
     *      "transaction_types": 1,
     *      "debit": "100000.00",
     *      "credit": "0.00",
     *      "transaction_date": "2026-10-06",
     *      "transaction_time": null,
     *      "description": "test 6",
     *      "reference": "123",
     *      "fee_amount": "0.00",
     *      "is_matched": false,
     *      "created_at": "2026-11-04",
     *      "updated_at": "2026-11-04",
     *      "deleted_at": null,
     *      "bank_account_id": 18,
     *      "bank_code": "BK-BRI-301",
     *      "bank_name": "BRI ",
     *      "account_number": "009701001602301",
     *      "transaction_type_code": "PHP",
     *      "transaction_type_name": "PHP"
     *      }
     *   ]
     * }
     */
    public function index(Request $request)
    {
        $query = AccountTransaction::where('is_matched', false);

        // Filter berdasarkan status penyesuaian (matching) jika dikirim oleh client
        if ($request->filled('is_matched')) {
            $isMatched = filter_var($request->is_matched, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_matched', $isMatched);
        }
        
        // Filter berdasarkan bank_code pada rekening bank terkait (jika dikirim oleh client)
        if ($request->filled('bank_code')) {
            $bankCode = trim((string) $request->input('bank_code'));

            $query->whereHasMorph(
                'accountable',
                [BankAccount::class],
                fn (Builder $bankQuery): Builder => $bankQuery->select('id', 'bank_code', 'bank_name', 'account_number')->where('bank_code', $bankCode),
            );
        }

        // Filter berdasarkan account_number rekening bank terkait (jika dikirim oleh client).
        // Kolom account_number berada di tabel bank_accounts, diakses lewat relasi
        // polimorfik accountable, bukan kolom langsung pada account_transactions.
        if ($request->filled('account_number')) {
            $accountNumber = trim((string) $request->input('account_number'));

            $query->whereHasMorph(
                'accountable',
                [BankAccount::class],
                fn (Builder $bankQuery): Builder => $bankQuery->select('id', 'bank_code', 'bank_name', 'account_number')->where('account_number', $accountNumber),
            );
        }

        // Filter berdasarkan jenis transaksi. Nilai dapat berupa kode
        // (transaction_types.type_code) atau ID jenis transaksi.
        if ($request->filled('transaction_type')) {
            $transactionType = trim((string) $request->input('transaction_type'));

            $query->whereHas('transactionType', function (Builder $typeQuery) use ($transactionType): void {
                $typeQuery->where('type_code', $transactionType);

                if (ctype_digit($transactionType)) {
                    $typeQuery->orWhere('id', (int) $transactionType);
                }
            });
        }

        // Filter berdasarkan date range (transaction_date)
        // Format yang diharapkan dari client umumnya 'YYYY-MM-DD'
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [
                $request->start_date . ' 00:00:00', 
                $request->end_date . ' 23:59:59'
            ]);
        } elseif ($request->filled('start_date')) {
            // Jika hanya start_date yang diisi
            $query->where('transaction_date', '>=', $request->start_date . ' 00:00:00');
        } elseif ($request->filled('end_date')) {
            // Jika hanya end_date yang diisi
            $query->where('transaction_date', '<=', $request->end_date . ' 23:59:59');
        }

        // Sort berdasarkan tanggal transaksi (terbaru)
        $mutations = $query->with(['accountable', 'transactionType'])->latest()->get()->map(function ($mutation) {
            $data = $mutation->toArray();

            // Hapus seluruh data relasi accountablem dan transactionType agar tidak membingungkan client.
            unset($data['accountable']);
            unset($data['transaction_type']);

            $data['transaction_date'] = $mutation->transaction_date?->format('Y-m-d');
            $data['created_at'] = $mutation->created_at?->format('Y-m-d');
            $data['updated_at'] = $mutation->updated_at?->format('Y-m-d');

            // Info rekening bank terkait agar client tahu mutasi ini milik rekening mana.
            $accountable = $mutation->accountable;

            if ($accountable instanceof BankAccount) {
                $data['bank_account_id'] = $accountable->id;
                $data['bank_code'] = $accountable->bank_code;
                $data['bank_name'] = $accountable->bank_name;
                $data['account_number'] = $accountable->account_number;
            }

            // Info jenis transaksi agar client tidak perlu memetakan ID sendiri.
            $transactionType = $mutation->transactionType;

            if ($transactionType) {
                $data['transaction_type_code'] = $transactionType->type_code;
                $data['transaction_type_name'] = $transactionType->type_name;
            }

            return $data;
        });
        // $mutations = $query->latest();
        
        // Paginate hasil query
        // $mutations = $query->paginate(10)->paginate(10);

        return response()->json(
            [
                'status' => true,
                'message' => $mutations->isEmpty() 
                        ? 'Data mutasi bank tidak ditemukan.' 
                        : 'Data mutasi bank berhasil diambil.',
                'filters' => [
                    'is_matched'     => $isMatched ?? null,
                    'bank_code'      => $request->bank_code ?? null,
                    'account_number' => $request->account_number ?? null,
                    'transaction_type' => $request->transaction_type ?? null,
                    'start_date'     => $request->start_date ?? null,
                    'end_date'       => $request->end_date ?? null,
                ],
                'total_records' => $mutations->count(),
                'data' => $mutations
            ]
        );
    }

    /**
     * Proses Rekonsiliasi & Auto Workflow Receipt
     *
     * Membuat data penerimaan (Receipt + Receipt Detail) dari parameter yang
     * dikirim, mencocokkannya dengan mutasi bank yang dipilih, lalu menjalankan
     * workflow secara otomatis: pengajuan → rekonsiliasi (untuk transfer/fintech)
     * → verifikasi → pengajuan persetujuan. Secara default berhenti pada status
     * `pending_approval`; kirim `auto_approve = true` untuk langsung `approved`.
     *
     * Untuk transaksi tunai/barang (`cash`/`goods`), tahap rekonsiliasi bank
     * dilewati sehingga `account_transaction_ids` tidak diperlukan.
     *
     * @bodyParam performed_by integer required ID pengguna pelaksana workflow. Example: 1
     * @bodyParam account_transaction_ids integer[] Daftar ID mutasi bank yang dicocokkan. Wajib untuk transfer/fintech. Example: [68]
     * @bodyParam receipt object required Data utama sesuai tabel receipts. Example: {"transaction_date":"2026-12-23","branch_id":1,"receipt_number":"KW-20261223-001","settlement_number":"ST-20261223-001","payment_method":"transfer","provider":"digimone","gross_amount":100000,"external_receipt_id":9001,"external_branch_id":101,"external_accountable_id":5001}
     * @bodyParam receipt.transaction_date string required Tanggal transaksi (YYYY-MM-DD). Example: 2026-12-23
     * @bodyParam receipt.branch_id integer required ID cabang. Example: 1
     * @bodyParam receipt.receipt_number string required Nomor kwitansi unik. Example: KW-20261223-001
     * @bodyParam receipt.settlement_number string required Nomor settlement unik. Example: ST-20261223-001
     * @bodyParam receipt.payment_method string required Metode pembayaran: cash, transfer, fintech, atau goods. Example: transfer
     * @bodyParam receipt.provider string Opsional nama provider external untuk mempersempit pencarian mapping akun. Example: digimone
     * @bodyParam receipt.gross_amount number required Nominal bruto. Example: 100000
     * @bodyParam receipt.external_receipt_id integer ID receipt pada sistem eksternal. Example: 9001
     * @bodyParam receipt.external_branch_id integer ID cabang pada sistem eksternal. Example: 101
     * @bodyParam receipt.external_accountable_id integer required ID akun pada sistem eksternal. Dipakai untuk mencari mapping di `external_account_mappings` guna menentukan `accountable_type` dan `accountable_id` Receipt; klien tidak perlu mengirim ID akun internal. Example: 5001
     * @bodyParam receipt_details object[] required Rincian penerimaan sesuai tabel receipt_details. Example: [{"donor_snapshot_name":"Donatur A","amount":100000,"external_fund_source_id":6001,"external_receipt_detail_id":7001,"external_donor_id":8001}]
     * @bodyParam receipt_details.*.donor_snapshot_name string required Nama donatur. Example: Donatur A
     * @bodyParam receipt_details.*.amount number required Nominal rincian. Example: 100000
     * @bodyParam receipt_details.*.external_fund_source_id integer required ID sumber dana pada sistem eksternal (dicocokkan dengan `fund_sources.external_source_id` untuk menentukan `fund_source_id` internal). Example: 6001
     * @bodyParam receipt_details.*.external_receipt_detail_id integer ID detail pada sistem eksternal. Example: 7001
     * @bodyParam receipt_details.*.external_donor_id integer ID donatur pada sistem eksternal. Example: 8001
     * @bodyParam reconciliation object Opsi data rekonsiliasi (reconciliation_number, period_start, period_end, reconciliation_date, notes). Example: {"reconciliation_number":"REC-20261223-001","period_start":"2026-12-23","period_end":"2026-12-23","reconciliation_date":"2026-12-23","notes":"Pencocokan otomatis melalui API."}
     * @bodyParam verification_note string Catatan verifikasi otomatis. Example: Verifikasi otomatis melalui API.
     * @bodyParam approval_note string Catatan persetujuan otomatis (bila auto_approve true). Example: Disetujui otomatis melalui API.
     * @bodyParam auto_approve boolean Langsung setujui transaksi setelah pengajuan approval. Example: false
     *
     * @response 200 {
     *  "success": true,
     *  "message": "Rekonsiliasi dan workflow berhasil diproses sampai tahap persetujuan.",
     *  "data": {
     *      "receipt": {
     *          "id": 12,
     *          "receipt_number": "KW-20261217-001",
     *          "status": "pending_approval",
     *          "gross_amount": "100000.00"
     *      },
     *      "workflow": {
     *          "status": "pending_approval",
     *          "status_label": "Menunggu Persetujuan"
     *      }
     *  }
     * }
     */
    public function handleReconciliationMatchAndWorkflow(Request $request)
    {
        $payload = $this->normalizeReconciliationPayload($request);

        $validated = Validator::make($payload, $this->reconciliationPayloadRules())->validate();

        $receiptData = $validated['receipt'];
        $resolvedAccountable = $this->resolveExternalAccountable($receiptData);

        $receiptData['accountable_type'] = $resolvedAccountable['accountable_type'];
        $receiptData['accountable_id'] = $resolvedAccountable['accountable_id'];

        $detailsData = [];

        foreach ($validated['receipt_details'] as $index => $detail) {
            $externalFundSourceId = (int) $detail['external_fund_source_id'];
            $fundSource = $this->resolveExternalFundSource($externalFundSourceId, $index);

            $detail['fund_source_id'] = (int) $fundSource->getKey();
            $detail['external_fund_source_id'] = $externalFundSourceId;
            $detailsData[] = $detail;
        }

        $result = app(ReceiptWorkflowService::class)->reconcileAndAdvance(
            receiptData: $receiptData,
            detailsData: $detailsData,
            mutationIds: array_map('intval', $validated['account_transaction_ids'] ?? []),
            performedBy: (int) $validated['performed_by'],
            options: [
                'reconciliation' => $validated['reconciliation'] ?? [],
                'verification_note' => $validated['verification_note'] ?? null,
                'approval_note' => $validated['approval_note'] ?? null,
                'auto_approve' => (bool) ($validated['auto_approve'] ?? false),
            ],
        );

        /** @var Receipt $receipt */
        $receipt = $result['receipt'];
        $receiptData = $receipt->toArray();
        $receiptData['transaction_date'] = $receipt->transaction_date?->format('Y-m-d');
        $receiptData['created_at'] = $receipt->created_at?->format('Y-m-d H:i:s');
        $receiptData['updated_at'] = $receipt->updated_at?->format('Y-m-d H:i:s');

        return response()->json([
            'success' => true,
            'message' => $receipt->status === Receipt::STATUS_APPROVED
                ? 'Rekonsiliasi dan workflow berhasil diproses sampai disetujui.'
                : 'Rekonsiliasi dan workflow berhasil diproses sampai tahap persetujuan.',
            'data' => [
                'receipt' => $receiptData,
                'receipt_details' => $receipt->details->toArray(),
                'reconciliation' => $result['reconciliation'],
                'reconciliation_matches' => $result['reconciliation_matches'],
                'verification' => $result['verification'],
                'approval' => $result['approval'],
                'workflow' => [
                    'status' => $receipt->status,
                    'status_label' => Receipt::statusOptions()[$receipt->status] ?? $receipt->status,
                    'timeline' => $result['timeline'],
                    'history' => $result['history'],
                ],
            ],
        ]);
    }

    /**
     * Normalisasi payload agar menerima format bertingkat (`receipt`) maupun
     * field receipt yang dikirim langsung di root body.
     *
     * @return array<string, mixed>
     */
    protected function normalizeReconciliationPayload(Request $request): array
    {
        $payload = $request->all();

        $receipt = is_array($payload['receipt'] ?? null) ? $payload['receipt'] : [];
        $receiptFields = [
            'transaction_date',
            'branch_id',
            'receipt_number',
            'settlement_number',
            'payment_method',
            'provider',
            'gross_amount',
            'status',
            'external_receipt_id',
            'external_branch_id',
            'external_accountable_id',
        ];

        foreach ($receiptFields as $field) {
            if (! array_key_exists($field, $receipt) && array_key_exists($field, $payload)) {
                $receipt[$field] = $payload[$field];
            }
        }

        $payload['receipt'] = $receipt;

        if (! array_key_exists('receipt_details', $payload) && array_key_exists('details', $payload)) {
            $payload['receipt_details'] = $payload['details'];
        }

        // Klien external mengirim ID sumber dana miliknya sendiri. Bila dikirim
        // lewat `fund_source_id`, perlakukan sebagai ID external agar tetap
        // dicocokkan dengan `fund_sources.external_source_id`.
        if (is_array($payload['receipt_details'] ?? null)) {
            foreach ($payload['receipt_details'] as $index => $detail) {
                if (! is_array($detail)) {
                    continue;
                }

                if (
                    ! array_key_exists('external_fund_source_id', $detail)
                    && array_key_exists('fund_source_id', $detail)
                ) {
                    $payload['receipt_details'][$index]['external_fund_source_id'] = $detail['fund_source_id'];
                }

                unset($payload['receipt_details'][$index]['fund_source_id']);
            }
        }

        if (empty($payload['account_transaction_ids']) && ! empty($payload['account_transaction_id'])) {
            $payload['account_transaction_ids'] = [$payload['account_transaction_id']];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected function reconciliationPayloadRules(): array
    {
        return [
            'performed_by' => ['required', 'integer', 'exists:users,id'],
            'account_transaction_ids' => ['nullable', 'array'],
            'account_transaction_ids.*' => ['required', 'integer', 'distinct', 'exists:account_transactions,id'],
            'receipt' => ['required', 'array'],
            'receipt.transaction_date' => ['required', 'date_format:Y-m-d'],
            'receipt.branch_id' => ['required', 'integer', 'exists:branches,id'],
            'receipt.receipt_number' => ['required', 'string', 'max:255', 'unique:receipts,receipt_number'],
            'receipt.settlement_number' => ['required', 'string', 'max:255', 'unique:receipts,settlement_number'],
            'receipt.payment_method' => ['required', Rule::in(['cash', 'transfer', 'fintech', 'goods'])],
            'receipt.provider' => ['nullable', 'string', 'max:255'],
            'receipt.gross_amount' => ['required', 'numeric', 'gt:0'],
            'receipt.status' => ['nullable', Rule::in([Receipt::STATUS_DRAFT])],
            'receipt.external_receipt_id' => ['nullable', 'integer'],
            'receipt.external_branch_id' => ['nullable', 'integer'],
            'receipt.external_accountable_id' => ['required', 'integer', 'min:0'],
            'receipt_details' => ['required', 'array', 'min:1'],
            'receipt_details.*.donor_snapshot_name' => ['required', 'string', 'max:255'],
            'receipt_details.*.amount' => ['required', 'numeric', 'gt:0'],
            'receipt_details.*.external_fund_source_id' => ['required', 'integer', 'min:0'],
            'receipt_details.*.external_receipt_detail_id' => ['nullable', 'integer'],
            'receipt_details.*.external_donor_id' => ['nullable', 'integer'],
            'reconciliation' => ['nullable', 'array'],
            'reconciliation.reconciliation_number' => ['nullable', 'string', 'max:255', 'unique:reconciliations,reconciliation_number'],
            'reconciliation.period_start' => ['nullable', 'date_format:Y-m-d'],
            'reconciliation.period_end' => ['nullable', 'date_format:Y-m-d'],
            'reconciliation.reconciliation_date' => ['nullable', 'date_format:Y-m-d'],
            'reconciliation.notes' => ['nullable', 'string'],
            'verification_note' => ['nullable', 'string'],
            'approval_note' => ['nullable', 'string'],
            'auto_approve' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Resolve akun internal Receipt berdasarkan mapping akun external.
     *
     * @param  array<string, mixed>  $receiptData
     * @return array{accountable_type: string, accountable_id: int}
     */
    protected function resolveExternalAccountable(array $receiptData): array
    {
        $externalAccountId = (int) ($receiptData['external_accountable_id'] ?? 0);
        $provider = trim((string) ($receiptData['provider'] ?? ''));

        $query = ExternalAccountMapping::query()
            ->where('external_account_id', $externalAccountId)
            ->where('is_active', true);

        if ($provider !== '') {
            $query->where('provider', $provider);
        }

        $mappings = $query->get();

        if ($mappings->isEmpty()) {
            throw ValidationException::withMessages([
                'receipt.external_accountable_id' => $provider !== ''
                    ? "Mapping akun external untuk provider '{$provider}' dengan ID akun external {$externalAccountId} tidak ditemukan atau tidak aktif."
                    : "Mapping akun external dengan ID akun external {$externalAccountId} tidak ditemukan atau tidak aktif.",
            ]);
        }

        if ($mappings->count() > 1) {
            throw ValidationException::withMessages([
                'receipt.external_accountable_id' => 'Terdapat lebih dari satu mapping aktif untuk ID akun external tersebut. Sertakan provider agar mapping akun dapat ditentukan.',
            ]);
        }

        /** @var ExternalAccountMapping $mapping */
        $mapping = $mappings->first();
        $accountableClass = ReceiptWorkflowService::resolveAccountableType($mapping->accountable_type);

        if ($accountableClass === null) {
            throw ValidationException::withMessages([
                'receipt.external_accountable_id' => 'Jenis akun internal pada mapping akun external tidak dikenali.',
            ]);
        }

        $accountableId = (int) $mapping->accountable_id;

        if ($accountableId <= 0 || ! $accountableClass::query()->whereKey($accountableId)->exists()) {
            throw ValidationException::withMessages([
                'receipt.external_accountable_id' => 'Akun internal pada mapping akun external tidak ditemukan.',
            ]);
        }

        return [
            'accountable_type' => $accountableClass,
            'accountable_id' => $accountableId,
        ];
    }

    /**
     * Resolve sumber dana internal berdasarkan ID sumber dana milik sistem external.
     */
    protected function resolveExternalFundSource(int $externalFundSourceId, int $index): FundSource
    {
        $errorKey = "receipt_details.{$index}.external_fund_source_id";

        $fundSources = FundSource::query()
            ->where('external_source_id', $externalFundSourceId)
            ->get();

        if ($fundSources->isEmpty()) {
            throw ValidationException::withMessages([
                $errorKey => "Sumber dana external dengan ID {$externalFundSourceId} tidak ditemukan pada master sumber dana.",
            ]);
        }

        if ($fundSources->count() > 1) {
            $activeFundSources = $fundSources->where('is_active', true);

            if ($activeFundSources->count() !== 1) {
                throw ValidationException::withMessages([
                    $errorKey => "Terdapat lebih dari satu sumber dana dengan ID external {$externalFundSourceId}. Pastikan data master sumber dana tidak ambigu.",
                ]);
            }

            /** @var FundSource $fundSource */
            $fundSource = $activeFundSources->first();

            return $fundSource;
        }

        /** @var FundSource $fundSource */
        $fundSource = $fundSources->first();

        return $fundSource;
    }

    /**
     * Hitung Mutasi Belum Dicocokkan
     * 
     * Mengembalikan jumlah total data mutasi bank yang belum dicocokkan (is_matched = false).
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Jumlah data mutasi bank yang belum dicocokkan berhasil diambil.",
     *   "data": {
     *       "total_unmatched": 3
     *   }
     * }
     */
    public function getCountUnmatchedRecords()
    {
        $count = AccountTransaction::where('is_matched', false)->count();

        return response()->json([
            'success' => true,
            'message' => 'Jumlah data mutasi bank yang belum dicocokkan berhasil diambil.',
            'data'    => [
                'total_unmatched' => $count
            ]
        ]);
    }
    
}
