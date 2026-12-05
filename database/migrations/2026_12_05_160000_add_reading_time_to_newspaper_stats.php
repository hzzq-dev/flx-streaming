<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('newspaper_editions') && ! Schema::hasColumn('newspaper_editions', 'read_seconds')) {
            Schema::table('newspaper_editions', function (Blueprint $table) {
                $table->unsignedBigInteger('read_seconds')->default(0)->after('views_count');
            });
        }

        if (Schema::hasTable('newspaper_daily_stats') && ! Schema::hasColumn('newspaper_daily_stats', 'read_seconds')) {
            Schema::table('newspaper_daily_stats', function (Blueprint $table) {
                $table->unsignedBigInteger('read_seconds')->default(0)->after('views_count');
            });
        }

        if (! Schema::hasTable('newspaper_reader_daily_stats')) {
            Schema::create('newspaper_reader_daily_stats', function (Blueprint $table) {
                $table->id();
                $table->string('reader_key', 64);
                $table->date('date')->index();
                $table->unsignedBigInteger('read_seconds')->default(0);
                $table->timestamps();

                $table->unique(['reader_key', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('newspaper_reader_daily_stats');

        if (Schema::hasTable('newspaper_daily_stats') && Schema::hasColumn('newspaper_daily_stats', 'read_seconds')) {
            Schema::table('newspaper_daily_stats', function (Blueprint $table) {
                $table->dropColumn('read_seconds');
            });
        }

        if (Schema::hasTable('newspaper_editions') && Schema::hasColumn('newspaper_editions', 'read_seconds')) {
            Schema::table('newspaper_editions', function (Blueprint $table) {
                $table->dropColumn('read_seconds');
            });
        }
    }
};
