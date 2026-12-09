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
        Schema::create('reconciliation_matches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('account_transaction_id')->constrained('account_transactions')->onDelete('cascade');
            $table->foreignId('reconciliation_id')->constrained('reconciliations')->onDelete('cascade');
            
            $table->morphs('transactionable', 'recon_matches_transactionable_index');
            
            $table->decimal('matched_amount', 15, 2);

            $table->string('matching_type')->index();
            $table->string('matching_method')->index();

            $table->string('status')->default('pending');

            $table->foreignId('matched_by')->constrained('users')->onDelete('cascade');
            $table->dateTime('matched_at');

            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('cascade');
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reconciliation_matches');
    }
};
