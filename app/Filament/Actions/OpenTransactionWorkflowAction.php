<?php

namespace App\Filament\Actions;

use App\Filament\Pages\TransactionWorkflow;
use App\Models\ApprovalTransaction;
use App\Models\ReconciliationMatch;
use App\Models\VerificationTransaction;
use App\Workflows\TransactionTypeResolver;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Factory untuk action "Buka Workflow" yang selalu mengarah ke satu halaman
 * TransactionWorkflow. Action disembunyikan jika tipe transaksi tidak
 * didukung oleh resolver (whitelist).
 */
class OpenTransactionWorkflowAction
{
    public static function urlFor(Model $record): ?string
    {
        $alias = app(TransactionTypeResolver::class)->aliasFor($record::class);

        if ($alias === null) {
            return null;
        }

        return TransactionWorkflow::getUrl([
            'type' => $alias,
            'record' => $record->getKey(),
        ]);
    }

    /**
     * Untuk tabel/halaman yang record-nya langsung transaksi sumber (Receipt).
     */
    public static function make(): Action
    {
        return Action::make('openTransactionWorkflow')
            ->label('Buka Workflow')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->visible(fn (Model $record): bool => static::urlFor($record) !== null)
            ->url(fn (Model $record): ?string => static::urlFor($record));
    }

    /**
     * Untuk tabel/halaman verifikasi: buka transaksi sumber dari relasi polymorphic.
     */
    public static function makeFromVerification(): Action
    {
        return Action::make('openTransactionWorkflow')
            ->label('Buka Workflow')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->visible(function (VerificationTransaction $record): bool {
                $transaction = $record->transactionable;

                return $transaction !== null && static::urlFor($transaction) !== null;
            })
            ->url(function (VerificationTransaction $record): ?string {
                $transaction = $record->transactionable;

                return $transaction ? static::urlFor($transaction) : null;
            });
    }

    /**
     * Untuk tabel persetujuan: buka transaksi sumber dari relasi polymorphic.
     */
    public static function makeFromApproval(): Action
    {
        return Action::make('openTransactionWorkflow')
            ->label('Buka Workflow')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->visible(function (ApprovalTransaction $record): bool {
                $transaction = $record->transactionable;

                return $transaction !== null && static::urlFor($transaction) !== null;
            })
            ->url(function (ApprovalTransaction $record): ?string {
                $transaction = $record->transactionable;

                return $transaction ? static::urlFor($transaction) : null;
            });
    }

    /**
     * Untuk tabel pencocokan rekonsiliasi: arahkan ke transaksi sumber
     * (Receipt), bukan ke AccountTransaction mutasi bank.
     */
    public static function makeFromMatch(): Action
    {
        return Action::make('openTransactionWorkflow')
            ->label('Buka Workflow')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->visible(function (ReconciliationMatch $record): bool {
                $transaction = $record->transactionable;

                return $transaction !== null && static::urlFor($transaction) !== null;
            })
            ->url(function (ReconciliationMatch $record): ?string {
                $transaction = $record->transactionable;

                return $transaction ? static::urlFor($transaction) : null;
            });
    }
}
