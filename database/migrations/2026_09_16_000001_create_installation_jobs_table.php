<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installation_jobs', function (Blueprint $table) {
            $table->id();

            $table->string('job_no')->unique();

            /*
             * A job can originate from an accepted Quotation (the
             * normal path) or be created directly for ad-hoc/warranty
             * work with no prior quote - hence nullable.
             */
            $table->foreignId('quotation_id')
                ->nullable()
                ->constrained('quotations')
                ->nullOnDelete();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('technician_id')
                ->nullable()
                ->constrained('technicians')
                ->nullOnDelete();

            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->date('completed_date')->nullable();

            $table->text('address')->nullable();
            $table->text('description')->nullable();

            $table->enum('status', [
                'Scheduled',
                'In Progress',
                'Completed',
                'Cancelled',
            ])->default('Scheduled');

            $table->text('remark')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('scheduled_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_jobs');
    }
};
