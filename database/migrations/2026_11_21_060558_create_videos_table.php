<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('videos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('category_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->string('slug')->unique();
        $table->text('description')->nullable();
        $table->string('video_url'); // URL do MP4 no Cloudflare R2
        $table->string('poster_url')->nullable(); // Capa vertical (ex: 300x450)
        $table->string('backdrop_url')->nullable(); // Banner horizontal (ex: 1280x720)
        $table->string('duration')->nullable(); // Ex: "12 min"
        $table->string('ad_format')->default('VIDEO 1'); // Valor de cust_params=FORMATOS no GAM
        $table->boolean('is_featured')->default(false); // Destaque no topo da Home
        $table->boolean('is_published')->default(true);
        $table->integer('sort_order')->default(0);
        $table->timestamps();
    });
}
};
