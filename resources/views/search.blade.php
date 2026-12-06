@extends('layouts.app', ['showHubMenu' => true])

@section('title', $query !== '' ? "Busca: {$query} — Fluxo Streaming" : 'Buscar — Fluxo Streaming')
@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen flex flex-col')

@section('content')

  @php
    $tabs = [
      'todos' => ['label' => 'Todos', 'count' => $counts['todos'] ?? 0],
      'videos' => ['label' => 'Vídeos', 'count' => $counts['videos'] ?? 0],
      'radios' => ['label' => 'Rádios', 'count' => $counts['radios'] ?? 0],
      'playlists' => ['label' => 'Playlists', 'count' => $counts['playlists'] ?? 0],
      'jornal' => ['label' => 'Jornal', 'count' => $counts['jornal'] ?? 0],
    ];

    $activeCount = $counts[$activeTab] ?? 0;
  @endphp

  <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 md:px-10 py-8 space-y-6">
    <!-- Formulário de Busca -->
    <form method="GET" action="{{ route('search') }}" class="max-w-2xl space-y-3">
      @if($activeTab !== 'todos')
        <input type="hidden" name="tipo" value="{{ $activeTab }}">
      @endif
      @if($selectedCategory !== '' && in_array($activeTab, ['todos', 'videos'], true))
        <input type="hidden" name="categoria" value="{{ $selectedCategory }}">
      @endif

      <div class="relative flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 absolute left-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
        <input id="flx-search-input" type="search" name="q" value="{{ $query }}" autofocus autocomplete="off"
               placeholder="Buscar vídeos, rádios, playlists, músicas ou edições do jornal..."
               class="relative z-10 w-full bg-zinc-900 border border-white/15 focus:border-red-500 rounded-full pl-12 pr-28 py-3 text-sm text-white placeholder-gray-400 focus:outline-none transition">
        <button type="submit"
                class="absolute right-1.5 z-20 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-5 py-2 rounded-full transition cursor-pointer">
          Buscar
        </button>
      </div>
    </form>

    <div id="flx-autocomplete-dropdown"
         class="hidden max-w-2xl rounded-2xl border border-white/15 shadow-2xl overflow-hidden"
         style="position: relative; z-index: 20; background-color: #12141a; margin-top: 0.5rem;"
         role="listbox"
         aria-label="Sugestões da busca">
      <style>
        #flx-autocomplete-list {
          scrollbar-width: thin;
          scrollbar-color: rgba(255, 255, 255, 0.22) transparent;
        }
        #flx-autocomplete-list::-webkit-scrollbar {
          width: 6px;
        }
        #flx-autocomplete-list::-webkit-scrollbar-track {
          background: transparent;
        }
        #flx-autocomplete-list::-webkit-scrollbar-thumb {
          background-color: rgba(255, 255, 255, 0.20);
          border-radius: 9999px;
        }
        #flx-autocomplete-list::-webkit-scrollbar-thumb:hover {
          background-color: rgba(229, 9, 20, 0.75);
        }
      </style>
      <div id="flx-autocomplete-list" class="p-1.5 space-y-1 max-h-80 overflow-y-auto"></div>
    </div>

    <script>
      (function () {
        const input = document.getElementById('flx-search-input');
        const dropdown = document.getElementById('flx-autocomplete-dropdown');
        const list = document.getElementById('flx-autocomplete-list');
        if (!input || !dropdown || !list) return;

        const endpoint = @json(route('search.autocomplete', [], false));
        const selectedCategory = @json($selectedCategory);
        const activeTab = @json($activeTab);
        let debounceTimer = null;
        let activeController = null;

        function hideDropdown() {
          dropdown.classList.add('hidden');
          list.innerHTML = '';
        }

        function escapeHtml(value) {
          return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function badgeStyle(kind) {
          if (kind === 'radio') return 'background:rgba(16,185,129,0.18);color:#6ee7b7;border:1px solid rgba(16,185,129,0.35);';
          if (kind === 'playlist') return 'background:rgba(168,85,247,0.18);color:#d8b4fe;border:1px solid rgba(168,85,247,0.35);';
          if (kind === 'jornal') return 'background:rgba(245,158,11,0.18);color:#fcd34d;border:1px solid rgba(245,158,11,0.35);';
          return 'background:rgba(229,9,20,0.18);color:#fca5a5;border:1px solid rgba(229,9,20,0.35);';
        }

        function renderItems(items) {
          if (!Array.isArray(items) || items.length === 0) {
            list.innerHTML = '<div class="px-4 py-3 text-xs text-zinc-400">Nenhum resultado encontrado.</div>';
            dropdown.classList.remove('hidden');
            return;
          }

          list.innerHTML = items.map((item) => {
            const url = escapeHtml(item.url);
            const poster = escapeHtml(item.poster);
            const title = escapeHtml(item.title);
            const category = escapeHtml(item.category);
            const typeLabel = escapeHtml(item.type || 'Vídeo');
            const thumbStyle = item.kind === 'jornal'
              ? 'width:40px;height:52px;object-fit:cover;border-radius:6px;flex-shrink:0;'
              : (item.kind === 'radio' || item.kind === 'playlist'
                ? 'width:44px;height:44px;object-fit:cover;border-radius:8px;flex-shrink:0;'
                : 'width:64px;height:36px;object-fit:cover;border-radius:6px;flex-shrink:0;');

            return `
              <a href="${url}" class="group flex items-center gap-3 p-2 rounded-xl hover:bg-white/[0.07] transition text-left">
                <img src="${poster}" alt="${title}" loading="lazy" style="${thumbStyle}" class="bg-zinc-900 border border-white/10">
                <div class="min-w-0 flex-1 leading-snug">
                  <div class="flex items-center gap-2">
                    <p class="text-xs sm:text-sm font-medium text-zinc-100 group-hover:text-white truncate">${title}</p>
                    <span style="font-size:10px;font-weight:700;padding:1px 7px;border-radius:9999px;flex-shrink:0;${badgeStyle(item.kind)}">${typeLabel}</span>
                  </div>
                  <p class="text-[11px] text-zinc-400 truncate mt-0.5">${category}</p>
                </div>
              </a>
            `;
          }).join('');

          dropdown.classList.remove('hidden');
        }

        async function fetchSuggestions(term) {
          if (activeController) {
            activeController.abort();
          }
          activeController = new AbortController();

          const params = new URLSearchParams({ q: term, tipo: activeTab });
          if (selectedCategory && (activeTab === 'todos' || activeTab === 'videos')) {
            params.set('categoria', selectedCategory);
          }

          try {
            const res = await fetch(`${endpoint}?${params.toString()}`, {
              headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              signal: activeController.signal,
            });
            if (!res.ok) return;
            const data = await res.json();
            if (input.value.trim() !== term) return;
            renderItems(data.items || []);
          } catch (err) {
            if (err && err.name === 'AbortError') return;
          }
        }

        input.addEventListener('input', () => {
          const term = input.value.trim();
          if (debounceTimer) clearTimeout(debounceTimer);

          if (!term) {
            if (activeController) activeController.abort();
            hideDropdown();
            return;
          }

          debounceTimer = setTimeout(() => {
            fetchSuggestions(term);
          }, 260);
        });

        input.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') {
            hideDropdown();
          }
        });

        document.addEventListener('click', (e) => {
          if (!dropdown.contains(e.target) && e.target !== input) {
            hideDropdown();
          }
        });
      })();
    </script>

    <!-- Abas da Busca Unificada -->
    <nav class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" aria-label="Filtrar tipo de conteúdo">
      @foreach($tabs as $tabKey => $tab)
        @php
          $tabParams = array_filter([
            'q' => $query,
            'tipo' => $tabKey === 'todos' ? null : $tabKey,
            'categoria' => in_array($tabKey, ['todos', 'videos'], true) ? $selectedCategory : null,
          ], static fn ($v) => $v !== null && $v !== '');
          $isActive = $activeTab === $tabKey;
        @endphp
        <a href="{{ route('search', $tabParams) }}"
           class="shrink-0 inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold px-4 py-2 rounded-full border transition {{ $isActive ? 'bg-red-600 text-white border-red-500 shadow-lg' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/15 hover:text-white' }}">
          <span>{{ $tab['label'] }}</span>
          <span class="text-[11px] px-1.5 py-0.5 rounded-full {{ $isActive ? 'bg-black/25 text-white' : 'bg-white/10 text-gray-400' }}">
            {{ number_format($tab['count'], 0, ',', '.') }}
          </span>
        </a>
      @endforeach
    </nav>

    <!-- Filtro por Categorias (Vídeos) -->
    @if($categories->isNotEmpty() && in_array($activeTab, ['todos', 'videos'], true))
      <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => $activeTab === 'todos' ? null : $activeTab])) }}"
           class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full border transition {{ $selectedCategory === '' ? 'bg-white text-black border-white' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/15' }}">
          Todas as categorias
        </a>
        @foreach($categories as $cat)
          <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => 'videos', 'categoria' => $cat->slug])) }}"
             class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full border transition {{ $selectedCategory === $cat->slug ? 'bg-red-600 text-white border-red-500' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/15' }}">
            {{ $cat->name }}
          </a>
        @endforeach
      </div>
    @endif

    <!-- Cabeçalho dos Resultados -->
    <div class="flex items-center justify-between gap-4 border-b border-white/10 pb-3">
      <h1 class="text-base md:text-lg font-bold text-white">
        @if($query !== '')
          Resultados para "{{ $query }}"
        @elseif($selectedCategory !== '')
          Categoria: {{ $categories->firstWhere('slug', $selectedCategory)?->name ?? $selectedCategory }}
        @else
          Explorar {{ $activeTab === 'todos' ? 'tudo no Fluxo' : mb_strtolower($tabs[$activeTab]['label']) }}
        @endif
        <span class="text-xs font-normal text-gray-400 ml-1.5">({{ number_format($activeCount, 0, ',', '.') }})</span>
      </h1>

      @if($query !== '' || $selectedCategory !== '' || $activeTab !== 'todos')
        <a href="{{ route('search') }}" class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
          Limpar filtros
        </a>
      @endif
    </div>

    @php
      $hasVideos = $videos && $videos->count() > 0;
      $hasRadios = $radios && $radios->count() > 0;
      $hasPlaylists = $playlists && $playlists->count() > 0;
      $hasEditions = $editions && $editions->count() > 0;
      $hasAny = $hasVideos || $hasRadios || $hasPlaylists || $hasEditions;
    @endphp

    @if(! $hasAny)
      <div class="py-16 text-center space-y-3">
        <p class="text-base font-semibold text-gray-200">
          Nenhum resultado encontrado{{ $activeTab !== 'todos' ? ' em ' . $tabs[$activeTab]['label'] : '' }}.
        </p>
        <p class="text-sm text-gray-400">
          Tente buscar por outro termo ou explore outra aba acima.
        </p>
        <a href="{{ route('search') }}"
           class="inline-flex items-center bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-4 py-2 rounded-full transition">
          Explorar todo o catálogo
        </a>
      </div>
    @else
      <div class="space-y-10">

        {{-- VÍDEOS --}}
        @if($hasVideos)
          <section class="space-y-4">
            @if($activeTab === 'todos')
              <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm md:text-base font-bold text-white flex items-center gap-2">
                  <span>Vídeos</span>
                  <span class="text-xs font-normal text-gray-400">({{ number_format($counts['videos'], 0, ',', '.') }})</span>
                </h2>
                @if($counts['videos'] > $videos->count())
                  <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => 'videos', 'categoria' => $selectedCategory])) }}"
                     class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
                    Ver todos os vídeos &rarr;
                  </a>
                @endif
              </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
              @foreach($videos as $item)
                <a href="{{ route('watch', $item->slug) }}"
                   class="group relative aspect-video bg-zinc-900 rounded-lg overflow-hidden border border-white/10 hover:border-white/35 transition block shadow-lg">
                  @if($item->backdrop_src || $item->poster_src)
                    <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}" loading="lazy"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                  @endif
                  <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent">
                    <h3 class="text-sm font-semibold truncate text-white">{{ $item->title }}</h3>
                    <span class="text-[11px] text-gray-300">
                      {{ collect([$item->category?->name, $item->duration])->filter()->implode(' • ') }}
                    </span>
                  </div>
                </a>
              @endforeach
            </div>

            @if($activeTab === 'videos' && method_exists($videos, 'links'))
              <div class="pt-4">{{ $videos->links() }}</div>
            @endif
          </section>
        @endif

        {{-- RÁDIOS --}}
        @if($hasRadios)
          <section class="space-y-4">
            @if($activeTab === 'todos')
              <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm md:text-base font-bold text-white flex items-center gap-2">
                  <span>Rádios</span>
                  <span class="text-xs font-normal text-gray-400">({{ number_format($counts['radios'], 0, ',', '.') }})</span>
                </h2>
                @if($counts['radios'] > $radios->count())
                  <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => 'radios'])) }}"
                     class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
                    Ver todas as rádios &rarr;
                  </a>
                @endif
              </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
              @foreach($radios as $station)
                @php
                  $stationImg = $station->cover_src ?: ($station->logo_src ?: $station->banner_src);
                @endphp
                <a href="{{ route('audio.show', $station->slug) }}"
                   class="group bg-zinc-900/90 rounded-xl overflow-hidden border border-white/10 hover:border-white/35 transition flex flex-col shadow-lg">
                  <div class="relative bg-zinc-950 overflow-hidden" style="aspect-ratio: 16 / 10;">
                    @if($stationImg)
                      <img src="{{ $stationImg }}" alt="{{ $station->name }}" loading="lazy"
                           class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                      <div class="w-full h-full flex items-center justify-center text-gray-500 text-xs font-bold">
                        RÁDIO
                      </div>
                    @endif
                    @if($station->is_live_enabled)
                      <span style="position:absolute;top:8px;left:8px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:9999px;background:rgba(16,185,129,0.9);color:#04120c;">
                        AO VIVO
                      </span>
                    @endif
                  </div>
                  <div class="p-3 space-y-1 flex-1">
                    <h3 class="text-sm font-semibold truncate text-white group-hover:text-red-400 transition">{{ $station->name }}</h3>
                    @if(filled($station->description))
                      <p class="text-[11px] text-gray-400 truncate">{{ $station->description }}</p>
                    @else
                      <p class="text-[11px] text-gray-400">Ouvir emissora</p>
                    @endif
                  </div>
                </a>
              @endforeach
            </div>

            @if($activeTab === 'radios' && method_exists($radios, 'links'))
              <div class="pt-4">{{ $radios->links() }}</div>
            @endif
          </section>
        @endif

        {{-- PLAYLISTS --}}
        @if($hasPlaylists)
          <section class="space-y-4">
            @if($activeTab === 'todos')
              <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm md:text-base font-bold text-white flex items-center gap-2">
                  <span>Playlists</span>
                  <span class="text-xs font-normal text-gray-400">({{ number_format($counts['playlists'], 0, ',', '.') }})</span>
                </h2>
                @if($counts['playlists'] > $playlists->count())
                  <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => 'playlists'])) }}"
                     class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
                    Ver todas as playlists &rarr;
                  </a>
                @endif
              </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
              @foreach($playlists as $playlist)
                @php
                  $trackCount = (int) ($playlist->published_tracks_count ?? 0);
                @endphp
                <a href="{{ route('playlists.show', $playlist->slug) }}"
                   class="group bg-zinc-900/90 rounded-xl overflow-hidden border border-white/10 hover:border-white/35 transition flex flex-col shadow-lg">
                  <div class="relative bg-zinc-950 overflow-hidden" style="aspect-ratio: 1 / 1;">
                    @if($playlist->cover_src)
                      <img src="{{ $playlist->cover_src }}" alt="{{ $playlist->title }}" loading="lazy"
                           class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                      <div class="w-full h-full flex items-center justify-center text-gray-500 text-xs font-bold">
                        PLAYLIST
                      </div>
                    @endif
                    <span style="position:absolute;bottom:8px;right:8px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:9999px;background:rgba(0,0,0,0.75);color:#fff;border:1px solid rgba(255,255,255,0.15);">
                      {{ $trackCount }} {{ $trackCount === 1 ? 'faixa' : 'faixas' }}
                    </span>
                  </div>
                  <div class="p-3 space-y-1 flex-1">
                    <h3 class="text-sm font-semibold truncate text-white group-hover:text-red-400 transition">{{ $playlist->title }}</h3>
                    @if(filled($playlist->description))
                      <p class="text-[11px] text-gray-400 truncate">{{ $playlist->description }}</p>
                    @else
                      <p class="text-[11px] text-gray-400">Playlist musical</p>
                    @endif
                  </div>
                </a>
              @endforeach
            </div>

            @if($activeTab === 'playlists' && method_exists($playlists, 'links'))
              <div class="pt-4">{{ $playlists->links() }}</div>
            @endif
          </section>
        @endif

        {{-- JORNAL DIGITAL --}}
        @if($hasEditions)
          <section class="space-y-4">
            @if($activeTab === 'todos')
              <div class="flex items-center justify-between gap-4">
                <h2 class="text-sm md:text-base font-bold text-white flex items-center gap-2">
                  <span>Jornal Digital</span>
                  <span class="text-xs font-normal text-gray-400">({{ number_format($counts['jornal'], 0, ',', '.') }})</span>
                </h2>
                @if($counts['jornal'] > $editions->count())
                  <a href="{{ route('search', array_filter(['q' => $query, 'tipo' => 'jornal'])) }}"
                     class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
                    Ver todas as edições &rarr;
                  </a>
                @endif
              </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
              @foreach($editions as $edition)
                <a href="{{ route('jornal.show', $edition->slug) }}"
                   class="group bg-zinc-900/90 rounded-xl overflow-hidden border border-white/10 hover:border-white/35 transition flex flex-col shadow-lg">
                  <div class="relative bg-zinc-950 overflow-hidden" style="aspect-ratio: 3 / 4;">
                    @if($edition->coverUrl())
                      <img src="{{ $edition->coverUrl() }}" alt="{{ $edition->displayTitle() }}" loading="lazy"
                           class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                      <div class="w-full h-full flex items-center justify-center text-gray-500 text-xs font-bold">
                        JORNAL
                      </div>
                    @endif
                    @if($edition->formattedDate())
                      <span style="position:absolute;top:8px;left:8px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:9999px;background:rgba(0,0,0,0.78);color:#fcd34d;border:1px solid rgba(245,158,11,0.35);">
                        {{ $edition->formattedDate() }}
                      </span>
                    @endif
                  </div>
                  <div class="p-3 space-y-1 flex-1">
                    <h3 class="text-sm font-semibold truncate text-white group-hover:text-red-400 transition">{{ $edition->displayTitle() }}</h3>
                    <p class="text-[11px] text-gray-400">
                      {{ $edition->pages_count }} {{ $edition->pages_count === 1 ? 'página' : 'páginas' }}
                    </p>
                  </div>
                </a>
              @endforeach
            </div>

            @if($activeTab === 'jornal' && method_exists($editions, 'links'))
              <div class="pt-4">{{ $editions->links() }}</div>
            @endif
          </section>
        @endif

      </div>
    @endif
  </main>
@endsection
