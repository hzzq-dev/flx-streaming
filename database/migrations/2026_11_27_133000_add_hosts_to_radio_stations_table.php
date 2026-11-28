<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('radio_stations', 'hosts')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->json('hosts')->nullable()->after('accent_color');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('radio_stations', 'hosts')) {
            Schema::table('radio_stations', function (Blueprint $table) {
                $table->dropColumn('hosts');
            });
        }
    }
};
