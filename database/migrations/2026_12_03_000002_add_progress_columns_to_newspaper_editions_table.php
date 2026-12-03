<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newspaper_editions', function (Blueprint $table) {
            if (! Schema::hasColumn('newspaper_editions', 'total_pages')) {
                $table->unsignedSmallInteger('total_pages')->default(0)->after('pages_count');
            }
            if (! Schema::hasColumn('newspaper_editions', 'processed_pages')) {
                $table->unsignedSmallInteger('processed_pages')->default(0)->after('total_pages');
            }
            if (! Schema::hasColumn('newspaper_editions', 'progress_percent')) {
                $table->unsignedTinyInteger('progress_percent')->default(0)->after('processed_pages');
            }
            if (! Schema::hasColumn('newspaper_editions', 'progress_stage')) {
                $table->string('progress_stage', 100)->nullable()->after('progress_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('newspaper_editions', function (Blueprint $table) {
            $table->dropColumn(['total_pages', 'processed_pages', 'progress_percent', 'progress_stage']);
        });
    }
};
