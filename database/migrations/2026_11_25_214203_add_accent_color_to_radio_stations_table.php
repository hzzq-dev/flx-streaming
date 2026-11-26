<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('radio_stations', 'accent_color')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->string('accent_color', 20)->nullable()->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('radio_stations', 'accent_color')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->dropColumn('accent_color');
            });
        }
    }
};