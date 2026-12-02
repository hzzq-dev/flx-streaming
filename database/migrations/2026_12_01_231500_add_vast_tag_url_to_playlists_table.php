<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('playlists') && ! Schema::hasColumn('playlists', 'vast_tag_url')) {
            Schema::table('playlists', function (Blueprint $table) {
                $table->text('vast_tag_url')->nullable()->after('midroll_every_n_tracks');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('playlists') && Schema::hasColumn('playlists', 'vast_tag_url')) {
            Schema::table('playlists', function (Blueprint $table) {
                $table->dropColumn('vast_tag_url');
            });
        }
    }
};