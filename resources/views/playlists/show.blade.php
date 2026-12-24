@extends('layouts.app', ['showHubMenu' => true, 'showAudioBar' => false])

@section('title', $playlist->title . ' — Playlists — Fluxo Streaming')
@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen flex flex-col')

@section('content')
@php
  $accent = $playlist->accent_color ?: '#e50914';
  $showAds = (bool) ($showAds ?? false);
  $effectiveVastUrl = (string) ($effectiveVastUrl ?? '');
  $cleanCssVal = static fn (?string $val): string => preg_replace('/[;{}<>"\'()]/', '', trim((string) $val)) ?: '';
  $heroBgType = $playlist->hero_bg_type ?: 'gradient';
  $heroBgStart = $cleanCssVal($playlist->hero_bg_color_start);
  $heroBgEnd = $cleanCssVal($playlist->hero_bg_color_end);
  $heroBgImage = $playlist->hero_bg_image_src;

  if ($heroBgType === 'solid') {
      $heroBgCss = 'background: ' . ($heroBgStart ?: '#18181b') . ';';
  } elseif ($heroBgType === 'image' && filled($heroBgImage)) {
      $safeBgUrl = str_replace(["'", '"', '(', ')', ';', '{', '}'], '', $heroBgImage);
      $heroBgCss = "background-image: linear-gradient(90deg, rgba(10, 10, 14, 0.84) 0%, rgba(10, 10, 14, 0.56) 55%, rgba(10, 10, 14, 0.72) 100%), url('{$safeBgUrl}'); background-size: cover; background-position: center;";
  } elseif (filled($heroBgStart) || filled($heroBgEnd)) {
      $start = $heroBgStart ?: $accent;
      $end = $heroBgEnd ?: '#121318';
      $heroBgCss = "background: linear-gradient(135deg, {$start} 0%, {$end} 100%);";
  } else {
      $heroBgCss = "background: linear-gradient(135deg, {$accent}33 0%, rgba(18, 19, 24, 0.92) 60%, rgba(12, 12, 16, 0.98) 100%);";
  }
@endphp

@if($showAds && filled($effectiveVastUrl))
  <script src="https://imasdk.googleapis.com/js/sdkloader/ima3.js" async></script>
@endif

<link rel="stylesheet" href="{{ asset('css/audio-player-bar.css') }}?v={{ filemtime(public_path('css/audio-player-bar.css')) }}">

<style>
  .flx-pl-wrap {
    max-width: 1120px;
    margin: 0 auto;
    padding: 24px 16px 128px;
  }
  .flx-pl-topbar {
    display: flex;
    align-items: center;
    margin-bottom: 14px;
  }
  .flx-pl-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 9999px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.05);
    color: #e4e4e7;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  }
  .flx-pl-back-btn:hover {
    background: rgba(255, 255, 255, 0.11);
    border-color: rgba(255, 255, 255, 0.22);
    color: #ffffff;
  }
  .flx-pl-hero {
    display: flex;
    align-items: flex-end;
    gap: 24px;
    padding: 24px;
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    {!! $heroBgCss !!}
    margin-bottom: 24px;
  }
  .flx-pl-cover {
    width: 156px;
    height: 156px;
    border-radius: 14px;
    overflow: hidden;
    flex-shrink: 0;
    background: #18181b;
    border: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.55);
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .flx-pl-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .flx-pl-meta {
    min-width: 0;
    flex: 1;
  }
  .flx-pl-top-tags {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
  }
  .flx-pl-back {
    font-size: 12px;
    font-weight: 600;
    color: #a1a1aa;
    text-decoration: none;
  }
  .flx-pl-back:hover { color: #ffffff; }
  .flx-pl-badge-ai {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 700;
    color: #6ee7b7;
    background: rgba(16, 185, 129, 0.14);
    border: 1px solid rgba(16, 185, 129, 0.30);
    white-space: nowrap;
  }
  .flx-pl-title {
    font-size: clamp(24px, 4vw, 40px);
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: #ffffff;
    margin: 0 0 8px;
  }
  .flx-pl-desc {
    font-size: 13px;
    color: #a1a1aa;
    margin: 0 0 16px;
    max-width: 640px;
  }
  .flx-pl-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
  }
  .flx-pl-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 9999px;
    border: 0;
    background: {{ $accent }};
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.15s ease, filter 0.15s ease;
  }
  .flx-pl-btn-primary:hover { filter: brightness(1.1); transform: scale(1.02); }
  .flx-pl-btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 18px;
    border-radius: 9999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.06);
    color: #e4e4e7;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
  }
  .flx-pl-btn-ghost:hover { background: rgba(255, 255, 255, 0.12); }
  .flx-pl-count {
    font-size: 12px;
    color: #a1a1aa;
    margin-left: 4px;
  }

  /* Lista estilo Spotify */
  .flx-pl-table {
    background: rgba(18, 19, 24, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 8px;
  }
  .flx-pl-thead {
    display: grid;
    grid-template-columns: 36px minmax(0, 1fr) auto 68px;
    align-items: center;
    gap: 12px;
    padding: 8px 12px 10px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    margin-bottom: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #71717a;
  }
  .flx-pl-row {
    width: 100%;
    display: grid;
    grid-template-columns: 36px minmax(0, 1fr) auto 68px;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: inherit;
    text-align: left;
    cursor: pointer;
    transition: background 0.15s ease;
  }
  .flx-pl-row:hover {
    background: rgba(255, 255, 255, 0.06);
  }
  .flx-pl-row.is-active {
    background: rgba(255, 255, 255, 0.10);
  }
  .flx-pl-num {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
    color: #71717a;
  }
  .flx-pl-row.is-active .flx-pl-num {
    color: {{ $accent }};
    font-weight: 700;
  }
  .flx-pl-track-main {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }
  .flx-pl-thumb {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #71717a;
  }
  .flx-pl-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .flx-pl-track-text {
    min-width: 0;
    flex: 1;
  }
  .flx-pl-track-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: #f4f4f5;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .flx-pl-row.is-active .flx-pl-track-title {
    color: #f87171;
  }
  .flx-pl-track-artist {
    margin: 2px 0 0;
    font-size: 12px;
    color: #a1a1aa;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .flx-pl-origin {
    display: flex;
    align-items: center;
    justify-content: flex-end;
  }
  .flx-pl-pill-ai {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 9999px;
    font-size: 10px;
    font-weight: 700;
    color: #6ee7b7;
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.28);
    white-space: nowrap;
  }
  .flx-pl-pill-cat {
    font-size: 11px;
    color: #71717a;
    white-space: nowrap;
  }
  .flx-pl-dur {
    text-align: right;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: #a1a1aa;
  }


  @media (max-width: 768px) {
    .flx-pl-hero {
      flex-direction: column;
      align-items: center;
      text-align: center;
      padding: 20px 16px;
    }
    .flx-pl-top-tags, .flx-pl-actions { justify-content: center; }
    .flx-pl-thead { display: none; }
    .flx-pl-row {
      grid-template-columns: 26px minmax(0, 1fr) auto;
      gap: 10px;
      padding: 8px;
    }
    .flx-pl-origin { display: none; }
  }
</style>

<main class="flex-1 w-full">
  <div class="flx-pl-wrap">
    <div class="flx-pl-topbar">
      <a href="{{ route('playlists.index') }}" class="flx-pl-back-btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
        </svg>
        Voltar para Playlists
      </a>
    </div>

    {{-- Cabeçalho compacto estilo Spotify --}}
    <section class="flx-pl-hero">
      <div class="flx-pl-cover">
        @if($playlist->cover_src)
          <img src="{{ $playlist->cover_src }}" alt="{{ $playlist->title }}">
        @else
          <svg xmlns="http://www.w3.org/2000/svg" width="54" height="54" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.65)" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z" />
          </svg>
        @endif
      </div>

      <div class="flx-pl-meta">
        @if($aiTracksCount > 0)
          <div class="flx-pl-top-tags">
            @if($tracksPayload->count() > 0 && $aiTracksCount === $tracksPayload->count())
              <span class="flx-pl-badge-ai">100% Gerado por IA</span>
            @else
              <span class="flx-pl-badge-ai">{{ $aiTracksCount }} {{ $aiTracksCount === 1 ? 'faixa IA' : 'faixas IA' }}</span>
            @endif
          </div>
        @endif

        <h1 class="flx-pl-title">{{ $playlist->title }}</h1>

        @if($playlist->description)
          <p class="flx-pl-desc">{{ $playlist->description }}</p>
        @endif

        <div class="flx-pl-actions">
          <button id="pl-play-all-btn" type="button" class="flx-pl-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
            Tocar Playlist
          </button>

          <button id="pl-shuffle-top-btn" type="button" class="flx-pl-btn-ghost">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/>
              <polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/>
              <line x1="4" y1="4" x2="9" y2="9"/>
            </svg>
            Aleatório
          </button>

          <span class="flx-pl-count">
            {{ $tracksPayload->count() }} {{ $tracksPayload->count() === 1 ? 'faixa' : 'faixas' }}
          </span>
        </div>
      </div>
    </section>

    {{-- Lista de Faixas compacta --}}
    @if($tracksPayload->isEmpty())
      <div class="flx-pl-table" style="padding: 32px; text-align: center; color: #a1a1aa; font-size: 14px;">
        Esta playlist ainda não possui faixas com áudio configurado.
      </div>
    @else
      <section class="flx-pl-table">
        <div class="flx-pl-thead">
          <div style="text-align: center;">#</div>
          <div>Faixa</div>
          <div style="text-align: right;">Origem</div>
          <div style="text-align: right;">Duração</div>
        </div>

        <div id="pl-track-list">
          @foreach($tracksPayload as $idx => $t)
            <button type="button" data-track-index="{{ $idx }}" class="pl-track-row flx-pl-row">
              <div class="flx-pl-num pl-track-num">{{ $idx + 1 }}</div>

              <div class="flx-pl-track-main">
                <div class="flx-pl-thumb">
                  @if($t['cover_url'])
                    <img src="{{ $t['cover_url'] }}" alt="{{ $t['title'] }}" loading="lazy">
                  @else
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19a2 2 0 11-4 0 2 2 0 014 0zm12-3a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                  @endif
                </div>
                <div class="flx-pl-track-text">
                  <p class="flx-pl-track-title pl-track-title">{{ $t['title'] }}</p>
                  <p class="flx-pl-track-artist">{{ $t['artist'] }}</p>
                </div>
              </div>

              <div class="flx-pl-origin">
                @if($t['is_ai_generated'])
                  <span title="{{ $t['ai_tool'] ? 'Gerado por IA · ' . $t['ai_tool'] : 'Faixa gerada por Inteligência Artificial' }}"
                        class="flx-pl-pill-ai">
                    IA{{ $t['ai_tool'] ? ' · ' . $t['ai_tool'] : '' }}
                  </span>
                @else
                  <span class="flx-pl-pill-cat">Catálogo</span>
                @endif
              </div>

              <div class="flx-pl-dur pl-track-dur">
                {{ $t['duration'] ?: '—' }}
              </div>
            </button>
          @endforeach
        </div>
      </section>
    @endif
  </div>
</main>

{{-- Container invisível exigido pelo Google IMA SDK para anúncios de áudio VAST --}}
<div id="pl-ima-container"
     style="position: fixed; left: -9999px; bottom: 0; width: 640px; height: 360px; opacity: 0; pointer-events: none; overflow: hidden;"
     aria-hidden="true"></div>

{{-- Player Fixo estilo Spotify (sem volume, ícones SVG) --}}
<div id="pl-player-bar" class="flx-uplayer" style="--flx-uplayer-accent: {{ $accent }};">
  <div id="pl-companion-wrap" class="flx-uplayer-ad-drawer hidden" aria-label="Publicidade">
    <div id="pl-companion-slot"></div>
  </div>
  <div class="flx-uplayer-inner flx-uplayer-inner--playlist">
    <div class="flx-uplayer-now">
      <div class="flx-uplayer-cover">
        <img id="pl-now-cover" src="{{ $playlist->cover_src ?: '' }}" alt="" class="{{ $playlist->cover_src ? '' : 'hidden' }}">
        <svg id="pl-now-fallback" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" class="{{ $playlist->cover_src ? 'hidden' : '' }}">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19a2 2 0 11-4 0 2 2 0 014 0zm12-3a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
      </div>
      <div class="flx-uplayer-meta">
        <div class="flx-uplayer-meta-top">
          <span id="pl-ad-badge" class="hidden flx-uplayer-badge-ad">Publicidade</span>
          <span id="pl-ai-badge" class="hidden flx-pl-pill-ai">IA</span>
          <p id="pl-now-title" class="flx-uplayer-title">Selecione uma faixa</p>
        </div>
        <div class="flx-uplayer-meta-sub">
          <p id="pl-now-artist" class="flx-uplayer-artist">{{ $playlist->title }}</p>
          <a id="pl-ad-link" href="#" target="_blank" rel="noopener noreferrer" class="hidden flx-uplayer-ad-link">Saiba mais ↗</a>
        </div>
      </div>
    </div>

    <div class="flx-uplayer-controls">
      <div class="flx-uplayer-buttons">
        <button id="pl-btn-shuffle" type="button" title="Aleatório" aria-label="Aleatório" class="flx-uplayer-ctrl-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/>
            <polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/>
            <line x1="4" y1="4" x2="9" y2="9"/>
          </svg>
        </button>

        <button id="pl-btn-prev" type="button" title="Anterior" aria-label="Anterior" class="flx-uplayer-ctrl-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
            <path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/>
          </svg>
        </button>

        <button id="pl-btn-toggle" type="button" title="Tocar / Pausar" aria-label="Tocar ou pausar" class="flx-uplayer-play-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor" style="margin-left: 2px;">
            <path d="M8 5v14l11-7z"/>
          </svg>
        </button>

        <button id="pl-btn-next" type="button" title="Próxima" aria-label="Próxima" class="flx-uplayer-ctrl-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
            <path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/>
          </svg>
        </button>

        <button id="pl-btn-repeat" type="button" title="Repetir playlist" aria-label="Repetir playlist" class="flx-uplayer-ctrl-btn is-on">
          <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/>
            <polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>
          </svg>
        </button>

        <button id="pl-btn-skip-ad" type="button" class="hidden flx-uplayer-skip">Pular</button>
      </div>

      <div class="flx-uplayer-progress">
        <span id="pl-time-cur" class="flx-uplayer-time flx-uplayer-time--start">0:00</span>
        <input id="pl-seek" type="range" min="0" max="100" value="0" step="0.1" class="flx-uplayer-range">
        <span id="pl-time-dur" class="flx-uplayer-time flx-uplayer-time--end">0:00</span>
      </div>
    </div>
  </div>
</div>

<audio id="pl-audio-el" preload="metadata"></audio>

<script>
(function () {
  const TRACKS = @json($tracksPayload);
  const SHOW_ADS = @json($showAds);
  const VAST_TAG_URL = @json($effectiveVastUrl);
  const ENABLE_PREROLL = @json((bool) $playlist->enable_preroll);
  const ENABLE_MIDROLL = @json((bool) $playlist->enable_midroll);
  const MIDROLL_EVERY = Math.max(1, Number(@json((int) ($playlist->midroll_every_n_tracks ?: 2))));
  const AD_URL = @json(route('playlists.ad', [], false));
  const PLAY_TRACK_URL = @json(route('playlists.play', [], false));
  const CSRF_TOKEN = @json(csrf_token());

  const ICON_PLAY = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor" style="margin-left: 2px;"><path d="M8 5v14l11-7z"/></svg>';
  const ICON_PAUSE = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg>';
  const ICON_ROW_PLAY = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>';

  const audio = document.getElementById('pl-audio-el');
  const imaContainer = document.getElementById('pl-ima-container');
  const companionWrap = document.getElementById('pl-companion-wrap');
  const companionSlot = document.getElementById('pl-companion-slot');
  const nowCover = document.getElementById('pl-now-cover');
  const nowFallback = document.getElementById('pl-now-fallback');
  const nowTitle = document.getElementById('pl-now-title');
  const nowArtist = document.getElementById('pl-now-artist');
  const adBadge = document.getElementById('pl-ad-badge');
  const aiBadge = document.getElementById('pl-ai-badge');
  const adLink = document.getElementById('pl-ad-link');
  const btnToggle = document.getElementById('pl-btn-toggle');
  const btnPrev = document.getElementById('pl-btn-prev');
  const btnNext = document.getElementById('pl-btn-next');
  const btnShuffle = document.getElementById('pl-btn-shuffle');
  const btnRepeat = document.getElementById('pl-btn-repeat');
  const btnSkipAd = document.getElementById('pl-btn-skip-ad');
  const btnPlayAll = document.getElementById('pl-play-all-btn');
  const btnShuffleTop = document.getElementById('pl-shuffle-top-btn');
  const seek = document.getElementById('pl-seek');
  const timeCur = document.getElementById('pl-time-cur');
  const timeDur = document.getElementById('pl-time-dur');
  const rows = Array.from(document.querySelectorAll('.pl-track-row'));

  if (!audio || !TRACKS.length) return;

  let currentIndex = -1;
  let isShuffle = false;
  let isRepeat = true;
  let hasPlayedPreroll = false;
  let tracksPlayedSinceAd = 0;
  let isPlayingAd = false;
  let isPlayingIma = false;
  let imaPaused = false;
  let activeAd = null;
  let pendingTrackIndex = null;

  let imaDisplayContainer = null;
  let imaInitialized = false;
  let imaAdsLoader = null;
  let imaAdsManager = null;
  let activeImaSkipHandler = null;
  let imaTimeout = null;
  let imaSkipTimer = null;

  function fmt(sec) {
    if (!Number.isFinite(sec) || sec <= 0) return '0:00';
    const m = Math.floor(sec / 60);
    const s = Math.floor(sec % 60);
    return `${m}:${String(s).padStart(2, '0')}`;
  }

  function setRowDuration(idx, formatted) {
    const row = rows[idx];
    if (!row || !formatted || formatted === '0:00') return;
    const durEl = row.querySelector('.pl-track-dur');
    if (durEl) durEl.textContent = formatted;
    if (TRACKS[idx]) TRACKS[idx].duration = formatted;
  }

  // Carrega automaticamente a duração real das faixas sem duração cadastrada
  (function probeMissingDurations() {
    const queue = TRACKS
      .map((t, idx) => ({ idx, url: t.audio_url, hasDur: Boolean((t.duration || '').trim()) }))
      .filter((item) => !item.hasDur && item.url);

    let cursor = 0;
    const maxConcurrent = 3;

    function next() {
      if (cursor >= queue.length) return;
      const item = queue[cursor++];
      const probe = new Audio();
      probe.preload = 'metadata';

      const cleanup = () => {
        probe.removeEventListener('loadedmetadata', onMeta);
        probe.removeEventListener('error', onErr);
        probe.src = '';
        next();
      };

      const onMeta = () => {
        if (Number.isFinite(probe.duration) && probe.duration > 0) {
          setRowDuration(item.idx, fmt(probe.duration));
        }
        cleanup();
      };

      const onErr = () => cleanup();

      probe.addEventListener('loadedmetadata', onMeta);
      probe.addEventListener('error', onErr);
      probe.src = item.url;
    }

    for (let i = 0; i < Math.min(maxConcurrent, queue.length); i++) {
      next();
    }
  })();

  function initImaOnGesture() {
    if (!SHOW_ADS || !VAST_TAG_URL || imaInitialized) return;
    if (!imaContainer || !window.google || !window.google.ima) return;
    try {
      imaDisplayContainer = new window.google.ima.AdDisplayContainer(imaContainer, audio);
      imaDisplayContainer.initialize();
      imaInitialized = true;
    } catch (e) {}
  }

  function clearCompanionAd() {
    if (companionSlot) {
      companionSlot.innerHTML = '';
      companionSlot.style.display = 'none';
    }
    if (companionWrap) {
      companionWrap.classList.add('hidden');
      companionWrap.classList.remove('is-visible');
      companionWrap.style.display = 'none';
    }
  }

  function mountCompanionHtml(html) {
    if (!companionSlot || !companionWrap || !html) return false;
    companionSlot.innerHTML = html;
    // Reexecuta eventuais tags <script> retornadas em criativos HTML5
    companionSlot.querySelectorAll('script').forEach((oldScript) => {
      const s = document.createElement('script');
      Array.from(oldScript.attributes).forEach((attr) => s.setAttribute(attr.name, attr.value));
      s.textContent = oldScript.textContent;
      oldScript.parentNode.replaceChild(s, oldScript);
    });
    companionSlot.style.display = 'flex';
    companionWrap.classList.remove('hidden');
    companionWrap.classList.add('is-visible');
    companionWrap.style.display = 'flex';
    return true;
  }

  function renderCompanionAd(ad) {
    clearCompanionAd();
    if (!ad || typeof ad.getCompanionAds !== 'function' || !window.google || !window.google.ima) return;

    const dbg = typeof logPlImaDebug === 'function' ? logPlImaDebug : () => {};
    const isMobile = window.innerWidth < 1024;
    const targets = isMobile
      ? [[320, 50], [300, 50], [320, 100], [468, 60], [465, 60]]
      : [[468, 60], [465, 60], [728, 90], [320, 50]];

    const Settings = window.google.ima.CompanionAdSelectionSettings;

    try {
      const exactCriteria = new Settings();
      exactCriteria.resourceType = Settings.ResourceType.ALL;
      exactCriteria.creativeType = Settings.CreativeType.ALL;
      exactCriteria.sizeCriteria = Settings.SizeCriteria.SELECT_EXACT_MATCH;

      for (const [w, h] of targets) {
        const list = ad.getCompanionAds(w, h, exactCriteria) || [];
        if (list.length > 0 && list[0].getContent()) {
          dbg('PL Companion exato: ' + w + 'x' + h);
          mountCompanionHtml(list[0].getContent());
          return;
        }
      }

      const nearCriteria = new Settings();
      nearCriteria.resourceType = Settings.ResourceType.ALL;
      nearCriteria.creativeType = Settings.CreativeType.ALL;
      nearCriteria.sizeCriteria = Settings.SizeCriteria.SELECT_NEAR_MATCH;

      const nearTargets = isMobile
        ? [[320, 50], [468, 60], [728, 90]]
        : [[468, 60], [728, 90], [320, 50]];

      for (const [pw, ph] of nearTargets) {
        const fallbackList = ad.getCompanionAds(pw, ph, nearCriteria) || [];
        if (fallbackList.length > 0 && fallbackList[0].getContent()) {
          dbg('PL Companion aproximado: ' + pw + 'x' + ph);
          mountCompanionHtml(fallbackList[0].getContent());
          return;
        }
      }

      dbg('PL Nenhum companion retornado pelo VAST');
    } catch (e) {
      dbg('PL Erro companion: ' + (e && e.message ? e.message : e));
    }
  }

  function cleanupIma() {
    clearCompanionAd();
    if (imaTimeout) {
      clearTimeout(imaTimeout);
      imaTimeout = null;
    }
    if (imaSkipTimer) {
      clearInterval(imaSkipTimer);
      imaSkipTimer = null;
    }
    if (imaAdsManager) {
      try { imaAdsManager.destroy(); } catch (e) {}
      imaAdsManager = null;
    }
    if (imaAdsLoader) {
      try { imaAdsLoader.destroy(); } catch (e) {}
      imaAdsLoader = null;
    }
    isPlayingIma = false;
    imaPaused = false;
  }

  function buildVastUrl(rawUrl) {
    const ts = Date.now();
    let url = String(rawUrl || '')
      .replace(/\[timestamp\]/gi, String(ts))
      .replace(/\[correlator\]/gi, String(ts));
    if (!/[?&]ciu_szs=/i.test(url)) {
      url += (url.includes('?') ? '&' : '?') + 'ciu_szs=320x50,468x60,465x60';
    }
    if (!/[?&]correlator=/i.test(url)) {
      url += (url.includes('?') ? '&' : '?') + 'correlator=' + ts;
    }
    return url;
  }

  function highlightActiveRow() {
    rows.forEach((row, idx) => {
      const active = idx === currentIndex && !isPlayingAd;
      row.classList.toggle('is-active', active);
      const numEl = row.querySelector('.pl-track-num');
      if (numEl) {
        numEl.innerHTML = active && !audio.paused ? ICON_ROW_PLAY : String(idx + 1);
      }
    });
  }

  function updateToggleIcon() {
    const paused = isPlayingIma ? imaPaused : audio.paused;
    btnToggle.innerHTML = paused ? ICON_PLAY : ICON_PAUSE;
    highlightActiveRow();
  }

  function sendPost(url, payload) {
    if (!url) return;
    fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify(payload || {}),
    }).catch(() => {});
  }

  async function fetchLocalAd(slot) {
    try {
      const res = await fetch(`${AD_URL}?slot=${encodeURIComponent(slot)}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) return null;
      const data = await res.json();
      return data && data.ad && data.ad.audio_url ? data.ad : null;
    } catch (e) {
      return null;
    }
  }

  function playTrackDirectly(index) {
    const track = TRACKS[index];
    if (!track) return;

    cleanupIma();
    isPlayingAd = false;
    activeAd = null;
    pendingTrackIndex = null;
    currentIndex = index;

    adBadge.classList.add('hidden');
    adLink.classList.add('hidden');
    btnSkipAd.classList.add('hidden');
    aiBadge.classList.toggle('hidden', !track.is_ai_generated);

    nowTitle.textContent = track.title;
    nowArtist.textContent = track.artist || '';
    if (track.cover_url && nowCover) {
      nowCover.src = track.cover_url;
      nowCover.classList.remove('hidden');
      if (nowFallback) nowFallback.classList.add('hidden');
    }

    seek.disabled = false;
    audio.src = track.audio_url;
    audio.play().then(() => {
      updateToggleIcon();
      sendPost(PLAY_TRACK_URL, { track_id: track.id });
    }).catch(() => {
      updateToggleIcon();
    });
  }

  function playLocalAdThenTrack(ad, nextIndex) {
    cleanupIma();
    isPlayingAd = true;
    isPlayingIma = false;
    activeAd = ad;
    pendingTrackIndex = nextIndex;

    adBadge.classList.remove('hidden');
    aiBadge.classList.add('hidden');
    nowTitle.textContent = ad.title || 'Anúncio';
    nowArtist.textContent = 'Patrocinado · Fluxo Áudio';

    if (ad.click_url) {
      adLink.href = ad.click_url;
      adLink.classList.remove('hidden');
      adLink.onclick = () => sendPost(ad.click_track_url);
    } else {
      adLink.classList.add('hidden');
    }

    btnSkipAd.classList.add('hidden');
    seek.disabled = true;
    highlightActiveRow();

    audio.src = ad.audio_url;
    audio.play().then(() => {
      updateToggleIcon();
      sendPost(ad.impression_url);
    }).catch(() => {
      playTrackDirectly(nextIndex);
    });
  }

  function playVastThenTrack(slot, nextIndex) {
    if (!SHOW_ADS || !VAST_TAG_URL || !window.google || !window.google.ima || !imaContainer) {
      return Promise.resolve(false);
    }

    return new Promise((resolve) => {
      let settled = false;
      let imaSkipping = false;
      activeImaSkipHandler = null;

      const finishToTrack = () => {
        if (settled) return;
        settled = true;
        activeImaSkipHandler = null;
        cleanupIma();
        if (slot === 'midroll') tracksPlayedSinceAd = 0;
        playTrackDirectly(nextIndex);
        resolve(true);
      };

      const failToFallback = () => {
        if (settled) return;
        settled = true;
        activeImaSkipHandler = null;
        cleanupIma();
        isPlayingAd = false;
        resolve(false);
      };

      try {
        if (!imaDisplayContainer) {
          imaDisplayContainer = new window.google.ima.AdDisplayContainer(imaContainer, audio);
        }
        if (!imaInitialized) {
          try { imaDisplayContainer.initialize(); imaInitialized = true; } catch (e) {}
        }

        cleanupIma();
        isPlayingAd = true;
        isPlayingIma = true;
        imaPaused = false;
        pendingTrackIndex = nextIndex;

        imaAdsLoader = new window.google.ima.AdsLoader(imaDisplayContainer);

        imaTimeout = setTimeout(() => {
          failToFallback();
        }, 5500);

        imaAdsLoader.addEventListener(
          window.google.ima.AdsManagerLoadedEvent.Type.ADS_MANAGER_LOADED,
          (loadedEvent) => {
            if (settled) return;
            if (imaTimeout) {
              clearTimeout(imaTimeout);
              imaTimeout = null;
            }

            try {
              const renderingSettings = new window.google.ima.AdsRenderingSettings();
              renderingSettings.restoreCustomPlaybackStateOnAdBreakComplete = true;
              imaAdsManager = loadedEvent.getAdsManager(audio, renderingSettings);

              let imaAdSkippable = false;
              let imaSkipOffset = -1;
              let imaAdDur = 0;

              const syncImaSkipUi = (currentTimeOverride) => {
                if (!imaAdsManager || !isPlayingIma || imaSkipping || settled) return;
                const canSkip = typeof imaAdsManager.getAdSkippableState === 'function' && imaAdsManager.getAdSkippableState();
                if (canSkip) {
                  btnSkipAd.textContent = 'Pular anúncio';
                  btnSkipAd.disabled = false;
                  btnSkipAd.classList.remove('hidden');
                  return;
                }
                if (imaAdSkippable && imaSkipOffset >= 0) {
                  let elapsed = Number.isFinite(currentTimeOverride) ? currentTimeOverride : 0;
                  if (!Number.isFinite(currentTimeOverride) && typeof imaAdsManager.getRemainingTime === 'function') {
                    const rem = Number(imaAdsManager.getRemainingTime());
                    if (imaAdDur > 0 && rem >= 0) elapsed = Math.max(0, imaAdDur - rem);
                  }
                  const left = Math.ceil(imaSkipOffset - elapsed);
                  btnSkipAd.textContent = left > 0 ? `Pular em ${left}s` : 'Pular anúncio';
                  btnSkipAd.disabled = left > 0;
                  btnSkipAd.classList.remove('hidden');
                }
              };

              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.STARTED, (adEvent) => {
                const ad = adEvent.getAd ? adEvent.getAd() : null;
                adBadge.classList.remove('hidden');
                aiBadge.classList.add('hidden');
                adLink.classList.add('hidden');
                btnSkipAd.classList.add('hidden');
                btnSkipAd.disabled = false;
                nowTitle.textContent = (ad && ad.getTitle && ad.getTitle()) ? ad.getTitle() : 'Publicidade';
                nowArtist.textContent = 'Anúncio · Fluxo Áudio';
                renderCompanionAd(ad);
                seek.disabled = true;
                imaPaused = false;
                updateToggleIcon();

                imaAdSkippable = Boolean(ad && typeof ad.isSkippable === 'function' && ad.isSkippable());
                imaSkipOffset = (ad && typeof ad.getSkipTimeOffset === 'function') ? Number(ad.getSkipTimeOffset()) : -1;
                imaAdDur = (ad && typeof ad.getDuration === 'function') ? Number(ad.getDuration()) : 0;

                syncImaSkipUi(0);
                if (imaSkipTimer) clearInterval(imaSkipTimer);
                imaSkipTimer = setInterval(() => syncImaSkipUi(), 500);
              });

              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.AD_PROGRESS, (adEvent) => {
                const data = adEvent.getAdData ? adEvent.getAdData() : null;
                if (data && Number.isFinite(data.duration) && data.duration > 0) {
                  imaAdDur = Number(data.duration);
                  const cur = Number(data.currentTime || 0);
                  timeCur.textContent = fmt(cur);
                  timeDur.textContent = fmt(data.duration);
                  seek.value = String((cur / data.duration) * 100);
                  syncImaSkipUi(cur);
                } else {
                  syncImaSkipUi();
                }
              });

              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.SKIPPABLE_STATE_CHANGED, () => {
                syncImaSkipUi();
              });

              activeImaSkipHandler = () => {
                if (settled || imaSkipping) return;
                imaSkipping = true;
                btnSkipAd.disabled = true;
                btnSkipAd.textContent = 'Pulando...';
                try {
                  if (imaAdsManager && typeof imaAdsManager.skip === 'function') {
                    imaAdsManager.skip();
                  }
                } catch (e) {}
                setTimeout(() => {
                  if (settled) return;
                  try {
                    if (imaAdsManager && typeof imaAdsManager.stop === 'function') {
                      imaAdsManager.stop();
                    }
                  } catch (e) {}
                  if (!settled) {
                    finishToTrack();
                  }
                }, 180);
              };

              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.SKIPPED, finishToTrack);
              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.CONTENT_RESUME_REQUESTED, finishToTrack);
              imaAdsManager.addEventListener(window.google.ima.AdEvent.Type.ALL_ADS_COMPLETED, finishToTrack);
              imaAdsManager.addEventListener(window.google.ima.AdErrorEvent.Type.AD_ERROR, failToFallback);

              imaAdsManager.init(640, 360, window.google.ima.ViewMode.NORMAL);
              imaAdsManager.start();
            } catch (err) {
              failToFallback();
            }
          },
          false
        );

        imaAdsLoader.addEventListener(
          window.google.ima.AdErrorEvent.Type.AD_ERROR,
          () => failToFallback(),
          false
        );

        const isMobilePl = window.innerWidth < 1024;
        const adsRequest = new window.google.ima.AdsRequest();
        adsRequest.adTagUrl = buildVastUrl(VAST_TAG_URL);
        adsRequest.linearAdSlotWidth = 640;
        adsRequest.linearAdSlotHeight = 360;
        adsRequest.nonLinearAdSlotWidth = isMobilePl ? 320 : 468;
        adsRequest.nonLinearAdSlotHeight = isMobilePl ? 50 : 60;
        imaAdsLoader.requestAds(adsRequest);
      } catch (e) {
        failToFallback();
      }
    });
  }

  async function runAdBreakOrPlay(slot, index) {
    if (!SHOW_ADS) {
      playTrackDirectly(index);
      return;
    }

    // 1. Tenta VAST (Playlist → Global do Site)
    if (VAST_TAG_URL) {
      const playedVast = await playVastThenTrack(slot, index);
      if (playedVast) return;
    }

    // 2. Fallback para AudioPreroll local
    const localAd = await fetchLocalAd(slot);
    if (localAd) {
      if (slot === 'midroll') tracksPlayedSinceAd = 0;
      playLocalAdThenTrack(localAd, index);
      return;
    }

    playTrackDirectly(index);
  }

  async function startTrack(index, triggerSlot) {
    if (index < 0 || index >= TRACKS.length) return;

    if (triggerSlot === 'preroll' && ENABLE_PREROLL && !hasPlayedPreroll) {
      hasPlayedPreroll = true;
      await runAdBreakOrPlay('preroll', index);
      return;
    }

    if (triggerSlot === 'midroll' && ENABLE_MIDROLL) {
      await runAdBreakOrPlay('midroll', index);
      return;
    }

    playTrackDirectly(index);
  }

  function getNextIndex() {
    if (isShuffle && TRACKS.length > 1) {
      let candidate = currentIndex;
      while (candidate === currentIndex) {
        candidate = Math.floor(Math.random() * TRACKS.length);
      }
      return candidate;
    }
    if (currentIndex + 1 < TRACKS.length) return currentIndex + 1;
    return isRepeat ? 0 : -1;
  }

  function getPrevIndex() {
    if (currentIndex > 0) return currentIndex - 1;
    return isRepeat ? TRACKS.length - 1 : 0;
  }

  rows.forEach((row) => {
    row.addEventListener('click', () => {
      initImaOnGesture();
      if (isPlayingAd) return;
      const idx = Number(row.dataset.trackIndex);
      startTrack(idx, hasPlayedPreroll ? 'none' : 'preroll');
    });
  });

  if (btnPlayAll) {
    btnPlayAll.addEventListener('click', () => {
      initImaOnGesture();
      if (isPlayingAd) return;
      startTrack(currentIndex >= 0 ? currentIndex : 0, hasPlayedPreroll ? 'none' : 'preroll');
    });
  }

  if (btnShuffleTop) {
    btnShuffleTop.addEventListener('click', () => {
      initImaOnGesture();
      isShuffle = true;
      btnShuffle.classList.add('is-on');
      if (!isPlayingAd) {
        const idx = Math.floor(Math.random() * TRACKS.length);
        startTrack(idx, hasPlayedPreroll ? 'none' : 'preroll');
      }
    });
  }

  btnToggle.addEventListener('click', () => {
    initImaOnGesture();
    if (isPlayingIma && imaAdsManager) {
      try {
        if (imaPaused) {
          imaAdsManager.resume();
          imaPaused = false;
        } else {
          imaAdsManager.pause();
          imaPaused = true;
        }
        updateToggleIcon();
      } catch (e) {}
      return;
    }

    if (currentIndex === -1 && !isPlayingAd) {
      startTrack(0, 'preroll');
      return;
    }
    if (audio.paused) {
      audio.play().catch(() => {});
    } else {
      audio.pause();
    }
  });

  btnNext.addEventListener('click', () => {
    initImaOnGesture();
    if (isPlayingAd) return;
    const next = getNextIndex();
    if (next >= 0) startTrack(next, 'none');
  });

  btnPrev.addEventListener('click', () => {
    initImaOnGesture();
    if (isPlayingAd) return;
    startTrack(getPrevIndex(), 'none');
  });

  btnShuffle.addEventListener('click', () => {
    isShuffle = !isShuffle;
    btnShuffle.classList.toggle('is-on', isShuffle);
  });

  btnRepeat.addEventListener('click', () => {
    isRepeat = !isRepeat;
    btnRepeat.classList.toggle('is-on', isRepeat);
  });

  btnSkipAd.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    if (!isPlayingAd || btnSkipAd.disabled) return;
    if (isPlayingIma && imaAdsManager) {
      if (typeof activeImaSkipHandler === 'function') {
        activeImaSkipHandler();
        return;
      }
      try { imaAdsManager.skip(); } catch (err) {}
      try { imaAdsManager.stop(); } catch (err) {}
      if (pendingTrackIndex !== null) {
        const nextIdx = pendingTrackIndex;
        pendingTrackIndex = null;
        cleanupIma();
        playTrackDirectly(nextIdx);
      }
      return;
    }
    if (pendingTrackIndex !== null) {
      btnSkipAd.disabled = true;
      const nextIdx = pendingTrackIndex;
      pendingTrackIndex = null;
      playTrackDirectly(nextIdx);
    }
  });

  audio.addEventListener('play', updateToggleIcon);
  audio.addEventListener('pause', updateToggleIcon);

  audio.addEventListener('loadedmetadata', () => {
    if (!isPlayingAd && currentIndex >= 0 && Number.isFinite(audio.duration) && audio.duration > 0) {
      setRowDuration(currentIndex, fmt(audio.duration));
    }
  });

  audio.addEventListener('timeupdate', () => {
    if (isPlayingIma) return;
    const dur = audio.duration || 0;
    const cur = audio.currentTime || 0;
    timeCur.textContent = fmt(cur);
    timeDur.textContent = fmt(dur);
    if (dur > 0) {
      seek.value = String((cur / dur) * 100);
    }

    if (isPlayingAd && activeAd && activeAd.is_skippable) {
      const wait = Math.max(0, Number(activeAd.skip_after_seconds || 5));
      if (cur >= wait) {
        btnSkipAd.textContent = 'Pular anúncio';
        btnSkipAd.disabled = false;
        btnSkipAd.classList.remove('hidden');
      } else {
        btnSkipAd.textContent = `Pular em ${Math.ceil(wait - cur)}s`;
        btnSkipAd.disabled = true;
        btnSkipAd.classList.remove('hidden');
      }
    }
  });

  seek.addEventListener('input', () => {
    if (isPlayingAd || !audio.duration) return;
    audio.currentTime = (Number(seek.value) / 100) * audio.duration;
  });

  audio.addEventListener('ended', () => {
    if (isPlayingIma) return;

    if (isPlayingAd) {
      const nextIdx = pendingTrackIndex !== null ? pendingTrackIndex : 0;
      pendingTrackIndex = null;
      playTrackDirectly(nextIdx);
      return;
    }

    tracksPlayedSinceAd += 1;
    const nextIdx = getNextIndex();
    if (nextIdx < 0) return;

    if (ENABLE_MIDROLL && tracksPlayedSinceAd >= MIDROLL_EVERY) {
      startTrack(nextIdx, 'midroll');
    } else {
      startTrack(nextIdx, 'none');
    }
  });
})();
</script>
@endsection