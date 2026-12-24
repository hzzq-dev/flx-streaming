@php
  if (! isset($settings) || ! is_object($settings)) {
    $settings = \App\Models\SiteSetting::query()->first() ?? new \App\Models\SiteSetting();
  }
@endphp
@if(filled($settings->ga_measurement_id))
  <!-- Google Analytics (GA4) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ trim($settings->ga_measurement_id) }}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @json(trim($settings->ga_measurement_id)));
  </script>
@endif

@if($settings->ads_enabled && filled($settings->ads_head_code))
  <!-- Segmentação automática para o GAM (GPT) -->
  <script>
    window.googletag = window.googletag || { cmd: [] };
    googletag.cmd.push(function () {
      @if(isset($video))
        googletag.pubads().setTargeting('PAGINA', 'assistir');
        @if($video->category)
          googletag.pubads().setTargeting('categorias', @json($video->category->slug));
        @endif
        googletag.pubads().setTargeting('VIDEO', @json($video->slug));
      @else
        googletag.pubads().setTargeting('PAGINA', 'home');
      @endif
    });
  </script>

  <!-- Publicidade Head (GAM / AdSense) -->
  {!! $settings->ads_head_code !!}
@endif

@if(filled($settings->custom_head_scripts))
  <!-- Scripts Customizados -->
  {!! $settings->custom_head_scripts !!}
@endif

@if($settings->onesignal_enabled && filled($settings->onesignal_app_id))
  <!-- OneSignal Web Push SDK v16 -->
  <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
  <script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(async function(OneSignal) {
      await OneSignal.init({
        appId: @json(trim($settings->onesignal_app_id)),
        // Usa o MESMO service worker do PWA (public/sw.js já importa o OneSignal)
        serviceWorkerPath: 'sw.js',
        serviceWorkerParam: { scope: '/' },
        notifyButton: { enable: true },
        allowLocalhostAsSecureOrigin: false,
      });

      @auth
        try {
          await OneSignal.login(@json((string) auth()->id()));
          if (OneSignal.User && typeof OneSignal.User.addTags === 'function') {
            OneSignal.User.addTags({
              is_admin: @json(auth()->user()->is_admin ? '1' : '0'),
              email_verified: @json(auth()->user()->hasVerifiedEmail() ? '1' : '0'),
            });
          }
        } catch (e) {}
      @else
        try {
          if (OneSignal.User && OneSignal.User.externalId) {
            await OneSignal.logout();
          }
        } catch (e) {}
      @endauth
    });
  </script>
@endif
