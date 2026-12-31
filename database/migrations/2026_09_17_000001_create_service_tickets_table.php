<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_tickets', function (Blueprint $table) {
            $table->id();

            $table->string('ticket_no')->unique();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            /*
             * Optional link back to the installation this ticket
             * concerns (e.g. "camera 3 stopped working"). Nullable
             * because a ticket can also be raised for something with
             * no tracked prior job.
             */
            $table->foreignId('installation_job_id')
                ->nullable()
                ->constrained('installation_jobs')
                ->nullOnDelete();

            $table->foreignId('technician_id')
                ->nullable()
                ->constrained('technicians')
                ->nullOnDelete();

            $table->string('subject');
            $table->text('description')->nullable();

            $table->enum('priority', ['Low', 'Medium', 'High', 'Urgent'])
                ->default('Medium');

            $table->enum('status', [
                'Open',
                'In Progress',
                'Resolved',
                'Closed',
            ])->default('Open');

            $table->date('reported_date');
            $table->date('resolved_date')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->text('remark')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('priority');
            $table->index('reported_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_tickets');
    }
};
