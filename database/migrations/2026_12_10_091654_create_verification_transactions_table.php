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
        Schema::create('verification_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('verification_number')->unique();

            $table->morphs('transactionable', 'verification_transactionable_index');
            
            $table->string('verification_method')->index();
            $table->string('status')->index()->default('pending');

            $table->decimal('expected_amount', 15, 2)->nullable();
            $table->decimal('verified_amount', 15, 2)->nullable();
            $table->decimal('difference_amount', 15, 2)->nullable();

            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('cascade');
            $table->text('verification_note')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verification_transactions');
    }
};
