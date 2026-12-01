@extends('layouts.app', ['showHubMenu' => true])

@section('title', $query !== '' ? "Busca: {$query} — Fluxo Streaming" : 'Buscar — Fluxo Streaming')
@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen flex flex-col')

@section('content')

  <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 md:px-10 py-8 space-y-6">
    <!-- Formulário de Busca -->
    <form method="GET" action="{{ route('search') }}" class="max-w-2xl space-y-3">
      @if($selectedCategory !== '')
        <input type="hidden" name="categoria" value="{{ $selectedCategory }}">
      @endif

      <div class="relative flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400 absolute left-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
        <input id="flx-search-input" type="search" name="q" value="{{ $query }}" autofocus autocomplete="off"
               placeholder="Buscar por título, sinopse ou categoria..."
               class="relative z-10 w-full bg-zinc-900 border border-white/15 focus:border-red-500 rounded-full pl-12 pr-28 py-3 text-sm text-white placeholder-gray-400 focus:outline-none transition">
        <button type="submit"
                class="absolute right-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-5 py-2 rounded-full transition cursor-pointer">
          Buscar
        </button>
      </div>
    </form>

    <div id="flx-autocomplete-dropdown"
         class="hidden max-w-2xl rounded-2xl border border-white/15 shadow-2xl overflow-hidden"
         style="position: relative; z-index: 20; background-color: #12141a; margin-top: 0.5rem;"
         role="listbox"
         aria-label="Sugestões de vídeos">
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

        function renderItems(items) {
          if (!Array.isArray(items) || items.length === 0) {
            list.innerHTML = '<div class="px-4 py-3 text-xs text-zinc-400">Nenhum vídeo encontrado.</div>';
            dropdown.classList.remove('hidden');
            return;
          }

          list.innerHTML = items.map((item) => {
            const url = escapeHtml(item.url);
            const poster = escapeHtml(item.poster);
            const title = escapeHtml(item.title);
            const category = escapeHtml(item.category);

            return `
              <a href="${url}" class="group flex items-center gap-3 p-2 rounded-xl hover:bg-white/[0.07] transition text-left">
                <img src="${poster}" alt="${title}" loading="lazy" class="w-16 h-9 object-cover rounded-md bg-zinc-900 shrink-0 border border-white/10">
                <div class="min-w-0 flex-1 leading-snug">
                  <p class="text-xs sm:text-sm font-medium text-zinc-100 group-hover:text-white truncate">${title}</p>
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

          const params = new URLSearchParams({ q: term });
          if (selectedCategory) {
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
          }, 300);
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

    <!-- Filtro por Categorias -->
    @if($categories->isNotEmpty())
      <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <a href="{{ route('search', array_filter(['q' => $query])) }}"
           class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full border transition {{ $selectedCategory === '' ? 'bg-white text-black border-white' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/15' }}">
          Todas
        </a>
        @foreach($categories as $cat)
          <a href="{{ route('search', array_filter(['q' => $query, 'categoria' => $cat->slug])) }}"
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
          Explorar catálogo
        @endif
        <span class="text-xs font-normal text-gray-400 ml-1.5">({{ $videos->total() }})</span>
      </h1>

      @if($query !== '' || $selectedCategory !== '')
        <a href="{{ route('search') }}" class="text-xs font-semibold text-red-400 hover:text-red-300 transition">
          Limpar filtros
        </a>
      @endif
    </div>

    <!-- Grade de Vídeos -->
    @if($videos->count() > 0)
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
        @foreach($videos as $item)
          <a href="{{ route('watch', $item->slug) }}"
             class="group relative aspect-video bg-zinc-900 rounded-lg overflow-hidden border border-white/10 hover:border-white/35 transition block shadow-lg">
            @if($item->backdrop_src || $item->poster_src)
              <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}"
                   class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            @endif
            <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent">
              <h2 class="text-sm font-semibold truncate text-white">{{ $item->title }}</h2>
              <span class="text-[11px] text-gray-300">
                {{ collect([$item->category?->name, $item->duration])->filter()->implode(' • ') }}
              </span>
            </div>
          </a>
        @endforeach
      </div>

      <div class="pt-4">
        {{ $videos->links() }}
      </div>
    @else
      <div class="py-16 text-center space-y-3">
        <p class="text-base font-semibold text-gray-200">Nenhum vídeo encontrado.</p>
        <p class="text-sm text-gray-400">Tente buscar por outro termo ou limpar os filtros de categoria.</p>
        <a href="{{ route('search') }}"
           class="inline-flex items-center bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-4 py-2 rounded-full transition">
          Ver todo o catálogo
        </a>
      </div>
    @endif
  </main>
@endsection
