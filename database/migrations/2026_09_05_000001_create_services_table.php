<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();

            $table->string('service_code')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            /*
             * Simple category label rather than a full relation -
             * consistent with keeping this catalog lightweight until
             * real usage shows a need for a dedicated table.
             */
            $table->string('category')->nullable();

            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->boolean('status')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
