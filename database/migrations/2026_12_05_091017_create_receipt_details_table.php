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
        Schema::create('receipt_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->onDelete('cascade'); // Cascade delete to remove receipt details when the parent receipt is deleted
            $table->string('donor_snapshot_name');
            $table->decimal('amount', 15, 2);
            
            // Foreign key to campaign
            $table->foreignId('fund_source_id')->constrained('fund_sources')->onDelete('restrict'); // Prevent deletion of fund sources if they are still referenced in receipt details
            
            $table->integer('external_receipt_detail_id')->nullable()->index(); // Optional external receipt detail ID for integration with external systems
            $table->integer('external_donor_id')->nullable()->index(); // Optional external donor ID for integration with external systems
            $table->integer('external_fund_source_id')->nullable()->index(); // Optional external fund source ID for integration with external systems

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_details');
    }
};
