<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_banners', function (Blueprint $table) {
            $table->id();$table->string('title');                         // Ex: "Especial de Terror"
            $table->string('headline')->nullable();          // Ex: "Maratona 100% Gratuita"
            $table->string('subtitle')->nullable();          // Ex: "em filmes selecionados"
            $table->string('highlight_label')->nullable();   // Ex: "Coleção da Semana" (texto pequeno em destaque)
            $table->string('cta_label')->default('Mais detalhes');$table->string('cta_url')->nullable();           // Ex: /#cat-filmes ou link externo
            $table->string('footnote_top')->nullable();      // Ex: "Disponível por tempo limitado"
            $table->string('footnote_bottom')->nullable();   // Ex: "Verifique a classificação etária"
            $table->string('background_image')->nullable();  // Imagem de fundo opcional$table->string('bg_color_from', 20)->default('#c2410c');
            $table->string('bg_color_to', 20)->default('#18181b');
            $table->json('video_ids')->nullable();           // Até 3 vídeos para os cards verticais da direita
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_banners');
    }
};