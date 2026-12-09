<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Model baca-saja untuk menggabungkan penerimaan (receipt) dan transaksi
 * pengeluaran/transfer (account_transactions) dalam satu daftar transaksi.
 *
 * Tidak ada tabel fisik "reconciliation_transactions"; query dibentuk dari
 * UNION kedua sumber data sehingga checklist transaksi cukup memakai satu tabel.
 */
class ReconciliationTransaction extends Model
{
    protected $table = 'reconciliation_transactions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
        'is_matched' => 'boolean',
        'source_id' => 'integer',
        'branch_id' => 'integer',
    ];

    public function newQuery()
    {
        return parent::newQuery()->fromSub(static::unionQuery(), $this->getTable());
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Gabungan penerimaan transfer dan transaksi pengeluaran/transfer.
     */

    // Contoh hasil query union:
    // +-----------+-------------+-----------+----------+------------------+-----------------+-----------+----------------------+-----------+-------------------------+----------------+--------+---------+------------+---------------------+---------------------+
    // | id        | source_type | source_id | category | transaction_type | transaction_date| reference | description          | branch_id | accountable_type        | accountable_id | amount | status  | is_matched | created_at          | updated_at          |
    // +-----------+-------------+-----------+----------+------------------+-----------------+-----------+----------------------+-----------+-------------------------+----------------+--------+---------+------------+---------------------+---------------------+
    // | receipt-1 | receipt     | 1         | receipt  | Penerimaan       | 2026-12-01      | RCP001    | Penerimaan: RCP001   | 1         | App\Models\BankAccount  | 10             | 500000 | matched | 1          | 2026-12-01 10:00:00 | 2026-12-01 11:00:00 |
    // | receipt-3 | receipt     | 3         | receipt  | Penerimaan       | 2026-12-03      | RCP003    | Penerimaan: RCP003   | 1         | App\Models\BankAccount  | 12             | 300000 | pending | 0          | 2026-12-03 09:00:00 | 2026-12-03 ₀₉:₀₀:₀₀ |
    // +-----------+-------------+-----------+----------+------------------+-----------------+-----------+----------------------+-----------+-------------------------+----------------+--------+---------+------------+---------------------+---------------------+

    public static function unionQuery(): Builder
    {
        $receipts = DB::table('receipts')
            ->whereNull('receipts.deleted_at')
            ->where('receipts.payment_method', 'transfer')
            ->select([
                DB::raw("CONCAT('receipt-', `receipts`.`id`) as `id`"),
                DB::raw("'receipt' as `source_type`"),
                'receipts.id as source_id',
                DB::raw("'receipt' as `category`"),
                DB::raw("'Penerimaan' as `transaction_type`"),
                'receipts.transaction_date as transaction_date',
                'receipts.receipt_number as reference',
                DB::raw("CONCAT('Penerimaan: ', `receipts`.`receipt_number`) as `description`"),
                'receipts.branch_id as branch_id',
                'receipts.accountable_type as accountable_type',
                'receipts.accountable_id as accountable_id',
                'receipts.gross_amount as amount',
                'receipts.status as status',
                DB::raw("CASE WHEN `receipts`.`status` = 'matched' THEN 1 ELSE 0 END as `is_matched`"),
                'receipts.created_at as created_at',
                'receipts.updated_at as updated_at',
            ]);

        // $expenses = DB::table('account_transactions')
        //     ->join('transaction_types', 'transaction_types.id', '=', 'account_transactions.transaction_types')
        //     ->whereNull('account_transactions.deleted_at')
        //     ->whereIn('transaction_types.category', ['expense', 'transfer'])
        //     ->select([
        //         DB::raw("CONCAT('expense-', `account_transactions`.`id`) as `id`"),
        //         DB::raw("'expense' as `source_type`"),
        //         'account_transactions.id as source_id',
        //         'transaction_types.category as category',
        //         'transaction_types.type_name as transaction_type',
        //         'account_transactions.transaction_date as transaction_date',
        //         'account_transactions.reference as reference',
        //         'account_transactions.description as description',
        //         DB::raw('NULL as branch_id'),
        //         'account_transactions.accountable_type as accountable_type',
        //         'account_transactions.accountable_id as accountable_id',
        //         DB::raw('CASE WHEN `account_transactions`.`debit` > 0 THEN `account_transactions`.`debit` ELSE `account_transactions`.`credit` END as amount'),
        //         DB::raw('NULL as status'),
        //         'account_transactions.is_matched as is_matched',
        //         'account_transactions.created_at as created_at',
        //         'account_transactions.updated_at as updated_at',
        //     ]);

        // return $receipts->unionAll($expenses)
        //                ->unionAll($transfers);  
        return $receipts;
    }
}
