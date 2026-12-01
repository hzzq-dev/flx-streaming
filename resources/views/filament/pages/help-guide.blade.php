<x-filament-panels::page>
    <style>
        .flx-help-wrap { display: flex; flex-direction: column; gap: 1.5rem; }
        .flx-help-grid { display: grid; grid-template-columns: 1fr; gap: 1.5rem; }
        @media (min-width: 1024px) {
            .flx-help-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .flx-help-span-2 { grid-column: span 2 / span 2; }
        }
        .flx-help-body { display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.875rem; line-height: 1.5; }
        .flx-help-pre {
            padding: 0.85rem 1rem;
            border-radius: 0.5rem;
            background: #111827;
            color: #f3f4f6;
            font-size: 0.78rem;
            overflow-x: auto;
            margin: 0;
        }
        .flx-help-list { list-style: disc; padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.875rem; line-height: 1.5; }
        .flx-help-note { font-size: 0.78rem; opacity: 0.75; }
    </style>

    <div x-data="{ tab: 'midia' }" class="flx-help-wrap">

        {{-- Barra de Abas --}}
        <x-filament::tabs label="Categorias da Central de Ajuda">
            <x-filament::tabs.item
                alpine-active="tab === 'midia'"
                x-on:click="tab = 'midia'"
                icon="heroicon-o-film"
            >
                Mídia & Player
            </x-filament::tabs.item>

            <x-filament::tabs.item
                alpine-active="tab === 'catalogo'"
                x-on:click="tab = 'catalogo'"
                icon="heroicon-o-squares-2x2"
            >
                Catálogo & Anúncios
            </x-filament::tabs.item>

            <x-filament::tabs.item
                alpine-active="tab === 'sistema'"
                x-on:click="tab = 'sistema'"
                icon="heroicon-o-shield-check"
            >
                Segurança & Sistema
            </x-filament::tabs.item>
        </x-filament::tabs>

        {{-- ABA 1: Mídia & Player --}}
        <div x-show="tab === 'midia'" x-cloak class="flx-help-grid">

            <x-filament::section heading="1. Converter MP4 para HLS (.m3u8)" description="Ideal para vídeos longos no Cloudflare R2.">
                <div class="flx-help-body" x-data="{ copied: false }">
                    <p>Rode este comando com o <strong>FFmpeg</strong> na pasta do vídeo (gera <code>index.m3u8</code> + segmentos <code>.ts</code> sem reencodar):</p>

                    <pre class="flx-help-pre"><code>ffmpeg -i video.mp4 -codec: copy -start_number 0 -hls_time 6 -hls_list_size 0 -f hls index.m3u8</code></pre>

                    <div>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            x-on:click="navigator.clipboard.writeText('ffmpeg -i video.mp4 -codec: copy -start_number 0 -hls_time 6 -hls_list_size 0 -f hls index.m3u8'); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-text="copied ? 'Copiado!' : 'Copiar comando FFmpeg'"></span>
                        </x-filament::button>
                    </div>

                    <p class="flx-help-note">
                        Depois, suba a pasta inteira (<code>index.m3u8</code> + todos os <code>.ts</code>) para o R2 e cole a URL do <code>index.m3u8</code> no campo de vídeo.
                    </p>
                </div>
            </x-filament::section>

            <x-filament::section heading="2. CORS no Cloudflare R2" description="Obrigatório para reprodução HLS (.m3u8).">
                <div class="flx-help-body" x-data="{ copied: false }">
                    <p>No painel da Cloudflare, vá em <strong>R2 &rsaquo; Bucket &rsaquo; Settings &rsaquo; CORS Policy</strong> e cole:</p>

                    <pre class="flx-help-pre"><code>[
  {
    "AllowedOrigins": ["https://flx.xyz.br"],
    "AllowedMethods": ["GET", "HEAD"],
    "AllowedHeaders": ["*"],
    "MaxAgeSeconds": 3600
  }
]</code></pre>

                    <div>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            x-on:click="navigator.clipboard.writeText(JSON.stringify([{AllowedOrigins:['https://flx.xyz.br'],AllowedMethods:['GET','HEAD'],AllowedHeaders:['*'],MaxAgeSeconds:3600}], null, 2)); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-text="copied ? 'Copiado!' : 'Copiar JSON CORS'"></span>
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section heading="3. Legendas (.vtt)" description="Formato aceito pelo botão CC do player." class="flx-help-span-2">
                <div class="flx-help-body">
                    <p>O arquivo precisa estar em <strong>WebVTT (.vtt)</strong>, começando sempre com <code>WEBVTT</code> na primeira linha:</p>

                    <pre class="flx-help-pre"><code>WEBVTT

00:00:01.000 --> 00:00:04.500
Bem-vindo ao Fluxo Streaming.

00:00:05.000 --> 00:00:08.000
Esta é uma legenda de exemplo.</code></pre>
                </div>
            </x-filament::section>

            <x-filament::section heading="4. Atalhos de Teclado do Player" description="Ativos quando o player está em foco na página de reprodução." class="flx-help-span-2">
                <div class="flx-help-body">
                    <ul class="flx-help-list">
                        <li><strong>Espaço:</strong> Pausar / Play.</li>
                        <li><strong>Setas Esquerda / Direita:</strong> Voltar / Avançar 10 segundos.</li>
                        <li><strong>Setas Cima / Baixo:</strong> Volume.</li>
                        <li><strong>F:</strong> Tela cheia.</li>
                    </ul>
                    <p class="flx-help-note">
                        Clique no player para colocá-lo em foco. Os atalhos são ignorados automaticamente enquanto você digita em campos de busca ou de texto.
                    </p>
                </div>
            </x-filament::section>

        </div>

        {{-- ABA 2: Catálogo & Anúncios --}}
        <div x-show="tab === 'catalogo'" x-cloak class="flx-help-grid">

            <x-filament::section heading="1. Anúncios Pré-roll e Mid-roll (VMAP)" description="Monetização via Google Ad Manager.">
                <ul class="flx-help-list">
                    <li><strong>Pré-roll automático:</strong> se o campo <em>Intervalos Mid-roll</em> ficar vazio, o player chama a tag VAST padrão no início do vídeo.</li>
                    <li><strong>Mid-roll automático:</strong> preencha os tempos separados por vírgula no formato <code>HH:MM:SS</code> (ex.: <code>00:05:00, 00:15:00</code>). O sistema gera o XML em <code>/vmap/{slug}.xml</code>.</li>
                    <li><strong>Dica GAM:</strong> mantenha pelo menos <strong>2 criativos ativos</strong> no item de linha e revise o <em>Limite de frequência</em> para evitar que o mid-roll retorne VAST vazio.</li>
                    <li><strong>Vídeos do YouTube:</strong> anúncios VAST/VMAP do GAM são desativados automaticamente.</li>
                </ul>
            </x-filament::section>

            <x-filament::section heading="2. Capas, Séries e 'A seguir'" description="Padrões visuais e organização do catálogo.">
                <ul class="flx-help-list">
                    <li><strong>Capa Vertical (Poster):</strong> proporção <code>2:3</code> (ex.: 600&times;900 px, até 2 MB).</li>
                    <li><strong>Banner Horizontal (Backdrop):</strong> proporção <code>16:9</code> (ex.: 1920&times;1080 px, até 4 MB).</li>
                    <li><strong>Logo do Programa:</strong> PNG ou WebP com fundo transparente (até 2 MB).</li>
                    <li><strong>Séries:</strong> cadastre em <em>Séries</em>, vincule os vídeos informando <em>Temporada</em> e <em>Episódio</em>. A página pública fica em <code>/serie/{slug}</code> e o <strong>"A seguir"</strong> pula automaticamente para o próximo episódio.</li>
                </ul>
            </x-filament::section>

        </div>

        {{-- ABA 3: Segurança & Sistema --}}
        <div x-show="tab === 'sistema'" x-cloak class="flx-help-grid">

            <x-filament::section heading="1. Segurança, 2FA e Looker Studio" description="Regras de acesso ao painel e integração de BI (LGPD).">
                <ul class="flx-help-list">
                    <li><strong>2FA obrigatório no /admin:</strong> contas administradoras só acessam o painel com a autenticação em dois fatores ativa. Os códigos de recuperação são exibidos <strong>uma única vez</strong> na geração (salvos apenas como hash).</li>
                    <li><strong>Política de senhas e sessões:</strong> mínimo de <strong>10 caracteres</strong> com letras e números (validada contra vazamentos). Alterar a senha encerra outras sessões abertas; alterar o e-mail exige a senha atual e nova confirmação.</li>
                    <li><strong>Looker Studio (Autenticação):</strong> os endpoints CSV aceitam apenas o header <code>Authorization: Bearer &lt;token&gt;</code> (tokens via <code>?token=</code> na URL são bloqueados).</li>
                    <li><strong>Looker Studio (LGPD):</strong> o export de assinantes envia apenas dados anonimizados (<code>faixa_etaria</code>, <code>menor_de_18</code>, <code>pais</code>, <code>estado</code> e <code>data_cadastro</code>) e neutraliza fórmulas em planilhas.</li>
                </ul>
            </x-filament::section>

            <x-filament::section heading="2. SEO e Comandos Úteis (SSH)" description="Links públicos e limpeza de cache.">
                <div class="flx-help-body" x-data="{ copied: false }">
                    <ul class="flx-help-list">
                        <li><strong>Sitemap XML:</strong> <a href="{{ route('sitemap') }}" target="_blank" style="text-decoration: underline;">/sitemap.xml</a></li>
                        <li><strong>Página de Busca:</strong> <a href="{{ route('search') }}" target="_blank" style="text-decoration: underline;">/buscar</a></li>
                    </ul>

                    <p><strong>Limpar cache após alterações no servidor:</strong></p>
                    <pre class="flx-help-pre"><code>cd /home/u652610646/domains/flx.xyz.br/public_html && /opt/alt/php85/usr/bin/php artisan optimize:clear</code></pre>

                    <div>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            x-on:click="navigator.clipboard.writeText('cd /home/u652610646/domains/flx.xyz.br/public_html && /opt/alt/php85/usr/bin/php artisan optimize:clear'); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-text="copied ? 'Copiado!' : 'Copiar comando SSH'"></span>
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

        </div>

    </div>
</x-filament-panels::page>
