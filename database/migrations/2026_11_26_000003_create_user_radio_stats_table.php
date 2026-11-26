<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_radio_stats')) {
            Schema::create('user_radio_stats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('radio_station_id')->constrained('radio_stations')->cascadeOnDelete();
                $table->unsignedBigInteger('listen_seconds')->default(0);
                $table->timestamp('last_listened_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'radio_station_id']);
                $table->index(['user_id', 'listen_seconds']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_radio_stats');
    }
};
