<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'ad_radio_middle_banner_code')) {
                $table->longText('ad_radio_middle_banner_code')->nullable()->after('ad_radio_banner_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (Schema::hasColumn('site_settings', 'ad_radio_middle_banner_code')) {
                $table->dropColumn('ad_radio_middle_banner_code');
            }
        });
    }
};