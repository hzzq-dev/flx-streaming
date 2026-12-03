<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hero_banners', function (Blueprint $table) {
            if (! Schema::hasColumn('hero_banners', 'display_seconds')) {
                $table->unsignedSmallInteger('display_seconds')->nullable()->after('sort_order');
            }
            if (! Schema::hasColumn('hero_banners', 'starts_at')) {
                $table->timestamp('starts_at')->nullable()->after('display_seconds');
            }
            if (! Schema::hasColumn('hero_banners', 'ends_at')) {
                $table->timestamp('ends_at')->nullable()->after('starts_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hero_banners', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['display_seconds', 'starts_at', 'ends_at'],
                fn (string $col) => Schema::hasColumn('hero_banners', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};