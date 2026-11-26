<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hero_banners', 'hero_shadow')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->string('hero_shadow', 20)->nullable()->after('is_active');
            });
        }

        if (! Schema::hasColumn('videos', 'hero_shadow')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->string('hero_shadow', 20)->nullable()->after('hero_preview_seconds');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hero_banners', 'hero_shadow')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->dropColumn('hero_shadow');
            });
        }

        if (Schema::hasColumn('videos', 'hero_shadow')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->dropColumn('hero_shadow');
            });
        }
    }
};
