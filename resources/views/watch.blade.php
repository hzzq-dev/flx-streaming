@extends('layouts.app', ['includeThemeStyles' => true, 'showAudioBar' => false, 'showAuthModal' => true])

@section('title', $video->title . ' — Fluxo Streaming')
@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white')

@push('meta')
@php
    $ogImage = $video->backdrop_src ?: $video->poster_src;
    $ogDesc = \Illuminate\Support\Str::limit(strip_tags($video->description ?: 'Assista no Fluxo Streaming.'), 155);
  @endphp
  <meta property="og:type" content="video.other">
  <meta property="og:site_name" content="Fluxo Streaming">
  <meta property="og:title" content="{{ $video->title }} — Fluxo Streaming">
  <meta property="og:description" content="{{ $ogDesc }}">
  <meta property="og:url" content="{{ route('watch', $video->slug) }}">
  @if($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
  @endif

  @php
    $videoSchema = array_filter([
      '@context' => 'https://schema.org',
      '@type' => 'VideoObject',
      'name' => $video->title,
      'description' => $ogDesc,
      'thumbnailUrl' => $ogImage ? [$ogImage] : null,
      'uploadDate' => $video->created_at->toAtomString(),
      'contentUrl' => ! $video->is_youtube ? $video->video_url : null,
      'embedUrl' => route('embed', $video->slug),
      'publisher' => [
        '@type' => 'Organization',
        'name' => 'Fluxo Streaming',
        'logo' => [
          '@type' => 'ImageObject',
          'url' => asset('icons/icon-512.png'),
        ],
      ],
    ]);
  @endphp
  <script type="application/ld+json">{!! json_encode($videoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@push('head_scripts')
@php
    $isYoutube = $video->is_youtube;
    $youtubeId = $video->youtube_id;
    $isLive = (bool) $video->is_live;
    $isVip = auth()->check() && auth()->user()->isVipActive();
    $showAds = $settings->ads_enabled && ! $isVip;
    $loadVast = $showAds && ! $isYoutube;
    $videoLists = $videoLists ?? [
      'favorite' => false,
      'watch_later' => false,
      'hidden' => false,
    ];
  @endphp

  @if(! $isYoutube)
    <link href="https://vjs.zencdn.net/8.16.1/video-js.css" rel="stylesheet" />
    @if($loadVast)
      <link href="https://cdn.jsdelivr.net/npm/videojs-contrib-ads@7.5.2/dist/videojs-contrib-ads.css" rel="stylesheet" />
      <link href="https://cdn.jsdelivr.net/npm/videojs-ima@2.3.0/dist/videojs.ima.css" rel="stylesheet" />
    @endif
  @endif

  <style>
    .video-js { width: 100%; height: 100%; }
    .video-js .vjs-play-progress,
    .video-js .vjs-volume-level { background-color: #e50914; }
    .video-js .vjs-big-play-button {
      background-color: var(--flx-accent, rgba(229, 9, 20, 0.9));
      border-color: rgba(255, 255, 255, 0.25);
      border-radius: 9999px;
      width: 4.5rem;
      height: 4.5rem;
      line-height: 4.3rem;
      margin-left: -2.25rem;
      margin-top: -2.25rem;
    }
    #yt-player-wrapper iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
  </style>

  <!-- PWA -->
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#0a0a0c">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Fluxo">
  <link rel="apple-touch-icon" href="/icons/icon-192.png">
@endpush

@push('styles')
<style id="flx-watch-row-fix">
  @media (min-width: 768px) {
    .flx-watch-main {
      display: flex !important;
      flex-direction: row !important;
      align-items: flex-start !important;
      gap: 20px !important;
    }
    .flx-watch-main > div:first-child {
      flex: 1 1 auto !important;
      min-width: 0 !important;
    }
    .flx-watch-main > aside {
      flex: 0 0 320px !important;
      width: 320px !important;
    }
  }
  @media (min-width: 1200px) {
    .flx-watch-main > aside {
      flex: 0 0 400px !important;
      width: 400px !important;
    }
  }
</style>
@endpush

@section('content')
<!-- Palco Principal: Ajustado à Área Visível do Monitor + Espaço Publicitário Responsivo -->
  <section class="flx-watch-main w-full max-w-[1600px] mx-auto px-4 lg:px-6 py-4 flex flex-col gap-5">

    <!-- Coluna Esquerda: Player Fluido + Barra de Título e Ações -->
    <div class="flex-1 w-full min-w-0 flex flex-col gap-3">
      <!-- Container do Player -->
      <div id="player-stage" tabindex="0" class="relative w-full aspect-video bg-black rounded-xl overflow-hidden shadow-2xl border border-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
        @if($isYoutube)
          <div id="yt-player-wrapper" class="w-full h-full bg-black">
            <div id="yt-player" class="w-full h-full"></div>
          </div>
        @else
          <video id="meu-player" class="video-js vjs-big-play-centered" controls playsinline preload="auto"
                 @if($video->backdrop_src) poster="{{ $video->backdrop_src }}" @endif>
            @php
              $isHls = str_contains(strtolower((string) $video->video_url), '.m3u8');
            @endphp
            <source src="{{ $video->video_url }}" type="{{ $isHls ? 'application/x-mpegURL' : 'video/mp4' }}" />
            @if($video->subtitle_src)
              <track kind="captions" src="{{ $video->subtitle_src }}" srclang="pt-BR" label="Português" default />
            @endif
          </video>
        @endif

        @include('partials.mobile-player-controls')
        @include('partials.up-next-overlay')
      </div>

      <!-- Ajuda / Guia: Atalhos do Player -->
      <details class="bg-white/[0.02] border border-white/10 rounded-xl px-4 py-2.5 text-xs text-zinc-300">
        <summary class="cursor-pointer select-none font-semibold text-zinc-200 hover:text-white flex items-center justify-between gap-2">
          <span>Ajuda / Guia — Atalhos do Player (com o player em foco)</span>
          <span class="text-[11px] text-zinc-400">Clique para expandir</span>
        </summary>
        <div class="mt-3 pt-3 border-t border-white/10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
          <div class="flex items-center justify-between gap-2 bg-white/[0.03] rounded-lg px-3 py-2 border border-white/5">
            <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">Espaço</kbd>
            <span class="text-zinc-300 text-right">Pausar / Play</span>
          </div>
          <div class="flex items-center justify-between gap-2 bg-white/[0.03] rounded-lg px-3 py-2 border border-white/5">
            <span class="flex items-center gap-1">
              <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">←</kbd>
              <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">→</kbd>
            </span>
            <span class="text-zinc-300 text-right">Voltar / Avançar 10s</span>
          </div>
          <div class="flex items-center justify-between gap-2 bg-white/[0.03] rounded-lg px-3 py-2 border border-white/5">
            <span class="flex items-center gap-1">
              <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">↑</kbd>
              <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">↓</kbd>
            </span>
            <span class="text-zinc-300 text-right">Volume</span>
          </div>
          <div class="flex items-center justify-between gap-2 bg-white/[0.03] rounded-lg px-3 py-2 border border-white/5">
            <kbd class="px-2 py-0.5 text-[11px] font-mono font-semibold bg-zinc-800 text-white rounded border border-white/15">F</kbd>
            <span class="text-zinc-300 text-right">Tela cheia</span>
          </div>
        </div>
        <p class="mt-2.5 text-[11px] text-zinc-400">
          Dica: clique no player para dar foco. Os atalhos não são acionados enquanto você digita na busca ou em campos de texto.
        </p>
      </details>
      <!-- Barra Inferior do Player (visível sem rolagem) -->
      <div class="shrink-0 flex flex-col xl:flex-row xl:items-center justify-between gap-3 bg-white/[0.03] border border-white/10 rounded-xl px-4 py-3">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            @if($isLive)
              <span class="inline-flex items-center gap-1.5 bg-red-600 text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded">
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                AO VIVO
              </span>
            @endif
            @if($video->category)
              <span class="text-[11px] font-bold uppercase tracking-wider text-red-500">{{ $video->category->name }}</span>
            @endif
            @if(! $isLive && $video->duration)
              <span class="text-xs text-gray-400">&bull; {{ $video->duration }}</span>
            @endif
            <span class="text-xs text-gray-400">&bull; {{ $video->created_at->format('Y') }}</span>
            @if(! $isLive)
              <span id="ends-at-wrap" class="hidden items-center gap-2 text-xs text-emerald-400 font-medium">
                <span class="text-gray-400">&bull;</span>
                <span id="ends-at-text"></span>
              </span>
            @endif
          </div>
          <h1 class="text-lg md:text-xl font-bold truncate mt-0.5">{{ $video->title }}</h1>
        </div>

        <!-- Botões de Lista + Tela Cheia (único) -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button type="button" data-list-type="favorite"
                  title="Favorito" aria-label="Favorito" aria-pressed="{{ !empty($videoLists['favorite']) ? 'true' : 'false' }}"
                  class="list-toggle-btn w-9 h-9 inline-flex items-center justify-center rounded-full border transition cursor-pointer {{ !empty($videoLists['favorite']) ? 'bg-red-600/20 border-red-500 text-red-400' : 'bg-white/5 border-white/15 text-gray-300 hover:text-white' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
          </button>

          <button type="button" data-list-type="watch_later"
                  title="Ver mais tarde" aria-label="Ver mais tarde" aria-pressed="{{ !empty($videoLists['watch_later']) ? 'true' : 'false' }}"
                  class="list-toggle-btn w-9 h-9 inline-flex items-center justify-center rounded-full border transition cursor-pointer {{ !empty($videoLists['watch_later']) ? 'bg-amber-500/20 border-amber-400 text-amber-300' : 'bg-white/5 border-white/15 text-gray-300 hover:text-white' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
          </button>

          <button type="button" data-list-type="hidden"
                  title="Não ver de novo" aria-label="Não ver de novo" aria-pressed="{{ !empty($videoLists['hidden']) ? 'true' : 'false' }}"
                  class="list-toggle-btn w-9 h-9 inline-flex items-center justify-center rounded-full border transition cursor-pointer {{ !empty($videoLists['hidden']) ? 'bg-zinc-700 border-zinc-400 text-white' : 'bg-white/5 border-white/15 text-gray-300 hover:text-white' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M5.64 5.64l12.72 12.72"/></svg>
          </button>

          <button id="btn-share-video" type="button"
                  title="Compartilhar" aria-label="Compartilhar"
                  class="w-9 h-9 inline-flex items-center justify-center rounded-full border bg-white/5 border-white/15 text-gray-300 hover:text-white transition cursor-pointer">
            <span class="text-sm leading-none">&#128279;</span>
          </button>

          <button id="btn-open-embed" type="button"
                  title="Incorporar" aria-label="Incorporar"
                  class="w-9 h-9 inline-flex items-center justify-center rounded-full border bg-white/5 border-white/15 text-gray-300 hover:text-white transition cursor-pointer">
            <span class="text-[11px] font-mono font-bold leading-none">&lt;/&gt;</span>
          </button>

          <button id="btn-fullscreen" type="button"
                  title="Ver em tela cheia" aria-label="Ver em tela cheia"
                  class="shrink-0 w-9 h-9 inline-flex items-center justify-center bg-red-600 hover:bg-red-500 text-white rounded-full transition shadow-[0_0_20px_rgba(229,9,20,0.35)] cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5v-4m0 4h-4m4 0l-5-5" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    @if($showAds)
    <!-- Coluna Direita: Publicidade (400x200 no mobile / 400x600 no desktop) -->
    <style id="flx-watch-ad-radius">#ad-slot-watch-sidebar, #ad-slot-watch-sidebar iframe, #ad-slot-watch-sidebar ins, #ad-slot-watch-sidebar img { border-radius: 10px !important; overflow: hidden !important; }</style>
    <aside id="ad-watch-aside" class="w-full lg:w-[400px] flex flex-col items-center justify-center">
      <div class="w-full max-w-[400px] flex flex-col items-center">

        <div id="ad-slot-watch-sidebar" style="border-radius: 10px; overflow: hidden;"
             class="w-full max-w-[400px] h-[200px] lg:h-[600px] bg-zinc-900/80 border border-white/10 rounded-xl flex items-center justify-center overflow-hidden">
          @if(filled($settings->ad_watch_sidebar_code))
            {!! $settings->ad_watch_sidebar_code !!}
          @else
            <div class="text-center px-6 space-y-1 text-gray-500">
              <p class="text-xs font-semibold uppercase tracking-wider">Espaço Publicitário</p>
              <p class="text-[11px] lg:hidden">400 &times; 200 px (Mobile)</p>
              <p class="text-[11px] hidden lg:block">400 &times; 600 px (Desktop)</p>
            </div>
          @endif
        </div>
      </div>
    </aside>
    @endif

  </section>

  <!-- Episódios, Sinopse e Vídeos Relacionados (abaixo da dobra) -->
  <main class="max-w-[1600px] mx-auto px-4 lg:px-6 py-8 space-y-10 border-t border-white/10">
    @include('partials.series-episodes')

    @include('partials.poll-widget', [
      'activePolls' => $activePolls ?? collect(),
      'pollContext' => ($video->is_live ?? false) ? 'live' : 'video',
    ])

    @if($video->description)
    <section class="max-w-4xl space-y-2">
      <h2 class="text-sm font-bold uppercase tracking-wider text-gray-400">Sinopse</h2>
      <p class="text-gray-300 text-sm md:text-base leading-relaxed">{{ $video->description }}</p>
    </section>
    @endif

    @if($related->count() > 0)
    <section class="space-y-4">
      <h2 class="text-lg font-bold">Mais em {{ $video->category?->name ?? 'Catálogo' }}</h2>
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
        @foreach($related as $item)
          <a href="{{ route('watch', $item->slug) }}" class="group space-y-2">
            <div class="aspect-video bg-zinc-900 rounded-lg overflow-hidden border border-white/10 group-hover:border-white/30 transition">
              @if($item->backdrop_src || $item->poster_src)
                <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
              @endif
            </div>
            <h3 class="text-sm font-medium group-hover:text-red-500 transition truncate">{{ $item->title }}</h3>
          </a>
        @endforeach
      </div>
    </section>
    @endif
  </main>

  <!-- Toast de confirmação das listas -->
  <div id="list-toast"
       class="hidden fixed bottom-5 right-5 z-50 bg-zinc-900 border border-white/15 text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow-2xl">
  </div>

  @if($isYoutube)
    <!-- MODO YOUTUBE (sem VAST, com Telemetria + Continuar Assistindo + Tela Cheia) -->
    <script>
      (function () {
        const youtubeId = @json($youtubeId);
        const shouldAutoplay = new URLSearchParams(window.location.search).get('autoplay') === '1';
        const isLive = @json($isLive);
        const resumeSeconds = isLive ? 0 : {{ (int) ($resumeSeconds ?? 0) }};
        const telemetryEndpoint = @json(route('telemetry.ping', [], false));
        const progressEndpoint = @json(route('videos.progress.store', $video, false));
        const csrfToken = @json(csrf_token());
        const videoId = {{ $video->id }};

        let visitorId = localStorage.getItem('fluxo_vid');
        if (!visitorId) {
          visitorId = (crypto.randomUUID ? crypto.randomUUID() : 'v_' + Math.random().toString(36).slice(2) + Date.now());
          localStorage.setItem('fluxo_vid', visitorId);
        }

        let ytPlayer = null;
        let viewSent = false;
        let lastProgressSentAt = 0;

        const isPlaying = () => Boolean(
          ytPlayer &&
          typeof ytPlayer.getPlayerState === 'function' &&
          typeof YT !== 'undefined' &&
          ytPlayer.getPlayerState() === YT.PlayerState.PLAYING
        );

        const sendPing = (payload) => {
          fetch(telemetryEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify(Object.assign({ visitor_id: visitorId, video_id: videoId }, payload)),
            keepalive: true,
          }).catch(() => {});
        };

        const sendProgress = (force = false, markEnded = false) => {
          if (isLive) return;
          if (!ytPlayer || typeof ytPlayer.getCurrentTime !== 'function') return;

          const now = Date.now();
          if (!force && now - lastProgressSentAt < 10000) return;

          const dur = ytPlayer.getDuration ? ytPlayer.getDuration() : 0;
          const cur = markEnded && Number.isFinite(dur) ? dur : ytPlayer.getCurrentTime();
          if (!Number.isFinite(cur)) return;

          lastProgressSentAt = now;

          fetch(progressEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              current_time: Math.floor(cur || 0),
              duration: Math.floor(Number.isFinite(dur) ? dur : 0),
            }),
          }).catch(() => {});
        };

        sendPing({ is_watching: false, is_new_view: false, delta_seconds: 0 });

        window.onYouTubeIframeAPIReady = function () {
          ytPlayer = new YT.Player('yt-player', {
            videoId: youtubeId,
            width: '100%',
            height: '100%',
            playerVars: {
              rel: 0,
              modestbranding: 1,
              playsinline: 1,
              autoplay: shouldAutoplay ? 1 : 0,
              origin: window.location.origin,
              start: resumeSeconds >= 5 ? resumeSeconds : 0,
            },
            events: {
              onReady: function () {
                if (typeof window.__fluxoUpdateEndsAt === 'function') {
                  window.__fluxoUpdateEndsAt();
                }
              },
              onStateChange: function (event) {
                if (typeof window.__fluxoUpdateEndsAt === 'function') {
                  window.__fluxoUpdateEndsAt();
                }
                if (event.data === YT.PlayerState.PLAYING) {
                  if (!viewSent) {
                    viewSent = true;
                    sendPing({ is_watching: true, is_new_view: true, delta_seconds: 0 });
                  }
                } else if (event.data === YT.PlayerState.PAUSED) {
                  sendProgress(true);
                } else if (event.data === YT.PlayerState.ENDED) {
                  sendProgress(true, true);
                }
              },
            },
          });

          window.__fluxoYtPlayer = ytPlayer;
        };

        const tag = document.createElement('script');
        tag.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(tag);

        setInterval(() => {
          const watching = isPlaying();
          sendPing({
            is_watching: watching,
            is_new_view: false,
            delta_seconds: watching ? 15 : 0,
          });
        }, 15000);

        if (!isLive) {
          setInterval(() => {
            if (isPlaying()) sendProgress(false);
          }, 10000);

          document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') sendProgress(true);
          });
          window.addEventListener('pagehide', () => sendProgress(true));
        }

        const fsBtn = document.getElementById('btn-fullscreen');
        if (fsBtn) {
          fsBtn.addEventListener('click', () => {
            if (typeof window.fluxoEnterLandscapeFullscreen === 'function') {
              window.fluxoEnterLandscapeFullscreen();
            }
          });
        }
      })();
    </script>
  @else
    <!-- MODO MP4 / HLS (Video.js + VAST/VMAP GAM + Telemetria + Continuar Assistindo) -->
    <script src="https://vjs.zencdn.net/8.16.1/video.min.js"></script>
    @if($loadVast)
      <script src="https://imasdk.googleapis.com/js/sdkloader/ima3.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/videojs-contrib-ads@7.5.2/dist/videojs-contrib-ads.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/videojs-ima@2.3.0/dist/videojs.ima.min.js"></script>
    @endif

    <script>
      const player = videojs('meu-player', {
        html5: {
          vhs: {
            overrideNative: true,
          },
          nativeAudioTracks: false,
          nativeVideoTracks: false,
        },
      });
      const isLive = @json($isLive);
      const streamSrc = @json($video->video_url);
      const adsEnabled = @json((bool) $loadVast);
      const vastAdUnit = @json(trim($settings->gam_vast_ad_unit ?: '/269222276/fluxo'));
      const customFormato = @json($video->ad_format ?: 'VIDEO 1');
      const categorySlug = @json($video->category?->slug ?? '');
      const videoSlug = @json($video->slug);

      const custParamsObj = {
        FORMATOS: customFormato,
        VIDEO: videoSlug,
      };
      if (categorySlug) {
        custParamsObj.categorias = categorySlug;
      }

      const custParams = new URLSearchParams(custParamsObj).toString();

      const adTagUrl =
        'https://pubads.g.doubleclick.net/gampad/ads' +
        '?iu=' + encodeURI(vastAdUnit) +
        '&description_url=' + encodeURIComponent(location.href) +
        '&url=' + encodeURIComponent(location.href) +
        '&tfcd=0&npa=0' +
        '&sz=640x480' +
        '&cust_params=' + encodeURIComponent(custParams) +
        '&gdfp_req=1' +
        '&unviewed_position_start=1' +
        '&output=vast' +
        '&env=vp' +
        '&impl=s' +
        '&nofb=1' +
        '&correlator=' + Date.now();

      const customVmapUrl = isLive
        ? null
        : @json($video->vmap_url ?: (filled($video->midroll_times) ? route('vmap', $video->slug) : null));
      const finalAdTagUrl = customVmapUrl || adTagUrl;

      let imaReady = false;
      const initIma = () => {
        if (!adsEnabled || imaReady) return;
        if (player.ima && typeof player.ima.initializeAdDisplayContainer === 'function') {
          try {
            player.ima.initializeAdDisplayContainer();
            imaReady = true;
          } catch (e) {}
        }
      };

      if (adsEnabled && typeof google !== 'undefined' && google.ima && typeof player.ima === 'function') {
        player.ima({
          id: 'meu-player',
          adTagUrl: finalAdTagUrl,
          locale: 'pt_br',
          debug: false
        });

        const startEvent = ('ontouchend' in window) ? 'touchend' : 'click';
        player.one(startEvent, initIma);
      }

      const liveFallbackBtn = document.createElement('button');
      liveFallbackBtn.type = 'button';
      liveFallbackBtn.id = 'btn-live-fallback-play';
      liveFallbackBtn.textContent = '▶ Iniciar transmissão ao vivo';
      liveFallbackBtn.className = 'hidden absolute bottom-14 left-1/2 -translate-x-1/2 z-30 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-4 py-2 rounded-full shadow-xl cursor-pointer transition';
      document.getElementById('player-stage')?.appendChild(liveFallbackBtn);

      const forceLiveStart = () => {
        if (!isLive || !streamSrc) return;
        const isHls = String(streamSrc).toLowerCase().includes('.m3u8');
        player.src({
          src: streamSrc,
          type: isHls ? 'application/x-mpegURL' : 'video/mp4',
        });
        player.load();

        const p = player.play();
        if (p && typeof p.then === 'function') {
          p.then(() => {
            liveFallbackBtn.classList.add('hidden');
          }).catch(() => {
            liveFallbackBtn.classList.remove('hidden');
          });
        }
      };

      liveFallbackBtn.addEventListener('click', () => {
        liveFallbackBtn.classList.add('hidden');
        forceLiveStart();
      });

      player.on('adend', () => {
        if (!isLive || !streamSrc) return;
        setTimeout(() => {
          forceLiveStart();
          setTimeout(() => {
            if (player.paused()) {
              player.pause();
              const retryPromise = player.play();
              if (retryPromise && typeof retryPromise.catch === 'function') {
                retryPromise.catch(() => {
                  liveFallbackBtn.classList.remove('hidden');
                });
              }
            } else {
              liveFallbackBtn.classList.add('hidden');
            }
          }, 700);
        }, 150);
      });

      player.on('playing', () => {
        liveFallbackBtn.classList.add('hidden');
      });

      player.on('error', () => {
        const err = player.error();
        if (err) {
          console.warn('Erro no player Video.js:', err.code, err.message);
        }
      });

      const fsBtn = document.getElementById('btn-fullscreen');
      if (fsBtn) {
        fsBtn.addEventListener('click', () => {
          initIma();
          if (typeof window.fluxoEnterLandscapeFullscreen === 'function') {
            window.fluxoEnterLandscapeFullscreen();
          }
        });
      }
    </script>

    <!-- Telemetria em Tempo Real para o Dashboard -->
    <script>
      (function () {
        const endpoint = @json(route('telemetry.ping', [], false));
        const csrfToken = @json(csrf_token());
        const videoId = {{ $video->id }};

        let visitorId = localStorage.getItem('fluxo_vid');
        if (!visitorId) {
          visitorId = (crypto.randomUUID ? crypto.randomUUID() : 'v_' + Math.random().toString(36).slice(2) + Date.now());
          localStorage.setItem('fluxo_vid', visitorId);
        }

        let viewSent = false;

        const sendPing = (payload) => {
          fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify(Object.assign({ visitor_id: visitorId, video_id: videoId }, payload)),
            keepalive: true,
          }).catch(() => {});
        };

        const isPlayingContent = () => {
          if (typeof player === 'undefined') return false;
          const inAd = player.ads && typeof player.ads.isInAdMode === 'function' && player.ads.isInAdMode();
          return !player.paused() && !player.ended() && !inAd;
        };

        sendPing({ is_watching: false, is_new_view: false, delta_seconds: 0 });

        player.on('playing', () => {
          if (!viewSent && isPlayingContent()) {
            viewSent = true;
            sendPing({ is_watching: true, is_new_view: true, delta_seconds: 0 });
          }
        });

        setInterval(() => {
          const watching = isPlayingContent();
          sendPing({
            is_watching: watching,
            is_new_view: false,
            delta_seconds: watching ? 15 : 0,
          });
        }, 15000);
      })();
    </script>

    <!-- Continuar Assistindo (compatível com Video.js + IMA Ads; desativado em transmissões ao vivo) -->
    <script>
      (function () {
        if (typeof player === 'undefined' || @json($isLive)) return;

        const progressEndpoint = @json(route('videos.progress.store', $video, false));
        const csrfToken = @json(csrf_token());
        const resumeSeconds = {{ (int) ($resumeSeconds ?? 0) }};

        let hasResumed = false;
        let lastSentAt = 0;

        const isInAdMode = () => Boolean(
          player.ads && typeof player.ads.isInAdMode === 'function' && player.ads.isInAdMode()
        );

        const tryResume = () => {
          if (hasResumed || resumeSeconds < 5 || isInAdMode()) return;
          const dur = player.duration();
          if (Number.isFinite(dur) && dur > 0 && resumeSeconds < dur - 10) {
            player.currentTime(resumeSeconds);
            hasResumed = true;
          }
        };

        player.ready(() => {
          player.on('loadedmetadata', tryResume);
          player.on('playing', tryResume);
          player.on('adend', () => setTimeout(tryResume, 250));
        });

        const sendProgress = (force = false, markEnded = false) => {
          if (isInAdMode()) return;

          const now = Date.now();
          if (!force && now - lastSentAt < 10000) return;

          const dur = player.duration();
          const cur = markEnded && Number.isFinite(dur) ? dur : player.currentTime();
          if (!Number.isFinite(cur)) return;

          lastSentAt = now;

          fetch(progressEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              current_time: Math.floor(cur || 0),
              duration: Math.floor(Number.isFinite(dur) ? dur : 0),
            }),
          }).catch(() => {});
        };

        player.on('timeupdate', () => {
          if (!player.paused()) sendProgress(false);
        });
        player.on('pause', () => sendProgress(true));
        player.on('ended', () => sendProgress(true, true));

        document.addEventListener('visibilitychange', () => {
          if (document.visibilityState === 'hidden') sendProgress(true);
        });
        window.addEventListener('pagehide', () => sendProgress(true));
      })();
    </script>
  @endif

  <!-- Alternar Favoritos / Ver mais tarde / Não ver de novo -->
  <script>
    (function () {
      const isAuthenticated = @json(auth()->check());
      const toggleUrl = @json(route('lists.toggle', $video, false));
      const csrfToken = @json(csrf_token());
      const buttons = document.querySelectorAll('.list-toggle-btn');
      const toast = document.getElementById('list-toast');
      let toastTimer = null;

      const showToast = (msg, isHtml = false, duration = 2600) => {
        if (!toast) return;
        if (isHtml) toast.innerHTML = msg;
        else toast.textContent = msg;
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), duration);
      };

      const showLoginPrompt = () => {
        if (typeof window.openAuthModal === 'function') {
          window.openAuthModal();
        }
      };

      const labels = {
        favorite: ['Removido dos Favoritos', 'Adicionado aos Favoritos'],
        watch_later: ['Removido de Ver mais tarde', 'Salvo em Ver mais tarde'],
        hidden: ['Título restaurado no catálogo', 'Ocultado do seu catálogo'],
      };

      const activeClasses = {
        favorite: ['bg-red-600/20', 'border-red-500', 'text-red-400'],
        watch_later: ['bg-amber-500/20', 'border-amber-400', 'text-amber-300'],
        hidden: ['bg-zinc-700', 'border-zinc-400', 'text-white'],
      };
      const inactiveClasses = ['bg-white/5', 'border-white/15', 'text-gray-300', 'hover:text-white'];

      const applyStates = (states) => {
        buttons.forEach((btn) => {
          const type = btn.dataset.listType;
          const isActive = Boolean(states[type]);
          btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
          Object.values(activeClasses).flat().forEach((c) => btn.classList.remove(c));
          inactiveClasses.forEach((c) => btn.classList.remove(c));
          btn.classList.remove('text-gray-400');

          if (isActive) {
            activeClasses[type].forEach((c) => btn.classList.add(c));
          } else {
            inactiveClasses.forEach((c) => btn.classList.add(c));
          }
        });
      };

      buttons.forEach((btn) => {
        btn.addEventListener('click', async () => {
          if (!isAuthenticated) {
            showLoginPrompt();
            return;
          }

          const type = btn.dataset.listType;
          btn.disabled = true;
          btn.classList.add('opacity-60');

          try {
            const res = await fetch(toggleUrl, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
              },
              body: JSON.stringify({ type }),
            });

            if (res.status === 401) {
              showLoginPrompt();
            } else if (!res.ok) {
              showToast('Erro ao atualizar lista (código ' + res.status + ').');
            } else {
              const data = await res.json();
              if (data && data.states) {
                applyStates(data.states);
                showToast(data.states[type] ? labels[type][1] : labels[type][0]);
              }
            }
          } catch (e) {
            showToast('Não foi possível conectar ao servidor.');
          }

          btn.disabled = false;
          btn.classList.remove('opacity-60');
        });
      });
    })();
  </script>

  <!-- Horário estimado de término (estilo Jellyfin; oculto em transmissões ao vivo) -->
  @if(! $isLive)
  <script>
    (function () {
      const wrap = document.getElementById('ends-at-wrap');
      const textEl = document.getElementById('ends-at-text');
      if (!wrap || !textEl) return;

      const fallbackDurationStr = @json($video->duration ?: '');
      const initialResumeSeconds = {{ (int) ($resumeSeconds ?? 0) }};

      const parseDurationToSeconds = (str) => {
        if (!str) return 0;
        const text = String(str).trim().toLowerCase();

        if (/^\d+:\d{1,2}(:\d{1,2})?$/.test(text)) {
          const parts = text.split(':').map(Number);
          if (parts.length === 3) return (parts[0] * 3600) + (parts[1] * 60) + parts[2];
          if (parts.length === 2) return (parts[0] * 60) + parts[1];
        }

        let total = 0;
        const h = text.match(/(\d+)\s*h/);
        const m = text.match(/(\d+)\s*m/) || text.match(/\d+\s*h\s*(\d+)(?!\s*s)/);
        const s = text.match(/(\d+)\s*s/);
        if (h) total += parseInt(h[1], 10) * 3600;
        if (m) total += parseInt(m[1], 10) * 60;
        if (s) total += parseInt(s[1], 10);
        return total;
      };

      const fallbackTotal = parseDurationToSeconds(fallbackDurationStr);

      const getRemainingSeconds = () => {
        if (typeof player !== 'undefined' && typeof player.duration === 'function') {
          const inAd = player.ads && typeof player.ads.isInAdMode === 'function' && player.ads.isInAdMode();
          if (!inAd) {
            const dur = player.duration();
            const cur = player.currentTime();
            if (Number.isFinite(dur) && dur > 0) {
              return Math.max(0, dur - (Number.isFinite(cur) ? cur : 0));
            }
          }
        }

        const yt = window.__fluxoYtPlayer;
        if (yt && typeof yt.getDuration === 'function' && typeof yt.getCurrentTime === 'function') {
          const dur = yt.getDuration();
          const cur = yt.getCurrentTime();
          if (Number.isFinite(dur) && dur > 0) {
            return Math.max(0, dur - (Number.isFinite(cur) ? cur : 0));
          }
        }

        if (fallbackTotal > 0) {
          return Math.max(0, fallbackTotal - initialResumeSeconds);
        }

        return 0;
      };

      const updateEndsAt = () => {
        const remaining = getRemainingSeconds();
        if (!Number.isFinite(remaining) || remaining <= 30) {
          wrap.classList.add('hidden');
          wrap.classList.remove('inline-flex');
          return;
        }

        const endDate = new Date(Date.now() + remaining * 1000);
        const formatted = endDate.toLocaleTimeString('pt-BR', {
          hour: '2-digit',
          minute: '2-digit',
        });

        if (window.__flxPlayerShowEndsAt === false) { textEl.textContent = ''; } else { textEl.textContent = 'Termina às ' + formatted; }
        wrap.classList.remove('hidden');
        wrap.classList.add('inline-flex');
      };

      window.__fluxoUpdateEndsAt = updateEndsAt;

      updateEndsAt();
      setInterval(updateEndsAt, 15000);

      if (typeof player !== 'undefined' && typeof player.on === 'function') {
        ['loadedmetadata', 'seeked', 'play', 'pause', 'adend'].forEach((evt) => {
          player.on(evt, updateEndsAt);
        });
      }
    })();
  </script>
  @endif

  <!-- Registro do PWA -->

  <!-- Modal de Incorporação (Embed) -->
  <div id="embed-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-zinc-950 border border-white/15 rounded-2xl p-5 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between">
        <h3 class="text-base font-bold">Incorporar vídeo</h3>
        <button id="btn-close-embed" type="button" class="text-gray-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
      </div>

      <div class="space-y-1.5">
        <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Código HTML (iframe responsivo)</label>
        <textarea id="embed-html-code" readonly rows="4"
                  class="w-full bg-zinc-900 border border-white/15 rounded-lg p-3 text-xs font-mono text-gray-200 focus:outline-none"><div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px;"><iframe src="{{ route('embed', $video->slug) }}" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe></div></textarea>
        <button type="button" data-copy-target="embed-html-code"
                class="copy-embed-btn bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-4 py-2 rounded-full transition cursor-pointer">
          Copiar HTML
        </button>
      </div>

      <div class="space-y-1.5 pt-2 border-t border-white/10">
        <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Shortcode WordPress (com plugin Fluxo)</label>
        <input id="embed-wp-code" type="text" readonly value='[fluxo slug="{{ $video->slug }}"]'
               class="w-full bg-zinc-900 border border-white/15 rounded-lg px-3 py-2 text-xs font-mono text-gray-200 focus:outline-none">
        <button type="button" data-copy-target="embed-wp-code"
                class="copy-embed-btn bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-4 py-2 rounded-full transition cursor-pointer">
          Copiar Shortcode
        </button>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const shareBtn = document.getElementById('btn-share-video');
      const openEmbedBtn = document.getElementById('btn-open-embed');
      const closeEmbedBtn = document.getElementById('btn-close-embed');
      const embedModal = document.getElementById('embed-modal');
      const toast = document.getElementById('list-toast');

      const notify = (msg) => {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 2600);
      };

      const copyText = async (text) => {
        try {
          await navigator.clipboard.writeText(text);
          return true;
        } catch (e) {
          return false;
        }
      };

      shareBtn?.addEventListener('click', async () => {
        const url = @json(route('watch', $video->slug));
        const title = @json($video->title . ' — Fluxo Streaming');

        if (navigator.share) {
          try {
            await navigator.share({ title, url });
            return;
          } catch (e) {}
        }

        if (await copyText(url)) {
          notify('Link copiado para compartilhar!');
        }
      });

      openEmbedBtn?.addEventListener('click', () => embedModal?.classList.remove('hidden'));
      closeEmbedBtn?.addEventListener('click', () => embedModal?.classList.add('hidden'));
      embedModal?.addEventListener('click', (e) => {
        if (e.target === embedModal) embedModal.classList.add('hidden');
      });

      document.querySelectorAll('.copy-embed-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const input = document.getElementById(btn.dataset.copyTarget);
          if (!input) return;
          input.select();
          await copyText(input.value);
          notify('Código copiado!');
        });
      });
    })();
  </script>

  
<!-- Mini-player flutuante ao rolar fora do player principal + Picture-in-Picture -->
<style>
  #player-stage.flx-stage-docked {
    position: fixed !important;
    right: 12px !important;
    bottom: 12px !important;
    width: 184px !important;
    height: 104px !important;
    aspect-ratio: 16 / 9 !important;
    z-index: 45 !important;
    border-radius: 10px !important;
    overflow: hidden !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.75) !important;
  }
  #player-stage.flx-stage-docked .video-js,
  #player-stage.flx-stage-docked #yt-player-wrapper,
  #player-stage.flx-stage-docked #yt-player,
  #player-stage.flx-stage-docked iframe,
  #player-stage.flx-stage-docked video {
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
  }
  @media (min-width: 640px) {
    #player-stage.flx-stage-docked {
      right: 16px !important;
      bottom: 16px !important;
      width: 300px !important;
      height: 169px !important;
    }
  }
</style>

<div id="flx-video-mini-controls"
     class="hidden fixed z-50 flex items-center gap-1 pointer-events-none">
  <button id="flx-mini-pip-btn" type="button" title="Picture-in-Picture"
          class="pointer-events-auto px-1.5 py-0.5 text-[10px] font-bold rounded bg-black/80 hover:bg-black text-white border border-white/20 shadow cursor-pointer">
    PiP
  </button>
  <button id="flx-mini-close-btn" type="button" title="Fechar mini-player"
          class="pointer-events-auto px-1.5 py-0.5 text-xs font-bold rounded bg-black/80 hover:bg-red-600 text-white border border-white/20 shadow cursor-pointer leading-none">
    &times;
  </button>
</div>

@push('scripts')
  <script src="{{ asset('js/watch-dock.js') }}?v={{ filemtime(public_path('js/watch-dock.js')) }}" defer></script>
@endpush

  <!-- Mini-player flutuante ao rolar fora do player principal + Picture-in-Picture -->
<script>
(function () {
  const stage = document.getElementById('player-stage');
  if (!stage) return;

  let playerInteracted = false;

  stage.addEventListener('pointerdown', () => {
    playerInteracted = true;
  }, { passive: true });

  document.addEventListener('pointerdown', (e) => {
    if (!stage.contains(e.target)) {
      playerInteracted = false;
    }
  }, { passive: true });

  function isTypingTarget(target) {
    if (!target || !(target instanceof Element)) return false;
    if (target.closest('input, textarea, select, [contenteditable="true"], [role="searchbox"]')) {
      return true;
    }
    const tag = target.tagName.toLowerCase();
    return tag === 'input' || tag === 'textarea' || tag === 'select' || Boolean(target.isContentEditable);
  }

  function isPlayerFocused() {
    const active = document.activeElement;
    if (active && (active === stage || stage.contains(active))) {
      return true;
    }
    return playerInteracted && !isTypingTarget(active);
  }

  function getVideoJsPlayer() {
    const videoEl = document.getElementById('meu-player');
    if (!videoEl) return null;
    if (window.videojs && typeof window.videojs.getPlayer === 'function') {
      const vjs = window.videojs.getPlayer(videoEl) || window.videojs('meu-player');
      if (vjs) return vjs;
    }
    return videoEl;
  }

  function getYtPlayer() {
    if (!window.YT || !window.YT.Player) return null;
    const iframe = document.querySelector('#yt-player-wrapper iframe, #yt-player iframe');
    if (!iframe || typeof window.YT.get !== 'function') return null;
    return window.YT.get(iframe) || window.YT.get(iframe.id) || null;
  }

  function togglePlayPause() {
    const yt = getYtPlayer();
    if (yt && typeof yt.getPlayerState === 'function') {
      const state = yt.getPlayerState();
      if (state === 1 && typeof yt.pauseVideo === 'function') { yt.pauseVideo(); return; }
      if (typeof yt.playVideo === 'function') { yt.playVideo(); return; }
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.paused === 'function') {
      if (vjs.paused()) vjs.play(); else vjs.pause();
      return;
    }
    if (vjs && typeof vjs.paused === 'boolean') {
      if (vjs.paused) vjs.play(); else vjs.pause();
    }
  }

  function seekBy(deltaSeconds) {
    const yt = getYtPlayer();
    if (yt && typeof yt.getCurrentTime === 'function' && typeof yt.seekTo === 'function') {
      const cur = Number(yt.getCurrentTime() || 0);
      const dur = typeof yt.getDuration === 'function' ? Number(yt.getDuration() || 0) : 0;
      const target = dur > 0 ? Math.min(dur, Math.max(0, cur + deltaSeconds)) : Math.max(0, cur + deltaSeconds);
      yt.seekTo(target, true);
      return;
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.currentTime === 'function') {
      const cur = Number(vjs.currentTime() || 0);
      const dur = typeof vjs.duration === 'function' ? Number(vjs.duration() || 0) : 0;
      const next = cur + deltaSeconds;
      const target = Number.isFinite(dur) && dur > 0 ? Math.min(dur, Math.max(0, next)) : Math.max(0, next);
      vjs.currentTime(target);
      return;
    }
    if (vjs && typeof vjs.currentTime === 'number') {
      const dur = Number(vjs.duration || 0);
      const next = vjs.currentTime + deltaSeconds;
      vjs.currentTime = Number.isFinite(dur) && dur > 0 ? Math.min(dur, Math.max(0, next)) : Math.max(0, next);
    }
  }

  function adjustVolume(delta) {
    const yt = getYtPlayer();
    if (yt && typeof yt.getVolume === 'function' && typeof yt.setVolume === 'function') {
      const cur = Number(yt.getVolume() ?? 100);
      const next = Math.min(100, Math.max(0, Math.round(cur + delta * 100)));
      if (next > 0 && typeof yt.isMuted === 'function' && yt.isMuted() && typeof yt.unMute === 'function') {
        yt.unMute();
      }
      yt.setVolume(next);
      return;
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.volume === 'function') {
      const cur = Number(vjs.volume() ?? 1);
      const next = Math.min(1, Math.max(0, Number((cur + delta).toFixed(2))));
      if (next > 0 && typeof vjs.muted === 'function' && vjs.muted()) {
        vjs.muted(false);
      }
      vjs.volume(next);
      return;
    }
    if (vjs && typeof vjs.volume === 'number') {
      const next = Math.min(1, Math.max(0, Number((vjs.volume + delta).toFixed(2))));
      if (next > 0 && vjs.muted) vjs.muted = false;
      vjs.volume = next;
    }
  }

  function toggleFullscreen() {
    const fsEl = document.fullscreenElement || document.webkitFullscreenElement || null;
    if (fsEl) {
      const exit = document.exitFullscreen || document.webkitExitFullscreen;
      if (exit) exit.call(document);
      return;
    }
    const req = stage.requestFullscreen || stage.webkitRequestFullscreen;
    if (req) {
      req.call(stage);
      return;
    }
    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.requestFullscreen === 'function') {
      vjs.requestFullscreen();
    }
  }

  document.addEventListener('keydown', (e) => {
    if (e.ctrlKey || e.altKey || e.metaKey) return;
    if (isTypingTarget(e.target)) return;
    if (!isPlayerFocused()) return;

    const code = e.code || '';
    const key = (e.key || '').toLowerCase();

    if (code === 'Space' || key === ' ') {
      e.preventDefault();
      togglePlayPause();
    } else if (code === 'ArrowLeft' || key === 'arrowleft') {
      e.preventDefault();
      seekBy(-10);
    } else if (code === 'ArrowRight' || key === 'arrowright') {
      e.preventDefault();
      seekBy(10);
    } else if (code === 'ArrowUp' || key === 'arrowup') {
      e.preventDefault();
      adjustVolume(0.1);
    } else if (code === 'ArrowDown' || key === 'arrowdown') {
      e.preventDefault();
      adjustVolume(-0.1);
    } else if (code === 'KeyF' || key === 'f') {
      e.preventDefault();
      toggleFullscreen();
    }
  });
})();
</script>
<!-- Modal: Ainda está assistindo? -->
<div id="flx-still-watching-modal"
     class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="flx-still-watching-title">
  <div class="w-full max-w-md rounded-2xl bg-zinc-900 border border-white/15 p-6 text-center shadow-2xl space-y-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-red-500">Reprodução pausada</p>
    <h2 id="flx-still-watching-title" class="text-lg font-bold text-white">Ainda está assistindo?</h2>
    <p class="text-xs text-zinc-300 leading-relaxed">
      A reprodução foi pausada após 2 horas contínuas sem interação de mouse ou toque.
    </p>
    <div class="pt-2 flex items-center justify-center gap-3">
      <button id="flx-still-watching-yes"
              type="button"
              class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-semibold transition cursor-pointer">
        Sim
      </button>
    </div>
  </div>
</div>

<script>
(function () {
  const IDLE_LIMIT_MS = 2 * 60 * 60 * 1000;
  const TICK_MS = 1000;

  const modal = document.getElementById('flx-still-watching-modal');
  const yesBtn = document.getElementById('flx-still-watching-yes');
  if (!modal || !yesBtn) return;

  let continuousPlaybackMs = 0;
  let lastTickAt = Date.now();
  let promptShown = false;

  function getVideoJsPlayer() {
    const videoEl = document.getElementById('meu-player');
    if (!videoEl) return null;
    if (window.videojs && typeof window.videojs.getPlayer === 'function') {
      const vjs = window.videojs.getPlayer(videoEl) || window.videojs('meu-player');
      if (vjs) return vjs;
    }
    return videoEl;
  }

  function getYtPlayer() {
    if (!window.YT || !window.YT.Player) return null;
    const iframe = document.querySelector('#yt-player-wrapper iframe, #yt-player iframe');
    if (!iframe || typeof window.YT.get !== 'function') return null;
    return window.YT.get(iframe) || window.YT.get(iframe.id) || null;
  }

  function isPlaying() {
    const yt = getYtPlayer();
    if (yt && typeof yt.getPlayerState === 'function') {
      return yt.getPlayerState() === 1;
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.paused === 'function') {
      return !vjs.paused();
    }
    if (vjs && typeof vjs.paused === 'boolean') {
      return !vjs.paused;
    }
    return false;
  }

  function pauseMedia() {
    const yt = getYtPlayer();
    if (yt && typeof yt.pauseVideo === 'function') {
      yt.pauseVideo();
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.pause === 'function') {
      vjs.pause();
    }
  }

  function playMedia() {
    const yt = getYtPlayer();
    if (yt && typeof yt.playVideo === 'function') {
      yt.playVideo();
      return;
    }

    const vjs = getVideoJsPlayer();
    if (vjs && typeof vjs.play === 'function') {
      vjs.play();
    }
  }

  function showPrompt() {
    promptShown = true;
    continuousPlaybackMs = 0;
    pauseMedia();
    modal.classList.remove('hidden');
    yesBtn.focus();
  }

  function hidePrompt() {
    promptShown = false;
    continuousPlaybackMs = 0;
    lastTickAt = Date.now();
    modal.classList.add('hidden');
  }

  function onPointerOrTouchActivity() {
    lastTickAt = Date.now();
    if (!promptShown) {
      continuousPlaybackMs = 0;
    }
  }

  ['pointerdown', 'mousemove', 'touchstart', 'wheel'].forEach((evt) => {
    document.addEventListener(evt, onPointerOrTouchActivity, { passive: true });
  });

  yesBtn.addEventListener('click', () => {
    hidePrompt();
    playMedia();
  });

  setInterval(() => {
    const now = Date.now();
    const elapsed = Math.max(0, now - lastTickAt);
    lastTickAt = now;

    if (promptShown) {
      if (isPlaying()) {
        pauseMedia();
      }
      return;
    }

    if (isPlaying()) {
      continuousPlaybackMs += elapsed;
      if (continuousPlaybackMs >= IDLE_LIMIT_MS) {
        showPrompt();
      }
    } else {
      continuousPlaybackMs = 0;
    }
  }, TICK_MS);
})();
</script>
@php
  $requiresParentalPin = (bool) ($video->requires_pin || ($video->category && $video->category->requires_pin));
  $hasUserParentalPin = auth()->check() && filled(auth()->user()->parental_pin);
  $parentalScopeKey = 'flx_parental_pin_verified_' . (auth()->id() ?? 'guest');
@endphp

@if($requiresParentalPin)
<div id="flx-parental-pin-modal"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 backdrop-blur-sm p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="flx-parental-pin-title">
  <div class="w-full max-w-sm rounded-2xl bg-zinc-900 border border-white/15 p-6 text-center shadow-2xl space-y-4">
    <p class="text-[11px] font-bold uppercase tracking-wider text-red-500">Controle Parental</p>
    <h2 id="flx-parental-pin-title" class="text-lg font-bold text-white">Digite o PIN de 4 dígitos</h2>
    <p class="text-xs text-zinc-300 leading-relaxed">
      Este conteúdo requer confirmação por PIN para continuar.
    </p>

    @if(! auth()->check())
      <p class="text-xs text-amber-400">Faça login e configure seu PIN de 4 dígitos em Minha Conta.</p>
    @elseif(! $hasUserParentalPin)
      <p class="text-xs text-amber-400">
        Você ainda não configurou um PIN em <a href="{{ route('account.index') }}" class="underline text-white">Minha Conta</a>.
      </p>
    @endif

    <form id="flx-parental-pin-form" class="space-y-3">
      <input id="flx-parental-pin-input"
             type="password"
             inputmode="numeric"
             pattern="\d{4}"
             maxlength="4"
             placeholder="••••"
             autocomplete="off"
             class="w-full text-center tracking-[0.5em] text-lg font-mono rounded-xl bg-zinc-950 border border-white/15 focus:border-red-500 px-4 py-2.5 text-white focus:outline-none">
      <p id="flx-parental-pin-error" class="hidden text-xs text-red-400"></p>
      <div class="flex items-center justify-center gap-2 pt-1">
        <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-semibold transition cursor-pointer">
          Confirmar PIN
        </button>
        <a href="{{ route('home') }}"
           class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-zinc-200 text-sm font-medium transition">
          Voltar
        </a>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  const STORAGE_KEY = @json($parentalScopeKey);
  const HAS_USER_PIN = @json($hasUserParentalPin);
  const VERIFY_URL = @json(route('parental.verify-pin', [], false));
  const CSRF_TOKEN = @json(csrf_token());

  const modal = document.getElementById('flx-parental-pin-modal');
  const form = document.getElementById('flx-parental-pin-form');
  const input = document.getElementById('flx-parental-pin-input');
  const errorEl = document.getElementById('flx-parental-pin-error');
  if (!modal || !form || !input) return;

  function pauseAll() {
    document.querySelectorAll('video').forEach((v) => {
      try { v.pause(); } catch (e) {}
    });
    if (window.videojs && typeof window.videojs.getAllPlayers === 'function') {
      window.videojs.getAllPlayers().forEach((p) => {
        try { if (p && typeof p.pause === 'function') p.pause(); } catch (e) {}
      });
    }
  }

  function unlock() {
    modal.classList.add('hidden');
  }

  function showError(msg) {
    if (!errorEl) return;
    errorEl.textContent = msg;
    errorEl.classList.remove('hidden');
  }

  let alreadyVerified = false;
  try {
    alreadyVerified = window.localStorage.getItem(STORAGE_KEY) === '1';
  } catch (e) {}

  if (alreadyVerified && HAS_USER_PIN) {
    unlock();
    return;
  }

  pauseAll();
  const guardInterval = setInterval(() => {
    if (modal.classList.contains('hidden')) {
      clearInterval(guardInterval);
      return;
    }
    pauseAll();
  }, 500);

  setTimeout(() => input.focus(), 100);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (errorEl) errorEl.classList.add('hidden');

    const pin = (input.value || '').trim();
    if (!/^\d{4}$/.test(pin)) {
      showError('Digite exatamente 4 dígitos numéricos.');
      return;
    }

    if (!HAS_USER_PIN) {
      showError('Configure um PIN de 4 dígitos em Minha Conta primeiro.');
      return;
    }

    try {
      const res = await fetch(VERIFY_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ pin }),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) {
        showError(data.message || 'PIN inválido.');
        return;
      }

      try {
        window.localStorage.setItem(STORAGE_KEY, '1');
      } catch (err) {}

      clearInterval(guardInterval);
      unlock();
    } catch (err) {
      showError('Erro de conexão ao validar o PIN.');
    }
  });
})();
</script>
@endif

@endsection
