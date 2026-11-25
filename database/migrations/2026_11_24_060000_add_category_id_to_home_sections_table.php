<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('home_sections', 'category_id')) {
            Schema::table('home_sections', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('type')
                    ->constrained('categories')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('home_sections', 'category_id')) {
            Schema::table('home_sections', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }
    }
};
