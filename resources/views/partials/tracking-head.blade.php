@php
  if (! isset($settings) || ! is_object($settings)) {
    $settings = \App\Models\SiteSetting::query()->first() ?? new \App\Models\SiteSetting();
  }
  $flxIsMinor = (bool) auth()->user()?->isMinor();
  $flxIsKidsContent = isset($video) && (bool) ($video->is_kids ?? false);
@endphp

<!-- LGPD / ECA Digital: Estado de consentimento + Google Consent Mode v2 -->
<script>
  (function () {
    var isMinor = @json($flxIsMinor);
    var isKids = @json($flxIsKidsContent);

    function readConsentCookie() {
      try {
        var match = document.cookie.match(/(?:^|;\s*)flx_consent=([^;]+)/);
        if (!match) return null;
        var parsed = JSON.parse(decodeURIComponent(match[1]));
        if (parsed && typeof parsed === 'object') {
          return {
            analytics: parsed.analytics === true,
            ads: parsed.ads === true,
            decided: true,
          };
        }
      } catch (e) {}
      return null;
    }

    var saved = isMinor ? { analytics: false, ads: false, decided: true } : readConsentCookie();
    var state = saved || { analytics: false, ads: false, decided: false };

    window.__flxIsMinor = isMinor;
    window.__flxIsKidsContent = isKids;
    window.__flxConsent = state;

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };

    var allowAds = !isMinor && !isKids && state.ads === true;
    var allowAnalytics = !isMinor && state.analytics === true;

    window.gtag('consent', 'default', {
      ad_storage: allowAds ? 'granted' : 'denied',
      ad_user_data: allowAds ? 'granted' : 'denied',
      ad_personalization: allowAds ? 'granted' : 'denied',
      analytics_storage: allowAnalytics ? 'granted' : 'denied',
      wait_for_update: 500,
    });

    if (!allowAds) {
      window.gtag('set', 'ads_data_redaction', true);
    }
    if (isMinor || isKids) {
      window.gtag('set', 'allow_ad_personalization_signals', false);
      window.gtag('set', 'restricted_data_processing', true);
    }

    window.__flxApplyGptPrivacy = function (adsGranted) {
      var nonPersonalized = isMinor || isKids || !adsGranted;
      window.googletag = window.googletag || { cmd: [] };
      window.googletag.cmd.push(function () {
        try {
          var pubads = window.googletag.pubads();
          if (pubads && typeof pubads.setPrivacySettings === 'function') {
            pubads.setPrivacySettings({
              childDirectedTreatment: (isMinor || isKids) ? true : null,
              nonPersonalizedAds: nonPersonalized,
              restrictDataProcessing: nonPersonalized,
            });
          }
        } catch (e) {}
      });
    };

    window.__flxApplyGptPrivacy(allowAds);
  })();
</script>

@if(filled($settings->ga_measurement_id))
  <!-- Google Analytics (GA4) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ trim($settings->ga_measurement_id) }}"></script>
  <script>
    gtag('js', new Date());
    gtag('config', @json(trim($settings->ga_measurement_id)), {
      anonymize_ip: true,
      allow_google_signals: !window.__flxIsMinor && !window.__flxIsKidsContent && Boolean(window.__flxConsent && window.__flxConsent.ads === true),
    });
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
        notifyButton: { enable: @json(! $flxIsMinor) },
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