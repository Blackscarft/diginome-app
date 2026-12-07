<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('restrict');
            $table->string('receipt_number')->unique()->index(); // Unique receipt number for each receipt, indexed for faster lookups
            $table->string('settlement_number')->unique()->index(); // Unique settlement number for each receipt, indexed for faster lookups
            
            $table->enum('payment_method', ['cash', 'transfer', 'fintech','goods']); // Define the possible payment methods
            $table->morphs('accountable'); // Polymorphic relationship to link receipts to various models (e.g., CashAccounts, BankAccounts, FintechAccounts, AssetAccounts, etc.)
            
            $table->decimal('gross_amount', 15, 2);
            $table->string('status');
            
            // external identifiers for integration with external systems
            $table->integer('external_receipt_id')->nullable()->index(); // Optional external receipt ID for integration with external systems
            $table->integer('external_branch_id')->nullable()->index(); // Optional external branch ID for integration with external systems
            $table->integer('external_accountable_id')->nullable()->index()->comment('Identifier for the payment account in the external system (e.g., CashAccount, BankAccount, FintechAccount, AssetAccount, etc.). [ID akun pembayaran]'); // Identifier for the payment account in the external system (e.g., CashAccount, BankAccount, FintechAccount, AssetAccount, etc.)

            $table->timestamps();
            $table->softDeletes(); // Soft delete column to allow for soft deletion of receipts
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
