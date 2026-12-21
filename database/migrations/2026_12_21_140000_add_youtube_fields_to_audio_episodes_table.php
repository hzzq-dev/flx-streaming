<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audio_episodes', function (Blueprint $table) {
            if (! Schema::hasColumn('audio_episodes', 'source_type')) {
                $table->string('source_type', 20)->default('file')->after('cover_path');
            }
            if (! Schema::hasColumn('audio_episodes', 'youtube_url')) {
                $table->string('youtube_url', 255)->nullable()->after('audio_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audio_episodes', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('audio_episodes', 'source_type')) {
                $cols[] = 'source_type';
            }
            if (Schema::hasColumn('audio_episodes', 'youtube_url')) {
                $cols[] = 'youtube_url';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
