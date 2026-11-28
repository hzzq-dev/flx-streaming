<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('radio_stations', 'banner_path')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->string('banner_path')->nullable()->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('radio_stations', 'banner_path')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->dropColumn('banner_path');
            });
        }
    }
};
