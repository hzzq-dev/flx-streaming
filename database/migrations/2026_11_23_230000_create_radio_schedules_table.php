<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radio_station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('program_name');
            $table->string('host_name')->nullable();
            // 0 = Domingo, 1 = Segunda, ..., 6 = Sábado; null = Todos os dias
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->string('start_time', 5); // formato HH:MM, ex.: 08:00
            $table->string('end_time', 5);   // formato HH:MM, ex.: 12:00
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_schedules');
    }
};