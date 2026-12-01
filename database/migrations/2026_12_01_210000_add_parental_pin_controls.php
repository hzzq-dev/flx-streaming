<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'requires_pin')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->boolean('requires_pin')->default(false)->after('is_active');
            });
        }

        if (Schema::hasTable('videos') && ! Schema::hasColumn('videos', 'requires_pin')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->boolean('requires_pin')->default(false)->after('is_live');
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'parental_pin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('parental_pin', 255)->nullable()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'requires_pin')) {
            Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('requires_pin'));
        }

        if (Schema::hasTable('videos') && Schema::hasColumn('videos', 'requires_pin')) {
            Schema::table('videos', fn (Blueprint $table) => $table->dropColumn('requires_pin'));
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'parental_pin')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('parental_pin'));
        }
    }
};
