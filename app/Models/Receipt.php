<?php

namespace App\Models;

use App\Models\Concerns\HasWorkflowLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receipt extends Model
{
    use HasWorkflowLogs;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_RECONCILIATION = 'pending_reconciliation';

    public const STATUS_MATCHED = 'matched';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    protected $table = 'receipts';

    protected $fillable = [
        'transaction_date',
        'branch_id',
        'receipt_number',
        'settlement_number',
        'payment_method',
        'accountable_type',
        'accountable_id',
        'gross_amount',
        'status',
        'external_receipt_id',
        'external_branch_id',
        'external_accountable_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'gross_amount' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relasi polimorfik ke model akun (Bank, Cash, Fintech, dll).
     */
    public function accountable(): MorphTo
    {
        return $this->morphTo();
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReceiptDetail::class);
    }

    public function verificationTransactions(): MorphMany
    {
        return $this->morphMany(VerificationTransaction::class, 'transactionable');
    }

    public function reconciliationMatches(): MorphMany
    {
        return $this->morphMany(ReconciliationMatch::class, 'transactionable');
    }

    public function approvalTransactions(): MorphMany
    {
        return $this->morphMany(ApprovalTransaction::class, 'transactionable');
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING_RECONCILIATION => 'Menunggu Rekonsiliasi',
            self::STATUS_MATCHED => 'Sudah Dicocokkan',
            self::STATUS_PENDING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_PENDING_APPROVAL => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMethodOptions(): array
    {
        return [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'fintech' => 'Fintech',
            'goods' => 'Barang',
        ];
    }

    public function isCashLike(): bool
    {
        return in_array($this->payment_method, ['cash', 'goods'], true);
    }

    public function accountableName(): string
    {
        $accountable = $this->accountable;

        return match (true) {
            $accountable instanceof BankAccount => trim(($accountable->bank_name ?? '-') . ' - ' . ($accountable->account_number ?? '-')),
            $accountable instanceof CashAccount => $accountable->cash_account_name ?? '-',
            $accountable instanceof FintechAccount => trim(($accountable->fintech_account_name ?? '-') . ' - ' . ($accountable->merchant_id ?? '-')),
            default => '-',
        };
    }

    /**
     * @return array<int, string>
     */
    public function donorNames(): array
    {
        return $this->details
            ->pluck('donor_snapshot_name')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function fundNames(): array
    {
        return $this->details
            ->map(fn (ReceiptDetail $detail): ?string => $detail->fundSource?->fund?->fund_name)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
