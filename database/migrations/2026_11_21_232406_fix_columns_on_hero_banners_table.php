<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hero_banners', function (Blueprint $table) {
            if (! Schema::hasColumn('hero_banners', 'title')) {
                $table->string('title')->default('');
            }
            if (! Schema::hasColumn('hero_banners', 'headline')) {
                $table->string('headline')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'subtitle')) {
                $table->string('subtitle')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'highlight_label')) {
                $table->string('highlight_label')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'cta_label')) {
                $table->string('cta_label')->default('Mais detalhes');
            }
            if (! Schema::hasColumn('hero_banners', 'cta_url')) {
                $table->string('cta_url')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'footnote_top')) {
                $table->string('footnote_top')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'footnote_bottom')) {
                $table->string('footnote_bottom')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'background_image')) {
                $table->string('background_image')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'bg_color_from')) {
                $table->string('bg_color_from', 20)->default('#c2410c');
            }
            if (! Schema::hasColumn('hero_banners', 'bg_color_to')) {
                $table->string('bg_color_to', 20)->default('#18181b');
            }
            if (! Schema::hasColumn('hero_banners', 'video_ids')) {
                $table->json('video_ids')->nullable();
            }
            if (! Schema::hasColumn('hero_banners', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('hero_banners', 'sort_order')) {
                $table->integer('sort_order')->default(0);
            }
        });
    }

    public function down(): void
    {
        //
    }
};