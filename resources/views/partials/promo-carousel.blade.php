@php
  $heroShadowMode = (isset($settings) && method_exists($settings, 'theme'))
      ? ($settings->theme()['hero_shadow'] ?? 'strong')
      : 'strong';
  $resolveShadowOpacity = fn (?string $mode) => match ($mode ?: $heroShadowMode) {
      'none' => '0',
      'soft' => '0.45',
      'medium' => '0.75',
      default => '1',
  };
  $heroShadowOpacity = match ($heroShadowMode) {
      'none' => '0',
      'soft' => '0.45',
      'medium' => '0.75',
      default => '1',
  };
@endphp
@php
  $normalizeCollection = function ($items) use (&$normalizeCollection) {
    if ($items instanceof \__PHP_Incomplete_Class) {
      $items = json_decode(json_encode($items), true) ?? [];
    }
    if (is_array($items)) {
      $result = [];
      foreach ($items as $k => $v) {
        if (is_array($v)) {
          $result[$k] = (object) $v;
        } elseif ($v instanceof \__PHP_Incomplete_Class) {
          $decoded = json_decode(json_encode($v), true);
          $result[$k] = is_array($decoded) ? (object) $decoded : $v;
        } else {
          $result[$k] = $v;
        }
      }
      return $result;
    }
    if ($items instanceof \Traversable) {
      $result = [];
      foreach ($items as $k => $v) {
        if (is_array($v)) {
          $result[$k] = (object) $v;
        } elseif ($v instanceof \__PHP_Incomplete_Class) {
          $decoded = json_decode(json_encode($v), true);
          $result[$k] = is_array($decoded) ? (object) $decoded : $v;
        } else {
          $result[$k] = $v;
        }
      }
      return $result;
    }
    if (is_object($items)) {
      $vars = get_object_vars($items);
      return is_array($vars) ? array_values($vars) : [];
    }
    return [];
  };

  $promoList = $normalizeCollection($promoBanners ?? []);
  $videoList = $normalizeCollection($featuredVideos ?? []);

  // Mude para true se quiser OCULTAR os vídeos em destaque sempre que houver Banner Promocional ativo
  $hideFeaturedWhenPromoExists = false;

  if ($hideFeaturedWhenPromoExists && count($promoList) > 0) {
    $videoList = [];
  }

  $totalSlides = count($promoList) + count($videoList);
@endphp

@if($totalSlides > 0)
<style id="flx-promo-carousel-fit">
  @media (min-width: 1024px) {
    #promo-carousel .promo-slide {
      height: clamp(450px, 58vh, 630px) !important;
      min-height: 450px !important;
      max-height: 630px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="video"] > div.relative.z-10 {
      padding-bottom: 3.5rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] .aspect-\[3\/4\] {
      max-height: 360px !important;
    }
  }

  @media (min-width: 1024px) {
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] > div.relative.z-10 {
      align-items: center !important;
      gap: 2rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-cards-col {
      flex: 1 1 auto !important;
      min-width: 0 !important;
      width: auto !important;
      max-width: 680px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-cards-grid {
      width: 100% !important;
      max-width: 100% !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-card-item {
      width: 100% !important;
      aspect-ratio: 16 / 9 !important;
      max-height: 380px !important;
    }
  }

  @media (max-width: 1023px) {
    #promo-carousel .promo-slide[data-slide-type="video"] > div.relative.z-10 {
      padding-top: 3.75rem !important;
      padding-bottom: 3.5rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] > div.relative.z-10 {
      padding-bottom: 2.85rem !important;
    }
  }

  @media (max-width: 639px) {
    #promo-carousel .promo-slide {
      min-height: 275px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] > div.relative.z-10 {
      padding: 1.15rem 1rem 2.85rem 1rem !important;
      gap: 0.75rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] h2 {
      font-size: 1.125rem !important;
      line-height: 1.2 !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] .promo-headline {
      font-size: 1.25rem !important;
      line-height: 1.12 !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] .promo-subtitle {
      font-size: 0.8125rem !important;
      line-height: 1.3 !important;
    }

    /* 1 card no mobile: texto à esquerda + pôster compacto à direita */
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] > div.relative.z-10 {
      flex-direction: row !important;
      align-items: center !important;
      justify-content: space-between !important;
      gap: 0.85rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-text-col {
      flex: 1 1 auto !important;
      min-width: 0 !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-cards-col {
      width: 122px !important;
      flex: 0 0 122px !important;
      align-items: flex-end !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-cards-grid {
      width: 122px !important;
      max-width: 122px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-card-item {
      aspect-ratio: 3 / 4 !important;
      max-height: 164px !important;
    }

    /* 2 cards no mobile */
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="2"] .promo-cards-grid {
      max-width: 100% !important;
      grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      gap: 0.625rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="2"] .promo-card-item {
      aspect-ratio: 4 / 3.8 !important;
      max-height: 138px !important;
    }

    /* 3 cards no mobile: proporção mais equilibrada sem esticar */
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="3"] .promo-cards-grid {
      grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
      gap: 0.5rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="3"] .promo-card-item {
      aspect-ratio: 1 / 1.06 !important;
      max-height: 122px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"] .promo-radio-badge {
      top: 0.375rem !important;
      left: 0.375rem !important;
      padding: 0.125rem 0.4rem !important;
      font-size: 8px !important;
    }

    /* Slide de vídeo direto no mobile */
    #promo-carousel .promo-slide[data-slide-type="video"] > div.relative.z-10 {
      padding: 3.5rem 1.15rem 3.75rem 1.15rem !important;
    }
    #promo-carousel .promo-slide[data-slide-type="video"] h1 {
      font-size: 1.375rem !important;
      line-height: 1.12 !important;
    }
  }

  #promo-carousel .promo-slide[data-slide-type="promo"] .promo-card-item[data-card-type="jornal"] {
    aspect-ratio: 3 / 4.45 !important;
  }
  #promo-carousel .promo-slide[data-slide-type="promo"] .promo-card-item[data-card-type="jornal"] img {
    object-fit: cover !important;
    object-position: top center !important;
  }
  @media (min-width: 1024px) {
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="1"] .promo-card-item[data-card-type="jornal"] {
      width: 245px !important;
      aspect-ratio: 3 / 4.45 !important;
      max-height: 365px !important;
      margin-left: auto !important;
    }
  }
  @media (max-width: 639px) {
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="2"] .promo-card-item[data-card-type="jornal"] {
      aspect-ratio: 3 / 4 !important;
      max-height: 185px !important;
    }
    #promo-carousel .promo-slide[data-slide-type="promo"][data-card-count="3"] .promo-card-item[data-card-type="jornal"] {
      aspect-ratio: 3 / 4 !important;
      max-height: 155px !important;
    }
  }
  /* FLX_IOS_PROMO_LAYER: evita retângulo escuro de composição do WebKit no canto superior esquerdo */
  #promo-carousel .promo-slide {
    -webkit-backface-visibility: hidden;
    backface-visibility: hidden;
    transform: translateZ(0);
  }
</style>
<section class="px-4 md:px-14 pt-2 pb-1 md:pb-2" style="padding-bottom: 0.35rem;">
  <div id="promo-carousel" class="relative w-full rounded-2xl overflow-hidden border border-white/10 shadow-[0_20px_60px_rgba(0,0,0,0.85)] bg-zinc-900 select-none">

    <!-- Trilho deslizante horizontal -->
    <div id="promo-track" class="flex items-stretch transition-transform duration-500 ease-out">

      {{-- SLIDES 1: BANNERS PROMOCIONAIS --}}
      @foreach($promoList as $pIndex => $banner)
        @php
          $bannerObj = is_array($banner) ? (object) $banner : $banner;
                    $rawResolved = $bannerObj->resolvedVideos ?? ($bannerObj->resolved_videos ?? []);
          $videos = $normalizeCollection($rawResolved);

          $rawRadios = $bannerObj->resolvedRadios ?? ($bannerObj->resolved_radios ?? []);
          $radios = $normalizeCollection($rawRadios);

          $rawJornal = $bannerObj->resolvedJornal ?? ($bannerObj->resolved_jornal ?? []);
          $jornalItems = $normalizeCollection($rawJornal);
          $jornalCountCfg = min(3, max(0, (int) ($bannerObj->jornal_count ?? 0)));
          if (count($jornalItems) === 0 && $jornalCountCfg > 0) {
            $jornalItems = \App\Models\NewspaperEdition::published()
              ->orderByDesc('edition_date')
              ->orderByDesc('id')
              ->take($jornalCountCfg)
              ->get()
              ->all();
          }
          $promoJornalBoxColor = (isset($settings) && method_exists($settings, 'theme'))
            ? ($settings->theme()['jornal_title_color'] ?? '#0074e8')
            : (\App\Models\SiteSetting::current()->theme()['jornal_title_color'] ?? '#0074e8');

          $resolveMediaPath = static function (?string $path): ?string {
            if (! $path) return null;
            if (str_starts_with($path, 'http') || str_starts_with($path, '/')) return $path;
            return '/storage/' . ltrim($path, '/');
          };

          $bannerCards = [];
          foreach ($radios as $r) {
            $rObj = is_array($r) ? (object) $r : $r;
            $bannerCards[] = (object) [
              'type' => 'radio',
              'title' => $rObj->name ?? '',
              'url' => route('audio.show', $rObj->slug),
              'thumb' => $resolveMediaPath($rObj->cover_path ?? null),
              'logo' => $resolveMediaPath($rObj->logo_path ?? null),
              'accent' => ($rObj->accent_color ?? null) ?: '#dc2626',
              'is_live' => (bool) ($rObj->is_live_enabled ?? false),
              'is_yt' => false,
            ];
          }
          foreach ($videos as $v) {
            if (count($bannerCards) >= 3) break;
            $vObj = is_array($v) ? (object) $v : $v;
            $thumbSrc = ($vObj->poster_src ?? null) ?: ($vObj->backdrop_src ?? null);
            $bannerCards[] = (object) [
              'type' => 'video',
              'title' => $vObj->title ?? '',
              'url' => route('watch', $vObj->slug),
              'thumb' => $thumbSrc,
              'logo' => $vObj->logo_src ?? null,
              'accent' => '#18181b',
              'is_live' => false,
              'is_yt' => $thumbSrc && str_contains($thumbSrc, 'i.ytimg.com'),
            ];
          }

                    foreach ($jornalItems as $j) {
            if (count($bannerCards) >= 3) break;
            $jCover = (is_object($j) && method_exists($j, 'coverUrl'))
              ? $j->coverUrl()
              : $resolveMediaPath(is_object($j) ? ($j->cover_path ?? null) : ($j['cover_path'] ?? null));
            $jTitle = (is_object($j) && method_exists($j, 'displayTitle'))
              ? $j->displayTitle()
              : ((is_object($j) ? ($j->title ?? '') : ($j['title'] ?? '')) ?: 'Jornal O Sul');
            $jDate = (is_object($j) && method_exists($j, 'formattedDate'))
              ? $j->formattedDate()
              : '';
            $jSlug = is_object($j) ? ($j->slug ?? null) : ($j['slug'] ?? null);
            $jPages = (int) (is_object($j) ? ($j->pages_count ?? 0) : ($j['pages_count'] ?? 0));
            $bannerCards[] = (object) [
              'type' => 'jornal',
              'title' => $jTitle,
              'url' => $jSlug ? route('jornal.show', $jSlug) : route('jornal.index'),
              'thumb' => $jCover,
              'logo' => null,
              'accent' => $promoJornalBoxColor,
              'box_color' => $promoJornalBoxColor,
              'date' => $jDate,
              'pages' => $jPages,
              'is_live' => false,
              'is_yt' => false,
            ];
          }
          $videoCount = count($bannerCards);

          $mobileGridClass = match ($videoCount) {
            1 => 'grid-cols-1 max-w-[180px]',
            2 => 'grid-cols-2 max-w-[300px]',
            default => 'grid-cols-3',
          };

          $cardSizeClass = match ($videoCount) {
            1 => 'w-full sm:w-72 lg:w-72 xl:w-80 2xl:w-[340px]',
            2 => 'w-full sm:w-56 md:w-64 lg:w-64 xl:w-72 2xl:w-80',
            default => 'w-full sm:w-44 md:w-52 lg:w-52 xl:w-60 2xl:w-[265px]',
          };

          $fromColor = ($bannerObj->bg_color_from ?? null) ?: '#c2410c';
          $toColor = ($bannerObj->bg_color_to ?? null) ?: '#18181b';
          $bgSrc = $bannerObj->background_src ?? null;
          $bannerTitle = $bannerObj->title ?? '';
          $bannerHeadline = $bannerObj->headline ?? null;
          $bannerSubtitle = $bannerObj->subtitle ?? null;
          $bannerHighlight = $bannerObj->highlight_label ?? null;
          $bannerCtaUrl = $bannerObj->cta_url ?? null;
          $bannerCtaLabel = ($bannerObj->cta_label ?? null) ?: 'Mais detalhes';
          $bannerFootnoteTop = $bannerObj->footnote_top ?? null;
          $bannerFootnoteBottom = $bannerObj->footnote_bottom ?? null;
          $bannerShadowOpacity = $resolveShadowOpacity($bannerObj->hero_shadow ?? null);
          $bannerDurationSec = max(2, min(120, (int) (($bannerObj->display_seconds ?? 0) ?: 8)));
        @endphp

        <div class="promo-slide w-full shrink-0 flex relative items-center overflow-hidden" data-card-count="{{ $videoCount }}" data-duration="{{ $bannerDurationSec }}"
             data-slide-type="promo"
             style="background: linear-gradient(115deg, {{ $fromColor }} 0%, {{ $fromColor }} 55%, {{ $toColor }} 100%);">

          @if($bgSrc)
            <img src="{{ $bgSrc }}" alt="{{ $bannerTitle }}"
                 class="absolute inset-0 w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-b lg:bg-gradient-to-r from-black/80 via-black/45 to-black/30" style="opacity: {{ $bannerShadowOpacity }};"></div>
          @else
            <div class="pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-30"
                 style="background: radial-gradient(circle at 70% 35%, rgba(255,215,120,0.55), transparent 65%); clip-path: polygon(28% 0, 100% 0, 100% 100%, 0 100%);"></div>
          @endif

          <div class="relative z-10 w-full px-5 sm:px-14 lg:px-16 pt-6 pb-11 sm:py-8 lg:py-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5 lg:gap-8">
            <!-- Lado Esquerdo: Chamada + Botão -->
            <div class="promo-text-col max-w-md xl:max-w-lg min-w-0 space-y-1.5 sm:space-y-2.5">
              <h2 class="text-xl sm:text-3xl font-extrabold tracking-tight text-white drop-shadow">
                {{ $bannerTitle }}
              </h2>

              @if($bannerHeadline)
                <p class="promo-headline text-2xl sm:text-5xl lg:text-6xl font-black leading-[1.04] tracking-tight text-white drop-shadow-md">
                  {{ $bannerHeadline }}
                </p>
              @endif

              @if($bannerSubtitle)
                <p class="promo-subtitle text-sm sm:text-xl font-medium text-white/95 pt-0.5">
                  {{ $bannerSubtitle }}
                </p>
              @endif

              @if($bannerHighlight)
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-amber-300 pt-0.5">
                  {{ $bannerHighlight }}
                </p>
              @endif

              @if($bannerCtaUrl)
                <div class="pt-2 sm:pt-3">
                  <a href="{{ $bannerCtaUrl }}"
                     class="inline-flex items-center justify-center bg-zinc-900/80 hover:bg-zinc-900 text-white font-bold text-xs sm:text-sm px-5 sm:px-6 py-2.5 sm:py-3 rounded-lg border border-white/15 backdrop-blur-md transition shadow-lg">
                    {{ $bannerCtaLabel }}
                  </a>
                </div>
              @endif
            </div>

            <!-- Lado Direito: Pôsteres Verticais -->
            @if($videoCount > 0)
              <div class="promo-cards-col w-full lg:w-auto lg:shrink-0 flex flex-col items-start lg:items-end gap-2.5 sm:gap-3.5">
                <div class="promo-cards-grid grid {{ $mobileGridClass }} gap-2.5 sm:max-w-none sm:flex sm:flex-nowrap sm:justify-start lg:justify-end sm:gap-4 xl:gap-5 w-full lg:w-auto">
                                    @foreach($bannerCards as $card)
                    @if($card->type === 'jornal')
                      <a href="{{ $card->url }}"
                         data-card-type="jornal"
                         class="promo-card-item group relative {{ $cardSizeClass }} max-h-[340px] sm:max-h-[390px] shrink-0 aspect-[3/4] rounded-xl sm:rounded-2xl overflow-hidden bg-[#141821] shadow-[0_14px_35px_rgba(0,0,0,0.75)] border border-white/20 hover:scale-[1.03] hover:border-white/50 transition duration-300 flex flex-col"
                         style="text-decoration: none;">
                        <div class="relative flex-1 min-h-0 overflow-hidden bg-[#0f131a]">
                          @if($card->thumb)
                            <img src="{{ $card->thumb }}" alt="{{ $card->title }}"
                                 class="w-full h-full transition duration-500 group-hover:scale-105" style="object-fit: cover; object-position: top center;">
                          @endif
                          @if(!empty($card->date))
                            <span style="position: absolute; top: 10px; left: 10px; z-index: 2; padding: 4px 9px; border-radius: 6px; background: {{ $card->box_color }} !important; color: #ffffff !important; font-size: 11px; font-weight: 700; line-height: 1.2; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);">
                              {{ $card->date }}
                            </span>
                          @endif
                          @if(!empty($card->pages))
                            <span style="position: absolute; bottom: 8px; right: 8px; z-index: 2; padding: 3px 7px; border-radius: 6px; background: rgba(10, 10, 12, 0.85) !important; color: #ffffff !important; font-size: 10px; font-weight: 600; line-height: 1.2;">
                              {{ $card->pages }} págs.
                            </span>
                          @endif
                        </div>
                        <div class="px-2.5 py-2 sm:px-3 sm:py-2.5 shrink-0 flex items-center justify-between gap-2" style="background: {{ $card->box_color }} !important;">
                          <span class="text-[11px] sm:text-sm font-bold line-clamp-1" style="color: #ffffff !important;">
                            {{ $card->title }}
                          </span>
                          <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-bold uppercase tracking-wide shrink-0">
                            Ler
                          </span>
                        </div>
                      </a>
                    @else
                      <a href="{{ $card->url }}"
                         data-card-type="{{ $card->type }}"
                         class="promo-card-item group relative {{ $cardSizeClass }} max-h-[340px] sm:max-h-[390px] shrink-0 aspect-[3/4] rounded-xl sm:rounded-2xl overflow-hidden bg-zinc-900 shadow-[0_14px_35px_rgba(0,0,0,0.75)] border border-white/15 hover:scale-[1.03] hover:border-white/45 transition duration-300"
                         @if($card->type === 'radio' && !$card->thumb) style="background: linear-gradient(145deg, {{ $card->accent }} 0%, #18181b 100%);" @endif>
                        @if($card->thumb)
                          <img src="{{ $card->thumb }}" alt="{{ $card->title }}"
                               class="w-full h-full object-cover object-center {{ $card->is_yt ? 'scale-[1.35]' : '' }}">
                        @endif

                        @if($card->type === 'radio')
                          <div class="promo-radio-badge absolute top-2 left-2 sm:top-3 sm:left-3 z-10 inline-flex items-center gap-1.5 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-black/70 backdrop-blur-md border border-white/15 text-[9px] sm:text-[11px] font-bold uppercase tracking-wider text-white">
                            @if($card->is_live)
                              <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-red-500 animate-pulse"></span>
                              Ao Vivo
                            @else
                              Rádio
                            @endif
                          </div>
                        @endif

                        <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/25 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 p-2 sm:p-4 flex flex-col items-center text-center gap-1 sm:gap-1.5">
                          @if(!empty($card->logo))
                            <img src="{{ $card->logo }}" alt="{{ $card->title }}"
                                 class="max-h-7 sm:max-h-12 max-w-[85%] object-contain drop-shadow-[0_2px_10px_rgba(0,0,0,0.9)]">
                          @endif
                          <span class="text-[11px] sm:text-sm font-bold text-white line-clamp-1 drop-shadow">
                            {{ $card->title }}
                          </span>
                          @if($card->type === 'radio')
                            <span class="inline-flex items-center gap-1 mt-0.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-white/15 group-hover:bg-red-600 text-white text-[10px] sm:text-xs font-semibold backdrop-blur-sm transition">
                              <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                              Ouvir
                            </span>
                          @endif
                        </div>
                      </a>
                    @endif
                  @endforeach
                </div>

                @if($bannerFootnoteTop || $bannerFootnoteBottom)
                  <div class="text-left lg:text-right space-y-0.5 text-[11px] sm:text-xs leading-tight">
                    @if($bannerFootnoteTop)
                      <p class="text-white/60">{{ $bannerFootnoteTop }}</p>
                    @endif
                    @if($bannerFootnoteBottom)
                      <p class="text-white/90 font-medium">{{ $bannerFootnoteBottom }}</p>
                    @endif
                  </div>
                @endif
              </div>
            @endif
          </div>
        </div>
      @endforeach

      {{-- SLIDES 2: VÍDEOS EM DESTAQUE --}}
      @foreach($videoList as $vIndex => $featured)
        @php
          $fObj = is_array($featured) ? (object) $featured : $featured;
          $previewSrc = $fObj->preview_video_url ?? null;
          $featuredThumb = ($fObj->backdrop_src ?? null) ?: ($fObj->poster_src ?? null);
          $isFeaturedYtThumb = $featuredThumb && str_contains($featuredThumb, 'i.ytimg.com');
          $fCat = $fObj->category ?? null;
          $fCatName = is_object($fCat) ? ($fCat->name ?? 'Fluxo') : (is_array($fCat) ? ($fCat['name'] ?? 'Fluxo') : 'Fluxo');
          $fYear = '';
          if (!empty($fObj->created_at)) {
            if (is_object($fObj->created_at) && method_exists($fObj->created_at, 'format')) {
              $fYear = $fObj->created_at->format('Y');
            } elseif (is_string($fObj->created_at)) {
              $fYear = substr($fObj->created_at, 0, 4);
            }
          }
          $featuredInfo = [
            'title' => $fObj->title ?? '',
            'description' => ($fObj->description ?? null) ?: 'Sem sinopse cadastrada.',
            'watchUrl' => route('watch', $fObj->slug),
            'category' => $fCatName,
            'duration' => ($fObj->duration ?? null) ?: '',
            'year' => $fYear,
          ];
          $fYoutubeId = $fObj->youtube_id ?? null;
          $fAutoplay = !empty($fObj->hero_autoplay) && ($previewSrc || $fYoutubeId);
          $fMaxSec = (int) ($fObj->hero_preview_seconds ?? 10);
          $videoShadowOpacity = $resolveShadowOpacity($fObj->hero_shadow ?? null);
        @endphp

        <div class="promo-slide w-full shrink-0 flex relative  items-end bg-zinc-900 overflow-hidden"
             data-slide-type="video"
             data-autoplay="{{ $fAutoplay ? '1' : '0' }}"
             data-max-seconds="{{ $fMaxSec }}"
             data-youtube-id="{{ (!$previewSrc && $fYoutubeId) ? $fYoutubeId : '' }}">

          @if($featuredThumb)
            <img src="{{ $featuredThumb }}" alt="{{ $fObj->title ?? '' }}"
                 class="absolute inset-0 w-full h-full object-cover object-center {{ $isFeaturedYtThumb ? 'scale-[1.35]' : '' }}">
          @endif

          @if($fAutoplay)
            @if($previewSrc)
              <video src="{{ $previewSrc }}"
                     muted
                     playsinline
                     preload="metadata"
                     class="hero-video absolute inset-0 w-full h-full object-cover object-center opacity-0 transition-opacity duration-700 pointer-events-none">
              </video>
            @elseif($fYoutubeId)
              <iframe src=""
                      title="Prévia {{ $fObj->title ?? '' }}"
                      allow="autoplay; encrypted-media"
                      class="hero-yt hidden absolute inset-0 w-full h-full border-0 pointer-events-none scale-[1.35]">
              </iframe>
            @endif
          @endif

          <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/45 to-black/20" style="opacity: {{ $videoShadowOpacity }};"></div>
          <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/25 to-transparent" style="opacity: {{ $videoShadowOpacity }};"></div>

          <!-- Logo do Programa no topo esquerdo -->
          <div class="absolute top-4 left-5 sm:top-6 sm:left-14 lg:left-16 z-10">
            @if(!empty($fObj->logo_src))
              <img src="{{ $fObj->logo_src }}" alt="{{ $fObj->title ?? '' }}"
                   class="h-9 sm:h-12 md:h-14 max-w-[160px] sm:max-w-[200px] w-auto object-contain drop-shadow-[0_2px_10px_rgba(0,0,0,0.8)]">
            @else
              <span class="text-red-600 font-black text-2xl tracking-tighter drop-shadow">F</span>
            @endif
          </div>

          <!-- Botão de Áudio da Prévia -->
          @if($fAutoplay)
            <div class="absolute top-4 right-5 sm:top-6 sm:right-14 lg:right-16 z-20">
              <button type="button" title="Ativar/Desativar áudio do destaque"
                      class="slide-audio-btn hidden items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-black/55 hover:bg-black/80 backdrop-blur-md border border-white/25 text-white transition cursor-pointer">
                <svg class="icon-muted w-4 h-4 sm:w-5 sm:h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                </svg>
                <svg class="icon-sound w-4 h-4 sm:w-5 sm:h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
              </button>
            </div>
          @endif

          <!-- Conteúdo Inferior do Destaque -->
          <div class="relative z-10 w-full px-5 sm:px-14 lg:px-16 pb-14 sm:pb-16 pt-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-xl space-y-2 sm:space-y-2.5">
              <h1 class="text-2xl sm:text-4xl lg:text-5xl font-bold uppercase tracking-[0.08em] leading-[1.06] drop-shadow-md" style="font-family: var(--flx-font-family, inherit);">
                {{ $fObj->title ?? '' }}
              </h1>

              <div class="flex flex-wrap items-center gap-2 text-xs md:text-sm text-gray-200 font-medium">
                @if($fCatName)
                  <span>{{ $fCatName }}</span>
                @endif
                @if(!empty($fObj->duration))
                  <span class="text-gray-400">&bull;</span>
                  <span>{{ $fObj->duration }}</span>
                @endif
                @if($fYear !== '')
                  <span class="text-gray-400">&bull;</span>
                  <span>{{ $fYear }}</span>
                @endif
                <span class="ml-1 inline-flex items-center justify-center bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">
                  HD
                </span>
              </div>

              <div class="pt-1.5 flex flex-wrap items-center gap-2 sm:gap-2.5">
                <a href="{{ route('watch', $fObj->slug) }}"
                   class="inline-flex items-center gap-1.5 sm:gap-2 bg-white text-black hover:bg-gray-200 font-bold text-xs sm:text-sm px-4 sm:px-5 py-2 rounded-full transition shadow-lg whitespace-nowrap">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                  Assistir
                </a>

                @if(!empty($fObj->description))
                  <button type="button" data-modal-info="{{ json_encode($featuredInfo) }}" onclick="openInfoModal(JSON.parse(this.dataset.modalInfo))"
                          class="inline-flex items-center gap-2 bg-white/15 hover:bg-white/25 backdrop-blur-md text-white font-semibold text-xs sm:text-sm px-4 py-2 rounded-full border border-white/15 transition cursor-pointer whitespace-nowrap">
                    Mais informações
                  </button>
                @endif
              </div>
            </div>

            <div class="hidden lg:flex items-center gap-2">
              <span class="inline-flex items-center gap-1.5 bg-black/60 backdrop-blur-md border border-white/10 text-xs text-gray-200 px-3.5 py-1.5 rounded-full">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="color:#fbbf24;flex-shrink:0;" aria-hidden="true"><path d="M10 3Q10 12 19 12Q10 12 10 21Q10 12 1 12Q10 12 10 3Z"/><path d="M19 1.5Q19 5 22.5 5Q19 5 19 8.5Q19 5 15.5 5Q19 5 19 1.5Z"/></svg>
                Destaque no Fluxo
              </span>
            </div>
          </div>
        </div>
      @endforeach

    </div>

    @if($totalSlides > 1)
      <!-- Setas Laterais (desktop) -->
      <button id="promo-prev" type="button" aria-label="Slide anterior"
              class="hidden md:flex absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/45 hover:bg-black/80 text-white items-center justify-center transition cursor-pointer">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
      </button>

      <button id="promo-next" type="button" aria-label="Próximo slide"
              class="hidden md:flex absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/45 hover:bg-black/80 text-white items-center justify-center transition cursor-pointer">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
      </button>

      <!-- Bolinhas de Paginação -->
      <div class="absolute bottom-3 inset-x-0 z-20 flex items-center justify-center gap-2">
        @for($i = 0; $i < $totalSlides; $i++)
          <button type="button" data-promo-dot="{{ $i }}" aria-label="Ir para slide {{ $i + 1 }}"
                  class="promo-dot h-2 rounded-full transition-all duration-300 cursor-pointer {{ $i === 0 ? 'w-5 bg-white' : 'w-2 bg-white/40 hover:bg-white/70' }}">
          </button>
        @endfor
      </div>
    @endif

  </div>
</section>

<script>
  (function () {
    const root = document.getElementById('promo-carousel');
    const track = document.getElementById('promo-track');
    if (!root || !track) return;

    const slides = Array.from(track.querySelectorAll('.promo-slide'));
    const dots = Array.from(root.querySelectorAll('.promo-dot'));
    const prevBtn = document.getElementById('promo-prev');
    const nextBtn = document.getElementById('promo-next');

    let current = 0;
    let carouselTimer = null;
    let previewTimer = null;

    const updateAudioIcon = (slide, isMuted) => {
      const mutedIcon = slide.querySelector('.icon-muted');
      const soundIcon = slide.querySelector('.icon-sound');
      if (!mutedIcon || !soundIcon) return;
      mutedIcon.classList.toggle('hidden', !isMuted);
      soundIcon.classList.toggle('hidden', isMuted);
    };

    const stopSlidePreview = (slide) => {
      const video = slide.querySelector('.hero-video');
      const ytFrame = slide.querySelector('.hero-yt');
      const audioBtn = slide.querySelector('.slide-audio-btn');

      if (slide._ytStopTimer) {
        clearTimeout(slide._ytStopTimer);
        slide._ytStopTimer = null;
      }

      if (video) {
        video.pause();
        video.currentTime = 0;
        video.classList.remove('opacity-100');
        video.classList.add('opacity-0');
      }

      if (ytFrame) {
        ytFrame.src = '';
        ytFrame.classList.add('hidden');
        slide.dataset.ytMuted = '1';
      }

      if (audioBtn) {
        audioBtn.classList.add('hidden');
        audioBtn.classList.remove('inline-flex');
      }
    };

    const startSlidePreview = (slide, slideIndex) => {
      if (!slide || slide.dataset.slideType !== 'video' || slide.dataset.autoplay !== '1') return;
      const video = slide.querySelector('.hero-video');
      const ytFrame = slide.querySelector('.hero-yt');
      const ytId = slide.dataset.youtubeId || '';
      const audioBtn = slide.querySelector('.slide-audio-btn');
      const maxSeconds = parseInt(slide.dataset.maxSeconds || '10', 10);

      if (!video && (!ytFrame || !ytId)) return;

      clearTimeout(previewTimer);
      previewTimer = setTimeout(() => {
        if (current !== slideIndex) return;

        if (video) {
          video.volume = 0.15;
          video.muted = true;
          video.play().then(() => {
            video.classList.remove('opacity-0');
            video.classList.add('opacity-100');
            if (audioBtn) {
              audioBtn.classList.remove('hidden');
              audioBtn.classList.add('inline-flex');
            }
            updateAudioIcon(slide, true);
          }).catch(() => {});
        } else if (ytFrame && ytId) {
          const id = encodeURIComponent(ytId);
          ytFrame.src =
            `https://www.youtube.com/embed/${id}` +
            `?autoplay=1&mute=1&controls=0&modestbranding=1&rel=0&playsinline=1` +
            `&loop=1&playlist=${id}&enablejsapi=1&origin=${encodeURIComponent(window.location.origin)}`;
          ytFrame.classList.remove('hidden');
          slide.dataset.ytMuted = '1';
          if (audioBtn) {
            audioBtn.classList.remove('hidden');
            audioBtn.classList.add('inline-flex');
          }
          updateAudioIcon(slide, true);

          if (maxSeconds > 0) {
            slide._ytStopTimer = setTimeout(() => stopSlidePreview(slide), maxSeconds * 1000);
          }
        }
      }, 1000);
    };

    slides.forEach((slide) => {
      const video = slide.querySelector('.hero-video');
      const ytFrame = slide.querySelector('.hero-yt');
      const audioBtn = slide.querySelector('.slide-audio-btn');
      const maxSeconds = parseInt(slide.dataset.maxSeconds || '10', 10);

      if (video && maxSeconds > 0) {
        video.addEventListener('timeupdate', () => {
          if (video.currentTime >= maxSeconds) stopSlidePreview(slide);
        });
        video.addEventListener('ended', () => stopSlidePreview(slide));
      }

      if (audioBtn && (video || ytFrame)) {
        audioBtn.addEventListener('click', () => {
          if (video) {
            video.muted = !video.muted;
            if (!video.muted) video.volume = 0.15;
            updateAudioIcon(slide, video.muted);
          } else if (ytFrame && ytFrame.contentWindow) {
            const nextMuted = slide.dataset.ytMuted !== '1';
            slide.dataset.ytMuted = nextMuted ? '1' : '0';
            ytFrame.contentWindow.postMessage(JSON.stringify({
              event: 'command',
              func: nextMuted ? 'mute' : 'unMute',
              args: ''
            }), '*');
            if (!nextMuted) {
              ytFrame.contentWindow.postMessage(JSON.stringify({
                event: 'command',
                func: 'setVolume',
                args: [15]
              }), '*');
            }
            updateAudioIcon(slide, nextMuted);
          }
        });
      }
    });

    const applyTransform = (offsetPx = 0, animate = true) => {
      track.style.transitionDuration = animate ? '500ms' : '0ms';
      track.style.transform = `translate3d(calc(-${current * 100}% + ${offsetPx}px), 0, 0)`;
    };

    const goTo = (index) => {
      clearTimeout(previewTimer);
      slides.forEach(stopSlidePreview);

      current = (index + slides.length) % slides.length;
      applyTransform(0, true);

      dots.forEach((d, i) => {
        d.classList.toggle('w-5', i === current);
        d.classList.toggle('bg-white', i === current);
        d.classList.toggle('w-2', i !== current);
        d.classList.toggle('bg-white/40', i !== current);
      });

      startSlidePreview(slides[current], current);
    };

    let isHovered = false;

    const getSlideDurationMs = (index) => {
      const slide = slides[index];
      const sec = parseInt(slide?.dataset?.duration || '8', 10);
      return (Number.isFinite(sec) && sec >= 2 ? sec : 8) * 1000;
    };

    const stopAuto = () => {
      if (carouselTimer) {
        clearTimeout(carouselTimer);
        carouselTimer = null;
      }
    };

    const startAuto = () => {
      if (slides.length <= 1 || isHovered) return;
      stopAuto();
      carouselTimer = setTimeout(() => {
        goTo(current + 1);
        startAuto();
      }, getSlideDurationMs(current));
    };

    prevBtn?.addEventListener('click', () => { goTo(current - 1); startAuto(); });
    nextBtn?.addEventListener('click', () => { goTo(current + 1); startAuto(); });
    dots.forEach((dot) => {
      dot.addEventListener('click', () => {
        goTo(parseInt(dot.dataset.promoDot, 10));
        startAuto();
      });
    });

    // Arraste suave (swipe) acompanhando o dedo no celular
    let touchStartX = 0;
    let touchStartY = 0;
    let isDraggingX = false;
    let lastDx = 0;

    root.addEventListener('touchstart', (e) => {
      if (slides.length <= 1 || e.touches.length !== 1) return;
      touchStartX = e.touches[0].clientX;
      touchStartY = e.touches[0].clientY;
      isDraggingX = false;
      lastDx = 0;
      stopAuto();
    }, { passive: true });

    root.addEventListener('touchmove', (e) => {
      if (slides.length <= 1 || e.touches.length !== 1) return;
      const dx = e.touches[0].clientX - touchStartX;
      const dy = e.touches[0].clientY - touchStartY;

      if (!isDraggingX && Math.abs(dx) > 10 && Math.abs(dx) > Math.abs(dy)) {
        isDraggingX = true;
      }

      if (isDraggingX) {
        lastDx = dx;
        applyTransform(dx * 0.85, false);
      }
    }, { passive: true });

    root.addEventListener('touchend', () => {
      if (slides.length <= 1) return;
      if (isDraggingX) {
        if (Math.abs(lastDx) > 50) {
          goTo(lastDx < 0 ? current + 1 : current - 1);
        } else {
          applyTransform(0, true);
        }
      }
      isDraggingX = false;
      lastDx = 0;
      startAuto();
    }, { passive: true });

    root.addEventListener('mouseenter', () => { isHovered = true; stopAuto(); });
    root.addEventListener('mouseleave', () => { isHovered = false; startAuto(); });

    applyTransform(0, false);
    startSlidePreview(slides[0], 0);
    startAuto();
  })();
</script>
@else
<section class="h-[55vh] flex flex-col items-center justify-center text-center px-6 space-y-3">
  <h1 class="text-2xl font-bold">Nenhum vídeo publicado ainda</h1>
  <p class="text-gray-400 text-sm">Cadastre sua primeira categoria e vídeo em <code class="text-red-400">/admin</code>.</p>
</section>
@endif