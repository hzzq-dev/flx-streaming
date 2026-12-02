<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'privacy_policy_html')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->longText('privacy_policy_html')->nullable()->after('footer_settings');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'privacy_policy_html')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn('privacy_policy_html');
            });
        }
    }
};
