<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'theme_settings')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->json('theme_settings')->nullable()->after('looker_api_token');
            });
        }

        if (! Schema::hasColumn('home_sections', 'icon')) {
            Schema::table('home_sections', function (Blueprint $table) {
                $table->string('icon', 32)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'theme_settings')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn('theme_settings');
            });
        }

        if (Schema::hasColumn('home_sections', 'icon')) {
            Schema::table('home_sections', function (Blueprint $table) {
                $table->dropColumn('icon');
            });
        }
    }
};
