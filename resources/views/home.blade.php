<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fluxo Streaming</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Fluxo Streaming">
  <meta property="og:title" content="Fluxo Streaming">
  <meta property="og:description" content="Assista a filmes, séries e vídeos selecionados no Fluxo Streaming.">
  <meta property="og:url" content="{{ route('home') }}">
  <meta property="og:image" content="{{ asset('icons/icon-512.png') }}">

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
    tailwind.config = {
      darkMode: 'class',
    };
  </script>
  <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Adaptação dos partials internos (live-rail, continue-watching-rail, spotlight-rail, poll-widget) no modo off-white */
    html:not(.dark) #home-default-content section > h2,
    html:not(.dark) #home-default-content section h2.text-gray-100,
    html:not(.dark) #home-default-content section h2.text-white {
      color: #24211c;
    }
    html:not(.dark) #home-default-content .poll-card {
      background-color: #faf8f3;
      border-color: #e4dfd4;
      box-shadow: 0 10px 28px rgba(36, 33, 28, 0.06);
    }
    html:not(.dark) #home-default-content .poll-card h3 {
      color: #24211c;
    }
    html:not(.dark) #home-default-content .poll-card p {
      color: #5c574e;
    }
    html:not(.dark) #home-default-content .poll-total-badge {
      background-color: #efeae0;
      border-color: #dfd9cc;
      color: #4a453d;
    }
    html:not(.dark) #home-default-content .poll-option-btn {
      background-color: #f3efe6;
      border-color: #e2dcd0;
    }
    html:not(.dark) #home-default-content .poll-option-btn:hover {
      background-color: #eae4d8;
      border-color: #d3cbbd;
    }
    html:not(.dark) #home-default-content .poll-option-btn .text-white {
      color: #24211c;
    }
    html:not(.dark) #home-default-content .poll-stat-text {
      color: #36322b;
    }
  </style>

  <!-- PWA -->
  <link rel="manifest" href="/manifest.webmanifest">
  <meta id="meta-theme-color" name="theme-color" content="#0a0a0c">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Fluxo">
  <link rel="apple-touch-icon" href="/icons/icon-192.png">
  @include('partials.tracking-head')
  @include('partials.theme-styles')
</head>
<body class="relative bg-[#f4f1ea] text-[#24211c] dark:bg-[#0a0a0c] dark:text-white antialiased selection:bg-red-600 selection:text-white overflow-x-hidden transition-colors duration-200">

  @php
    $userFavorites = [];
    $userWatchLater = [];
    $isVip = auth()->check() && auth()->user()->isVipActive();

    if (auth()->check()) {
      $userListRows = \Illuminate\Support\Facades\DB::table('user_video_lists')
        ->where('user_id', auth()->id())
        ->whereIn('type', ['favorite', 'watch_later'])
        ->get(['video_id', 'type']);

      $userFavorites = $userListRows->where('type', 'favorite')->pluck('video_id')->map(fn ($id) => (int) $id)->values()->all();
      $userWatchLater = $userListRows->where('type', 'watch_later')->pluck('video_id')->map(fn ($id) => (int) $id)->values()->all();
    }

    $sanitizeValue = function ($value) use (&$sanitizeValue) {
      if ($value instanceof \__PHP_Incomplete_Class) {
        return json_decode(json_encode($value), true) ?? [];
      }
      if (is_array($value)) {
        return array_map($sanitizeValue, $value);
      }
      if ($value instanceof \Traversable) {
        $items = [];
        foreach ($value as $k => $v) {
          $items[$k] = $sanitizeValue($v);
        }
        return $items;
      }
      return $value;
    };

    $rawCategories = [];
    $catsInput = $categories ?? null;
    if ($catsInput instanceof \__PHP_Incomplete_Class) {
      $catsInput = json_decode(json_encode($catsInput), true) ?? [];
    }
    if (is_array($catsInput)) {
      $rawCategories = $catsInput;
    } elseif ($catsInput instanceof \Traversable) {
      foreach ($catsInput as $item) {
        $rawCategories[] = $item;
      }
    } elseif (is_object($catsInput)) {
      $rawCategories = get_object_vars($catsInput);
    }

    $safeCategories = [];
    foreach ($rawCategories as $cat) {
      $cat = $sanitizeValue($cat);
      if (is_array($cat)) {
        $id = (int) ($cat['id'] ?? 0);
        $name = (string) ($cat['name'] ?? ($cat['slug'] ?? ''));
        $slug = \Illuminate\Support\Str::slug((string) ($cat['slug'] ?? $name));
        $videosRaw = isset($cat['videos']) && is_array($cat['videos']) ? $cat['videos'] : [];
      } elseif (is_object($cat)) {
        $id = (int) ($cat->id ?? 0);
        $name = (string) ($cat->name ?? ($cat->slug ?? ''));
        $slug = \Illuminate\Support\Str::slug((string) ($cat->slug ?? $name));
        $vRaw = $cat->videos ?? [];
        $vRaw = $sanitizeValue($vRaw);
        $videosRaw = is_array($vRaw) ? $vRaw : [];
      } else {
        $id = 0;
        $name = (string) $cat;
        $slug = \Illuminate\Support\Str::slug($name);
        $videosRaw = [];
      }

      if ($name === '') {
        continue;
      }

      $safeVideos = [];
      foreach ($videosRaw as $vid) {
        $vid = $sanitizeValue($vid);
        if (is_array($vid)) {
          $vid = (object) $vid;
        }
        if (! is_object($vid) || empty($vid->slug) || empty($vid->title)) {
          continue;
        }
        $safeVideos[] = $vid;
      }

      $safeCategories[] = (object) [
        'id' => $id,
        'name' => $name,
        'slug' => $slug,
        'videos' => $safeVideos,
      ];
    }

    $hasCategories = count($safeCategories) > 0;

    $sectionsList = [];
    if (isset($homeSections)) {
      if (is_array($homeSections)) {
        $sectionsList = $homeSections;
      } elseif ($homeSections instanceof \Traversable) {
        foreach ($homeSections as $sec) {
          $sectionsList[] = $sec;
        }
      } elseif (is_object($homeSections) && method_exists($homeSections, 'all')) {
        $sectionsList = $homeSections->all();
      }
    }

    $hasCustomAdSlot = false;
    foreach ($sectionsList as $s) {
      $sType = is_object($s) ? ($s->type ?? '') : (is_array($s) ? ($s['type'] ?? '') : '');
      if ($sType === 'ad_slot') {
        $hasCustomAdSlot = true;
        break;
      }
    }
  @endphp

  <!-- Navbar Superior -->
  @php
    $hdrTheme = is_array($settings->theme_settings ?? null)
        ? $settings->theme_settings
        : (json_decode((string) ($settings->theme_settings ?? "{}"), true) ?: []);
    $hdrCfg = is_array($hdrTheme["header_menu"] ?? null) ? $hdrTheme["header_menu"] : [];
    $hdrUseCustom = (bool) ($hdrCfg["use_custom_items"] ?? false);
    $hdrCollapseMobile = (bool) ($hdrCfg["collapse_nav_on_mobile_scroll"] ?? true);
    $hdrItems = is_array($hdrCfg["items"] ?? null) ? $hdrCfg["items"] : [];
  @endphp

  <style>
    @media (max-width: 767px) {
      header#flx-main-header.flx-mobile-scroll-collapse nav.flx-mobile-cat-nav {
        max-height: 52px;
        opacity: 1;
        overflow: hidden;
        transition: max-height 0.22s ease, opacity 0.16s ease, padding-bottom 0.22s ease;
        will-change: max-height, opacity;
      }
      header#flx-main-header.flx-mobile-scroll-collapse.is-scrolled nav.flx-mobile-cat-nav {
        max-height: 0 !important;
        opacity: 0 !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        pointer-events: none;
      }
    }
  </style>

  <header id="flx-main-header" class="{{ $hdrCollapseMobile ? 'flx-mobile-scroll-collapse' : '' }} sticky top-0 z-40 bg-[#faf8f3]/95 dark:bg-[#0a0a0c]/95 backdrop-blur-md border-b border-[#e4dfd4] dark:border-white/5 transition-colors">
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
              @endphp
              <a href="{{ $url }}"
                 @if($newTab) target="_blank" rel="noopener noreferrer" @endif
                 class="{{ $pill ? 'bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-4 py-1.5 rounded-full transition whitespace-nowrap inline-flex items-center gap-1.5' : 'inline-flex items-center gap-1.5 hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap' }}">
                @if($dot !== "")
                  <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ e($dot) }};"></span>
                @endif
                <span>{{ $lbl }}</span>
              </a>
            @endforeach
          @else
            <a href="{{ route('home') }}" class="bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-4 py-1.5 rounded-full transition">
              Início
            </a>
            <a href="{{ route('audio.index') }}"
               class="inline-flex items-center gap-1.5 hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap">
              <span class="w-2 h-2 rounded-full bg-red-600"></span>
              <span>Rádios</span>
            </a>
            @foreach($safeCategories as $cat)
              <a href="#cat-{{ $cat->slug }}" class="hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap">
                {{ $cat->name }}
              </a>
            @endforeach
          @endif
        </nav>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 text-[#5c574e] dark:text-gray-300 shrink-0">
        <!-- Busca Instantânea (Lupa Expansível) -->
        <div id="search-box" class="relative flex items-center">
          <button id="btn-toggle-search" type="button" title="Buscar vídeos" aria-label="Buscar vídeos"
                  class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-full bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 flex items-center justify-center text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white transition cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
          </button>

          <div id="search-input-wrap" class="hidden items-center bg-[#efeae0] dark:bg-zinc-900 border border-[#d8d1c3] dark:border-white/20 rounded-full px-3 py-1.5 w-44 sm:w-64 transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#756f64] dark:text-gray-400 shrink-0 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input id="home-search-input" type="search" placeholder="Buscar títulos..."
                   class="w-full bg-transparent text-xs sm:text-sm text-[#24211c] dark:text-white placeholder-[#8a8377] dark:placeholder-gray-400 focus:outline-none">
            <button id="btn-clear-search" type="button" aria-label="Fechar busca"
                    class="ml-1.5 text-[#756f64] hover:text-[#24211c] dark:text-gray-400 dark:hover:text-white text-base leading-none cursor-pointer">&times;</button>
          </div>
        </div>

        <!-- Botão Alternar Tema Off-White / Escuro -->
        <button id="btn-toggle-theme" type="button" title="Alternar tema claro (off-white) / escuro" aria-label="Alternar tema claro (off-white) / escuro"
                class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-full hover:bg-[#eae4d8] dark:hover:bg-white/10 hidden sm:flex items-center justify-center text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white transition cursor-pointer">
          <svg id="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
          </svg>
          <svg id="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
          </svg>
        </button>

        <button id="btn-install-pwa" type="button"
                class="hidden items-center gap-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-full transition cursor-pointer">
          Instalar App
        </button>

        @auth
          @if($isVip)
            <span class="hidden sm:inline text-[11px] font-bold bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-500/35 px-2.5 py-1 rounded-full">
              VIP
            </span>
          @endif

          @if(auth()->user()->isMinor())
            <span class="hidden sm:inline text-[11px] font-bold bg-green-500/20 text-green-800 dark:text-green-300 border border-green-500/35 px-2.5 py-1 rounded-full">
              Livre / Kids
            </span>
          @endif

          <span class="hidden lg:inline text-xs text-[#5c574e] dark:text-gray-300">
            Olá, <strong class="text-[#24211c] dark:text-white">{{ auth()->user()->first_name ?: auth()->user()->name }}</strong>
          </span>

          <a href="{{ route('my-list') }}"
             class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 shrink-0 text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 rounded-full transition">
            <span>&#9829;</span>
            <span class="hidden sm:inline">Minha Lista</span>
          </a>

          @include('partials.notification-bell')

          <a href="{{ route('account.index') }}"
             class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 shrink-0 text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 rounded-full transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span class="hidden sm:inline">Minha Conta</span>
          </a>

          @if(auth()->user()->is_admin)
            <a href="/admin" title="Painel Admin" class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 inline-flex items-center justify-center hover:text-[#24211c] dark:hover:text-white transition rounded-full bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
            </a>
          @endif

          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Sair" aria-label="Sair" class="inline-flex items-center justify-center w-8 h-8 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 shrink-0 text-xs font-semibold text-[#36322b] dark:text-gray-300 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 rounded-full transition cursor-pointer">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
              </svg>
              <span class="hidden sm:inline">Sair</span>
            </button>
          </form>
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
          @endphp
          <a href="{{ $url }}"
             @if($newTab) target="_blank" rel="noopener noreferrer" @endif
             class="{{ $pill ? 'shrink-0 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-3.5 py-1.5 rounded-full' : 'shrink-0 inline-flex items-center gap-1.5 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition' }}">
            @if($dot !== "")
              <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ e($dot) }};"></span>
            @endif
            <span>{{ $lbl }}</span>
          </a>
        @endforeach
      </nav>
    @elseif($hasCategories)
      <nav class="flx-mobile-cat-nav md:hidden flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-3 text-xs text-[#5c574e] dark:text-gray-300">
        <a href="{{ route('home') }}" class="shrink-0 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-3.5 py-1.5 rounded-full">
          Início
        </a>
        <a href="{{ route('audio.index') }}"
           class="shrink-0 inline-flex items-center gap-1.5 bg-red-600/15 hover:bg-red-600/25 border border-red-600/30 text-red-800 dark:text-red-300 font-semibold px-3.5 py-1.5 rounded-full transition">
          <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
          <span>Rádios</span>
        </a>
        @foreach($safeCategories as $cat)
          <a href="#cat-{{ $cat->slug }}" class="shrink-0 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition">
            {{ $cat->name }}
          </a>
        @endforeach
      </nav>
    @endif
  </header>

  <script>
    (function () {
      const hdr = document.getElementById("flx-main-header");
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

        // Histerese: esconde só após 110px e só reabre antes de 25px para evitar loop de altura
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

  @if(session('error'))
    <div class="px-4 md:px-14 pt-3">
      <div class="bg-amber-500/15 border border-amber-500/35 text-amber-900 dark:text-amber-200 text-sm rounded-xl px-4 py-3">
        {{ session('error') }}
      </div>
    </div>
  @endif

  <!-- Resultados da Busca Instantânea -->
  <section id="search-results-section" class="hidden px-4 md:px-14 py-6 min-h-[60vh] space-y-4">
    <div class="flex items-center justify-between gap-4">
      <h2 id="search-results-heading" class="text-base md:text-lg font-bold text-[#24211c] dark:text-white"></h2>
      <button id="btn-reset-search" type="button" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:text-red-500 dark:hover:text-red-300 cursor-pointer">
        Limpar busca
      </button>
    </div>
    <div id="search-results-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4"></div>
    <p id="search-empty-msg" class="hidden text-sm text-[#756f64] dark:text-gray-400 py-8 text-center">
      Nenhum título encontrado para essa busca.
    </p>
  </section>

  <!-- Conteúdo Padrão da Home (ocultado durante a busca) -->
  <div id="home-default-content" class="space-y-8 pb-28">
    @foreach($sectionsList as $section)
      @php
        $secObj = is_array($section) ? (object) $section : $section;
        $secType = $secObj->type ?? '';
        $secAdCode = $secObj->ad_code ?? null;
      @endphp

      @if($secType === 'promo_carousel')
        @include('partials.promo-carousel')
      @elseif($secType === 'ad_slot')
        @if($settings->ads_enabled && ! $isVip && filled($secAdCode))
          <section class="px-4 md:px-14 pb-2 flex flex-col items-center">
            <span class="text-[10px] uppercase tracking-[0.2em] text-[#8a8377] dark:text-gray-500 mb-1.5">Publicidade</span>
            <div class="w-full flex justify-center overflow-hidden">
              {!! $secAdCode !!}
            </div>
          </section>
        @endif
      @elseif($secType === 'live_rail')
        @include('partials.live-rail')
      @elseif($secType === 'live_radios')
        @if(!empty($liveStations) && $liveStations->isNotEmpty())
          <section class="px-4 md:px-14 space-y-3">
            <div class="flex items-center justify-between gap-4">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-red-600 animate-pulse"></span>
                <h2 class="text-base md:text-lg font-bold text-[#24211c] dark:text-gray-100">Rádios ao Vivo</h2>
              </div>
              <a href="{{ route('audio.index') }}" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline">
                Ver todas →
              </a>
            </div>

            <div class="relative group/radios">
              <button
                type="button"
                onclick="const rail = document.getElementById('home-live-radios-rail'); if (rail) rail.scrollBy({ left: -420, behavior: 'smooth' });"
                aria-label="Rádios anteriores"
                class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-[#faf8f3]/95 dark:bg-[#18181b]/95 hover:bg-red-600 text-[#24211c] dark:text-white hover:text-white border border-[#dcd5c7] dark:border-white/15 shadow-lg transition cursor-pointer absolute left-2 top-1/2 -translate-y-1/2 z-10 opacity-0 group-hover/radios:opacity-100"
              >
                &#8249;
              </button>

              <div id="home-live-radios-rail" class="flex gap-3.5 overflow-x-auto no-scrollbar py-1 scroll-smooth">
                @php
                  $radioPalettes = [
                    "from-rose-600/45 via-red-950/60 to-[#11131a]",
                    "from-amber-500/45 via-orange-950/60 to-[#11131a]",
                    "from-emerald-500/45 via-teal-950/60 to-[#11131a]",
                    "from-sky-500/45 via-blue-950/60 to-[#11131a]",
                    "from-violet-500/45 via-purple-950/60 to-[#11131a]",
                    "from-cyan-500/45 via-indigo-950/60 to-[#11131a]",
                  ];
                @endphp
                @foreach($liveStations as $station)
                  @php
                    $currentProgram = method_exists($station, "currentProgram") ? $station->currentProgram() : null;
                    $liveTitle = $currentProgram
                        ? ($currentProgram->program_name . " — " . $station->name)
                        : ("Transmissão ao Vivo — " . $station->name);
                    $playerCover = $station->logo_src ?: ($station->cover_src ?? "");
                    $hasCover = filled($station->cover_src);
                    $hasLogo = filled($station->logo_src);
                    $palette = $radioPalettes[abs(crc32($station->slug ?: $station->name)) % count($radioPalettes)];
                    $initials = mb_strtoupper(mb_substr(preg_replace("/[^[:alnum:]]/u", "", $station->name), 0, 2));
                    $stationColor = filled($station->accent_color) ? trim($station->accent_color) : null;
                  @endphp
                  <div class="flx-radio-card-art relative overflow-hidden flex-none w-72 sm:w-80 bg-[#141821] border border-white/15 rounded-xl p-3.5 flex flex-col gap-2.5 shadow-lg group/card hover:border-red-500/60 transition" @if($stationColor) style="border-color: {{ $stationColor }}66 !important;" @endif>
                    @if($hasCover)
                      <img src="{{ $station->cover_src }}" alt="" aria-hidden="true"
                           class="absolute inset-0 w-full h-full object-cover opacity-85 pointer-events-none select-none transition duration-500 group-hover/card:scale-105">
                      <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/55 to-black/45 pointer-events-none"></div>
                    @elseif($hasLogo)
                      <img src="{{ $station->logo_src }}" alt="" aria-hidden="true"
                           class="absolute inset-0 w-full h-full object-cover scale-150 blur-xl opacity-50 pointer-events-none select-none transition duration-500 group-hover/card:scale-[1.65]">
                      <div class="absolute inset-0 bg-gradient-to-br from-black/45 via-[#141821]/75 to-black/90 pointer-events-none"></div>
                    @elseif($stationColor)
                      <div class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, {{ $stationColor }}55 0%, {{ $stationColor }}22 45%, #11131a 100%);"></div>
                    @else
                      <div class="absolute inset-0 bg-gradient-to-br {{ $palette }} pointer-events-none"></div>
                    @endif

                    <div class="relative z-10 flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2.5 min-w-0">
                        @if($hasLogo)
                          <img src="{{ $station->logo_src }}" alt="Logo {{ $station->name }}"
                               class="w-10 h-10 rounded-lg object-contain bg-white/95 border border-white/20 p-1 shrink-0 shadow">
                        @else
                          <div class="w-10 h-10 rounded-lg bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center text-xs font-black tracking-wider text-white shrink-0 shadow">
                            {{ $initials ?: "FM" }}
                          </div>
                        @endif
                        <strong class="text-sm font-bold text-white truncate drop-shadow">{{ $station->name }}</strong>
                      </div>
                      <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-red-600/85 text-white border border-red-400/30 backdrop-blur-sm shrink-0">
                        AO VIVO
                      </span>
                    </div>

                    @if($currentProgram)
                      <div class="relative z-10 text-xs bg-black/55 border border-amber-400/30 text-amber-200 rounded-lg px-2.5 py-1.5 backdrop-blur-sm flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                        <span class="truncate">
                          No ar: <strong>{{ $currentProgram->program_name }}</strong>
                          @if($currentProgram->host_name)
                            <span class="text-gray-200 font-normal">— {{ $currentProgram->host_name }}</span>
                          @endif
                        </span>
                        <span class="text-[11px] text-gray-300 font-normal whitespace-nowrap">
                          {{ $currentProgram->start_time }}–{{ $currentProgram->end_time }}
                        </span>
                      </div>
                    @endif

                    <div class="relative z-10 mt-auto flex items-center gap-2 pt-1">
                      <button
                        type="button"
                        class="js-play-audio inline-flex items-center justify-center gap-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-semibold px-3 py-2 rounded-lg shadow transition cursor-pointer" @if($stationColor) style="background-color: {{ $stationColor }} !important;" @endif
                        data-kind="station"
                        data-id="{{ $station->id }}"
                        data-station-id="{{ $station->id }}"
                        data-station-name="{{ $station->name }}"
                        data-title="{{ $liveTitle }}"
                        data-audio-url="{{ $station->stream_url }}"
                        data-cover="{{ $playerCover }}"
                      >
                        {{ (($settings ?? \App\Models\SiteSetting::current())->theme()["radio_btn_icon"] ?? "▶") ?: "▶" }} Ouvir Ao Vivo
                      </button>

                      @if(($station->episodes_count ?? 0) > 0)
                        <a href="{{ route("audio.show", $station->slug) }}"
                           class="inline-flex items-center justify-center bg-black/50 hover:bg-black/70 text-gray-100 border border-white/15 text-xs font-semibold px-3 py-2 rounded-lg backdrop-blur-sm transition">
                          Episódios ({{ $station->episodes_count }})
                        </a>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>

              <button
                type="button"
                onclick="const rail = document.getElementById('home-live-radios-rail'); if (rail) rail.scrollBy({ left: 420, behavior: 'smooth' });"
                aria-label="Próximas rádios"
                class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-[#faf8f3]/95 dark:bg-[#18181b]/95 hover:bg-red-600 text-[#24211c] dark:text-white hover:text-white border border-[#dcd5c7] dark:border-white/15 shadow-lg transition cursor-pointer absolute right-2 top-1/2 -translate-y-1/2 z-10 opacity-0 group-hover/radios:opacity-100"
              >
                &#8250;
              </button>
            </div>
          </section>
        @endif
      @elseif($secType === 'continue_watching')
        @include('partials.continue-watching-rail')
      @elseif($secType === 'spotlight_rail')
        @include('partials.spotlight-rail')
      @elseif($secType === 'polls')
        @include('partials.poll-widget', [
          'activePolls' => $activePolls ?? collect(),
          'pollContext' => 'home',
        ])
      @elseif($secType === 'category_rail')
        @php
          $targetCatId = (int) (is_array($section) ? ($section['category_id'] ?? 0) : ($section->category_id ?? 0));
          $targetCatTitle = trim((string) (is_array($section) ? ($section['name'] ?? '') : ($section->name ?? '')));
          $targetCatIcon = trim((string) (is_array($section) ? ($section['icon'] ?? '') : ($section->icon ?? '')));
          $matchedCategory = null;
          foreach ($safeCategories as $catItem) {
            if ((int) ($catItem->id ?? 0) === $targetCatId) {
              $matchedCategory = $catItem;
              break;
            }
          }
        @endphp
        @if($matchedCategory && count($matchedCategory->videos) > 0)
          <section id="cat-{{ $matchedCategory->slug }}" class="px-4 md:px-14 space-y-3 scroll-mt-28">
            <h2 class="text-base md:text-lg font-bold text-[#24211c] dark:text-gray-100">{{ $targetCatIcon !== '' ? $targetCatIcon . ' ' : '' }}{{ $targetCatTitle !== '' ? $targetCatTitle : $matchedCategory->name }}</h2>

            <div class="flex gap-3.5 overflow-x-auto no-scrollbar py-2 scroll-smooth">
              @foreach($matchedCategory->videos as $item)
                @php
                  $createdYear = '';
                  if (!empty($item->created_at)) {
                    if (is_object($item->created_at) && method_exists($item->created_at, 'format')) {
                      $createdYear = $item->created_at->format('Y');
                    } elseif (is_string($item->created_at)) {
                      $createdYear = substr($item->created_at, 0, 4);
                    }
                  }
                  $cardData = [
                    'id' => $item->id ?? 0,
                    'title' => $item->title,
                    'logo' => $item->logo_src ?? null,
                    'description' => ($item->description ?? null) ?: 'Sem sinopse cadastrada.',
                    'watchUrl' => route('watch', $item->slug),
                    'toggleUrl' => route('lists.toggle', $item->slug, false),
                    'image' => ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null),
                    'previewSrc' => $item->preview_video_url ?? null,
                    'youtubeId' => $item->youtube_id ?? null,
                    'category' => $matchedCategory->name,
                    'duration' => !empty($item->is_live) ? 'AO VIVO' : (($item->duration ?? null) ?: ''),
                    'year' => $createdYear,
                  ];
                @endphp
                <a href="{{ route('watch', $item->slug) }}"
                   data-video="{{ json_encode($cardData) }}"
                   class="video-card group relative flex-none w-64 md:w-72 aspect-video bg-[#e5dfd2] dark:bg-zinc-900 rounded-lg overflow-hidden border border-[#dcd5c7] dark:border-white/10 transition duration-200 shadow-md dark:shadow-lg">
                  @if(!empty($item->backdrop_src) || !empty($item->poster_src))
                    <img src="{{ ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null) }}" alt="{{ $item->title }}"
                         class="w-full h-full object-cover">
                  @endif
                  @if(!empty($item->is_live))
                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 bg-red-600 text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded shadow">
                      <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                      AO VIVO
                    </span>
                  @endif
                  <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent">
                    <h3 class="text-sm font-semibold truncate text-white">{{ $item->title }}</h3>
                    @if(!empty($item->is_live))
                      <span class="text-[11px] font-semibold text-red-400">Transmissão ao vivo</span>
                    @elseif(!empty($item->duration))
                      <span class="text-[11px] text-gray-300">{{ $item->duration }}</span>
                    @endif
                  </div>
                </a>
              @endforeach
            </div>
          </section>
        @endif
      @elseif($secType === 'categories')
        @php
          $pinnedCategoryIds = collect($sectionsList ?? [])
            ->filter(fn ($s) => (is_array($s) ? ($s['type'] ?? '') : ($s->type ?? '')) === 'category_rail')
            ->map(fn ($s) => (int) (is_array($s) ? ($s['category_id'] ?? 0) : ($s->category_id ?? 0)))
            ->filter()
            ->all();
        @endphp
        @foreach($safeCategories as $category)
          @if(count($category->videos) > 0 && ! in_array((int) ($category->id ?? 0), $pinnedCategoryIds, true))
          <section id="cat-{{ $category->slug }}" class="px-4 md:px-14 space-y-3 scroll-mt-28">
            <h2 class="text-base md:text-lg font-bold text-[#24211c] dark:text-gray-100">{{ $category->name }}</h2>

            <div class="flex gap-3.5 overflow-x-auto no-scrollbar py-2 scroll-smooth">
              @foreach($category->videos as $item)
                @php
                  $createdYear = '';
                  if (!empty($item->created_at)) {
                    if (is_object($item->created_at) && method_exists($item->created_at, 'format')) {
                      $createdYear = $item->created_at->format('Y');
                    } elseif (is_string($item->created_at)) {
                      $createdYear = substr($item->created_at, 0, 4);
                    }
                  }
                  $cardData = [
                    'id' => $item->id ?? 0,
                    'title' => $item->title,
                    'logo' => $item->logo_src ?? null,
                    'description' => ($item->description ?? null) ?: 'Sem sinopse cadastrada.',
                    'watchUrl' => route('watch', $item->slug),
                    'toggleUrl' => route('lists.toggle', $item->slug, false),
                    'image' => ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null),
                    'previewSrc' => $item->preview_video_url ?? null,
                    'youtubeId' => $item->youtube_id ?? null,
                    'category' => $category->name,
                    'duration' => !empty($item->is_live) ? 'AO VIVO' : (($item->duration ?? null) ?: ''),
                    'year' => $createdYear,
                  ];
                @endphp
                <a href="{{ route('watch', $item->slug) }}"
                   data-video="{{ json_encode($cardData) }}"
                   class="video-card group relative flex-none w-64 md:w-72 aspect-video bg-[#e5dfd2] dark:bg-zinc-900 rounded-lg overflow-hidden border border-[#dcd5c7] dark:border-white/10 transition duration-200 shadow-md dark:shadow-lg">
                  @if(!empty($item->backdrop_src) || !empty($item->poster_src))
                    <img src="{{ ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null) }}" alt="{{ $item->title }}"
                         class="w-full h-full object-cover">
                  @endif
                  @if(!empty($item->is_live))
                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 bg-red-600 text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded shadow">
                      <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                      AO VIVO
                    </span>
                  @endif
                  <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent">
                    <h3 class="text-sm font-semibold truncate text-white">{{ $item->title }}</h3>
                    @if(!empty($item->is_live))
                      <span class="text-[11px] font-semibold text-red-400">Transmissão ao vivo</span>
                    @elseif(!empty($item->duration))
                      <span class="text-[11px] text-gray-300">{{ $item->duration }}</span>
                    @endif
                  </div>
                </a>
              @endforeach
            </div>
          </section>
          @endif
        @endforeach
      @endif
    @endforeach

    @if(! $hasCustomAdSlot && $settings->ads_enabled && ! $isVip && filled($settings->ad_home_banner_code))
      <section class="px-4 md:px-14 pb-2 flex flex-col items-center">
        <span class="text-[10px] uppercase tracking-[0.2em] text-[#8a8377] dark:text-gray-500 mb-1.5">Publicidade</span>
        <div class="w-full flex justify-center overflow-hidden">
          {!! $settings->ad_home_banner_code !!}
        </div>
      </section>
    @endif
  </div>

  <!-- Toast de confirmação das listas -->
  <div id="home-toast"
       class="hidden fixed bottom-5 right-5 z-50 bg-[#24211c] text-[#faf8f3] dark:bg-zinc-900 border border-[#3d3830] dark:border-white/15 text-xs font-semibold px-4 py-2.5 rounded-full shadow-2xl">
  </div>

  <!-- Card Flutuante Expandido no Hover (Estilo Netflix) -->
  <div id="hover-card"
       class="hidden absolute z-50 w-[340px] rounded-xl overflow-hidden bg-[#faf8f3] dark:bg-[#181818] shadow-[0_20px_50px_rgba(36,33,28,0.22)] dark:shadow-[0_20px_50px_rgba(0,0,0,0.9)] border border-[#dfd9cc] dark:border-white/15 transform transition-all duration-200 ease-out opacity-0 scale-95">
    <!-- Área de Mídia (Imagem + Vídeo MP4 / YouTube + Logo ou Título) -->
    <div class="relative w-full aspect-video bg-black overflow-hidden">
      <a id="hc-media-link" href="#" class="block w-full h-full">
        <img id="hc-img" src="" alt="" class="w-full h-full object-cover">
        <video id="hc-video" muted playsinline loop preload="none"
               class="absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-500 pointer-events-none"></video>
        <iframe id="hc-yt" src="" title="Prévia do vídeo"
                allow="autoplay; encrypted-media"
                class="hidden absolute inset-0 w-full h-full border-0 pointer-events-none"></iframe>
        <div class="absolute inset-0 bg-gradient-to-t from-black/80 dark:from-[#181818] via-transparent to-transparent"></div>

        <!-- Logo do Programa (substitui o título em texto quando existir) -->
        <img id="hc-logo" src="" alt=""
             class="hidden absolute bottom-3 left-4 max-h-10 max-w-[190px] object-contain drop-shadow-[0_2px_8px_rgba(0,0,0,0.9)]">
        <h3 id="hc-title" class="absolute bottom-3 left-4 right-14 text-lg font-extrabold tracking-wide text-white drop-shadow-md truncate"></h3>
      </a>

      <!-- Botão de Áudio da Prévia -->
      <button id="hc-audio-btn" type="button" title="Ativar/Desativar áudio"
              class="absolute bottom-3 right-3 z-10 w-8 h-8 rounded-full bg-black/55 hover:bg-black/80 border border-white/40 flex items-center justify-center text-white transition cursor-pointer">
        <svg id="hc-icon-muted" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
          <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
        </svg>
        <svg id="hc-icon-sound" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
        </svg>
      </button>
    </div>

    <!-- Corpo de Ações e Metadados -->
    <div class="p-4 space-y-3">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <a id="hc-play-btn" href="#" title="Assistir"
             class="w-9 h-9 rounded-full bg-[#24211c] hover:bg-[#3a352d] text-[#faf8f3] dark:bg-white dark:hover:bg-gray-200 dark:text-black flex items-center justify-center transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 fill-current ml-0.5" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
          </a>
          <button id="hc-list-btn" type="button" title="Ver mais tarde"
                  class="w-9 h-9 rounded-full border-2 border-[#a8a091] hover:border-[#24211c] text-[#36322b] dark:border-gray-400 dark:hover:border-white dark:text-white flex items-center justify-center transition cursor-pointer">
            <svg id="hc-icon-plus" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <svg id="hc-icon-check" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 hidden text-green-700 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </button>
          <button id="hc-like-btn" type="button" title="Favorito"
                  class="w-9 h-9 rounded-full border-2 border-[#a8a091] hover:border-[#24211c] text-[#36322b] dark:border-gray-400 dark:hover:border-white dark:text-white flex items-center justify-center transition cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M14 9V5a3 3 0 00-3-3l-4 9v11h11.28a2 2 0 002-1.7l1.38-9a2 2 0 00-2-2.3zM7 22H4a2 2 0 01-2-2v-7a2 2 0 012-2h3" />
            </svg>
          </button>
        </div>

        <button id="hc-more-btn" type="button" title="Mais informações"
                class="w-9 h-9 rounded-full border-2 border-[#a8a091] hover:border-[#24211c] text-[#36322b] dark:border-gray-400 dark:hover:border-white dark:text-white flex items-center justify-center transition cursor-pointer">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2 text-xs text-[#5c574e] dark:text-gray-300 font-medium">
        <span class="text-green-700 dark:text-green-400 font-bold" id="hc-year"></span>
        <span class="border border-[#b5ad9e] dark:border-gray-500 px-1.5 py-0.5 rounded text-[10px] leading-none text-[#36322b] dark:text-gray-200">HD</span>
        <span id="hc-duration"></span>
        <span id="hc-ends-at" class="hidden text-emerald-700 dark:text-emerald-400"></span>
      </div>

      <div class="text-xs text-[#24211c] dark:text-white font-medium flex items-center gap-2">
        <span id="hc-category"></span>
      </div>
    </div>
  </div>

  <!-- Modal Dinâmico de Mais Informações -->
  <div id="info-modal" class="hidden fixed inset-0 z-50 bg-black/70 dark:bg-black/80 backdrop-blur-sm flex items-center justify-center p-4"
       onclick="if(event.target === this) this.classList.add('hidden')">
    <div class="bg-[#faf8f3] dark:bg-[#141418] border border-[#dfd9cc] dark:border-white/10 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h3 id="modal-title" class="text-xl font-bold text-[#24211c] dark:text-white"></h3>
          <p id="modal-meta" class="text-xs text-[#756f64] dark:text-gray-400 mt-1"></p>
        </div>
        <button type="button" onclick="document.getElementById('info-modal').classList.add('hidden')"
                class="text-[#756f64] hover:text-[#24211c] dark:text-gray-400 dark:hover:text-white text-2xl leading-none">&times;</button>
      </div>
      <p id="modal-desc" class="text-[#4a453d] dark:text-gray-300 text-sm leading-relaxed"></p>
      <div class="pt-2">
        <a id="modal-watch" href="#"
           class="inline-flex items-center gap-2 bg-[#24211c] text-[#faf8f3] hover:bg-[#3a352d] dark:bg-white dark:text-black dark:hover:bg-gray-200 font-bold text-sm px-5 py-2 rounded-full transition">
          &#9654; Assistir agora
        </a>
      </div>
    </div>
  </div>

  <!-- Scripts: Tema Off-White/Escuro + Modal + Busca Instantânea + Hover Card Sincronizado -->
  <script>
    // 0. Alternador de Tema Off-White / Escuro
    (function () {
      const btn = document.getElementById('btn-toggle-theme');
      const iconSun = document.getElementById('theme-icon-sun');
      const iconMoon = document.getElementById('theme-icon-moon');
      const metaTheme = document.getElementById('meta-theme-color');

      const syncThemeUI = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (iconSun) iconSun.classList.toggle('hidden', !isDark);
        if (iconMoon) iconMoon.classList.toggle('hidden', isDark);
        if (metaTheme) metaTheme.setAttribute('content', isDark ? '#0a0a0c' : '#f4f1ea');
      };

      syncThemeUI();

      if (btn) {
        btn.addEventListener('click', () => {
          const isCurrentlyDark = document.documentElement.classList.contains('dark');
          const nextDark = !isCurrentlyDark;
          document.documentElement.classList.toggle('dark', nextDark);
          document.documentElement.classList.toggle('light', !nextDark);
          try {
            localStorage.setItem('fluxo_theme', nextDark ? 'dark' : 'light');
          } catch (e) {}
          syncThemeUI();
        });
      }
    })();

    function formatEndsAtFromDuration(durationStr) {
      if (!durationStr || String(durationStr).toUpperCase() === 'AO VIVO') return '';
      const text = String(durationStr).trim().toLowerCase();
      let seconds = 0;

      if (/^\d+:\d{1,2}(:\d{1,2})?$/.test(text)) {
        const parts = text.split(':').map(Number);
        seconds = parts.length === 3
          ? (parts[0] * 3600) + (parts[1] * 60) + parts[2]
          : (parts[0] * 60) + parts[1];
      } else {
        const h = text.match(/(\d+)\s*h/);
        const m = text.match(/(\d+)\s*m/) || text.match(/\d+\s*h\s*(\d+)(?!\s*s)/);
        const s = text.match(/(\d+)\s*s/);
        if (h) seconds += parseInt(h[1], 10) * 3600;
        if (m) seconds += parseInt(m[1], 10) * 60;
        if (s) seconds += parseInt(s[1], 10);
      }

      if (seconds <= 30) return '';
      const endDate = new Date(Date.now() + seconds * 1000);
      return 'Termina às ' + endDate.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    }

    function openInfoModal(data) {
      document.getElementById('modal-title').textContent = data.title || '';
      const endsAt = formatEndsAtFromDuration(data.duration);
      const metaParts = [data.category, data.year, data.duration, endsAt].filter(Boolean);
      document.getElementById('modal-meta').textContent = metaParts.join(' • ');
      document.getElementById('modal-desc').textContent = data.description || '';
      document.getElementById('modal-watch').href = data.watchUrl || '#';
      document.getElementById('info-modal').classList.remove('hidden');
    }

    (function () {
      const toggleBtn = document.getElementById('btn-toggle-search');
      const wrap = document.getElementById('search-input-wrap');
      const input = document.getElementById('home-search-input');
      const clearBtn = document.getElementById('btn-clear-search');
      const resetBtn = document.getElementById('btn-reset-search');
      const defaultContent = document.getElementById('home-default-content');
      const resultsSection = document.getElementById('search-results-section');
      const resultsHeading = document.getElementById('search-results-heading');
      const resultsGrid = document.getElementById('search-results-grid');
      const emptyMsg = document.getElementById('search-empty-msg');

      if (!toggleBtn || !input) return;

      const normalize = (str) => String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

      const catalogMap = new Map();
      document.querySelectorAll('.video-card[data-video]').forEach((el) => {
        try {
          const item = JSON.parse(el.dataset.video);
          if (item && item.id && !catalogMap.has(item.id)) {
            catalogMap.set(item.id, item);
          }
        } catch (e) {}
      });
      const catalog = Array.from(catalogMap.values());

      const closeSearch = () => {
        input.value = '';
        wrap.classList.add('hidden');
        wrap.classList.remove('flex');
        toggleBtn.classList.remove('hidden');
        resultsSection.classList.add('hidden');
        defaultContent.classList.remove('hidden');
      };

      const renderResults = (query) => {
        const q = normalize(query.trim());
        if (!q) {
          resultsSection.classList.add('hidden');
          defaultContent.classList.remove('hidden');
          return;
        }

        const matches = catalog.filter((item) => {
          const haystack = normalize(`${item.title} ${item.description} ${item.category}`);
          return haystack.includes(q);
        });

        defaultContent.classList.add('hidden');
        resultsSection.classList.remove('hidden');
        resultsHeading.textContent = `Resultados para "${query.trim()}" (${matches.length})`;
        resultsGrid.innerHTML = '';

        if (matches.length === 0) {
          emptyMsg.classList.remove('hidden');
          return;
        }

        emptyMsg.classList.add('hidden');
        matches.forEach((item) => {
          const a = document.createElement('a');
          a.href = item.watchUrl;
          a.className = 'group relative aspect-video bg-[#e5dfd2] dark:bg-zinc-900 rounded-lg overflow-hidden border border-[#dcd5c7] dark:border-white/10 hover:border-[#b5ad9e] dark:hover:border-white/35 transition block shadow-md dark:shadow-lg';

          if (item.image) {
            const img = document.createElement('img');
            img.src = item.image;
            img.alt = item.title;
            img.className = 'w-full h-full object-cover group-hover:scale-105 transition duration-300';
            a.appendChild(img);
          }

          const overlay = document.createElement('div');
          overlay.className = 'absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent';

          const h3 = document.createElement('h3');
          h3.className = 'text-sm font-semibold truncate text-white';
          h3.textContent = item.title;
          overlay.appendChild(h3);

          const meta = document.createElement('span');
          meta.className = 'text-[11px] text-gray-300';
          meta.textContent = [item.category, item.duration].filter(Boolean).join(' • ');
          overlay.appendChild(meta);

          a.appendChild(overlay);
          resultsGrid.appendChild(a);
        });
      };

      toggleBtn.addEventListener('click', () => {
        toggleBtn.classList.add('hidden');
        wrap.classList.remove('hidden');
        wrap.classList.add('flex');
        input.focus();
      });

      input.addEventListener('input', () => renderResults(input.value));
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && input.value.trim()) {
          e.preventDefault();
          window.location.href = @json(route('search')) + '?q=' + encodeURIComponent(input.value.trim());
        }
      });
      clearBtn?.addEventListener('click', closeSearch);
      resetBtn?.addEventListener('click', closeSearch);

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !wrap.classList.contains('hidden')) {
          closeSearch();
        }
      });
    })();

    (function () {
      if (!window.matchMedia('(hover: hover)').matches) return;

      const isAuthenticated = @json(auth()->check());
      const csrfToken = @json(csrf_token());
      const favoriteIds = new Set(@json($userFavorites));
      const watchLaterIds = new Set(@json($userWatchLater));

      const card = document.getElementById('hover-card');
      const img = document.getElementById('hc-img');
      const video = document.getElementById('hc-video');
      const ytFrame = document.getElementById('hc-yt');
      const logoEl = document.getElementById('hc-logo');
      const title = document.getElementById('hc-title');
      const mediaLink = document.getElementById('hc-media-link');
      const playBtn = document.getElementById('hc-play-btn');
      const listBtn = document.getElementById('hc-list-btn');
      const iconPlus = document.getElementById('hc-icon-plus');
      const iconCheck = document.getElementById('hc-icon-check');
      const likeBtn = document.getElementById('hc-like-btn');
      const moreBtn = document.getElementById('hc-more-btn');
      const audioBtn = document.getElementById('hc-audio-btn');
      const iconMuted = document.getElementById('hc-icon-muted');
      const iconSound = document.getElementById('hc-icon-sound');
      const yearEl = document.getElementById('hc-year');
      const durationEl = document.getElementById('hc-duration');
      const endsAtEl = document.getElementById('hc-ends-at');
      const categoryEl = document.getElementById('hc-category');
      const toast = document.getElementById('home-toast');

      let openTimer = null;
      let closeTimer = null;
      let toastTimer = null;
      let currentData = null;
      let hoverMuted = true;

      const showToast = (msg) => {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 2400);
      };

      const syncActionStates = () => {
        if (!currentData) return;
        const vid = Number(currentData.id);
        const inList = watchLaterIds.has(vid);
        iconPlus.classList.toggle('hidden', inList);
        iconCheck.classList.toggle('hidden', !inList);

        const liked = favoriteIds.has(vid);
        likeBtn.classList.toggle('bg-red-600', liked);
        likeBtn.classList.toggle('text-white', liked);
        likeBtn.classList.toggle('border-red-600', liked);
      };

      const toggleServerList = async (type) => {
        if (!currentData || !currentData.toggleUrl) return;
        if (!isAuthenticated) {
          hideCard();
          if (typeof window.openAuthModal === 'function') {
            window.openAuthModal();
          }
          return;
        }
        const vid = Number(currentData.id);

        try {
          const res = await fetch(currentData.toggleUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({ type }),
          });

          if (!res.ok) {
            showToast('Erro ao atualizar lista.');
            return;
          }

          const data = await res.json();
          if (data && data.states) {
            if (data.states.favorite) favoriteIds.add(vid);
            else favoriteIds.delete(vid);

            if (data.states.watch_later) watchLaterIds.add(vid);
            else watchLaterIds.delete(vid);

            syncActionStates();
            if (type === 'favorite') {
              showToast(data.states.favorite ? 'Adicionado aos Favoritos' : 'Removido dos Favoritos');
            } else if (type === 'watch_later') {
              showToast(data.states.watch_later ? 'Salvo em Ver mais tarde' : 'Removido de Ver mais tarde');
            }
          }
        } catch (e) {
          showToast('Não foi possível conectar ao servidor.');
        }
      };

      const syncAudioIcon = () => {
        iconMuted.classList.toggle('hidden', !hoverMuted);
        iconSound.classList.toggle('hidden', hoverMuted);
      };

      const stopPreviews = () => {
        video.pause();
        video.classList.add('opacity-0');
        video.removeAttribute('src');
        video.load();

        if (ytFrame) {
          ytFrame.classList.add('hidden');
          ytFrame.src = '';
        }
      };

      const showCard = (triggerEl) => {
        currentData = JSON.parse(triggerEl.dataset.video);
        const rect = triggerEl.getBoundingClientRect();
        const cardWidth = 340;

        let left = rect.left + window.scrollX + (rect.width / 2) - (cardWidth / 2);
        const minLeft = 16;
        const maxLeft = document.documentElement.clientWidth - cardWidth - 16;
        left = Math.max(minLeft, Math.min(left, maxLeft));
        const top = Math.max(70, rect.top + window.scrollY - 36);

        card.style.left = left + 'px';
        card.style.top = top + 'px';

        if (currentData.image) {
          img.src = currentData.image;
          img.classList.remove('hidden');
        } else {
          img.removeAttribute('src');
          img.classList.add('hidden');
        }

        if (currentData.logo) {
          logoEl.src = currentData.logo;
          logoEl.alt = currentData.title || '';
          logoEl.classList.remove('hidden');
          title.classList.add('hidden');
        } else {
          logoEl.classList.add('hidden');
          logoEl.removeAttribute('src');
          title.textContent = currentData.title || '';
          title.classList.remove('hidden');
        }

        mediaLink.href = currentData.watchUrl;
        playBtn.href = currentData.watchUrl;
        yearEl.textContent = currentData.year || '';
        durationEl.textContent = currentData.duration || '';

        const endsAtText = formatEndsAtFromDuration(currentData.duration);
        endsAtEl.textContent = endsAtText ? '• ' + endsAtText : '';
        endsAtEl.classList.toggle('hidden', !endsAtText);

        categoryEl.textContent = currentData.category || '';
        syncActionStates();
        syncAudioIcon();

        document.querySelectorAll('.hero-video').forEach((hv) => {
          if (!hv.paused) hv.pause();
        });

        card.classList.remove('hidden');
        requestAnimationFrame(() => {
          card.classList.remove('opacity-0', 'scale-95');
          card.classList.add('opacity-100', 'scale-100');
        });

        stopPreviews();

        const hasPreview = Boolean(currentData.previewSrc || currentData.youtubeId);
        audioBtn.classList.toggle('hidden', !hasPreview);
        audioBtn.classList.toggle('flex', hasPreview);

        if (currentData.previewSrc) {
          video.src = currentData.previewSrc;
          video.muted = hoverMuted;
          video.volume = 0.15;
          video.play().then(() => {
            video.classList.remove('opacity-0');
          }).catch(() => {});
        } else if (currentData.youtubeId && ytFrame) {
          const ytId = encodeURIComponent(currentData.youtubeId);
          const muteFlag = hoverMuted ? 1 : 0;
          ytFrame.src =
            `https://www.youtube.com/embed/${ytId}` +
            `?autoplay=1&mute=${muteFlag}&controls=0&modestbranding=1&rel=0&playsinline=1` +
            `&loop=1&playlist=${ytId}&enablejsapi=1&origin=${encodeURIComponent(window.location.origin)}`;
          ytFrame.classList.remove('hidden');
        }
      };

      const hideCard = () => {
        card.classList.remove('opacity-100', 'scale-100');
        card.classList.add('opacity-0', 'scale-95');
        stopPreviews();
        setTimeout(() => {
          if (card.classList.contains('opacity-0')) {
            card.classList.add('hidden');
          }
        }, 180);
      };

      document.querySelectorAll('.video-card').forEach((el) => {
        el.addEventListener('mouseenter', () => {
          clearTimeout(closeTimer);
          clearTimeout(openTimer);
          openTimer = setTimeout(() => showCard(el), 350);
        });
        el.addEventListener('mouseleave', () => {
          clearTimeout(openTimer);
          closeTimer = setTimeout(hideCard, 120);
        });
      });

      card.addEventListener('mouseenter', () => clearTimeout(closeTimer));
      card.addEventListener('mouseleave', () => {
        closeTimer = setTimeout(hideCard, 120);
      });

      audioBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        hoverMuted = !hoverMuted;

        if (currentData && currentData.youtubeId && !currentData.previewSrc) {
          if (ytFrame && ytFrame.contentWindow) {
            ytFrame.contentWindow.postMessage(JSON.stringify({
              event: 'command',
              func: hoverMuted ? 'mute' : 'unMute',
              args: [],
            }), '*');
          }
        } else {
          video.muted = hoverMuted;
          if (!hoverMuted) video.volume = 0.15;
        }
        syncAudioIcon();
      });

      listBtn.addEventListener('click', () => toggleServerList('watch_later'));
      likeBtn.addEventListener('click', () => toggleServerList('favorite'));

      moreBtn.addEventListener('click', () => {
        if (!currentData) return;
        const data = currentData;
        hideCard();
        openInfoModal(data);
      });
    })();
  </script>

  <!-- Registro do PWA -->
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
      });
    }

    (function () {
      let deferredPrompt = null;
      const installBtn = document.getElementById('btn-install-pwa');

      window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (installBtn) {
          installBtn.classList.remove('hidden');
          installBtn.classList.add('inline-flex');
        }
      });

      if (installBtn) {
        installBtn.addEventListener('click', async () => {
          if (!deferredPrompt) return;
          deferredPrompt.prompt();
          await deferredPrompt.userChoice;
          deferredPrompt = null;
          installBtn.classList.add('hidden');
          installBtn.classList.remove('inline-flex');
        });
      }

      window.addEventListener('appinstalled', () => {
        if (installBtn) {
          installBtn.classList.add('hidden');
          installBtn.classList.remove('inline-flex');
        }
      });
    })();
  </script>

  <!-- Telemetria da Home -->
  <script>
    (function () {
      const endpoint = @json(route('telemetry.ping', [], false));
      const csrfToken = @json(csrf_token());

      let visitorId = localStorage.getItem('fluxo_vid');
      if (!visitorId) {
        visitorId = (crypto.randomUUID ? crypto.randomUUID() : 'v_' + Math.random().toString(36).slice(2) + Date.now());
        localStorage.setItem('fluxo_vid', visitorId);
      }

      const pingHome = () => {
        fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ visitor_id: visitorId, is_watching: false, delta_seconds: 0 }),
          keepalive: true,
        }).catch(() => {});
      };

      pingHome();
      setInterval(pingHome, 25000);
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
  @include('partials.auth-prompt-modal')

</body>
</html>