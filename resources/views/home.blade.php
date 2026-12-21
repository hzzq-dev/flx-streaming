@extends('layouts.app', ['includeThemeStyles' => true, 'showAuthModal' => true])

@section('title', 'Fluxo Streaming')
@section('body_class', 'relative bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white overflow-x-hidden')

@push('meta')
<!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Fluxo Streaming">
  <meta property="og:title" content="Fluxo Streaming">
  <meta property="og:description" content="Assista a filmes, séries e vídeos selecionados no Fluxo Streaming.">
  <meta property="og:url" content="{{ route('home') }}">
  <meta property="og:image" content="{{ asset('icons/icon-512.png') }}">
@endpush

@push('styles')
<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Adaptação dos partials internos (live-rail, continue-watching-rail, spotlight-rail, poll-widget) no modo off-white */
  </style>
@endpush

@section('content')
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
    $hdrTheme = $settings->theme();
    $hdrCfg = is_array($hdrTheme["header_menu"] ?? null) ? $hdrTheme["header_menu"] : [];
    $hdrUseCustom = (bool) ($hdrCfg["use_custom_items"] ?? false);
    $hdrCollapseMobile = (bool) ($hdrCfg["collapse_nav_on_mobile_scroll"] ?? true);
    $hdrItems = is_array($hdrCfg["items"] ?? null) ? $hdrCfg["items"] : [];
  @endphp

  <style>
    #flx-mobile-cat-toggle {
      display: none;
    }
    @media (min-width: 768px) {
      #flx-mobile-cat-toggle {
        display: none !important;
      }
    }
    @media (max-width: 767px) {
      header#flx-main-header.flx-mobile-scroll-collapse nav.flx-mobile-cat-nav {
        max-height: 56px;
        opacity: 1;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        transition: opacity 0.15s ease;
      }
      header#flx-main-header.flx-mobile-scroll-collapse.is-scrolled:not(.is-cat-expanded) nav.flx-mobile-cat-nav {
        display: none !important;
      }
      #flx-mobile-cat-toggle {
        display: none;
      }
      header#flx-main-header.flx-mobile-scroll-collapse.is-scrolled #flx-mobile-cat-toggle {
        display: flex;
      }
      header#flx-main-header.flx-mobile-scroll-collapse.is-scrolled.is-cat-expanded nav.flx-mobile-cat-nav {
        display: flex !important;
        max-height: 64px !important;
        opacity: 1 !important;
        padding-bottom: 0.75rem !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        -webkit-overflow-scrolling: touch;
        pointer-events: auto !important;
      }
      .flx-home-ad-section .flx-ad-rounded img {
        max-width: 100% !important;
        height: auto !important;
      }
    }
  </style>

  <script>
    (function () {
      const hdr = document.getElementById("flx-main-header");
      if (!hdr || !hdr.classList.contains("flx-mobile-scroll-collapse")) return;

      const catNav = hdr.querySelector("nav.flx-mobile-cat-nav");
      let toggleBtn = document.getElementById("flx-mobile-cat-toggle");
      if (catNav && !toggleBtn) {
        toggleBtn = document.createElement("button");
        toggleBtn.id = "flx-mobile-cat-toggle";
        toggleBtn.type = "button";
        toggleBtn.setAttribute("aria-expanded", "false");
        toggleBtn.setAttribute("aria-label", "Mostrar ou ocultar categorias");
        toggleBtn.className = "w-full items-center justify-center gap-1.5 py-1.5 text-[11px] font-semibold tracking-wide uppercase text-gray-600 dark:text-gray-300 border-t border-black/5 dark:border-white/10 bg-transparent cursor-pointer";
        toggleBtn.textContent = "Categorias ▾";
        catNav.parentNode.insertBefore(toggleBtn, catNav);
      }

      let rafId = null;
      let collapsed = false;
      let manualExpanded = false;

      const syncAria = () => {
        const isHidden = collapsed && !manualExpanded && window.innerWidth < 768;
        if (catNav) {
          catNav.setAttribute("aria-hidden", isHidden ? "true" : "false");
        }
        if (toggleBtn) {
          toggleBtn.setAttribute("aria-expanded", manualExpanded ? "true" : "false");
          toggleBtn.textContent = manualExpanded ? "Ocultar categorias ▴" : "Categorias ▾";
        }
      };

      if (toggleBtn) {
        toggleBtn.addEventListener("click", () => {
          manualExpanded = !manualExpanded;
          hdr.classList.toggle("is-cat-expanded", manualExpanded);
          syncAria();
        });
      }

      const updateState = () => {
        rafId = null;
        if (window.innerWidth >= 768) {
          if (collapsed || manualExpanded) {
            collapsed = false;
            manualExpanded = false;
            hdr.classList.remove("is-scrolled", "is-cat-expanded");
            syncAria();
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
          manualExpanded = false;
          hdr.classList.add("is-scrolled");
          hdr.classList.remove("is-cat-expanded");
          syncAria();
        } else if (collapsed && y < 25) {
          collapsed = false;
          manualExpanded = false;
          hdr.classList.remove("is-scrolled", "is-cat-expanded");
          syncAria();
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

    <style id="flx-ad-slots-polish">
    #home-default-content > section.flx-home-ad-section {
      margin-top: 0.85rem !important;
      margin-bottom: 0 !important;
      padding-top: 0 !important;
      padding-bottom: 0 !important;
    }
    #home-default-content > section.flx-home-ad-section + * {
      margin-top: 1.15rem !important;
    }
    .flx-ad-rounded {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      max-width: 100%;
      line-height: 0;
      border-radius: 14px !important;
      overflow: hidden !important;
    }
    .flx-ad-rounded > div {
      max-width: 100% !important;
      line-height: 0;
      border-radius: 14px !important;
      overflow: hidden !important;
    }
    .flx-ad-rounded iframe,
    .flx-ad-rounded ins,
    .flx-ad-rounded img {
      display: block !important;
      max-width: 100% !important;
      border-radius: 14px !important;
      overflow: hidden !important;
    }
  </style>
  <!-- Conteúdo Padrão da Home (ocultado durante a busca) -->
  <div id="home-default-content" class="space-y-8" style="padding-bottom: 0.5rem;">
    @php
      $hasContinueWatching = isset($continueWatching) && $continueWatching->isNotEmpty();
      $skipNextAdAfterContinueWatching = false;
    @endphp
    @foreach($sectionsList as $section)
      @php
        $secObj = is_array($section) ? (object) $section : $section;
        $secType = $secObj->type ?? '';
        $secAdCode = $secObj->ad_code ?? null;

        $skipThisSection = false;
        if ($secType === 'continue_watching') {
          $skipNextAdAfterContinueWatching = ! $hasContinueWatching;
        } elseif ($secType === 'ad_slot' && $skipNextAdAfterContinueWatching) {
          $skipThisSection = true;
          $skipNextAdAfterContinueWatching = false;
        } else {
          $skipNextAdAfterContinueWatching = false;
        }
      @endphp
      @if($skipThisSection)
        @continue
      @endif

      @if($secType === 'promo_carousel')
        @include('partials.promo-carousel')
      @elseif($secType === 'ad_slot')
        @if($settings->ads_enabled && ! $isVip && filled($secAdCode))
          <section class="flx-home-ad-section px-4 md:px-14 flex flex-col items-center">
            <div class="w-full flex justify-center overflow-hidden">
              <div class="flx-ad-rounded">
                {!! $secAdCode !!}
              </div>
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
                @php
                  $radioPollById = collect($activePolls ?? [])->keyBy(fn ($p) => (int) ($p->id ?? 0));
                  $radioPollId = (int) ($secObj->poll_id ?? 0);
                  $radioPollPos = max(1, (int) ($secObj->poll_position ?? 2));
                  $radioRailEntries = [];
                  $insertedRadioPoll = false;
                  $radioIdxCounter = 0;

                  foreach ($liveStations as $stItem) {
                    $radioIdxCounter++;
                    if ($radioPollId > 0 && $radioPollById->has($radioPollId) && ! $insertedRadioPoll && $radioIdxCounter === $radioPollPos) {
                      $radioRailEntries[] = ['kind' => 'poll', 'poll' => $radioPollById->get($radioPollId)];
                      $insertedRadioPoll = true;
                    }
                    $radioRailEntries[] = ['kind' => 'station', 'station' => $stItem];
                  }

                  if ($radioPollId > 0 && $radioPollById->has($radioPollId) && ! $insertedRadioPoll) {
                    $radioRailEntries[] = ['kind' => 'poll', 'poll' => $radioPollById->get($radioPollId)];
                  }
                @endphp
                @foreach($radioRailEntries as $radioEntry)
                  @if($radioEntry['kind'] === 'poll')
                    @include('partials.poll-rail-card', ['poll' => $radioEntry['poll']])
                    @continue
                  @endif
                  @php $station = $radioEntry['station']; @endphp
                  @php
                    $currentProgram = method_exists($station, "currentProgram") ? $station->currentProgram() : null;
                    $nextProgram = method_exists($station, "nextProgram") ? $station->nextProgram() : null;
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
                      @php $progPct = $currentProgram->progressPercent(); @endphp
                      <div class="relative z-10 text-xs bg-black/55 border border-amber-400/30 text-amber-200 rounded-lg px-2.5 py-1.5 backdrop-blur-sm">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                          <span class="truncate">
                            <strong>{{ $currentProgram->program_name }}</strong>
                            @if($currentProgram->host_name)
                              <span class="text-gray-200 font-normal">— {{ $currentProgram->host_name }}</span>
                            @endif
                          </span>
                          <span class="text-[11px] text-gray-300 font-normal whitespace-nowrap">
                            {{ substr((string) $currentProgram->start_time, 0, 5) }}–{{ substr((string) $currentProgram->end_time, 0, 5) }}
                          </span>
                        </div>
                        @php
  $rpTheme = \App\Models\SiteSetting::current()->theme();
  $rpEnabled = (bool) ($rpTheme['radio_progress_enabled'] ?? true);
  $rpHeight = max(2, min(10, (int) ($rpTheme['radio_progress_height'] ?? 4)));
  $rpColor = (!empty($rpTheme['radio_progress_use_station_color']) && !empty($station->accent_color))
      ? trim((string) $station->accent_color)
      : (filled($rpTheme['radio_progress_color'] ?? null) ? trim((string) $rpTheme['radio_progress_color']) : '#f59e0b');
@endphp
@if($rpEnabled)
  <div style="width:100%; height:{{ $rpHeight }}px; border-radius:9999px; background:rgba(148,163,184,0.28); overflow:hidden; margin-top:6px;" aria-hidden="true">
    <div class="js-program-progress"
         data-start="{{ substr((string) $currentProgram->start_time, 0, 5) }}"
         data-end="{{ substr((string) $currentProgram->end_time, 0, 5) }}"
         style="width:{{ $progPct }}%; height:100%; border-radius:9999px; background:{{ $rpColor }}; transition:width 0.5s ease;"></div>
  </div>
@endif
                      </div>
                    @endif

                    @if($nextProgram)
                      <div class="relative z-10 text-[11px] text-gray-300 flex items-baseline justify-between gap-2 px-2">
                        <span class="truncate">
                          <strong class="text-white">A seguir:</strong>
                          {{ $nextProgram->program_name }}
                        </span>
                      </div>
                    @endif

                    <div class="relative z-10 mt-auto flex flex-wrap items-center gap-2 pt-1">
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

                      <a href="{{ route('audio.show', $station->slug) }}"
                         title="Ver programação e detalhes da emissora"
                         aria-label="Ver página da emissora {{ $station->name }}"
                         class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-white text-lg font-bold leading-none backdrop-blur-sm transition shrink-0">
                        +
                      </a>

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
      @elseif($secType === 'jornal_rail')
        @php
          $jornalEditions = \App\Models\NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

          $jornalTitle = trim((string) ($secObj->name ?? '')) !== '' ? trim((string) $secObj->name) : 'Jornal O Sul';
          $jornalIcon = trim((string) ($secObj->icon ?? ''));
          $jornalBoxColor = \App\Models\SiteSetting::current()->theme()['jornal_title_color'] ?? '#0074e8';
          $jornalRailDomId = 'home-jornal-rail-' . (int) ($secObj->id ?? 0);

          $jornalPollById = collect($activePolls ?? [])->keyBy(fn ($p) => (int) ($p->id ?? 0));
          $jornalPollId = (int) ($secObj->poll_id ?? 0);
          $jornalPollPos = max(1, (int) ($secObj->poll_position ?? 2));
          $jornalRailEntries = [];
          $insertedJornalPoll = false;
          $jornalIdxCounter = 0;

          foreach ($jornalEditions as $edItem) {
            $jornalIdxCounter++;
            if ($jornalPollId > 0 && $jornalPollById->has($jornalPollId) && ! $insertedJornalPoll && $jornalIdxCounter === $jornalPollPos) {
              $jornalRailEntries[] = ['kind' => 'poll', 'poll' => $jornalPollById->get($jornalPollId)];
              $insertedJornalPoll = true;
            }
            $jornalRailEntries[] = ['kind' => 'edition', 'edition' => $edItem];
          }

          if ($jornalPollId > 0 && $jornalPollById->has($jornalPollId) && ! $insertedJornalPoll) {
            $jornalRailEntries[] = ['kind' => 'poll', 'poll' => $jornalPollById->get($jornalPollId)];
          }
        @endphp

        @if(count($jornalRailEntries) > 0)
          <section class="px-4 md:px-14 space-y-3">
            <div class="flex items-center justify-between gap-4">
              <h2 class="text-base md:text-lg font-bold text-[#24211c] dark:text-gray-100">
                {{ $jornalIcon !== '' ? $jornalIcon . ' ' : '' }}{{ $jornalTitle }}
              </h2>
              <a href="{{ route('jornal.index') }}" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline">
                Ver acervo →
              </a>
            </div>

            <div class="relative group/jornal">
              <button
                type="button"
                onclick="const rail = document.getElementById('{{ $jornalRailDomId }}'); if (rail) rail.scrollBy({ left: -420, behavior: 'smooth' });"
                aria-label="Edições anteriores"
                class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-[#faf8f3]/95 dark:bg-[#18181b]/95 hover:bg-red-600 text-[#24211c] dark:text-white hover:text-white border border-[#dcd5c7] dark:border-white/15 shadow-lg transition cursor-pointer absolute left-2 top-1/2 -translate-y-1/2 z-10 opacity-0 group-hover/jornal:opacity-100"
              >
                &#8249;
              </button>

              <div id="{{ $jornalRailDomId }}" class="flex gap-3.5 overflow-x-auto no-scrollbar py-1 scroll-smooth items-stretch">
                @foreach($jornalRailEntries as $jEntry)
                  @if($jEntry['kind'] === 'poll')
                    @include('partials.poll-rail-card', ['poll' => $jEntry['poll']])
                    @continue
                  @endif
                  @php $ed = $jEntry['edition']; @endphp
                  <a
                    href="{{ route('jornal.show', $ed) }}"
                    class="flex-none w-44 sm:w-48 md:w-52 rounded-xl overflow-hidden border border-white/15 bg-[#141821] shadow-lg group/jcard hover:border-white/35 transition flex flex-col"
                    style="text-decoration: none;"
                  >
                    <div class="relative aspect-[3/4] bg-[#0f131a] overflow-hidden">
                      @if($ed->coverUrl())
                        <img
                          src="{{ $ed->coverUrl() }}"
                          alt="{{ $ed->displayTitle() }}"
                          loading="lazy"
                          class="w-full h-full object-cover transition duration-500 group-hover/jcard:scale-105"
                        >
                      @endif
                      @if($ed->formattedDate() !== '')
                        <span style="position: absolute; top: 10px; left: 10px; z-index: 2; padding: 4px 9px; border-radius: 6px; background: {{ $jornalBoxColor }} !important; color: #ffffff !important; font-size: 11px; font-weight: 700; line-height: 1.2; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);">
                          {{ $ed->formattedDate() }}
                        </span>
                      @endif
                      @if($ed->pages_count > 0)
                        <span style="position: absolute; bottom: 10px; right: 10px; z-index: 2; padding: 3px 8px; border-radius: 6px; background: rgba(10, 10, 12, 0.85) !important; color: #ffffff !important; font-size: 11px; font-weight: 600; line-height: 1.2; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);">
                          {{ $ed->pages_count }} págs.
                        </span>
                      @endif
                    </div>
                    <div class="px-3 py-2.5 mt-auto" style="background: {{ $jornalBoxColor }} !important;">
                      <h3 class="text-sm font-bold leading-snug line-clamp-1" style="color: #ffffff !important;">
                        {{ $ed->displayTitle() }}
                      </h3>
                    </div>
                  </a>
                @endforeach
              </div>

              <button
                type="button"
                onclick="const rail = document.getElementById('{{ $jornalRailDomId }}'); if (rail) rail.scrollBy({ left: 420, behavior: 'smooth' });"
                aria-label="Próximas edições"
                class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-[#faf8f3]/95 dark:bg-[#18181b]/95 hover:bg-red-600 text-[#24211c] dark:text-white hover:text-white border border-[#dcd5c7] dark:border-white/15 shadow-lg transition cursor-pointer absolute right-2 top-1/2 -translate-y-1/2 z-10 opacity-0 group-hover/jornal:opacity-100"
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
@php
  $pollById = collect($activePolls ?? [])->keyBy(fn ($p) => (int) ($p->id ?? 0));
  $sectionPollId = (int) (is_array($section) ? ($section['poll_id'] ?? 0) : ($section->poll_id ?? 0));
  $sectionPollPos = max(1, (int) (is_array($section) ? ($section['poll_position'] ?? 2) : ($section->poll_position ?? 2)));
  $railEntries = [];
  $videoList = $matchedCategory->videos ?? collect();
  $insertedPoll = false;
  $idxCounter = 0;

  foreach ($videoList as $vItem) {
    $idxCounter++;
    if ($sectionPollId > 0 && $pollById->has($sectionPollId) && ! $insertedPoll && $idxCounter === $sectionPollPos) {
      $railEntries[] = ['kind' => 'poll', 'poll' => $pollById->get($sectionPollId)];
      $insertedPoll = true;
    }
    $railEntries[] = ['kind' => 'video', 'video' => $vItem];
  }

  if ($sectionPollId > 0 && $pollById->has($sectionPollId) && ! $insertedPoll) {
    $railEntries[] = ['kind' => 'poll', 'poll' => $pollById->get($sectionPollId)];
  }
@endphp
@foreach($railEntries as $entry)
  @if($entry['kind'] === 'poll')
    @include('partials.poll-rail-card', ['poll' => $entry['poll']])
    @continue
  @endif
  @php $item = $entry['video']; @endphp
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
          $pinnedCategoryIds = collect($homeSections ?? ($sectionsList ?? []))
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
      <section class="flx-home-ad-section px-4 md:px-14 flex flex-col items-center">
        <div class="w-full flex justify-center overflow-hidden">
          <div class="flx-ad-rounded">
            {!! $settings->ad_home_banner_code !!}
          </div>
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
          <button id="hc-list-btn" type="button" title="Ver mais tarde" aria-label="Ver mais tarde" aria-pressed="false"
                  class="w-9 h-9 rounded-full border-2 border-[#a8a091] hover:border-[#24211c] text-[#36322b] dark:border-gray-400 dark:hover:border-white dark:text-white flex items-center justify-center transition cursor-pointer">
            <svg id="hc-icon-plus" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <svg id="hc-icon-check" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 hidden text-green-700 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </button>
          <button id="hc-like-btn" type="button" title="Favorito" aria-label="Favorito" aria-pressed="false"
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

  <!-- Scripts: Modal + Busca Instantânea + Hover Card Sincronizado -->
  <script>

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
        listBtn.setAttribute('aria-pressed', inList ? 'true' : 'false');

        const liked = favoriteIds.has(vid);
        likeBtn.classList.toggle('bg-red-600', liked);
        likeBtn.setAttribute('aria-pressed', liked ? 'true' : 'false');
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

  @push('scripts')
    <script src="{{ asset('js/home-audio-triggers.js') }}?v={{ filemtime(public_path('js/home-audio-triggers.js')) }}" defer></script>
  @endpush
@endsection
