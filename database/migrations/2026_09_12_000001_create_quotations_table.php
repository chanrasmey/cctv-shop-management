<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();

            $table->string('quotation_no')->unique();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->date('quotation_date');
            $table->date('valid_until')->nullable();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            /*
             * Draft: still being prepared, editable.
             * Sent: shared with the customer, editable (re-send after edits).
             * Accepted / Rejected: customer's decision, locked.
             * Expired: past valid_until, still visible but not actionable.
             */
            $table->enum('status', [
                'Draft',
                'Sent',
                'Accepted',
                'Rejected',
                'Expired',
            ])->default('Draft');

            $table->text('remark')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('quotation_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
