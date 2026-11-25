<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('ga_measurement_id')->nullable();
            $table->boolean('ads_enabled')->default(true);
            $table->string('gam_vast_ad_unit')->default('/269222276/fluxo');
            $table->longText('ads_head_code')->nullable();
            $table->longText('ad_watch_sidebar_code')->nullable();
            $table->longText('ad_home_banner_code')->nullable();
            $table->longText('custom_head_scripts')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};