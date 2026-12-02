<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('playlists')) {
            Schema::table('playlists', function (Blueprint $table) {
                if (! Schema::hasColumn('playlists', 'hero_bg_type')) {
                    $table->string('hero_bg_type', 20)->default('gradient')->after('accent_color');
                }
                if (! Schema::hasColumn('playlists', 'hero_bg_color_start')) {
                    $table->string('hero_bg_color_start', 30)->nullable()->after('hero_bg_type');
                }
                if (! Schema::hasColumn('playlists', 'hero_bg_color_end')) {
                    $table->string('hero_bg_color_end', 30)->nullable()->after('hero_bg_color_start');
                }
                if (! Schema::hasColumn('playlists', 'hero_bg_image')) {
                    $table->string('hero_bg_image')->nullable()->after('hero_bg_color_end');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('playlists')) {
            Schema::table('playlists', function (Blueprint $table) {
                $cols = array_filter(
                    ['hero_bg_type', 'hero_bg_color_start', 'hero_bg_color_end', 'hero_bg_image'],
                    fn (string $col) => Schema::hasColumn('playlists', $col)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};