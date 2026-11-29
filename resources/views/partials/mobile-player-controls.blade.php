<style>
  @if(! $video->is_youtube)
    /* Usa o layout do Fluxo como padrão em todos os modos (só libera durante anúncio VAST/IMA) */
    #player-stage:not(.nf-ad-active) .vjs-control-bar,
    #player-stage:not(.nf-ad-active) .vjs-big-play-button {
      display: none !important;
    }
  @endif

  #player-stage .video-js,
  #player-stage .vjs-tech {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain;
  }

  #player-stage:fullscreen,
  #player-stage:-webkit-full-screen {
    width: 100vw !important;
    height: 100vh !important;
    border-radius: 0 !important;
    border: 0 !important;
    background: #000 !important;
  }

  /* Controles extras visíveis apenas em tela cheia para não poluir a janela pequena */
  #player-stage:not(.nf-is-fs) .nf-fs-only {
    display: none !important;
  }

  /* Barra de progresso vermelha estilo Netflix */
  #nf-seek {
    -webkit-appearance: none;
    appearance: none;
    height: 4px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.28);
    outline: none;
  }
  #nf-seek::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 14px;
    height: 14px;
    border-radius: 9999px;
    background: #e50914;
    cursor: pointer;
    box-shadow: 0 0 8px rgba(0, 0, 0, 0.75);
    transition: transform 0.15s ease;
  }
  #nf-seek:active::-webkit-slider-thumb {
    transform: scale(1.25);
  }
  #nf-seek::-moz-range-thumb {
    width: 14px;
    height: 14px;
    border: 0;
    border-radius: 9999px;
    background: #e50914;
    cursor: pointer;
  }

  /* Slider vertical de brilho (exibido em tela cheia) */
  #nf-brightness {
    -webkit-appearance: none;
    appearance: none;
    width: 104px;
    height: 4px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.35);
    transform: rotate(-90deg);
    outline: none;
  }
  #nf-brightness::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 14px;
    height: 14px;
    border-radius: 9999px;
    background: #ffffff;
    cursor: pointer;
  }
</style>

@if(! $video->is_youtube)
<!-- Layout Padrão do Player Fluxo (modo normal + tela cheia, mobile + desktop) -->
<div id="nf-overlay"
     class="absolute inset-0 z-30 select-none text-white transition-opacity duration-300">

  <!-- Camada escura suave ao exibir comandos -->
  <div id="nf-backdrop" class="absolute inset-0 bg-gradient-to-b from-black/70 via-black/25 to-black/80 transition-opacity duration-300"></div>

  <!-- Feedback visual de toque duplo (-10s / +10s) -->
  <div id="nf-seek-toast-left"
       class="pointer-events-none opacity-0 transition-opacity duration-200 absolute left-6 sm:left-14 top-1/2 -translate-y-1/2 z-20 bg-black/70 border border-white/15 rounded-full px-3.5 py-2 text-xs sm:text-sm font-bold">
    &laquo; 10s
  </div>
  <div id="nf-seek-toast-right"
       class="pointer-events-none opacity-0 transition-opacity duration-200 absolute right-6 sm:right-14 top-1/2 -translate-y-1/2 z-20 bg-black/70 border border-white/15 rounded-full px-3.5 py-2 text-xs sm:text-sm font-bold">
    10s &raquo;
  </div>

  <!-- HUD Principal -->
  <div id="nf-hud" class="relative z-10 w-full h-full flex flex-col justify-between px-3 sm:px-5 py-2.5 sm:py-4 transition-opacity duration-300">

    <!-- Topo: Voltar (tela cheia) + Título + Cadeado (tela cheia) -->
    <div class="flex items-center justify-between gap-3">
      <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <button id="nf-back" type="button" aria-label="Sair da tela cheia"
                class="nf-fs-only w-9 h-9 sm:w-10 sm:h-10 rounded-full hover:bg-white/15 flex items-center justify-center transition cursor-pointer shrink-0">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
        </button>
        <span class="text-xs sm:text-base font-semibold truncate drop-shadow">{{ $video->title }}</span>
      </div>

      <button id="nf-lock" type="button" title="Bloquear tela"
              class="nf-fs-only w-9 h-9 sm:w-10 sm:h-10 rounded-full hover:bg-white/15 flex items-center justify-center transition cursor-pointer shrink-0">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
      </button>
    </div>

    <!-- Meio: Brilho (tela cheia) + (-10s | Play/Pause | +10s) -->
    <div class="relative flex-1 flex items-center justify-center min-h-0">

      <!-- Controle de Brilho (lateral esquerda em tela cheia) -->
      <div class="nf-fs-only absolute left-1 sm:left-3 top-1/2 -translate-y-1/2 flex flex-col items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <div class="w-8 h-28 flex items-center justify-center">
          <input id="nf-brightness" type="range" min="35" max="135" value="100" aria-label="Brilho do vídeo">
        </div>
      </div>

      <!-- Comandos Centrais -->
      <div class="flex items-center gap-7 sm:gap-14">
        <!-- Voltar 10s -->
        <button id="nf-rew" type="button" aria-label="Voltar 10 segundos"
                class="relative w-11 h-11 sm:w-14 sm:h-14 rounded-full hover:bg-white/15 flex items-center justify-center transition active:scale-90 cursor-pointer">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 sm:w-11 sm:h-11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5a7 7 0 1 1-6.32 4M12 5L9.5 2.5M12 5L9.5 7.5" />
          </svg>
          <span class="absolute text-[10px] sm:text-[11px] font-bold mt-1">10</span>
        </button>

        <!-- Play / Pause Grande -->
        <button id="nf-play" type="button" aria-label="Reproduzir ou pausar"
                class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-black/35 hover:bg-white/15 border border-white/20 flex items-center justify-center transition active:scale-90 cursor-pointer">
          <svg id="nf-icon-pause" xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 sm:w-11 sm:h-11 fill-current hidden" viewBox="0 0 24 24">
            <path d="M6 5h4v14H6zm8 0h4v14h-4z"/>
          </svg>
          <svg id="nf-icon-play" xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 sm:w-11 sm:h-11 fill-current ml-1" viewBox="0 0 24 24">
            <path d="M8 5v14l11-7z"/>
          </svg>
        </button>

        <!-- Avançar 10s -->
        <button id="nf-fwd" type="button" aria-label="Avançar 10 segundos"
                class="relative w-11 h-11 sm:w-14 sm:h-14 rounded-full hover:bg-white/15 flex items-center justify-center transition active:scale-90 cursor-pointer">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 sm:w-11 sm:h-11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5a7 7 0 1 0 6.32 4M12 5l2.5-2.5M12 5l2.5 2.5" />
          </svg>
          <span class="absolute text-[10px] sm:text-[11px] font-bold mt-1">10</span>
        </button>
      </div>
    </div>

    <!-- Base: Barra Vermelha + Tempo + Volume / Velocidade / Tela Cheia -->
    <div class="space-y-1.5 sm:space-y-2.5">
      <div class="flex items-center gap-2.5 sm:gap-3">
        <span id="nf-elapsed" class="text-[11px] sm:text-xs font-medium tabular-nums text-gray-200 min-w-[38px]">00:00</span>
        <input id="nf-seek" type="range" min="0" max="1000" value="0" class="flex-1 cursor-pointer">
        <span id="nf-remaining" class="text-[11px] sm:text-xs font-medium tabular-nums text-gray-200 min-w-[44px] text-right">00:00</span>
      </div>

      <div class="flex items-center justify-between text-[11px] sm:text-xs font-medium text-gray-200">
        <!-- Esquerda: Volume / Mudo -->
        <div class="flex items-center gap-1 sm:gap-2">
          <button id="nf-mute" type="button" title="Ativar/Desativar som"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full hover:bg-white/15 transition cursor-pointer">
            <svg id="nf-icon-vol" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
            </svg>
            <svg id="nf-icon-muted" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
            </svg>
            <span class="hidden sm:inline" id="nf-vol-label">Som</span>
          </button>
        </div>

        <!-- Centro: Velocidade -->
        <button id="nf-speed" type="button" aria-label="Alterar velocidade de reprodução" title="Velocidade de reprodução"
                class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-full hover:bg-white/15 transition cursor-pointer">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span id="nf-speed-label">Velocidade (1x)</span>
        </button>

        <!-- Direita: Entrar / Sair da Tela Cheia -->
        <button id="nf-fs-toggle" type="button" aria-label="Tela cheia" title="Tela cheia"
                class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-full hover:bg-white/15 transition cursor-pointer">
          <svg id="nf-icon-enter-fs" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5v-4m0 4h-4m4 0l-5-5" />
          </svg>
          <svg id="nf-icon-exit-fs" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
          </svg>
          <span class="hidden sm:inline" id="nf-fs-label">Tela cheia</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Aviso de Tela Bloqueada -->
  <div id="nf-locked-bar" class="hidden absolute inset-x-0 bottom-5 z-20 flex justify-center pointer-events-none">
    <button id="nf-unlock" type="button"
            class="pointer-events-auto inline-flex items-center gap-2 bg-black/80 border border-white/25 text-white text-xs font-semibold px-4 py-2 rounded-full shadow-xl cursor-pointer">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
      </svg>
      <span>Tela bloqueada &bull; Toque para desbloquear</span>
    </button>
  </div>
</div>
@endif

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const stage = document.getElementById('player-stage');
    if (!stage) return;

    const isYoutube = @json((bool) $video->is_youtube);
    const isTouchDevice = () => window.matchMedia('(pointer: coarse)').matches;
    const getVjs = () => (!isYoutube && window.videojs) ? window.videojs.getPlayer('meu-player') : null;

    let imaInitialized = false;
    const ensureImaInitialized = (vjs) => {
      if (imaInitialized || !vjs) return;
      if (vjs.ima && typeof vjs.ima.initializeAdDisplayContainer === 'function') {
        try {
          vjs.ima.initializeAdDisplayContainer();
          imaInitialized = true;
        } catch (e) {}
      }
    };

    const lockLandscape = async () => {
      try {
        if (screen.orientation && typeof screen.orientation.lock === 'function') {
          await screen.orientation.lock('landscape');
        }
      } catch (e) {}
    };

    const unlockOrientation = () => {
      try {
        if (screen.orientation && typeof screen.orientation.unlock === 'function') {
          screen.orientation.unlock();
        }
      } catch (e) {}
    };

    const isStageFullscreen = () => (
      document.fullscreenElement === stage ||
      document.webkitFullscreenElement === stage
    );

    const exitStageFullscreen = async () => {
      unlockOrientation();
      try {
        if (document.fullscreenElement) {
          await document.exitFullscreen();
        } else if (document.webkitFullscreenElement && document.webkitExitFullscreen) {
          document.webkitExitFullscreen();
        }
      } catch (e) {}
    };

    // Função global usada pelo botão "Ver em tela cheia" e pelo ícone do próprio player
    window.fluxoEnterLandscapeFullscreen = async function () {
      const vjs = getVjs();
      ensureImaInitialized(vjs);

      if (isStageFullscreen()) {
        await exitStageFullscreen();
        return;
      }

      const req = stage.requestFullscreen || stage.webkitRequestFullscreen;
      if (req) {
        try {
          await req.call(stage);
          if (isTouchDevice()) {
            await lockLandscape();
          }
        } catch (e) {}
      } else if (vjs) {
        // Fallback para Safari no iPhone (iOS)
        const nativeVideo = stage.querySelector('video');
        if (nativeVideo && typeof nativeVideo.webkitEnterFullscreen === 'function') {
          nativeVideo.webkitEnterFullscreen();
        } else {
          vjs.requestFullscreen();
        }
      }

      if (vjs && vjs.paused()) {
        vjs.play().catch(() => {});
      } else if (isYoutube && window.__fluxoYtPlayer && typeof window.__fluxoYtPlayer.playVideo === 'function') {
        window.__fluxoYtPlayer.playVideo();
      }
    };

    // Modo YouTube só precisa destravar orientação ao sair da tela cheia
    const overlay = document.getElementById('nf-overlay');
    if (isYoutube || !overlay) {
      ['fullscreenchange', 'webkitfullscreenchange'].forEach((evt) => {
        document.addEventListener(evt, () => {
          if (!isStageFullscreen()) unlockOrientation();
        });
      });
      return;
    }

    const backdrop = document.getElementById('nf-backdrop');
    const hud = document.getElementById('nf-hud');
    const lockedBar = document.getElementById('nf-locked-bar');
    const btnBack = document.getElementById('nf-back');
    const btnLock = document.getElementById('nf-lock');
    const btnUnlock = document.getElementById('nf-unlock');
    const btnRew = document.getElementById('nf-rew');
    const btnPlay = document.getElementById('nf-play');
    const btnFwd = document.getElementById('nf-fwd');
    const iconPause = document.getElementById('nf-icon-pause');
    const iconPlay = document.getElementById('nf-icon-play');
    const seekInput = document.getElementById('nf-seek');
    const elapsedEl = document.getElementById('nf-elapsed');
    const remainingEl = document.getElementById('nf-remaining');
    const brightnessInput = document.getElementById('nf-brightness');
    const btnMute = document.getElementById('nf-mute');
    const iconVol = document.getElementById('nf-icon-vol');
    const iconMuted = document.getElementById('nf-icon-muted');
    const volLabel = document.getElementById('nf-vol-label');
    const btnSpeed = document.getElementById('nf-speed');
    const speedLabel = document.getElementById('nf-speed-label');
    const btnFsToggle = document.getElementById('nf-fs-toggle');
    const iconEnterFs = document.getElementById('nf-icon-enter-fs');
    const iconExitFs = document.getElementById('nf-icon-exit-fs');
    const fsLabel = document.getElementById('nf-fs-label');
    const toastLeft = document.getElementById('nf-seek-toast-left');
    const toastRight = document.getElementById('nf-seek-toast-right');

    const speeds = [0.75, 1, 1.25, 1.5, 2];
    let speedIndex = 1;
    let isLocked = false;
    let isSeeking = false;
    let hudVisible = true;
    let adActive = false;
    let hideTimer = null;
    let toastLeftTimer = null;
    let toastRightTimer = null;

    const isInAdMode = (vjs) => {
      if (!vjs) return false;
      const contribAds = Boolean(vjs.ads && typeof vjs.ads.isInAdMode === 'function' && vjs.ads.isInAdMode());
      const adClass = Boolean(vjs.el && vjs.el() && vjs.el().classList.contains('vjs-ad-playing'));
      return adActive || contribAds || adClass;
    };

    const formatClock = (totalSec) => {
      const sec = Math.max(0, Math.floor(totalSec || 0));
      const h = Math.floor(sec / 3600);
      const m = Math.floor((sec % 3600) / 60);
      const s = sec % 60;
      const pad = (n) => String(n).padStart(2, '0');
      return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
    };

    const updateSeekFill = (percent) => {
      const pct = Math.min(100, Math.max(0, percent));
      seekInput.style.background = `linear-gradient(to right, #e50914 ${pct}%, rgba(255,255,255,0.28) ${pct}%)`;
    };

    const flashSeekToast = (side) => {
      const el = side === 'left' ? toastLeft : toastRight;
      if (!el) return;
      el.classList.remove('opacity-0');
      el.classList.add('opacity-100');
      if (side === 'left') {
        clearTimeout(toastLeftTimer);
        toastLeftTimer = setTimeout(() => {
          el.classList.remove('opacity-100');
          el.classList.add('opacity-0');
        }, 550);
      } else {
        clearTimeout(toastRightTimer);
        toastRightTimer = setTimeout(() => {
          el.classList.remove('opacity-100');
          el.classList.add('opacity-0');
        }, 550);
      }
    };

    const scheduleAutoHide = () => {
      clearTimeout(hideTimer);
      const vjs = getVjs();
      if (!vjs || vjs.paused() || isSeeking) return;
      hideTimer = setTimeout(() => {
        setHudVisibility(false);
      }, 3000);
    };

    const setHudVisibility = (visible) => {
      hudVisible = visible;
      if (isLocked) {
        hud.classList.add('opacity-0', 'pointer-events-none');
        backdrop.classList.add('opacity-0');
        lockedBar.classList.toggle('hidden', !visible);
        if (visible) {
          clearTimeout(hideTimer);
          hideTimer = setTimeout(() => lockedBar.classList.add('hidden'), 2500);
        }
        return;
      }

      lockedBar.classList.add('hidden');
      hud.classList.toggle('opacity-0', !visible);
      hud.classList.toggle('pointer-events-none', !visible);
      backdrop.classList.toggle('opacity-0', !visible);
      if (visible) scheduleAutoHide();
    };

    const syncAdVisibility = () => {
      const vjs = getVjs();
      const inAd = isInAdMode(vjs);
      stage.classList.toggle('nf-ad-active', inAd);
      overlay.classList.toggle('hidden', inAd);
    };

    const syncFullscreenUi = () => {
      const fs = isStageFullscreen();
      stage.classList.toggle('nf-is-fs', fs);
      iconEnterFs.classList.toggle('hidden', fs);
      iconExitFs.classList.toggle('hidden', !fs);
      if (fsLabel) fsLabel.textContent = fs ? 'Sair' : 'Tela cheia';

      if (!fs) {
        isLocked = false;
        unlockOrientation();
        lockedBar.classList.add('hidden');
      }
      setHudVisibility(true);
      window.dispatchEvent(new Event('resize'));
    };

    const syncPlayIcon = () => {
      const vjs = getVjs();
      if (!vjs) return;
      const paused = vjs.paused();
      iconPause.classList.toggle('hidden', paused);
      iconPlay.classList.toggle('hidden', !paused);
    };

    const syncVolumeIcon = () => {
      const vjs = getVjs();
      if (!vjs) return;
      const muted = vjs.muted() || vjs.volume() === 0;
      iconVol.classList.toggle('hidden', muted);
      iconMuted.classList.toggle('hidden', !muted);
      if (volLabel) volLabel.textContent = muted ? 'Mudo' : 'Som';
    };

    const syncTimeline = () => {
      const vjs = getVjs();
      if (!vjs || isSeeking || isInAdMode(vjs)) return;
      const dur = vjs.duration();
      const cur = vjs.currentTime();
      if (!Number.isFinite(dur) || dur <= 0) return;

      const pct = (cur / dur) * 100;
      seekInput.value = Math.round(pct * 10);
      updateSeekFill(pct);
      elapsedEl.textContent = formatClock(cur);
      remainingEl.textContent = '-' + formatClock(dur - cur);
    };

    const togglePlayPause = () => {
      const vjs = getVjs();
      if (!vjs) return;
      ensureImaInitialized(vjs);
      if (vjs.paused()) {
        vjs.play().catch(() => {});
      } else {
        vjs.pause();
      }
      syncPlayIcon();
      setHudVisibility(true);
    };

    const seekBy = (delta) => {
      const vjs = getVjs();
      if (!vjs || isInAdMode(vjs)) return;
      const dur = vjs.duration() || 0;
      const next = Math.min(dur, Math.max(0, vjs.currentTime() + delta));
      vjs.currentTime(next);
      syncTimeline();
      flashSeekToast(delta < 0 ? 'left' : 'right');
      scheduleAutoHide();
    };

    // Interação na área do vídeo: toque duplo (-10s/+10s) no mobile; clique/duplo clique no desktop
    let lastTapAt = 0;
    let singleTapTimer = null;

    overlay.addEventListener('click', (e) => {
      if (e.target.closest('button') || e.target.closest('input')) return;

      if (isLocked) {
        setHudVisibility(!hudVisible);
        return;
      }

      const now = Date.now();
      const rect = overlay.getBoundingClientRect();
      const relX = (e.clientX - rect.left) / rect.width;

      if (isTouchDevice()) {
        if (now - lastTapAt < 280) {
          clearTimeout(singleTapTimer);
          lastTapAt = 0;
          if (relX < 0.38) {
            seekBy(-10);
            return;
          }
          if (relX > 0.62) {
            seekBy(10);
            return;
          }
        }
        lastTapAt = now;
        clearTimeout(singleTapTimer);
        singleTapTimer = setTimeout(() => {
          setHudVisibility(!hudVisible);
        }, 230);
      } else {
        // Desktop: clique único dá Play/Pause
        togglePlayPause();
      }
    });

    overlay.addEventListener('dblclick', (e) => {
      if (isTouchDevice() || isLocked) return;
      if (e.target.closest('button') || e.target.closest('input')) return;
      window.fluxoEnterLandscapeFullscreen();
    });

    // Desktop: mostrar controles ao mover o mouse e ocultar ao sair
    stage.addEventListener('mousemove', () => {
      if (isTouchDevice() || isLocked) return;
      if (!hudVisible) {
        setHudVisibility(true);
      } else {
        scheduleAutoHide();
      }
    });

    stage.addEventListener('mouseleave', () => {
      if (isTouchDevice() || isLocked) return;
      const vjs = getVjs();
      if (vjs && !vjs.paused()) {
        setHudVisibility(false);
      }
    });

    // Botões de ação
    btnBack.addEventListener('click', exitStageFullscreen);
    btnFsToggle.addEventListener('click', () => window.fluxoEnterLandscapeFullscreen());
    btnPlay.addEventListener('click', togglePlayPause);
    btnRew.addEventListener('click', () => seekBy(-10));
    btnFwd.addEventListener('click', () => seekBy(10));

    btnLock.addEventListener('click', () => {
      isLocked = true;
      setHudVisibility(true);
    });

    btnUnlock.addEventListener('click', () => {
      isLocked = false;
      setHudVisibility(true);
    });

    btnMute.addEventListener('click', () => {
      const vjs = getVjs();
      if (!vjs) return;
      vjs.muted(!vjs.muted());
      syncVolumeIcon();
      scheduleAutoHide();
    });

    seekInput.addEventListener('input', () => {
      isSeeking = true;
      clearTimeout(hideTimer);
      const pct = Number(seekInput.value) / 10;
      updateSeekFill(pct);

      const vjs = getVjs();
      if (vjs && Number.isFinite(vjs.duration()) && vjs.duration() > 0) {
        const target = (pct / 100) * vjs.duration();
        elapsedEl.textContent = formatClock(target);
        remainingEl.textContent = '-' + formatClock(vjs.duration() - target);
      }
    });

    seekInput.addEventListener('change', () => {
      const vjs = getVjs();
      if (vjs && Number.isFinite(vjs.duration()) && vjs.duration() > 0) {
        const target = (Number(seekInput.value) / 1000) * vjs.duration();
        vjs.currentTime(target);
      }
      isSeeking = false;
      scheduleAutoHide();
    });

    brightnessInput.addEventListener('input', () => {
      const videoTag = stage.querySelector('video');
      if (videoTag) {
        videoTag.style.filter = `brightness(${Number(brightnessInput.value) / 100})`;
      }
      scheduleAutoHide();
    });

    btnSpeed.addEventListener('click', () => {
      const vjs = getVjs();
      if (!vjs) return;
      speedIndex = (speedIndex + 1) % speeds.length;
      const rate = speeds[speedIndex];
      vjs.playbackRate(rate);
      speedLabel.textContent = `Velocidade (${rate}x)`;
      scheduleAutoHide();
    });

    // Atalhos de teclado no desktop
    document.addEventListener('keydown', (e) => {
      if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
      const vjs = getVjs();
      if (!vjs || isInAdMode(vjs)) return;

      if (e.code === 'Space' || e.key.toLowerCase() === 'k') {
        e.preventDefault();
        togglePlayPause();
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        seekBy(-10);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        seekBy(10);
      } else if (e.key.toLowerCase() === 'f') {
        e.preventDefault();
        window.fluxoEnterLandscapeFullscreen();
      } else if (e.key.toLowerCase() === 'm') {
        e.preventDefault();
        vjs.muted(!vjs.muted());
        syncVolumeIcon();
      }
    });

    ['fullscreenchange', 'webkitfullscreenchange'].forEach((evt) => {
      document.addEventListener(evt, syncFullscreenUi);
    });

    const vjs = getVjs();
    if (vjs) {
      vjs.on('timeupdate', () => {
        if (adActive && !vjs.el().classList.contains('vjs-ad-playing') && !(vjs.ads && vjs.ads.isInAdMode())) {
          adActive = false;
          syncAdVisibility();
        }
        syncTimeline();
      });
      vjs.on('loadedmetadata', syncTimeline);
      vjs.on('volumechange', syncVolumeIcon);
      vjs.on('play', () => { syncPlayIcon(); scheduleAutoHide(); });
      vjs.on('playing', () => {
        if (!(vjs.ads && vjs.ads.isInAdMode()) && !vjs.el().classList.contains('vjs-ad-playing')) {
          adActive = false;
          syncAdVisibility();
        }
        syncPlayIcon();
        scheduleAutoHide();
      });
      vjs.on('pause', () => { syncPlayIcon(); clearTimeout(hideTimer); setHudVisibility(true); });
      vjs.on('ended', () => { syncPlayIcon(); clearTimeout(hideTimer); setHudVisibility(true); });

      ['adstart', 'ads-ad-started'].forEach((evt) => {
        vjs.on(evt, () => {
          adActive = true;
          syncAdVisibility();
        });
      });

      ['adend', 'ads-ad-ended', 'adserror', 'adskip', 'adtimeout', 'contentresumed'].forEach((evt) => {
        vjs.on(evt, () => {
          adActive = false;
          syncAdVisibility();
          syncPlayIcon();
        });
      });
    }

    syncAdVisibility();
    syncFullscreenUi();
    syncPlayIcon();
    syncVolumeIcon();
    syncTimeline();
  });
</script>