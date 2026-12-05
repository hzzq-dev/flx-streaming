<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('newspaper_daily_stats')) {
            return;
        }

        Schema::create('newspaper_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('newspaper_edition_id')
                ->constrained('newspaper_editions')
                ->cascadeOnDelete();
            $table->date('date')->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->unique(['newspaper_edition_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newspaper_daily_stats');
    }
};
