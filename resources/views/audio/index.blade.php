<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rádios e Áudio — Fluxo Streaming</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script>
    (function () {
      try {
        var savedTheme = localStorage.getItem('fluxo_theme');
        var isLight = savedTheme === 'light';
        document.documentElement.classList.toggle('dark', !isLight);
        document.documentElement.classList.toggle('light', isLight);
      } catch (e) {}
    })();
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { darkMode: 'class' };
  </script>
  <meta name="theme-color" content="#0a0a0c">
  @include('partials.tracking-head')
  @include('partials.theme-styles')
</head>
<body class="min-h-screen bg-[#f4f1ea] text-[#24211c] dark:bg-[#0a0a0c] dark:text-white antialiased selection:bg-red-600 selection:text-white overflow-x-hidden transition-colors duration-200 pb-28">
  @php
    $isVip = auth()->check() && auth()->user()->isVipActive();
    $navCategories = isset($categories) && is_iterable($categories)
      ? $categories
      : \App\Models\Category::where('is_active', true)->orderBy('sort_order')->get();
  @endphp

  @php
    $audioSettings = $settings ?? \App\Models\SiteSetting::current();
    $hdrTheme = is_array($audioSettings->theme_settings ?? null)
        ? $audioSettings->theme_settings
        : (json_decode((string) ($audioSettings->theme_settings ?? "{}"), true) ?: []);
    $hdrCfg = is_array($hdrTheme["header_menu"] ?? null) ? $hdrTheme["header_menu"] : [];
    $hdrUseCustom = (bool) ($hdrCfg["use_custom_items"] ?? false);
    $hdrCollapseMobile = (bool) ($hdrCfg["collapse_nav_on_mobile_scroll"] ?? true);
    $hdrItems = is_array($hdrCfg["items"] ?? null) ? $hdrCfg["items"] : [];
  @endphp

  <style>
    @media (max-width: 767px) {
      header#flx-audio-header.flx-mobile-scroll-collapse nav.flx-mobile-cat-nav {
        max-height: 52px;
        opacity: 1;
        overflow: hidden;
        transition: max-height 0.22s ease, opacity 0.16s ease, padding-bottom 0.22s ease;
        will-change: max-height, opacity;
      }
      header#flx-audio-header.flx-mobile-scroll-collapse.is-scrolled nav.flx-mobile-cat-nav {
        max-height: 0 !important;
        opacity: 0 !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        pointer-events: none;
      }
    }
  </style>

  @include('partials.navbar')

  <script>
    (function () {
      const hdr = document.getElementById("flx-audio-header");
      if (!hdr || !hdr.classList.contains("flx-mobile-scroll-collapse")) return;

      let rafId = null;
      let collapsed = false;

      const updateState = () => {
        rafId = null;
        if (window.innerWidth >= 768) {
          if (collapsed) {
            collapsed = false;
            hdr.classList.remove("is-scrolled");
          }
          return;
        }

        const y = Math.max(
          0,
          window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0
        );

        if (!collapsed && y > 110) {
          collapsed = true;
          hdr.classList.add("is-scrolled");
        } else if (collapsed && y < 25) {
          collapsed = false;
          hdr.classList.remove("is-scrolled");
        }
      };

      const onScrollOrResize = () => {
        if (rafId === null) {
          rafId = window.requestAnimationFrame(updateState);
        }
      };

      window.addEventListener("scroll", onScrollOrResize, { passive: true });
      window.addEventListener("resize", onScrollOrResize, { passive: true });
      updateState();
    })();
  </script>
@include('partials.hub-menu')

  <main class="px-4 md:px-14 py-8 space-y-8">
    <div>
      <h1 class="text-2xl md:text-3xl font-black tracking-tight">Emissoras de Rádio</h1>
      <p class="text-sm text-[#5c574e] dark:text-gray-400 mt-1">
        Ouça nossas rádios ao vivo ou explore os programas e podcasts sob demanda.
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
      @foreach($stations as $station)
        @php
          $currentProgram = method_exists($station, 'currentProgram') ? $station->currentProgram() : null;
          $nextProgram = method_exists($station, 'nextProgram') ? $station->nextProgram() : null;
          $liveTitle = $currentProgram
              ? ($currentProgram->program_name . ' — ' . $station->name)
              : ('Transmissão ao Vivo — ' . $station->name);
          $playerCover = $station->logo_src ?: ($station->cover_src ?? '');
          $stationColor = filled($station->accent_color) ? trim($station->accent_color) : null;
        @endphp
        <article class="bg-[#faf8f3] dark:bg-[#141821] border border-[#e4dfd4] dark:border-white/10 rounded-xl overflow-hidden flex flex-col shadow-sm dark:shadow-md" @if($stationColor) style="border-color: {{ $stationColor }}66 !important;" @endif>
          @if(!empty($station->cover_src))
            <div class="w-full aspect-video bg-[#e5dfd2] dark:bg-zinc-900 overflow-hidden">
              <img src="{{ $station->cover_src }}" alt="{{ $station->name }}" class="w-full h-full object-cover">
            </div>
          @endif

          <div class="p-4 flex-1 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                @if(!empty($station->logo_src))
                  <img src="{{ $station->logo_src }}" alt="Logo {{ $station->name }}"
                       class="w-9 h-9 rounded-lg object-contain bg-[#efeae0] dark:bg-[#0f1117] border border-[#dfd9cc] dark:border-white/10 p-1 shrink-0">
                @endif
                <h2 class="text-base font-bold truncate">{{ $station->name }}</h2>
              </div>
              @if($station->is_live_enabled && !empty($station->stream_url))
                <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-red-600/15 text-red-700 dark:text-red-400 shrink-0">
                  AO VIVO
                </span>
              @endif
            </div>

            @if($currentProgram)
              @php $progPct = $currentProgram->progressPercent(); @endphp
              <div class="text-xs bg-amber-500/10 border border-amber-500/25 text-amber-900 dark:text-amber-300 rounded-lg px-3 py-2">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                  <span>
                    <strong>{{ $currentProgram->program_name }}</strong>
                    @if(!empty($currentProgram->host_name))
                      <span class="text-[#5c574e] dark:text-gray-300 font-normal">— {{ $currentProgram->host_name }}</span>
                    @endif
                  </span>
                  <span class="text-[11px] text-[#756f64] dark:text-gray-400 font-normal whitespace-nowrap">
                    {{ substr((string) $currentProgram->start_time, 0, 5) }}–{{ substr((string) $currentProgram->end_time, 0, 5) }}
                  </span>
                </div>
                @php
  $rpTheme = \App\Models\SiteSetting::current()->theme();
  $rpEnabled = (bool) ($rpTheme['radio_progress_enabled'] ?? true);
  $rpHeight = max(2, min(10, (int) ($rpTheme['radio_progress_height'] ?? 4)));
  $rpColor = (!empty($rpTheme['radio_progress_use_station_color']) && !empty($station->accent_color))
      ? trim((string) $station->accent_color)
      : (filled($rpTheme['radio_progress_color'] ?? null) ? trim((string) $rpTheme['radio_progress_color']) : '#f59e0b');
@endphp
@if($rpEnabled)
  <div style="width:100%; height:{{ $rpHeight }}px; border-radius:9999px; background:rgba(148,163,184,0.28); overflow:hidden; margin-top:6px;" aria-hidden="true">
    <div class="js-program-progress"
         data-start="{{ substr((string) $currentProgram->start_time, 0, 5) }}"
         data-end="{{ substr((string) $currentProgram->end_time, 0, 5) }}"
         style="width:{{ $progPct }}%; height:100%; border-radius:9999px; background:{{ $rpColor }}; transition:width 0.5s ease;"></div>
  </div>
@endif
              </div>
            @endif

            @if($nextProgram)
              <div class="text-[11px] text-[#5c574e] dark:text-gray-400 flex items-baseline justify-between gap-2 px-2">
                <span class="truncate">
                  <strong class="text-[#756f64] dark:text-gray-300">A seguir:</strong>
                  {{ $nextProgram->program_name }}
                </span>
              </div>
            @endif

            <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
              @if($station->is_live_enabled && !empty($station->stream_url))
                <button
                  type="button"
                  class="js-play-audio inline-flex items-center justify-center gap-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-semibold px-3.5 py-2 rounded-lg transition cursor-pointer" @if($stationColor) style="background-color: {{ $stationColor }} !important;" @endif
                  data-kind="station"
                  data-id="{{ $station->id }}"
                  data-station-id="{{ $station->id }}"
                  data-station-name="{{ $station->name }}"
                  data-title="{{ $liveTitle }}"
                  data-audio-url="{{ $station->stream_url }}"
                  data-cover="{{ $playerCover }}"
                >
                  {{ (($settings ?? \App\Models\SiteSetting::current())->theme()['radio_btn_icon'] ?? '▶') ?: '▶' }} Ouvir Ao Vivo
                </button>
              @endif

                            <a href="{{ route('audio.show', $station->slug) }}"
                 title="Ver programação e detalhes da emissora"
                 aria-label="Ver página da emissora {{ $station->name }}"
                 class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/20 text-[#24211c] dark:text-white text-lg font-bold leading-none transition shrink-0">
                +
              </a>
            </div>
          </div>
        </article>
      @endforeach
    </div>
  </main>

  <script>
    (function () {
      const btn = document.getElementById('btn-toggle-theme');
      const iconSun = document.getElementById('theme-icon-sun');
      const iconMoon = document.getElementById('theme-icon-moon');
      const sync = () => {
        const isDark = document.documentElement.classList.contains('dark');
        iconSun?.classList.toggle('hidden', !isDark);
        iconMoon?.classList.toggle('hidden', isDark);
      };
      sync();
      btn?.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextDark);
        document.documentElement.classList.toggle('light', !nextDark);
        try { localStorage.setItem('fluxo_theme', nextDark ? 'dark' : 'light'); } catch (e) {}
        sync();
      });
    })();
  </script>

  @include('partials.audio-player-bar')
  <script>
    document.querySelectorAll('.js-play-audio').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (typeof window.flxPlayAudio === 'function') {
          window.flxPlayAudio({
            kind: btn.dataset.kind,
            id: Number(btn.dataset.id),
            stationId: Number(btn.dataset.stationId),
            stationName: btn.dataset.stationName,
            title: btn.dataset.title,
            audioUrl: btn.dataset.audioUrl,
            cover: btn.dataset.cover,
          });
        }
      });
    });
  </script>
</body>
</html>