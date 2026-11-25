<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_video_lists', function (Blueprint $table) {$table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();$table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // favorite \vert{} watch_later \vert{} hidden$table->timestamps();

            $table->unique(['user_id', 'video_id', 'type']);$table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_video_lists');
    }
};