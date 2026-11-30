@php
  $supportsLightTheme = (bool) ($supportsLightTheme ?? false);
  $includeThemeStyles = (bool) ($includeThemeStyles ?? false);
  $showNavbar = (bool) ($showNavbar ?? true);
  $navbarDarkOnly = (bool) ($navbarDarkOnly ?? ! $supportsLightTheme);
  $showHubMenu = (bool) ($showHubMenu ?? false);
  $showAudioBar = (bool) ($showAudioBar ?? true);
  $showAuthModal = (bool) ($showAuthModal ?? false);
  $registerSw = (bool) ($registerSw ?? true);
@endphp
<!DOCTYPE html>
<html lang="pt-BR"@if($supportsLightTheme) class="dark"@endif>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Fluxo Streaming')</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta id="meta-theme-color" name="theme-color" content="#0a0a0c">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Fluxo">
  <link rel="apple-touch-icon" href="/icons/icon-192.png">
  @stack('meta')

  @if($supportsLightTheme)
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
  @endif

  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  @else
    <script src="https://cdn.tailwindcss.com"></script>
    @if($supportsLightTheme)
      <script>
        tailwind.config = { darkMode: 'class' };
      </script>
    @endif
  @endif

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
    @include('partials.navbar', ['darkOnly' => $navbarDarkOnly])
  @endif

  @if($showHubMenu)
    @include('partials.hub-menu')
  @endif

  @yield('content')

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
</body>
</html>
