@php
    $audioBarSettings = $settings ?? \App\Models\SiteSetting::current();
    $audioBarIsVip = auth()->check() && auth()->user()->isVipActive();
    $audioBarShowAds = (bool) ($audioBarSettings->ads_enabled ?? false) && ! $audioBarIsVip;
    $audioBarAdCode = $audioBarSettings->ad_audio_bar_code ?? null;
    $gamAudioVastUrl = $audioBarShowAds ? trim((string) ($audioBarSettings->gam_audio_vast_url ?? '')) : '';
@endphp

@if($audioBarShowAds && filled($gamAudioVastUrl))
    <script src="https://imasdk.googleapis.com/js/sdkloader/ima3.js" async></script>
@endif

<link rel="stylesheet" href="{{ asset('css/audio-player-bar.css') }}?v={{ filemtime(public_path('css/audio-player-bar.css')) }}">

<div id="flx-audio-bar" class="flx-uplayer" style="display:none;">
    {{-- Gaveta superior de publicidade (unificada com Playlists: 320x50 mobile / 468x60 desktop) --}}
    @if($audioBarShowAds)
        <div id="flx-audio-ad-slot" class="flx-uplayer-ad-drawer {{ filled($audioBarAdCode) ? 'is-visible' : '' }}" aria-label="Publicidade">
            <div id="flx-audio-ad-default" style="display:flex; align-items:center; justify-content:center; width:100%;">
                @if(filled($audioBarAdCode))
                    {!! $audioBarAdCode !!}
                @endif
            </div>

            <div id="flx-audio-ad-gam-companion" style="display:none; align-items:center; justify-content:center; width:100%;"></div>

            <a id="flx-audio-ad-companion" href="#" target="_blank" rel="noopener noreferrer" style="display:none;">
                <div style="min-width:0;">
                    <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#fbbf24;">Publicidade</div>
                    <div id="flx-audio-ad-companion-title" style="font-size:12px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                </div>
                <span style="font-size:11px; font-weight:700; background:#fbbf24; color:#09090b; padding:4px 10px; border-radius:9999px; white-space:nowrap;">
                    Saiba mais ↗
                </span>
            </a>
        </div>
    @endif

    <div class="flx-uplayer-inner flx-uplayer-inner--radio">
        {{-- Info da emissora / episódio / anúncio --}}
        <div class="flx-uplayer-now">
            <img id="flx-audio-cover" src="" alt="" class="flx-uplayer-cover-img" style="display:none;">
            <div class="flx-uplayer-meta">
                <div class="flx-uplayer-meta-top">
                    <span id="flx-audio-badge" class="flx-uplayer-badge-live">AO VIVO</span>
                    <span id="flx-audio-station" class="flx-uplayer-artist"></span>
                </div>
                <div class="flx-uplayer-meta-sub">
                    <div id="flx-audio-title" class="flx-uplayer-title">Selecione uma emissora ou episódio</div>
                    <a id="flx-audio-ad-link" href="#" target="_blank" rel="noopener noreferrer" class="flx-uplayer-ad-link" style="display:none;">
                        Saiba mais ↗
                    </a>
                </div>
            </div>
        </div>

        {{-- Controles principais + barra de progresso --}}
        <div class="flx-uplayer-controls">
            <div class="flx-uplayer-buttons">
                <button id="flx-audio-playpause" type="button" aria-label="Reproduzir ou pausar" title="Reproduzir ou pausar" class="flx-uplayer-play-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M6 5h4v14H6zm8 0h4v14h-4z"/>
                    </svg>
                </button>

                <button id="flx-audio-skip" type="button" aria-label="Pular anúncio" class="flx-uplayer-skip" style="display:none;">
                    Pular anúncio
                </button>
            </div>

            <div class="flx-uplayer-progress">
                <span id="flx-audio-current" class="flx-uplayer-time flx-uplayer-time--start">0:00</span>
                <input id="flx-audio-seek" type="range" aria-label="Progresso do áudio" min="0" max="100" value="0" class="flx-uplayer-range">
                <span id="flx-audio-duration" class="flx-uplayer-time flx-uplayer-time--end">AO VIVO</span>
            </div>
        </div>

        {{-- Fechar player --}}
        <div class="flx-uplayer-close-wrap">
            <button id="flx-audio-minimize" type="button" aria-label="Recolher player" title="Recolher player no canto" aria-expanded="true" class="flx-uplayer-close">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </button>
            <button id="flx-audio-close" type="button" aria-label="Fechar player" title="Fechar player" class="flx-uplayer-close">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
    </div>

    <div id="flx-ima-ad-container" style="position:fixed; left:-9999px; bottom:0; width:640px; height:360px; overflow:hidden; opacity:0; pointer-events:none;"></div>
    <audio id="flx-audio-element" preload="none"></audio>
</div>

<script>
  window.__FLX_AUDIO_BAR_CFG__ = {
    gamVastTemplate: @json($gamAudioVastUrl),
    showAds: @json($audioBarShowAds),
    hasDefaultAd: @json(filled($audioBarAdCode)),
    hasLocalPrerolls: @json($audioBarShowAds && \App\Models\AudioPreroll::where('is_active', true)->exists()),
    csrfToken: @json(csrf_token()),
    saveSessionUrl: @json(\Illuminate\Support\Facades\Route::has('audio.session.save') ? route('audio.session.save') : null),
    clearSessionUrl: @json(\Illuminate\Support\Facades\Route::has('audio.session.clear') ? route('audio.session.clear') : null),
    heartbeatUrl: @json(\Illuminate\Support\Facades\Route::has('audio.session.heartbeat') ? route('audio.session.heartbeat') : null),
    audioHeartbeatUrl: @json(\Illuminate\Support\Facades\Route::has('audio.heartbeat') ? route('audio.heartbeat') : null),
    trackPlayUrl: @json(\Illuminate\Support\Facades\Route::has('audio.track.play') ? route('audio.track.play') : null),
    prerollUrl: @json(\Illuminate\Support\Facades\Route::has('audio.preroll') ? route('audio.preroll') : null),
  };
</script>
<script src="{{ asset('js/audio-player-bar.js') }}?v={{ filemtime(public_path('js/audio-player-bar.js')) }}" defer></script>