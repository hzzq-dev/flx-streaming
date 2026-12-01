@php
  $spotItems = [];
  if (isset($spotlightVideos)) {
    if ($spotlightVideos instanceof \__PHP_Incomplete_Class) {
      $spotItems = json_decode(json_encode($spotlightVideos), true) ?? [];
    } elseif (is_array($spotlightVideos)) {
      $spotItems = $spotlightVideos;
    } elseif ($spotlightVideos instanceof \Traversable) {
      foreach ($spotlightVideos as $sv) {
        $spotItems[] = $sv;
      }
    } elseif (is_object($spotlightVideos) && method_exists($spotlightVideos, 'all')) {
      $spotItems = $spotlightVideos->all();
    }
  }
  $watchLaterSet = array_flip($watchLaterIds ?? []);
@endphp

@if(count($spotItems) > 0)
<section class="px-4 md:px-14 space-y-3">
  <div class="flex items-center justify-between gap-4">
    <div class="flex items-center gap-4">
      <h2 class="text-lg md:text-xl font-extrabold tracking-tight text-white">
        Originais e exclusivos em destaque
      </h2>
      <a href="{{ route('account.index', ['aba' => 'ver-mais-tarde']) }}"
         class="hidden sm:inline-flex items-center gap-1 text-xs font-bold text-gray-300 hover:text-white transition">
        <span>Minha lista</span>
        <span aria-hidden="true">&rsaquo;</span>
      </a>
    </div>

    <div class="hidden md:flex items-center gap-2">
      <button type="button" id="spotlight-scroll-prev" aria-label="Rolar para esquerda"
              class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
      </button>
      <button type="button" id="spotlight-scroll-next" aria-label="Rolar para direita"
              class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
      </button>
    </div>
  </div>

  <!-- Trilho com expansão lateral sob demanda (hover) -->
  <div id="spotlight-rail" class="flex gap-4 overflow-x-auto no-scrollbar py-2 scroll-smooth">
    @foreach($spotItems as $index => $rawItem)
      @php
        if ($rawItem instanceof \__PHP_Incomplete_Class) {
          $rawItem = json_decode(json_encode($rawItem), true) ?? [];
        }
        $item = is_array($rawItem) ? (object) $rawItem : $rawItem;
        if (! is_object($item) || empty($item->slug) || empty($item->title)) {
          continue;
        }
        $itemId = (int) ($item->id ?? 0);
        $inWatchLater = isset($watchLaterSet[$itemId]);
        $previewSrc = ($item->trailer_url ?? null) ?: ($item->video_url ?? null);
        $ratingLabel = (is_object($item) && method_exists($item, 'isAllowedForMinors'))
          ? ($item->isAllowedForMinors() ? 'L' : '18')
          : 'L';
        $catObj = $item->category ?? null;
        if ($catObj instanceof \__PHP_Incomplete_Class) {
          $catObj = json_decode(json_encode($catObj), true) ?? [];
        }
        $catName = is_object($catObj) ? ($catObj->name ?? 'Fluxo') : (is_array($catObj) ? ($catObj['name'] ?? 'Fluxo') : 'Fluxo');
        $yearStr = '';
        if (!empty($item->created_at)) {
          if (is_object($item->created_at) && method_exists($item->created_at, 'format')) {
            $yearStr = $item->created_at->format('Y');
          } elseif (is_string($item->created_at)) {
            $yearStr = substr($item->created_at, 0, 4);
          }
        }
        $posterImg = ($item->poster_src ?? null) ?: ($item->backdrop_src ?? null);
        $backdropImg = ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null);
        $spotInfo = [
          'title' => $item->title,
          'description' => ($item->description ?? null) ?: 'Sem sinopse cadastrada.',
          'watchUrl' => route('watch', $item->slug),
          'category' => $catName,
          'duration' => ($item->duration ?? null) ?: '',
          'year' => $yearStr,
        ];
      @endphp

      <article
        class="spotlight-card relative flex-none h-[340px] sm:h-[380px] lg:h-[420px] rounded-2xl overflow-hidden bg-zinc-900 border border-white/10 shadow-[0_18px_45px_rgba(0,0,0,0.75)] transition-[width,border-color] duration-500 ease-out cursor-pointer w-[180px] sm:w-[220px] lg:w-[250px]"
        data-expanded="0"
        data-preview-src="{{ $previewSrc ?: '' }}">

        <!-- Imagem compacta (pôster vertical) -->
        <img src="{{ $posterImg }}" alt="{{ $item->title }}"
             class="spot-poster absolute inset-0 w-full h-full object-cover object-center transition-opacity duration-500 opacity-100">

        <!-- Imagem expandida (backdrop horizontal) -->
        <img src="{{ $backdropImg }}" alt="{{ $item->title }}"
             class="spot-backdrop absolute inset-0 w-full h-full object-cover object-center transition-opacity duration-500 opacity-0">

        <!-- Vídeo de prévia (carregado só quando o card expande) -->
        @if($previewSrc)
          <video muted playsinline loop preload="none"
                 class="spot-video absolute inset-0 w-full h-full object-cover object-center opacity-0 transition-opacity duration-700 pointer-events-none"></video>
        @endif

        <!-- Gradiente de legibilidade (compacto vs expandido) -->
        <div class="spot-grad-compact absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent transition-opacity duration-300 opacity-100"></div>
        <div class="spot-grad-expanded absolute inset-0 bg-gradient-to-r from-black/95 via-black/55 to-transparent transition-opacity duration-500 opacity-0 pointer-events-none"></div>
        <div class="spot-grad-expanded-bottom absolute inset-0 bg-gradient-to-t from-black/85 via-transparent to-black/20 transition-opacity duration-500 opacity-0 pointer-events-none"></div>

        <!-- Conteúdo do card COMPACTO -->
        <div class="spot-compact-ui absolute inset-x-0 bottom-0 z-10 p-4 transition-opacity duration-300 opacity-100">
          @if(!empty($item->logo_src))
            <img src="{{ $item->logo_src }}" alt="{{ $item->title }}"
                 class="max-h-9 max-w-[85%] object-contain mb-1.5 drop-shadow-[0_2px_8px_rgba(0,0,0,0.9)]">
          @endif
          <h3 class="text-sm font-bold text-white line-clamp-2 drop-shadow">{{ $item->title }}</h3>
        </div>

        <!-- Botão de áudio da prévia (canto superior direito quando expandido) -->
        @if($previewSrc)
          <button type="button" title="Ativar/Desativar áudio"
                  class="spot-audio-btn hidden absolute top-4 right-4 z-30 w-10 h-10 rounded-full bg-black/55 hover:bg-black/85 border border-white/35 text-white items-center justify-center backdrop-blur-md transition cursor-pointer">
            <svg class="spot-icon-muted w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
            </svg>
            <svg class="spot-icon-sound w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
            </svg>
          </button>
        @endif

        <!-- Conteúdo do card EXPANDIDO (lado esquerdo) -->
        <div class="spot-expanded-ui absolute inset-y-0 left-0 z-20 w-[85%] sm:w-[440px] p-6 sm:p-8 flex flex-col justify-end gap-3.5 transition-opacity duration-500 opacity-0 pointer-events-none">
          <div>
            @if(!empty($item->logo_src))
              <img src="{{ $item->logo_src }}" alt="{{ $item->title }}"
                   class="max-h-14 sm:max-h-16 max-w-[260px] object-contain mb-2 drop-shadow-[0_4px_14px_rgba(0,0,0,0.9)]">
            @else
              <h3 class="text-2xl sm:text-4xl font-black tracking-tight text-white leading-tight drop-shadow-md">
                {{ $item->title }}
              </h3>
            @endif
          </div>

          <!-- Botões: Reproduzir + Lista + Informações -->
          <div class="flex items-center gap-2.5">
            <a href="{{ route('watch', $item->slug) }}"
               class="inline-flex items-center gap-2 bg-white hover:bg-gray-200 text-black font-bold text-sm sm:text-base px-5 sm:px-6 py-2.5 sm:py-3 rounded-xl transition shadow-lg">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
              <span>Reproduzir</span>
            </a>

            <button type="button"
                    data-toggle-url="{{ route('lists.toggle', $item->slug, false) }}"
                    data-in-list="{{ $inWatchLater ? '1' : '0' }}"
                    title="Ver mais tarde" aria-label="Ver mais tarde" aria-pressed="{{ $inWatchLater ? 'true' : 'false' }}"
                    class="spot-list-btn group/btn relative w-11 h-11 sm:w-12 sm:h-12 rounded-full flex items-center justify-center transition cursor-pointer {{ $inWatchLater ? 'bg-white text-black' : 'bg-white/20 hover:bg-white text-white hover:text-black backdrop-blur-md' }}">
              <svg class="spot-plus-icon w-5 h-5 {{ $inWatchLater ? 'hidden' : '' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
              <svg class="spot-check-icon w-5 h-5 {{ $inWatchLater ? '' : 'hidden' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
              <span class="pointer-events-none absolute -bottom-9 left-1/2 -translate-x-1/2 whitespace-nowrap bg-white text-black text-xs font-bold px-2.5 py-1 rounded-md shadow-lg opacity-0 group-hover/btn:opacity-100 transition">
                Lista
              </span>
            </button>

            <button type="button"
                    data-modal-info="{{ json_encode($spotInfo) }}"
                    onclick="event.stopPropagation(); openInfoModal(JSON.parse(this.dataset.modalInfo))"
                    title="Mais informações"
                    class="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white/20 hover:bg-white/35 text-white flex items-center justify-center backdrop-blur-md transition cursor-pointer">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </button>
          </div>

          <!-- Metadados e selos -->
          <div class="space-y-1.5 text-xs">
            <div class="flex items-center gap-1.5 text-emerald-400 font-bold">
              <span class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-emerald-400 text-[10px]">&#8599;</span>
              <span>Nº {{ $index + 1 }} em destaque no Fluxo</span>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-gray-200 font-medium">
              <span class="bg-white text-black text-[10px] font-black uppercase px-1.5 py-0.5 rounded">
                Em alta
              </span>
              <span class="border border-white/40 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">
                {{ $ratingLabel }}
              </span>
              @if($catName)
                <span>{{ $catName }}</span>
              @endif
              @if(!empty($item->duration))
                <span>{{ $item->duration }}</span>
              @endif
            </div>

            <div class="flex items-center gap-1.5 text-gray-200 font-semibold">
              <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-sky-500 text-white text-[10px] font-bold">&#10003;</span>
              <span>Incluído no Fluxo</span>
            </div>
          </div>
        </div>

        <!-- Selo discreto no canto inferior direito -->
        <span class="spot-brand absolute bottom-4 right-5 z-20 text-sm font-black tracking-wider text-white/75 transition-opacity duration-300 opacity-0">
          FLUXO
        </span>
      </article>
    @endforeach
  </div>
</section>

<script>
  (function () {
    const rail = document.getElementById('spotlight-rail');
    if (!rail) return;

    const cards = Array.from(rail.querySelectorAll('.spotlight-card'));
    const isAuthenticated = @json(auth()->check());
    const csrfToken = @json(csrf_token());
    const expandedWidthClasses = ['w-[88vw]', 'sm:w-[620px]', 'lg:w-[760px]', 'xl:w-[820px]', 'border-white/25'];
    const compactWidthClasses = ['w-[180px]', 'sm:w-[220px]', 'lg:w-[250px]'];

    let hoverTimer = null;
    let collapseTimer = null;
    let previewTimer = null;
    let railMuted = true;

    const syncAudioIcon = (card, video) => {
      const m = card.querySelector('.spot-icon-muted');
      const s = card.querySelector('.spot-icon-sound');
      if (!m || !s) return;
      m.classList.toggle('hidden', !video.muted);
      s.classList.toggle('hidden', video.muted);
    };

    const stopVideo = (card) => {
      const video = card.querySelector('.spot-video');
      const audioBtn = card.querySelector('.spot-audio-btn');
      if (!video) return;
      video.pause();
      video.removeAttribute('src');
      video.load();
      video.classList.remove('opacity-100');
      video.classList.add('opacity-0');
      if (audioBtn) {
        audioBtn.classList.add('hidden');
        audioBtn.classList.remove('inline-flex');
      }
    };

    const startVideo = (card) => {
      const src = card.dataset.previewSrc;
      const video = card.querySelector('.spot-video');
      const audioBtn = card.querySelector('.spot-audio-btn');
      if (!src || !video) return;

      clearTimeout(previewTimer);
      previewTimer = setTimeout(() => {
        if (card.dataset.expanded !== '1') return;

        document.querySelectorAll('.hero-video').forEach((hv) => {
          if (!hv.paused) hv.pause();
        });

        video.src = src;
        video.muted = railMuted;
        video.volume = 0.15;
        video.play().then(() => {
          video.classList.remove('opacity-0');
          video.classList.add('opacity-100');
          if (audioBtn) {
            audioBtn.classList.remove('hidden');
            audioBtn.classList.add('inline-flex');
          }
          syncAudioIcon(card, video);
        }).catch(() => {});
      }, 650);
    };

    const applyCardState = (card, active) => {
      card.dataset.expanded = active ? '1' : '0';

      expandedWidthClasses.forEach((c) => card.classList.toggle(c, active));
      compactWidthClasses.forEach((c) => card.classList.toggle(c, !active));

      card.querySelector('.spot-poster')?.classList.toggle('opacity-0', active);
      card.querySelector('.spot-poster')?.classList.toggle('opacity-100', !active);

      card.querySelector('.spot-backdrop')?.classList.toggle('opacity-100', active);
      card.querySelector('.spot-backdrop')?.classList.toggle('opacity-0', !active);

      card.querySelector('.spot-grad-compact')?.classList.toggle('opacity-0', active);
      card.querySelector('.spot-grad-compact')?.classList.toggle('pointer-events-none', active);
      card.querySelector('.spot-grad-compact')?.classList.toggle('opacity-100', !active);

      card.querySelectorAll('.spot-grad-expanded, .spot-grad-expanded-bottom, .spot-expanded-ui').forEach((el) => {
        el.classList.toggle('opacity-100', active);
        el.classList.toggle('opacity-0', !active);
        el.classList.toggle('pointer-events-none', !active);
      });

      card.querySelector('.spot-compact-ui')?.classList.toggle('opacity-0', active);
      card.querySelector('.spot-compact-ui')?.classList.toggle('pointer-events-none', active);
      card.querySelector('.spot-compact-ui')?.classList.toggle('opacity-100', !active);

      card.querySelector('.spot-brand')?.classList.toggle('opacity-100', active);
      card.querySelector('.spot-brand')?.classList.toggle('opacity-0', !active);

      if (!active) stopVideo(card);
    };

    const collapseAll = () => {
      clearTimeout(hoverTimer);
      clearTimeout(previewTimer);
      cards.forEach((card) => applyCardState(card, false));
    };

    const expandCard = (targetCard, shouldPlay = true) => {
      clearTimeout(collapseTimer);
      clearTimeout(previewTimer);
      cards.forEach((card) => applyCardState(card, card === targetCard));
      if (shouldPlay) startVideo(targetCard);
    };

    cards.forEach((card) => {
      // Desktop: expande apenas ao passar o mouse
      card.addEventListener('mouseenter', () => {
        clearTimeout(collapseTimer);
        clearTimeout(hoverTimer);
        if (card.dataset.expanded === '1') return;

        hoverTimer = setTimeout(() => {
          expandCard(card, true);
          card.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
        }, 180);
      });

      card.addEventListener('mouseleave', () => {
        clearTimeout(hoverTimer);
        clearTimeout(collapseTimer);
        collapseTimer = setTimeout(collapseAll, 200);
      });

      // Mobile / clique no card compacto: expande no primeiro toque
      card.addEventListener('click', (e) => {
        if (e.target.closest('a, button')) return;
        if (card.dataset.expanded !== '1') {
          expandCard(card, true);
          card.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
      });

      // Botão de áudio
      const audioBtn = card.querySelector('.spot-audio-btn');
      const video = card.querySelector('.spot-video');
      if (audioBtn && video) {
        audioBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          railMuted = !railMuted;
          video.muted = railMuted;
          if (!video.muted) video.volume = 0.15;
          syncAudioIcon(card, video);
        });
      }

      // Botão "+" (Ver mais tarde no banco)
      const listBtn = card.querySelector('.spot-list-btn');
      if (listBtn) {
        listBtn.addEventListener('click', async (e) => {
          e.stopPropagation();

          if (!isAuthenticated) {
            if (typeof window.openAuthModal === 'function') {
              window.openAuthModal();
            }
            return;
          }

          listBtn.disabled = true;
          try {
            const res = await fetch(listBtn.dataset.toggleUrl, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
              },
              body: JSON.stringify({ type: 'watch_later' }),
            });

            if (res.status === 401) {
              if (typeof window.openAuthModal === 'function') {
                window.openAuthModal();
              }
              listBtn.disabled = false;
              return;
            }

            const data = await res.json();
            if (data && data.states) {
              const saved = Boolean(data.states.watch_later);
              listBtn.dataset.inList = saved ? '1' : '0';
              listBtn.setAttribute('aria-pressed', saved ? 'true' : 'false');
              listBtn.querySelector('.spot-plus-icon')?.classList.toggle('hidden', saved);
              listBtn.querySelector('.spot-check-icon')?.classList.toggle('hidden', !saved);
              listBtn.classList.toggle('bg-white', saved);
              listBtn.classList.toggle('text-black', saved);
              listBtn.classList.toggle('bg-white/20', !saved);
              listBtn.classList.toggle('text-white', !saved);
            }
          } catch (err) {}
          listBtn.disabled = false;
        });
      }
    });

    // Toque fora do trilho recolhe no celular
    document.addEventListener('click', (e) => {
      if (!rail.contains(e.target)) {
        collapseAll();
      }
    });

    // Setas de rolagem horizontal
    document.getElementById('spotlight-scroll-prev')?.addEventListener('click', () => {
      rail.scrollBy({ left: -520, behavior: 'smooth' });
    });
    document.getElementById('spotlight-scroll-next')?.addEventListener('click', () => {
      rail.scrollBy({ left: 520, behavior: 'smooth' });
    });
  })();
</script>
@endif