<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('sort_order');
            $table->unsignedBigInteger('watch_seconds')->default(0)->after('views_count');
        });

        Schema::create('active_viewers', function (Blueprint $table) {
            $table->string('visitor_id', 64)->primary();
            $table->foreignId('video_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_watching')->default(false);
            $table->timestamp('last_seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_viewers');

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['views_count', 'watch_seconds']);
        });
    }
};