<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('videos', function (Blueprint $table) {
        $table->boolean('hero_autoplay')->default(false)->after('is_featured');
        $table->string('trailer_url')->nullable()->after('video_url');
        $table->integer('hero_preview_seconds')->default(10)->after('hero_autoplay');
    });
}

public function down(): void
{
    Schema::table('videos', function (Blueprint $table) {
        $table->dropColumn(['hero_autoplay', 'trailer_url', 'hero_preview_seconds']);
    });
}
};
