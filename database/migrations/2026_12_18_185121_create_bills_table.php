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
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('bill_date');

            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_address', 500)->nullable();
            $table->string('customer_gstin', 15)->nullable();

            $table->boolean('is_gst_bill')->default(true);
            $table->boolean('is_inter_state')->default(false);
            $table->boolean('prices_include_gst')->default(true);

            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('round_off', 8, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            $table->text('notes')->nullable();
            // Copy of the shop details at the time of billing, so old bills never change.
            $table->json('seller_details')->nullable();
            // Which sections are printed on the bill (checkboxes).
            $table->json('options')->nullable();
            // Extra fields defined in Bill Settings, e.g. [{"label":"Vehicle No","value":"..."}].
            $table->json('custom_fields')->nullable();

            $table->string('status')->default('active'); // active, cancelled
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index('bill_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
