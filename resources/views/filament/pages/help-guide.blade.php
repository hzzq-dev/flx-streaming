<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- 1. Conversão MP4 -> HLS --}}
        <x-filament::section heading="1. Converter MP4 para HLS (.m3u8)" description="Ideal para vídeos longos no Cloudflare R2.">
            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-300" x-data="{ copied: false }">
                <p>Rode este comando com o <strong>FFmpeg</strong> na pasta do vídeo (gera <code>index.m3u8</code> + segmentos <code>.ts</code> sem reencodar):</p>

                <pre class="p-3 rounded-lg bg-gray-900 text-gray-100 text-xs overflow-x-auto"><code>ffmpeg -i video.mp4 -codec: copy -start_number 0 -hls_time 6 -hls_list_size 0 -f hls index.m3u8</code></pre>

                <x-filament::button
                    size="xs"
                    color="gray"
                    x-on:click="navigator.clipboard.writeText('ffmpeg -i video.mp4 -codec: copy -start_number 0 -hls_time 6 -hls_list_size 0 -f hls index.m3u8'); copied = true; setTimeout(() => copied = false, 2000)"
                >
                    <span x-text="copied ? 'Copiado!' : 'Copiar comando FFmpeg'"></span>
                </x-filament::button>

                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Depois, suba a pasta inteira (<code>index.m3u8</code> + todos os <code>.ts</code>) para o R2 e cole a URL do <code>index.m3u8</code> no campo de vídeo.
                </p>
            </div>
        </x-filament::section>

        {{-- 2. CORS do Cloudflare R2 --}}
        <x-filament::section heading="2. CORS no Cloudflare R2" description="Obrigatório para reprodução HLS (.m3u8).">
            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-300" x-data="{ copied: false }">
                <p>No painel da Cloudflare, vá em <strong>R2 &rsaquo; Bucket &rsaquo; Settings &rsaquo; CORS Policy</strong> e cole:</p>

                <pre class="p-3 rounded-lg bg-gray-900 text-gray-100 text-xs overflow-x-auto"><code>[
  {
    "AllowedOrigins": ["https://flx.xyz.br"],
    "AllowedMethods": ["GET", "HEAD"],
    "AllowedHeaders": ["*"],
    "MaxAgeSeconds": 3600
  }
]</code></pre>

                <x-filament::button
                    size="xs"
                    color="gray"
                    x-on:click="navigator.clipboard.writeText(JSON.stringify([{AllowedOrigins:['https://flx.xyz.br'],AllowedMethods:['GET','HEAD'],AllowedHeaders:['*'],MaxAgeSeconds:3600}], null, 2)); copied = true; setTimeout(() => copied = false, 2000)"
                >
                    <span x-text="copied ? 'Copiado!' : 'Copiar JSON CORS'"></span>
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- 3. Anúncios VAST & Mid-roll (VMAP) --}}
        <x-filament::section heading="3. Anúncios Pré-roll e Mid-roll (VMAP)" description="Monetização via Google Ad Manager.">
            <ul class="list-disc pl-5 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                <li><strong>Pré-roll automático:</strong> se o campo <em>Intervalos Mid-roll</em> ficar vazio, o player chama a tag VAST padrão no início do vídeo.</li>
                <li><strong>Mid-roll automático:</strong> preencha os tempos separados por vírgula no formato <code>HH:MM:SS</code> (ex.: <code>00:05:00, 00:15:00</code>). O sistema gera o XML em <code>/vmap/{slug}.xml</code>.</li>
                <li><strong>Dica GAM:</strong> mantenha pelo menos <strong>2 criativos ativos</strong> no item de linha e revise o <em>Limite de frequência</em> para evitar que o mid-roll retorne VAST vazio.</li>
                <li><strong>Vídeos do YouTube:</strong> anúncios VAST/VMAP do GAM são desativados automaticamente.</li>
            </ul>
        </x-filament::section>

        {{-- 4. Legendas WebVTT --}}
        <x-filament::section heading="4. Legendas (.vtt)" description="Formato aceito pelo botão CC do player.">
            <div class="space-y-2 text-sm text-gray-600 dark:text-gray-300">
                <p>O arquivo precisa estar em <strong>WebVTT (.vtt)</strong>, começando sempre com <code>WEBVTT</code> na primeira linha:</p>

                <pre class="p-3 rounded-lg bg-gray-900 text-gray-100 text-xs overflow-x-auto"><code>WEBVTT

00:00:01.000 --> 00:00:04.500
Bem-vindo ao Fluxo Streaming.

00:00:05.000 --> 00:00:08.000
Esta é uma legenda de exemplo.</code></pre>
            </div>
        </x-filament::section>

        {{-- 5. Imagens, Séries e Episódios --}}
        <x-filament::section heading="5. Capas, Séries e 'A seguir'" description="Padrões visuais e organização do catálogo.">
            <ul class="list-disc pl-5 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                <li><strong>Capa Vertical (Poster):</strong> proporção <code>2:3</code> (ex.: 600&times;900 px, até 2 MB).</li>
                <li><strong>Banner Horizontal (Backdrop):</strong> proporção <code>16:9</code> (ex.: 1920&times;1080 px, até 4 MB).</li>
                <li><strong>Logo do Programa:</strong> PNG ou WebP com fundo transparente (até 2 MB).</li>
                <li><strong>Séries:</strong> cadastre em <em>Séries</em>, vincule os vídeos informando <em>Temporada</em> e <em>Episódio</em>. A página pública fica em <code>/serie/{slug}</code> e o <strong>"A seguir"</strong> pula automaticamente para o próximo episódio.</li>
            </ul>
        </x-filament::section>

        {{-- 6. SEO e Manutenção Rápida --}}
        <x-filament::section heading="6. SEO e Comandos Úteis (SSH)" description="Links públicos e limpeza de cache.">
            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-300" x-data="{ copied: false }">
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Sitemap XML:</strong> <a href="{{ route('sitemap') }}" target="_blank" class="text-primary-600 underline">/sitemap.xml</a></li>
                    <li><strong>Página de Busca:</strong> <a href="{{ route('search') }}" target="_blank" class="text-primary-600 underline">/buscar</a></li>
                </ul>

                <p class="pt-1"><strong>Limpar cache após alterações no servidor:</strong></p>
                <pre class="p-3 rounded-lg bg-gray-900 text-gray-100 text-xs overflow-x-auto"><code>cd /home/u652610646/domains/flx.xyz.br/public_html && /opt/alt/php85/usr/bin/php artisan optimize:clear</code></pre>

                <x-filament::button
                    size="xs"
                    color="gray"
                    x-on:click="navigator.clipboard.writeText('cd /home/u652610646/domains/flx.xyz.br/public_html && /opt/alt/php85/usr/bin/php artisan optimize:clear'); copied = true; setTimeout(() => copied = false, 2000)"
                >
                    <span x-text="copied ? 'Copiado!' : 'Copiar comando SSH'"></span>
                </x-filament::button>
            </div>
        </x-filament::section>

    </div>
</x-filament-panels::page>