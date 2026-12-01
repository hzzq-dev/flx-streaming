<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            if (! Schema::hasColumn('polls', 'card_bg_color')) {
                $table->string('card_bg_color', 32)->nullable()->after('ends_at');
            }
            if (! Schema::hasColumn('polls', 'card_border_color')) {
                $table->string('card_border_color', 32)->nullable()->after('card_bg_color');
            }
            if (! Schema::hasColumn('polls', 'option_bg_color')) {
                $table->string('option_bg_color', 32)->nullable()->after('card_border_color');
            }
            if (! Schema::hasColumn('polls', 'option_hover_bg_color')) {
                $table->string('option_hover_bg_color', 32)->nullable()->after('option_bg_color');
            }
            if (! Schema::hasColumn('polls', 'option_text_color')) {
                $table->string('option_text_color', 32)->nullable()->after('option_hover_bg_color');
            }
            if (! Schema::hasColumn('polls', 'progress_bar_color')) {
                $table->string('progress_bar_color', 32)->nullable()->after('option_text_color');
            }
        });

        Schema::table('poll_options', function (Blueprint $table) {
            if (! Schema::hasColumn('poll_options', 'image_path')) {
                $table->string('image_path')->nullable()->after('label');
            }
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            foreach ([
                'card_bg_color',
                'card_border_color',
                'option_bg_color',
                'option_hover_bg_color',
                'option_text_color',
                'progress_bar_color',
            ] as $col) {
                if (Schema::hasColumn('polls', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('poll_options', function (Blueprint $table) {
            if (Schema::hasColumn('poll_options', 'image_path')) {
                $table->dropColumn('image_path');
            }
        });
    }
};
