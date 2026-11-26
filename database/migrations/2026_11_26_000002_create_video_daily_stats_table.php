<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('video_daily_stats')) {
            Schema::create('video_daily_stats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
                $table->date('date')->index();
                $table->unsignedBigInteger('views_count')->default(0);
                $table->unsignedBigInteger('watch_seconds')->default(0);
                $table->timestamps();

                $table->unique(['video_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('video_daily_stats');
    }
};
