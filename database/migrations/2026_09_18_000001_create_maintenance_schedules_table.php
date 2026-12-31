<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();

            $table->string('schedule_no')->unique();

            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('installation_job_id')->nullable()->constrained('installation_jobs')->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('technicians')->nullOnDelete();

            $table->enum('frequency', ['Monthly', 'Quarterly', 'Semi-Annually', 'Annually'])->default('Quarterly');

            $table->date('start_date');
            $table->date('next_due_date');
            $table->date('last_visit_date')->nullable();

            $table->enum('status', ['Active', 'Paused', 'Cancelled'])->default('Active');

            $table->text('description')->nullable();
            $table->text('remark')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('next_due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_schedules');
    }
};
