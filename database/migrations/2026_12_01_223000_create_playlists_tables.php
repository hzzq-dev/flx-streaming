<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('playlists')) {
            Schema::create('playlists', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('cover_path')->nullable();
                $table->string('accent_color', 20)->nullable()->default('#e50914');
                $table->boolean('is_published')->default(true);
                $table->integer('sort_order')->default(0);
                $table->boolean('enable_preroll')->default(true);
                $table->boolean('enable_midroll')->default(true);
                $table->unsignedInteger('midroll_every_n_tracks')->default(2);
                $table->unsignedBigInteger('plays_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('playlist_tracks')) {
            Schema::create('playlist_tracks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('playlist_id')
                    ->constrained('playlists')
                    ->cascadeOnDelete();
                $table->string('title');
                $table->string('artist')->nullable();
                $table->string('cover_path')->nullable();
                $table->string('audio_file')->nullable();
                $table->string('audio_url')->nullable();
                $table->string('duration', 20)->nullable();
                $table->boolean('is_ai_generated')->default(false);
                $table->string('ai_tool', 100)->nullable();
                $table->string('ecad_notes', 255)->nullable();
                $table->boolean('is_published')->default(true);
                $table->integer('sort_order')->default(0);
                $table->unsignedBigInteger('plays_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('playlist_tracks');
        Schema::dropIfExists('playlists');
    }
};