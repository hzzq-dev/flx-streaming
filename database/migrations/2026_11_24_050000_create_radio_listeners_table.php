<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_listeners', function (Blueprint $table) {
            $table->id();
            $table->string('listener_key', 100);
            $table->foreignId('radio_station_id')->constrained('radio_stations')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_seen_at')->index();
            $table->timestamps();

            $table->unique(['listener_key', 'radio_station_id']);
            $table->index(['radio_station_id', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_listeners');
    }
};
