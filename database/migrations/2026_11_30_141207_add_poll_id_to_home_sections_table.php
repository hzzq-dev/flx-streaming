<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_sections', function (Blueprint $table) {
            if (! Schema::hasColumn('home_sections', 'poll_id')) {
                $table->foreignId('poll_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('polls')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('home_sections', function (Blueprint $table) {
            if (Schema::hasColumn('home_sections', 'poll_id')) {
                $table->dropConstrainedForeignId('poll_id');
            }
        });
    }
};
