<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('radio_hourly_stats')) {
            Schema::create('radio_hourly_stats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radio_station_id')->constrained('radio_stations')->cascadeOnDelete();
                $table->date('stat_date');
                $table->unsignedTinyInteger('hour'); // 0..23
                $table->unsignedInteger('unique_listeners')->default(0);
                $table->unsignedInteger('peak_listeners')->default(0);
                $table->unsignedInteger('plays_count')->default(0);
                $table->timestamps();

                $table->unique(['radio_station_id', 'stat_date', 'hour'], 'radio_hourly_station_date_hour_unique');
                $table->index(['stat_date', 'hour'], 'radio_hourly_date_hour_idx');
            });
        }

        if (! Schema::hasTable('radio_hourly_listener_hits')) {
            Schema::create('radio_hourly_listener_hits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('radio_station_id');
                $table->date('stat_date');
                $table->unsignedTinyInteger('hour');
                $table->string('listener_key', 100);

                $table->unique(
                    ['radio_station_id', 'stat_date', 'hour', 'listener_key'],
                    'radio_hourly_hit_unique'
                );
                $table->index('stat_date', 'radio_hourly_hit_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_hourly_listener_hits');
        Schema::dropIfExists('radio_hourly_stats');
    }
};
