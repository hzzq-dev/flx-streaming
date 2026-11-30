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

<style>
<link rel="stylesheet" href="{{ asset('css/audio-player-bar.css') }}?v={{ filemtime(public_path('css/audio-player-bar.css')) }}">

<div id="flx-audio-bar" style="display:none; position:fixed; bottom:0; left:0; right:0; z-index:9999; background:rgba(15,17,23,0.97); backdrop-filter:blur(12px); border-top:1px solid rgba(255,255,255,0.12); color:#fff; padding:10px 20px; box-shadow:0 -10px 30px rgba(0,0,0,0.6);">
    <div style="max-width:1280px; margin:0 auto; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
        {{-- Info da faixa / anúncio --}}
        <div style="display:flex; align-items:center; gap:12px; min-width:220px; flex:1;">
            <img id="flx-audio-cover" src="" alt="" style="width:48px; height:48px; border-radius:8px; object-fit:cover; background:#1f2430; display:none;">
            <div style="min-width:0;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:2px;">
                    <span id="flx-audio-badge" style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:2px 8px; border-radius:999px; background:#e11d48; color:#fff;">
                        AO VIVO
                    </span>
                    <span id="flx-audio-station" style="font-size:12px; color:#9ca3af; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></span>
                </div>
                <div id="flx-audio-title" style="font-size:14px; font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    Selecione uma emissora ou episódio
                </div>
                <a id="flx-audio-ad-link" href="#" target="_blank" rel="noopener noreferrer" style="display:none; font-size:12px; color:#fbbf24; text-decoration:underline; margin-top:2px;">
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
        <div style="display:flex; align-items:center; gap:12px; flex:1; justify-content:center; min-width:260px;">
            <button id="flx-audio-playpause" type="button" aria-label="Reproduzir ou pausar" title="Reproduzir ou pausar" style="width:40px; height:40px; border-radius:999px; border:none; background:#fff; color:#0f1117; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                ❚❚
            </button>

            <div style="display:flex; align-items:center; gap:8px; flex:1; max-width:360px;">
                <span id="flx-audio-current" style="font-size:11px; color:#9ca3af; min-width:36px; text-align:right;">0:00</span>
                <input id="flx-audio-seek" type="range" aria-label="Progresso do áudio" min="0" max="100" value="0" style="flex:1; accent-color:#e11d48; cursor:pointer;">
                <span id="flx-audio-duration" style="font-size:11px; color:#9ca3af; min-width:36px;">AO VIVO</span>
            </div>

            <button id="flx-audio-skip" type="button" aria-label="Pular anúncio" style="display:none; padding:6px 12px; border-radius:6px; border:1px solid rgba(255,255,255,0.25); background:rgba(255,255,255,0.1); color:#fff; font-size:12px; font-weight:600; cursor:pointer;">
                Pular anúncio
            </button>
        </div>

        {{-- Volume e Fechar --}}
        <div style="display:flex; align-items:center; gap:10px; justify-content:flex-end;">
            <span aria-hidden="true" style="font-size:13px; color:#9ca3af;">🔊</span>
            <input id="flx-audio-volume" type="range" aria-label="Volume do áudio" min="0" max="1" step="0.05" value="1" style="width:80px; accent-color:#fff; cursor:pointer;">
            <button id="flx-audio-close" type="button" aria-label="Fechar player" title="Fechar player" style="background:transparent; border:none; color:#9ca3af; font-size:18px; cursor:pointer; padding:4px 8px;">✕</button>
        </div>
    </div>

    <div id="flx-ima-ad-container" style="position:absolute; width:1px; height:1px; overflow:hidden; opacity:0; pointer-events:none;"></div>
    <audio id="flx-audio-element" preload="none" crossorigin="anonymous"></audio>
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
