<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AccountTransactionController;

Route::middleware('api.key')->group(function () {
    Route::get('/account-transactions', [AccountTransactionController::class, 'index']);
    Route::get('/account-transactions/unmatched-count', [AccountTransactionController::class, 'getCountUnmatchedRecords']);
    Route::post('/account-transactions/reconciliation-match', [AccountTransactionController::class, 'handleReconciliationMatchAndWorkflow']);
});