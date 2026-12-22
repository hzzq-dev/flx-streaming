<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hero_banners', 'text_scale')) {
            Schema::table('hero_banners', function (Blueprint $table): void {
                $table->unsignedSmallInteger('text_scale')->default(100)->after('subtitle');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hero_banners', 'text_scale')) {
            Schema::table('hero_banners', function (Blueprint $table): void {
                $table->dropColumn('text_scale');
            });
        }
    }
};
