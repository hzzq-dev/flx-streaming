<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hero_banners', 'jornal_count')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->unsignedTinyInteger('jornal_count')->default(0)->after('radio_ids');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hero_banners', 'jornal_count')) {
            Schema::table('hero_banners', function (Blueprint $table) {
                $table->dropColumn('jornal_count');
            });
        }
    }
};