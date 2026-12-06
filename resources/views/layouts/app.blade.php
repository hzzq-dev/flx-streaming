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

  @stack('styles')
  @stack('head_scripts')

  @include('partials.tracking-head')
  @if($includeThemeStyles)
    @include('partials.theme-styles')
  @endif
</head>
<body class="@yield('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen')">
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

  @if($showAudioBar)
    @include('partials.audio-player-bar')
  @endif

  @if($showAuthModal)
    @include('partials.auth-prompt-modal')
  @endif

  @stack('modals')
  @stack('scripts')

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
      var btn = document.getElementById('btn-install-pwa');
      if (!btn) return;
      var deferred = null;
      function show() { btn.classList.remove('hidden'); btn.classList.add('inline-flex'); }
      function hide() { btn.classList.add('hidden'); btn.classList.remove('inline-flex'); }

      window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        show();
      });

      btn.addEventListener('click', async function () {
        if (!deferred) return;
        deferred.prompt();
        try { await deferred.userChoice; } catch (_) {}
        deferred = null;
        hide();
      });

      window.addEventListener('appinstalled', function () { deferred = null; hide(); });
    })();
  </script>
</body>
</html>
