<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hero_banners', 'radio_ids')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->json('radio_ids')->nullable()->after('video_ids');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hero_banners', 'radio_ids')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->dropColumn('radio_ids');
            });
        }
    }
};
