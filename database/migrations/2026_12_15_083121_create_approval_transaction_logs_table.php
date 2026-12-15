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
        Schema::create('approval_transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_transaction_id')->constrained('approval_transactions', indexName: 'approve_logs_approval_fk')->onDelete('cascade');
            $table->string('action');
            $table->string('old_state')->nullable();
            $table->string('new_state')->nullable();
            $table->enum('performed_by_type', ['user', 'system'])->default('user');
            $table->foreignId('performed_by')->constrained('users')->onDelete('cascade');
            $table->dateTime('performed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_transaction_logs');
    }
};
