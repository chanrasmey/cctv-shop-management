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
        Schema::create('stock_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->string('adjustment_no')->unique();
            $table->date('adjustment_date');
            $table->foreignId('product_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->enum('adjustment_type', ['Increase', 'Decrease']);
            $table->decimal('qty', 12, 2);
            $table->decimal('before_stock', 12, 2);
            $table->decimal('after_stock', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reason', 150);
            $table->text('remark')->nullable();
            $table->foreignId('created_by')
                ->constrained('users');
            $table->timestamps();

            $table->index('adjustment_no');
            $table->index('adjustment_date');
            $table->index('product_id');
            $table->index('adjustment_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
