<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newspaper_editions', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('slug')->unique();
            $table->date('edition_date')->index();
            $table->string('pdf_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('pages_dir')->nullable();
            $table->unsignedSmallInteger('pages_count')->default(0);
            $table->string('status', 20)->default('published')->index();
            $table->text('processing_error')->nullable();
            $table->boolean('allow_download')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newspaper_editions');
    }
};
