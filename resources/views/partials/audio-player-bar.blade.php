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

{{-- Layout da barra vive em public/css/audio-player-bar.css. O JS só alterna display/background/is-visible. --}}
<div id="flx-audio-bar" style="display:none;">
    <div class="flx-ab-inner">
        {{-- Info da faixa / anúncio --}}
        <div class="flx-ab-info">
            <img id="flx-audio-cover" class="flx-ab-cover" src="" alt="" style="display:none;">
            <div class="flx-ab-text">
                <div class="flx-ab-meta">
                    <span id="flx-audio-badge" class="flx-ab-badge">
                        AO VIVO
                    </span>
                    <span id="flx-audio-station" class="flx-ab-station"></span>
                </div>
                <div id="flx-audio-title" class="flx-ab-title">
                    Selecione uma emissora ou episódio
                </div>
                <a id="flx-audio-ad-link" class="flx-ab-adlink" href="#" target="_blank" rel="noopener noreferrer" style="display:none;">
                    Saiba mais sobre o anunciante →
                </a>
            </div>
        </div>

        {{-- Slot de Publicidade (Banner fixo ou Companion do GAM / Pre-roll local) --}}
        @if($audioBarShowAds)
            <div id="flx-audio-ad-slot" class="{{ filled($audioBarAdCode) ? 'is-visible' : '' }}">
                <div id="flx-audio-ad-default" style="display:flex; align-items:center; justify-content:center; width:100%; height:100%;">
                    @if(filled($audioBarAdCode))
                        {!! $audioBarAdCode !!}
                    @endif
                </div>

                <div id="flx-audio-ad-gam-companion" style="display:none; align-items:center; justify-content:center; width:100%; height:100%;"></div>

                <a id="flx-audio-ad-companion" href="#" target="_blank" rel="noopener noreferrer"
                   style="display:none; align-items:center; justify-content:space-between; gap:10px; width:100%; height:100%; padding:0 8px; text-decoration:none; color:#fff;">
                    <div style="min-width:0;">
                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#fbbf24;">Publicidade</div>
                        <div id="flx-audio-ad-companion-title" style="font-size:12px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                    </div>
                    <span style="font-size:11px; font-weight:700; background:#fbbf24; color:#0f1117; padding:4px 10px; border-radius:999px; white-space:nowrap;">
                        Saiba mais →
                    </span>
                </a>
            </div>
        @endif

        {{-- Controles principais --}}
        <div class="flx-ab-controls">
            <button id="flx-audio-playpause" class="flx-ab-play" type="button" aria-label="Reproduzir ou pausar" title="Reproduzir ou pausar">
                ❚❚
            </button>

            <div class="flx-ab-seekrow">
                <span id="flx-audio-current" class="flx-ab-time flx-ab-time--current">0:00</span>
                <input id="flx-audio-seek" class="flx-ab-seek" type="range" aria-label="Progresso do áudio" min="0" max="100" value="0">
                <span id="flx-audio-duration" class="flx-ab-time">AO VIVO</span>
            </div>

            <button id="flx-audio-skip" class="flx-ab-skip" type="button" aria-label="Pular anúncio" style="display:none;">
                Pular anúncio
            </button>
        </div>

        {{-- Volume e Fechar --}}
        <div class="flx-ab-side">
            <span class="flx-ab-vol-icon" aria-hidden="true">🔊</span>
            <input id="flx-audio-volume" class="flx-ab-vol" type="range" aria-label="Volume do áudio" min="0" max="1" step="0.05" value="1">
            <button id="flx-audio-close" class="flx-ab-close" type="button" aria-label="Fechar player" title="Fechar player">✕</button>
        </div>
    </div>

    <div id="flx-ima-ad-container" style="position:absolute; width:1px; height:1px; overflow:hidden; opacity:0; pointer-events:none;"></div>
    <audio id="flx-audio-element" preload="none"></audio>
</div>

<script>
  window.__FLX_AUDIO_BAR_CFG__ = {
    gamVastTemplate: @json($gamAudioVastUrl),
    showAds: @json($audioBarShowAds),
    hasDefaultAd: @json(filled($audioBarAdCode)),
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
