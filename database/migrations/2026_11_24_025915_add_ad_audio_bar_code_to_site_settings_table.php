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
        if (! Schema::hasColumn('site_settings', 'ad_audio_bar_code')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->text('ad_audio_bar_code')->nullable()->after('ad_home_banner_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'ad_audio_bar_code')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn('ad_audio_bar_code');
            });
        }
    }
};
