<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quotation_id')
                ->constrained('quotations')
                ->cascadeOnDelete();

            /*
             * A quotation line is either a Product (hardware, e.g. a
             * camera) or a Service (labor, e.g. installation) - never
             * both. item_type disambiguates which foreign key is in
             * use, since both are nullable.
             */
            $table->enum('item_type', ['product', 'service']);

            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();

            $table->foreignId('service_id')
                ->nullable()
                ->constrained('services')
                ->nullOnDelete();

            /*
             * Snapshot of the item's name at quote time, so the
             * quotation still reads correctly even if the underlying
             * product/service is later renamed or deleted.
             */
            $table->string('description');

            $table->decimal('qty', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_details');
    }
};
