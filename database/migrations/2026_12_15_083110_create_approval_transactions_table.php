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
        Schema::create('approval_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('approval_number')->unique();

            $table->morphs('transactionable', 'approval_transactionable_index');
            
            $table->string('approval_method')->index();
            $table->string('status')->index()->default('pending');
            
            $table->decimal('expected_amount', 15, 2)->nullable();
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->decimal('difference_amount', 15, 2)->nullable();

            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('cascade');
            $table->text('approval_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_transactions');
    }
};
