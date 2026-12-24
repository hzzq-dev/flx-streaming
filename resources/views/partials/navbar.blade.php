@php
  $navDarkOnly = (bool) ($darkOnly ?? false);
  $navSettings = ($settings ?? null) instanceof \App\Models\SiteSetting
      ? $settings
      : \App\Models\SiteSetting::current();
  $hdrTheme = $navSettings->theme();
  $hdrCfg = is_array($hdrTheme['header_menu'] ?? null) ? $hdrTheme['header_menu'] : [];
  $hdrUseCustom = (bool) ($hdrCfg['use_custom_items'] ?? false);
  $hdrCollapseMobile = (bool) ($hdrCfg['collapse_nav_on_mobile_scroll'] ?? true);
  $hdrItems = is_array($hdrCfg['items'] ?? null) ? $hdrCfg['items'] : [];

  $navIsVip = isset($isVip) ? (bool) $isVip : (bool) (auth()->user()?->is_vip ?? false);
  $navIsHome = request()->routeIs('home');
  $navIsAudio = request()->routeIs('audio.*');
  $navCurrentPath = '/' . ltrim(request()->path(), '/');

  $navCategories = isset($safeCategories) ? $safeCategories : collect();
  $navHasCategories = isset($hasCategories) ? (bool) $hasCategories : $navCategories->isNotEmpty();

  $hdrBgClass = $navDarkOnly
      ? 'bg-[#0a0a0c]/95 border-white/5 text-gray-300'
      : 'bg-[#faf8f3]/95 dark:bg-[#0a0a0c]/95 border-[#e4dfd4] dark:border-white/5';

  $navTextClass = $navDarkOnly ? 'text-gray-300' : 'text-[#5c574e] dark:text-gray-300';
  $pillActiveClass = $navDarkOnly
      ? 'bg-white/15 text-white font-semibold px-4 py-1.5 rounded-full transition whitespace-nowrap inline-flex items-center gap-1.5'
      : 'bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-4 py-1.5 rounded-full transition whitespace-nowrap inline-flex items-center gap-1.5';
  $pillIdleClass = $navDarkOnly
      ? 'inline-flex items-center gap-1.5 hover:text-white hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap'
      : 'inline-flex items-center gap-1.5 hover:text-[#24211c] hover:bg-[#eae4d8] dark:hover:text-white dark:hover:bg-white/10 px-3.5 py-1.5 rounded-full transition whitespace-nowrap';

  $iconBtnClass = $navDarkOnly
      ? 'w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-full bg-white/10 hover:bg-white/15 flex items-center justify-center text-gray-200 hover:text-white transition cursor-pointer'
      : 'w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-full bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 flex items-center justify-center text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white transition cursor-pointer';

  $actionPillClass = $navDarkOnly
      ? 'inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 shrink-0 text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 rounded-full transition'
      : 'inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 shrink-0 text-xs font-semibold text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 rounded-full transition';
  $hdrBgCustom = trim((string) ($hdrCfg['bg_color'] ?? ''));
  $hdrTextCustom = trim((string) ($hdrCfg['text_color'] ?? ''));
  $hdrActiveBg = trim((string) ($hdrCfg['active_bg_color'] ?? ''));
  $hdrActiveText = trim((string) ($hdrCfg['active_text_color'] ?? ''));
  $hdrFontFamily = trim((string) ($hdrCfg['font_family'] ?? ''));
  $hdrFontSize = trim((string) ($hdrCfg['font_size'] ?? ''));
  $hdrFontWeight = trim((string) ($hdrCfg['font_weight'] ?? ''));
  $hdrGoogleFonts = ['Inter', 'Outfit', 'Plus Jakarta Sans', 'Poppins', 'Montserrat', 'Space Grotesk'];
  $hdrLoadGoogleFont = in_array($hdrFontFamily, $hdrGoogleFonts, true);

  $isNavItemActive = static function (string $url, bool $defaultPill) use ($navIsHome, $navIsAudio, $navCurrentPath): bool {
      $trimmed = trim($url);
      if (str_starts_with($trimmed, '#')) {
          return $navIsHome && $defaultPill;
      }
      $host = parse_url($trimmed, PHP_URL_HOST);
      if (is_string($host) && $host !== '' && strcasecmp($host, request()->getHost()) !== 0) {
          return false;
      }
      $path = '/' . ltrim((string) (parse_url($trimmed, PHP_URL_PATH) ?? ''), '/');
      if ($path === '/') {
          return $navIsHome;
      }
      if ($path === '/radios') {
          return $navIsAudio;
      }
      $cleanPath = rtrim($path, '/');
      if ($cleanPath !== '' && ($navCurrentPath === $cleanPath || str_starts_with($navCurrentPath, $cleanPath . '/'))) {
          return true;
      }
      return $navIsHome && $defaultPill;
  };

  $contrastTextForHex = static function (string $hex): string {
      $clean = ltrim(trim($hex), '#');
      if (strlen($clean) === 3) {
          $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
      }
      if (! preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
          return '#ffffff';
      }
      $r = hexdec(substr($clean, 0, 2)) / 255;
      $g = hexdec(substr($clean, 2, 2)) / 255;
      $b = hexdec(substr($clean, 4, 2)) / 255;
      $lum = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
      return $lum > 0.55 ? '#000000' : '#ffffff';
  };

  $resolveItemActiveStyle = static function (bool $isActive, string $dotColor, string $itemTextPref = 'auto') use ($hdrActiveBg, $hdrActiveText, $contrastTextForHex): array {
      if (! $isActive) {
          return ['class' => '', 'style' => '', 'dot' => $dotColor];
      }
      $bg = '';
      $text = '';
      if ($dotColor !== '') {
          $bg = $dotColor;
          $pref = strtolower(trim($itemTextPref));
          $text = in_array($pref, ['#ffffff', '#000000'], true) ? $pref : $contrastTextForHex($dotColor);
      } elseif ($hdrActiveBg !== '') {
          $bg = $hdrActiveBg;
          $text = $hdrActiveText !== '' ? $hdrActiveText : $contrastTextForHex($hdrActiveBg);
      } elseif ($hdrActiveText !== '') {
          $text = $hdrActiveText;
      }

      if ($bg !== '') {
          return [
              'class' => ' flx-nav-colored-active',
              'style' => '--flx-item-active-bg: ' . e($bg) . '; --flx-item-active-text: ' . e($text) . ';',
              'dot' => $text,
          ];
      }
      if ($text !== '') {
          return [
              'class' => ' flx-nav-text-active',
              'style' => '--flx-item-active-text: ' . e($text) . ';',
              'dot' => $dotColor,
          ];
      }
      return ['class' => '', 'style' => '', 'dot' => $dotColor];
  };
@endphp

<style>
  #flx-main-header a { text-decoration: none; }
  #flx-main-header button { border: 0; }
  /* FLX_IOS_SAFE_AREA_TOP: cobre a faixa da barra de status no iPhone (PWA e Safari) sem afetar Android/Desktop */
  #flx-main-header {
    padding-top: env(safe-area-inset-top, 0px);
  }
  #flx-main-header::before {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 100%;
    height: 120px;
    background-color: inherit;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    pointer-events: none;
  }
  @media (max-width: 767px) {
    header#flx-main-header.flx-mobile-scroll-collapse nav.flx-mobile-cat-nav {
      max-height: 52px;
      opacity: 1;
      transition: max-height 0.25s ease, opacity 0.2s ease, padding 0.25s ease;
    }
    header#flx-main-header.flx-mobile-scroll-collapse.is-scrolled nav.flx-mobile-cat-nav {
      max-height: 0;
      opacity: 0;
      padding-bottom: 0;
      overflow: hidden;
    }
  }
</style>

@if($hdrLoadGoogleFont)
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family={{ urlencode($hdrFontFamily) }}:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@endif
<style id="flx-header-menu-custom">
  @if($hdrBgCustom !== '')
  #flx-main-header {
    background-color: {{ e($hdrBgCustom) }} !important;
  }
  @endif
  @if($hdrFontFamily !== '' || $hdrFontSize !== '' || $hdrFontWeight !== '')
  #flx-main-header nav a {
    @if($hdrFontFamily === 'system')
      font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
    @elseif($hdrLoadGoogleFont)
      font-family: '{{ e($hdrFontFamily) }}', ui-sans-serif, system-ui, sans-serif !important;
    @endif
    @if($hdrFontSize !== '')
      font-size: {{ (int) $hdrFontSize }}px !important;
    @endif
    @if($hdrFontWeight !== '')
      font-weight: {{ (int) $hdrFontWeight }} !important;
    @endif
  }
  @endif
  @if($hdrTextCustom !== '')
  #flx-main-header nav a:not(.flx-nav-colored-active):not(.flx-nav-text-active) {
    color: {{ e($hdrTextCustom) }} !important;
  }
  @endif
  #flx-main-header nav a.flx-nav-colored-active {
    background-color: var(--flx-item-active-bg) !important;
    color: var(--flx-item-active-text) !important;
    border-color: transparent !important;
  }
  #flx-main-header nav a.flx-nav-text-active {
    color: var(--flx-item-active-text) !important;
  }
</style>
<header id="flx-main-header" class="{{ $hdrCollapseMobile ? 'flx-mobile-scroll-collapse' : '' }} sticky top-0 z-40 {{ $hdrBgClass }} backdrop-blur-md border-b transition-colors">
  <div class="px-4 md:px-14 py-3.5 flex items-center justify-between gap-3">
    <div class="flex items-center gap-6 md:gap-8 min-w-0">
      @include('partials.brand-logo', ['size' => 'lg', 'settings' => $navSettings])

      <nav class="hidden md:flex items-center gap-2 text-sm {{ $navTextClass }}">
        @if($hdrUseCustom && count($hdrItems) > 0)
          @foreach($hdrItems as $item)
            @php
              $lbl = (string) ($item['label'] ?? 'Item');
              $rawUrl = (string) ($item['url'] ?? '/');
              $url = (!$navIsHome && str_starts_with($rawUrl, '#')) ? route('home') . $rawUrl : $rawUrl;
              $dot = trim((string) ($item['dot_color'] ?? ''));
              $itemTextPref = (string) ($item['active_text_color'] ?? 'auto');
              $newTab = (bool) ($item['new_tab'] ?? false);
              $pill = $isNavItemActive($rawUrl, (bool) ($item['active_pill'] ?? false));
              $activeMeta = $resolveItemActiveStyle($pill, $dot, $itemTextPref);
            @endphp
            <a href="{{ $url }}"
               @if($newTab) target="_blank" rel="noopener noreferrer" @endif
               @if($activeMeta['style'] !== '') style="{{ $activeMeta['style'] }}" @endif
               class="{{ ($pill ? $pillActiveClass : $pillIdleClass) . $activeMeta['class'] }}">
              @if($dot !== '')
                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ e($activeMeta['dot']) }};"></span>
              @endif
              <span>{{ $lbl }}</span>
            </a>
          @endforeach
        @else
          <a href="{{ route('home') }}" class="{{ $navIsHome ? $pillActiveClass : $pillIdleClass }}">
            Início
          </a>
          <a href="{{ route('audio.index') }}" class="{{ $navIsAudio ? $pillActiveClass : $pillIdleClass }}">
            <span class="w-2 h-2 rounded-full bg-red-600"></span>
            <span>Rádios</span>
          </a>
          @foreach($navCategories as $cat)
            <a href="{{ $navIsHome ? '#cat-' . $cat->slug : route('home') . '#cat-' . $cat->slug }}" class="{{ $pillIdleClass }}">
              {{ $cat->name }}
            </a>
          @endforeach
        @endif
      </nav>
    </div>

    <div class="flex items-center gap-2 sm:gap-2.5 {{ $navTextClass }} shrink-0">
      <!-- Busca (Instantânea na Home / Redireciona para /buscar nas demais páginas) -->
      <div id="search-box" class="relative flex items-center">
        <button id="btn-toggle-search" type="button" title="Buscar vídeos" aria-label="Buscar vídeos" class="{{ $iconBtnClass }}">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
          </svg>
        </button>

        @if($navIsHome)
          <div id="search-input-wrap" class="hidden items-center bg-[#efeae0] dark:bg-zinc-900 border border-[#d8d1c3] dark:border-white/20 rounded-full px-3 py-1.5 w-44 sm:w-64 transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#756f64] dark:text-gray-400 shrink-0 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input id="home-search-input" type="search" placeholder="Buscar títulos..."
                   class="w-full bg-transparent text-xs sm:text-sm text-[#24211c] dark:text-white placeholder-[#8a8377] dark:placeholder-gray-400 focus:outline-none">
            <button id="btn-clear-search" type="button" aria-label="Fechar busca"
                    class="ml-1.5 text-[#756f64] hover:text-[#24211c] dark:text-gray-400 dark:hover:text-white text-base leading-none cursor-pointer">&times;</button>
          </div>
        @else
          <form id="search-input-wrap" action="{{ route('search') }}" method="GET"
                class="hidden items-center {{ $navDarkOnly ? 'bg-zinc-900 border-white/20' : 'bg-[#efeae0] dark:bg-zinc-900 border-[#d8d1c3] dark:border-white/20' }} border rounded-full px-3 py-1.5 w-44 sm:w-64 transition-all">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 shrink-0 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input id="nav-global-search-input" name="q" type="search" value="{{ request('q') }}" placeholder="Buscar títulos..."
                   class="w-full bg-transparent text-xs sm:text-sm {{ $navDarkOnly ? 'text-white placeholder-gray-400' : 'text-[#24211c] dark:text-white placeholder-[#8a8377] dark:placeholder-gray-400' }} focus:outline-none">
            <button id="btn-clear-search" type="button" aria-label="Fechar busca"
                    class="ml-1.5 text-gray-400 hover:text-white text-base leading-none cursor-pointer">&times;</button>
          </form>
        @endif
      </div>

      <button id="btn-install-pwa" type="button"
              class="hidden items-center gap-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-full transition cursor-pointer">
        Instalar App
      </button>

      @auth
        @if($navIsVip)
          <span class="hidden sm:inline text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/35 px-2.5 py-1 rounded-full">
            VIP
          </span>
        @endif

        @if(auth()->user()->isMinor())
          <span class="hidden sm:inline text-[11px] font-bold bg-green-500/20 text-green-300 border border-green-500/35 px-2.5 py-1 rounded-full">
            Livre / Kids
          </span>
        @endif

        <a href="{{ route('account.index') }}" class="hidden lg:inline-flex items-center gap-2 text-xs {{ $navTextClass }}">
          @if(auth()->user()->avatarUrl())
            <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->first_name ?: auth()->user()->name }}" style="width:26px;height:26px;border-radius:9999px;object-fit:cover;border:1px solid rgba(255,255,255,0.22);">
          @else
            <span style="width:26px;height:26px;border-radius:9999px;background:rgba(220,38,38,0.2);border:1px solid rgba(239,68,68,0.4);color:#ef4444;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:11px;text-transform:uppercase;">
              {{ mb_substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1) }}
            </span>
          @endif
          <span>Olá, <strong class="{{ $navDarkOnly ? 'text-white' : 'text-[#24211c] dark:text-white' }}">{{ auth()->user()->first_name ?: auth()->user()->name }}</strong></span>
        </a>

        <a href="{{ route('my-list') }}" class="{{ $actionPillClass }}">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
          <span class="hidden sm:inline">Minha Lista</span>
        </a>

        @include('partials.notification-bell')

        <a href="{{ route('account.index') }}" class="{{ $actionPillClass }}">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
          <span class="hidden sm:inline">Minha Conta</span>
        </a>

        @if(auth()->user()->is_admin)
          <a href="/admin" title="Painel Admin" class="{{ $iconBtnClass }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
          </a>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="m-0">
          @csrf
          <button type="submit" title="Sair" aria-label="Sair" class="{{ $actionPillClass }} cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="hidden sm:inline">Sair</span>
          </button>
        </form>
      @else
        <a href="{{ route('login') }}"
           class="text-xs font-semibold {{ $navDarkOnly ? 'text-gray-200 hover:text-white bg-white/10 hover:bg-white/15' : 'text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15' }} px-3.5 py-1.5 rounded-full transition">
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
    <nav class="flx-mobile-cat-nav md:hidden flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-3 text-xs {{ $navTextClass }}">
      @foreach($hdrItems as $item)
        @php
          $lbl = (string) ($item['label'] ?? 'Item');
          $rawUrl = (string) ($item['url'] ?? '/');
          $url = (!$navIsHome && str_starts_with($rawUrl, '#')) ? route('home') . $rawUrl : $rawUrl;
          $dot = trim((string) ($item['dot_color'] ?? ''));
          $itemTextPref = (string) ($item['active_text_color'] ?? 'auto');
          $newTab = (bool) ($item['new_tab'] ?? false);
          $pill = $isNavItemActive($rawUrl, (bool) ($item['active_pill'] ?? false));
          $activeMeta = $resolveItemActiveStyle($pill, $dot, $itemTextPref);
          $mBaseClass = $pill
              ? ($navDarkOnly ? 'shrink-0 bg-white/15 text-white font-semibold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5' : 'shrink-0 bg-[#24211c] text-[#faf8f3] dark:bg-white/15 dark:text-white font-semibold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5')
              : ($navDarkOnly ? 'shrink-0 inline-flex items-center gap-1.5 bg-white/5 hover:bg-white/15 border border-white/10 text-gray-200 px-3.5 py-1.5 rounded-full transition' : 'shrink-0 inline-flex items-center gap-1.5 bg-[#efeae0] hover:bg-[#e5dfd2] border border-[#dfd9cc] text-[#36322b] dark:bg-white/5 dark:hover:bg-white/15 dark:border-white/10 dark:text-gray-200 px-3.5 py-1.5 rounded-full transition');
        @endphp
        <a href="{{ $url }}"
           @if($newTab) target="_blank" rel="noopener noreferrer" @endif
           @if($activeMeta['style'] !== '') style="{{ $activeMeta['style'] }}" @endif
           class="{{ $mBaseClass . $activeMeta['class'] }}">
          @if($dot !== '')
            <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ e($activeMeta['dot']) }};"></span>
          @endif
          <span>{{ $lbl }}</span>
        </a>
      @endforeach
    </nav>
  @else
    <nav class="flx-mobile-cat-nav md:hidden flex items-center gap-2 overflow-x-auto no-scrollbar px-4 pb-3 text-xs {{ $navTextClass }}">
      <a href="{{ route('home') }}" class="shrink-0 {{ $navIsHome ? 'bg-white/15 text-white font-semibold' : 'bg-white/5 text-gray-200 border border-white/10' }} px-3.5 py-1.5 rounded-full">
        Início
      </a>
      <a href="{{ route('audio.index') }}"
         class="shrink-0 inline-flex items-center gap-1.5 {{ $navIsAudio ? 'bg-white/15 text-white font-semibold' : 'bg-red-600/15 border border-red-600/30 text-red-300 font-semibold' }} px-3.5 py-1.5 rounded-full transition">
        <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
        <span>Rádios</span>
      </a>
      @if($navHasCategories)
        @foreach($navCategories as $cat)
          <a href="{{ $navIsHome ? '#cat-' . $cat->slug : route('home') . '#cat-' . $cat->slug }}" class="shrink-0 bg-white/5 hover:bg-white/15 border border-white/10 text-gray-200 px-3.5 py-1.5 rounded-full transition">
            {{ $cat->name }}
          </a>
        @endforeach
      @endif
    </nav>
  @endif
</header>

@if(!$navIsHome)
<script>
  (function () {
    const btn = document.getElementById('btn-toggle-search');
    const wrap = document.getElementById('search-input-wrap');
    const input = document.getElementById('nav-global-search-input');
    const clearBtn = document.getElementById('btn-clear-search');
    if (!btn || !wrap || !input) return;

    btn.addEventListener('click', () => {
      btn.classList.add('hidden');
      wrap.classList.remove('hidden');
      wrap.classList.add('flex');
      input.focus();
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        wrap.classList.add('hidden');
        wrap.classList.remove('flex');
        btn.classList.remove('hidden');
      });
    }
  })();
</script>
@endif

<style id="flx-nav-caret-guard">
  header, header a, header button, nav a, nav button {
    caret-color: transparent;
    -webkit-user-select: none;
    user-select: none;
  }
  header input, header textarea, nav input, nav textarea {
    caret-color: auto;
    -webkit-user-select: text;
    user-select: text;
  }
</style>
