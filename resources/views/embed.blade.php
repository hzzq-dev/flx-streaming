<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $video->title }} — Fluxo Streaming</title>
  <meta name="robots" content="noindex">
  @if (file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css'])
  @else
    @php
      report(new \RuntimeException('Vite manifest not found at public/build/manifest.json'));
    @endphp
  @endif

  @php
    $isYoutube = $video->is_youtube;
    $youtubeId = $video->youtube_id;
    $loadVast = ($settings?->ads_enabled ?? false) && ! $isYoutube;
  @endphp

  @if(! $isYoutube)
    <link href="https://vjs.zencdn.net/8.16.1/video-js.css" rel="stylesheet" />
    @if($loadVast)
      <link href="https://cdn.jsdelivr.net/npm/videojs-contrib-ads@7.5.2/dist/videojs-contrib-ads.css" rel="stylesheet" />
      <link href="https://cdn.jsdelivr.net/npm/videojs-ima@2.3.0/dist/videojs.ima.css" rel="stylesheet" />
    @endif
  @endif

  <style>
    html, body {
      margin: 0;
      padding: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      background: #000;
    }
    .video-js { width: 100% !important; height: 100% !important; }
    .video-js .vjs-play-progress,
    .video-js .vjs-volume-level { background-color: #e50914; }
  </style>
</head>
<body class="bg-black text-white">

  <div id="player-stage" class="relative w-full h-full bg-black overflow-hidden">
    @if($isYoutube)
      <iframe
        src="https://www.youtube.com/embed/{{ $youtubeId }}?rel=0&modestbranding=1&playsinline=1"
        class="w-full h-full border-0"
        allow="autoplay; fullscreen; picture-in-picture; encrypted-media"
        allowfullscreen>
      </iframe>
    @else
      <video id="meu-player" class="video-js vjs-big-play-centered" controls playsinline preload="metadata"
             @if($video->backdrop_src) poster="{{ $video->backdrop_src }}" @endif>
        @php
              $isHls = str_contains(strtolower((string) $video->video_url), '.m3u8');
            @endphp
            <source src="{{ $video->video_url }}" type="{{ $isHls ? 'application/x-mpegURL' : 'video/mp4' }}" />
      </video>

      @include('partials.mobile-player-controls')
    @endif

    <!-- Selo discreto que leva para o Fluxo -->
    <a href="{{ route('watch', $video->slug) }}" target="_blank" rel="noopener"
       class="absolute top-2.5 right-3 z-40 text-[10px] font-black tracking-wider text-red-500/90 hover:text-red-400 bg-black/55 backdrop-blur-sm px-2.5 py-1 rounded-full border border-white/10 transition">
      FLUXO
    </a>
  </div>

  @if(! $isYoutube)
    <script src="https://vjs.zencdn.net/8.16.1/video.min.js"></script>
    @if($loadVast)
      <script src="https://imasdk.googleapis.com/js/sdkloader/ima3.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/videojs-contrib-ads@7.5.2/dist/videojs-contrib-ads.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/videojs-ima@2.3.0/dist/videojs.ima.min.js"></script>
      <script src="{{ asset('js/video-ima-skip.js') }}?v={{ filemtime(public_path('js/video-ima-skip.js')) }}"></script>
    @endif

    <script>
      const player = videojs('meu-player');
      const adsEnabled = @json((bool) $loadVast);
      const vastAdUnit = @json(trim($settings?->gam_vast_ad_unit ?: '/269222276/fluxo'));
      const customFormato = @json($video->ad_format ?: 'VIDEO 1');
      const categorySlug = @json($video->category?->slug ?? '');
      const videoSlug = @json($video->slug);

      const custParamsObj = { FORMATOS: customFormato, VIDEO: videoSlug, EMBED: '1' };
      if (categorySlug) custParamsObj.categorias = categorySlug;

      const buildEmbedAdTagUrl = () => {
        const now = Date.now();
        const pageUrl = document.referrer || location.href;
        if (/^https?:\/\//i.test(vastAdUnit)) {
          let url = vastAdUnit.replace(/\[placeholder\]/gi, encodeURIComponent(pageUrl));
          if (/([?&]correlator=)[^&]*/i.test(url)) {
            return url.replace(/([?&]correlator=)[^&]*/i, '$1' + now);
          }
          return url + (url.includes('?') ? '&' : '?') + 'correlator=' + now;
        }
        const flxEmbedTfcd = @json((bool) (auth()->user()?->isMinor() || $video->is_kids)) ? '1' : '0';
        return 'https://pubads.g.doubleclick.net/gampad/ads' +
          '?iu=' + encodeURI(vastAdUnit) +
          '&description_url=' + encodeURIComponent(pageUrl) +
          '&url=' + encodeURIComponent(pageUrl) +
          '&tfcd=' + flxEmbedTfcd + '&npa=1&sz=640x480' +
          '&cust_params=' + encodeURIComponent(new URLSearchParams(custParamsObj).toString()) +
          '&gdfp_req=1&unviewed_position_start=1&output=vast&env=vp&impl=s&nofb=1' +
          '&correlator=' + now;
      };
      const adTagUrl = buildEmbedAdTagUrl();

      if (adsEnabled && typeof google !== 'undefined' && google.ima && typeof player.ima === 'function') {
        const imaSkipCtrl = typeof window.flxAttachVideoImaSkip === 'function'
          ? window.flxAttachVideoImaSkip(player)
          : null;

        player.ima({
          id: 'meu-player',
          adTagUrl: adTagUrl,
          locale: 'pt_br',
          debug: false,
          adsManagerLoadedCallback: () => {
            if (imaSkipCtrl) imaSkipCtrl.tryGrabManager();
          }
        });
      }
    </script>
  @endif

</body>
</html>
