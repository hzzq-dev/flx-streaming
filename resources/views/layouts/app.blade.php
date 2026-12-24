@php
  $includeThemeStyles = (bool) ($includeThemeStyles ?? false);
  $showNavbar = (bool) ($showNavbar ?? true);
  $showHubMenu = (bool) ($showHubMenu ?? false);
  $showAudioBar = (bool) ($showAudioBar ?? true);
  $showFooter = (bool) ($showFooter ?? true);
  $showAuthModal = (bool) ($showAuthModal ?? false);
  $registerSw = (bool) ($registerSw ?? true);
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>@yield('title', 'Fluxo Streaming')</title>
  @php
    $pwaIconVer = @filemtime(public_path('icons/icon-192.png')) ?: 1;
    $pwaManifestVer = max($pwaIconVer, @filemtime(public_path('manifest.webmanifest')) ?: 1);
    $appleTouchIcon = file_exists(public_path('icons/apple-touch-icon.png'))
      ? '/icons/apple-touch-icon.png'
      : '/icons/icon-192.png';
    $pwaTheme = ($settings ?? \App\Models\SiteSetting::current())->theme();
    $pwaThemeColor = ! empty($pwaTheme['enabled'])
      ? ($pwaTheme['nav_bg_color'] ?? $pwaTheme['bg_color'] ?? '#0a0a0c')
      : '#0a0a0c';
    if (! is_string($pwaThemeColor) || ! preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', trim($pwaThemeColor))) {
      $pwaThemeColor = '#0a0a0c';
    }
  @endphp
  <link rel="icon" type="image/png" href="/favicon.png?v={{ $pwaIconVer }}">
  <link rel="shortcut icon" href="/favicon.ico?v={{ $pwaIconVer }}">
  <link rel="manifest" href="/manifest.webmanifest?v={{ $pwaManifestVer }}">
  <meta id="meta-theme-color" name="theme-color" content="{{ $pwaThemeColor }}">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Fluxo">
  <link rel="apple-touch-icon" href="{{ $appleTouchIcon }}?v={{ $pwaIconVer }}">
  @stack('meta')


  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>

  @stack('head_scripts')

  @include('partials.tracking-head')
  <meta name="flx-head-styles-start">
  @stack('styles')
  @if($includeThemeStyles)
    @include('partials.theme-styles')
  @endif
  <meta name="flx-head-styles-end">
</head>
<body class="@yield('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen')">
  {{-- Hook leve para capturar e limpar timers/listeners das páginas ao trocar de rota no App Shell --}}
  <script>
    (function () {
      if (window.__flxShellHookReady) return;
      window.__flxShellHookReady = true;
      var origWinAdd = window.addEventListener.bind(window);
      var origDocAdd = document.addEventListener.bind(document);
      var origSetInterval = window.setInterval.bind(window);
      var capturing = false;
      var trackedListeners = [];
      var trackedIntervals = [];

      window.addEventListener = function (type, fn, opts) {
        if (capturing) trackedListeners.push([window, type, fn, opts]);
        return origWinAdd(type, fn, opts);
      };
      document.addEventListener = function (type, fn, opts) {
        if (capturing) trackedListeners.push([document, type, fn, opts]);
        return origDocAdd(type, fn, opts);
      };
      window.setInterval = function () {
        var id = origSetInterval.apply(window, arguments);
        if (capturing) trackedIntervals.push(id);
        return id;
      };

      window.__flxShellBeginCapture = function () { capturing = true; };
      window.__flxShellEndCapture = function () { capturing = false; };
      window.__flxShellCleanup = function () {
        trackedListeners.forEach(function (item) {
          try { item[0].removeEventListener(item[1], item[2], item[3]); } catch (_) {}
        });
        trackedListeners = [];
        trackedIntervals.forEach(function (id) {
          try { clearInterval(id); } catch (_) {}
        });
        trackedIntervals = [];
      };

      window.__flxShellBeginCapture();
    })();
  </script>

  <div id="flx-app-shell" data-shell-audio="{{ $showAudioBar ? '1' : '0' }}">
    @if($showNavbar)
      @include('partials.navbar', ['darkOnly' => true])
    @endif

    @if($showHubMenu)
      @include('partials.hub-menu')
    @endif

    @yield('content')

    @if($showFooter)
      @include('partials.footer')
    @endif

    @if($showAuthModal)
      @include('partials.auth-prompt-modal')
    @endif

    @stack('modals')
    @stack('scripts')
  </div>

  <script>window.__flxShellEndCapture && window.__flxShellEndCapture();</script>

  @if($showAudioBar)
    @include('partials.audio-player-bar')
    <script src="{{ asset('js/app-shell.js') }}?v={{ filemtime(public_path('js/app-shell.js')) }}" defer></script>
  @endif

  @if($registerSw)
    <script>
      if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
          navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
      }
    </script>
  @endif

  {{-- Botão "Instalar App" da navbar (#btn-install-pwa): o JS foi removido em 30/11 e o botão ficou sempre oculto --}}
  <script>
    (function () {
      var deferred = null;
      function syncInstallBtn() {
        var btn = document.getElementById('btn-install-pwa');
        if (!btn) return;
        if (deferred) {
          btn.classList.remove('hidden');
          btn.classList.add('inline-flex');
        } else {
          btn.classList.add('hidden');
          btn.classList.remove('inline-flex');
        }
      }
      window.__flxSyncInstallBtn = syncInstallBtn;

      window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        syncInstallBtn();
      });

      document.addEventListener('click', async function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('#btn-install-pwa') : null;
        if (!btn || !deferred) return;
        deferred.prompt();
        try { await deferred.userChoice; } catch (_) {}
        deferred = null;
        syncInstallBtn();
      });

      window.addEventListener('appinstalled', function () {
        deferred = null;
        syncInstallBtn();
      });
    })();
  </script>
  @include('partials.consent-banner')
</body>
</html>
