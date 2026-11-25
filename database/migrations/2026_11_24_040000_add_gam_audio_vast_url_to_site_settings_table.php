<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'gam_audio_vast_url')) {
            Schema::table('site_settings', function (Blueprint $table) {$table->text('gam_audio_vast_url')->nullable()->after('gam_vast_ad_unit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'gam_audio_vast_url')) {
            Schema::table('site_settings', function (Blueprint $table) {$table->dropColumn('gam_audio_vast_url');
            });
        }
    }
};
