<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable(); // upload ou URL
            $table->string('stream_url')->nullable(); // stream ao vivo (MP3/AAC/HLS)
            $table->string('live_format')->default('stream'); // stream | hls | mp3
            $table->boolean('is_live_enabled')->default(true);
            $table->boolean('is_published')->default(false);
            $table->integer('sort_order')->default(0);
            $table->unsignedBigInteger('plays_count')->default(0);
            $table->timestamps();
        });

        Schema::create('audio_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radio_station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('audio_path')->nullable(); // upload de arquivo de áudio ou URL
            $table->string('duration')->nullable(); // ex.: 00:42:15
            $table->boolean('is_published')->default(false);
            $table->integer('sort_order')->default(0);
            $table->unsignedBigInteger('plays_count')->default(0);
            $table->timestamps();
        });

        Schema::create('audio_prerolls', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // nome da campanha / anunciante
            $table->string('audio_path'); // arquivo MP3/AAC/OGG ou URL do pre-roll
            $table->string('click_url')->nullable(); // link opcional ao clicar no anúncio
            $table->foreignId('radio_station_id')
                ->nullable()
                ->constrained('radio_stations')
                ->nullOnDelete(); // null = pre-roll global para qualquer emissora
            $table->string('target_type')->default('all'); // all | live_stream | episodes
            $table->unsignedInteger('cooldown_minutes')->default(0); // 0 = toda vez, >0 = intervalo por sessão/listener
            $table->boolean('is_skippable')->default(false);
            $table->unsignedInteger('skip_after_seconds')->default(5);
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_prerolls');
        Schema::dropIfExists('audio_episodes');
        Schema::dropIfExists('radio_stations');
    }
};