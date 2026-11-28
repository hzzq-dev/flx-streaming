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

  <header id="flx-audio-header" class="{{ $hdrCollapseMobile ? 'flx-mobile-scroll-collapse' : '' }} sticky top-0 z-40 bg-[#faf8f3]/95 dark:bg-[#0a0a0c]/95 backdrop-blur-md border-b border-[#e4dfd4] dark:border-white/5 transition-colors">
    <div class="px-4 md:px-14 py-3.5 flex items-center justify-between gap-3">
      <div class="flex items-center gap-6 md:gap-8 min-w-0">
        @include('partials.brand-logo', ['size' => 'lg'])

        <nav class="hidden md:flex items-center gap-2 text-sm text-[#5c574e] dark:text-gray-300">
          @if($hdrUseCustom && count($hdrItems) > 0)
            @foreach($hdrItems as $item)
              @php
                $lbl = (string) ($item["label"] ?? "Item");
                $url = (string) ($item["url"] ?? "/");
                $dot = trim((string) ($item["dot_color"] ?? ""));
                $newTab = (bool) ($item["new_tab"] ?? false);
                $pill = (bool) ($item["active_pill"] ?? false);
                $isRadioLink = rtrim($url, "/") === "/radios" || str_contains($url, "/radios");
              @endphp
              <a href="{{ $url }}"
                 @if($newTab) target="_blank" rel="noopener noreferrer" @endif
                 class="{{ ($pill || $isRadioLink) ? 'bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-4 py-1.5 rounded-full transition whitespace-nowrap inline-flex items-center gap-1.5' : 'inline-flex items-center gap-1.5 hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap' }}">
                @if($dot !== "")
                  <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ e($dot) }};"></span>
                @endif
                <span>{{ $lbl }}</span>
              </a>
            @endforeach
          @else
            <a href="{{ route('home') }}" class="hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap">
              Início
            </a>
            <a href="{{ route('audio.index') }}" class="inline-flex items-center gap-1.5 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-4 py-1.5 rounded-full transition whitespace-nowrap">
              <span class="w-2 h-2 rounded-full bg-red-600"></span>
              <span>Rádios</span>
            </a>
            @foreach($navCategories as $cat)
              @php
                $catName = is_object($cat) ? ($cat->name ?? "") : ($cat["name"] ?? "");
                $catSlug = is_object($cat) ? ($cat->slug ?? \Illuminate\Support\Str::slug($catName)) : ($cat["slug"] ?? \Illuminate\Support\Str::slug($catName));
              @endphp
              @if($catName !== "")
                <a href="{{ route('home') }}#cat-{{ $catSlug }}" class="hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap">
                  {{ $catName }}
                </a>
              @endif
            @endforeach
          @endif
        </nav>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 text-[#5c574e] dark:text-gray-300 shrink-0">
        <button id="btn-toggle-theme" type="button" title="Alternar tema claro (off-white) / escuro" aria-label="Alternar tema claro (off-white) / escuro"
                class="w-9 h-9 rounded-full hover:bg-[#eae4d8] dark:hover:bg-white/10 hidden sm:flex items-center justify-center text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white transition cursor-pointer">
          <svg id="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
          </svg>
          <svg id="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
          </svg>
        </button>

        @auth
          <a href="{{ route('my-list') }}"
             class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 px-3 py-1.5 rounded-full transition">
            <span>&#9829;</span>
            <span class="hidden sm:inline">Minha Lista</span>
          </a>
          @include('partials.notification-bell')

          <a href="{{ route('account.index') }}"
             class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 px-3 py-1.5 rounded-full transition">
            <span class="hidden sm:inline">Minha Conta</span>
          </a>
        @else
          <a href="{{ route('login') }}"
             class="text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 px-3.5 py-1.5 rounded-full transition">
            Entrar
          </a>
          <a href="{{ route('register') }}"
             class="text-xs font-bold text-white bg-red-600 hover:bg-red-500 px-3.5 py-1.5 rounded-full transition">
            Criar conta
          </a>
        @endauth
      </div>
    </div>

    <!-- Pílulas de Navegação no Mobile -->
    @if($hdrUseCustom && count($hdrItems) > 0)
      <nav class="flx-mobile-cat-nav md:hidden flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-3 text-xs text-[#5c574e] dark:text-gray-300">
        @foreach($hdrItems as $item)
          @php
            $lbl = (string) ($item["label"] ?? "Item");
            $url = (string) ($item["url"] ?? "/");
            $dot = trim((string) ($item["dot_color"] ?? ""));
            $newTab = (bool) ($item["new_tab"] ?? false);
            $pill = (bool) ($item["active_pill"] ?? false);
            $isRadioLink = rtrim($url, "/") === "/radios" || str_contains($url, "/radios");
          @endphp
          <a href="{{ $url }}"
             @if($newTab) target="_blank" rel="noopener noreferrer" @endif
             class="{{ ($pill || $isRadioLink) ? 'shrink-0 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-3.5 py-1.5 rounded-full' : 'shrink-0 inline-flex items-center gap-1.5 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition' }}">
            @if($dot !== "")
              <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ e($dot) }};"></span>
            @endif
            <span>{{ $lbl }}</span>
          </a>
        @endforeach
      </nav>
    @else
      <nav class="flx-mobile-cat-nav md:hidden flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-3 text-xs text-[#5c574e] dark:text-gray-300">
        <a href="{{ route('home') }}" class="shrink-0 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition">
          Início
        </a>
        <a href="{{ route('audio.index') }}"
           class="shrink-0 inline-flex items-center gap-1.5 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-3.5 py-1.5 rounded-full">
          <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
          <span>Rádios</span>
        </a>
        @foreach($navCategories as $cat)
          @php
            $catName = is_object($cat) ? ($cat->name ?? "") : ($cat["name"] ?? "");
            $catSlug = is_object($cat) ? ($cat->slug ?? \Illuminate\Support\Str::slug($catName)) : ($cat["slug"] ?? \Illuminate\Support\Str::slug($catName));
          @endphp
          @if($catName !== "")
            <a href="{{ route('home') }}#cat-{{ $catSlug }}" class="shrink-0 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition">
              {{ $catName }}
            </a>
          @endif
        @endforeach
      </nav>
    @endif
  </header>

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
              <div class="text-xs bg-amber-500/10 border border-amber-500/25 text-amber-900 dark:text-amber-300 rounded-lg px-3 py-2 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                <span>
                  No ar agora: <strong>{{ $currentProgram->program_name }}</strong>
                  @if(!empty($currentProgram->host_name))
                    <span class="text-[#5c574e] dark:text-gray-300 font-normal">— {{ $currentProgram->host_name }}</span>
                  @endif
                </span>
                <span class="text-[11px] text-[#756f64] dark:text-gray-400 font-normal whitespace-nowrap">
                  {{ $currentProgram->start_time }}–{{ $currentProgram->end_time }}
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