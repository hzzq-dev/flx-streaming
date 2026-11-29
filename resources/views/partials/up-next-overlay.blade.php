@php
  $nextVideo = isset($related) ? $related->first() : null;
@endphp

@if($nextVideo)
  <div id="up-next-card"
       class="hidden absolute bottom-16 right-4 z-30 w-72 sm:w-80 bg-zinc-950/95 backdrop-blur-md border border-white/15 rounded-xl overflow-hidden shadow-[0_20px_50px_rgba(0,0,0,0.9)]">
    <div class="relative aspect-video bg-zinc-900">
      @if($nextVideo->backdrop_src || $nextVideo->poster_src)
        <img src="{{ $nextVideo->backdrop_src ?: $nextVideo->poster_src }}" alt="{{ $nextVideo->title }}"
             class="w-full h-full object-cover">
      @endif
      <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/40 to-transparent"></div>
      <span class="absolute top-2.5 left-2.5 bg-red-600 text-white text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded">
        A seguir em <span id="up-next-countdown">10</span>s
      </span>
      <div class="absolute inset-x-0 bottom-0 p-3">
        <p class="text-sm font-bold text-white truncate">{{ $nextVideo->title }}</p>
        @if($nextVideo->duration)
          <p class="text-[11px] text-gray-300">{{ $nextVideo->duration }}</p>
        @endif
      </div>
    </div>

    <div class="p-3 flex items-center gap-2">
      <a href="{{ route('watch', ['video' => $nextVideo->slug, 'autoplay' => 1]) }}"
         class="flex-1 inline-flex items-center justify-center gap-1.5 bg-white hover:bg-gray-200 text-black font-bold text-xs py-2 px-3 rounded-lg transition">
        &#9654; Assistir agora
      </a>
      <button id="btn-cancel-up-next" type="button"
              class="bg-white/10 hover:bg-white/20 text-gray-200 font-semibold text-xs py-2 px-3 rounded-lg transition cursor-pointer">
        Cancelar
      </button>
    </div>
  </div>

  <script>
    (function () {
      const card = document.getElementById('up-next-card');
      const countdownEl = document.getElementById('up-next-countdown');
      const cancelBtn = document.getElementById('btn-cancel-up-next');
      const nextUrl = @json(route('watch', ['video' => $nextVideo->slug, 'autoplay' => 1]));

      if (!card || !countdownEl) return;

      let shown = false;
      let dismissed = false;
      let secondsLeft = 10;
      let timer = null;

      const cancelUpNext = () => {
        dismissed = true;
        clearInterval(timer);
        card.classList.add('hidden');
      };

      const startCountdown = () => {
        if (shown || dismissed) return;
        shown = true;
        secondsLeft = 10;
        countdownEl.textContent = secondsLeft;
        card.classList.remove('hidden');

        timer = setInterval(() => {
          secondsLeft -= 1;
          if (secondsLeft <= 0) {
            clearInterval(timer);
            window.location.href = nextUrl;
            return;
          }
          countdownEl.textContent = secondsLeft;
        }, 1000);
      };

      cancelBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        cancelUpNext();
      });

      // Monitora Video.js (MP4/HLS) e YouTube a cada 1 segundo
      setInterval(() => {
        if (shown || dismissed) return;

        // 1. Modo Video.js (ignora se estiver exibindo anúncio VAST)
        if (typeof player !== 'undefined' && typeof player.duration === 'function') {
          const inAd = player.ads && typeof player.ads.isInAdMode === 'function' && player.ads.isInAdMode();
          if (!inAd) {
            const dur = player.duration();
            const cur = player.currentTime();
            if (player.ended() || (Number.isFinite(dur) && dur > 25 && (dur - cur) <= 12)) {
              startCountdown();
            }
          }
          return;
        }

        // 2. Modo YouTube
        const yt = window.__fluxoYtPlayer;
        if (yt && typeof yt.getDuration === 'function' && typeof yt.getCurrentTime === 'function') {
          const dur = yt.getDuration();
          const cur = yt.getCurrentTime();
          const state = typeof yt.getPlayerState === 'function' ? yt.getPlayerState() : -1;
          if (state === 0 || (Number.isFinite(dur) && dur > 25 && (dur - cur) <= 12)) {
            startCountdown();
          }
        }
      }, 1000);
    })();
  </script>
@endif