<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_visits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('maintenance_schedule_id')->constrained('maintenance_schedules')->cascadeOnDelete();

            $table->date('visit_date');

            // The technician who actually performed this visit; may differ
            // from the schedule's default technician.
            $table->foreignId('technician_id')->nullable()->constrained('technicians')->nullOnDelete();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_visits');
    }
};
