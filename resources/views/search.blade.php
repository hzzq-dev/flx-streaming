<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $query !== '' ? "Busca: {$query} — Fluxo Streaming" : 'Buscar — Fluxo Streaming' }}</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>
  @include('partials.tracking-head')
</head>
<body class="bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen flex flex-col">

  <!-- Navbar -->
  <header class="sticky top-0 z-40 bg-[#0a0a0c]/95 backdrop-blur-md border-b border-white/10">
    <div class="max-w-[1600px] mx-auto px-4 md:px-10 py-3.5 flex items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        <a href="{{ route('home') }}" class="text-2xl font-black tracking-wider text-red-600 shrink-0">FLUXO</a>
        <a href="{{ route('home') }}" class="hidden sm:inline-flex text-xs font-semibold text-gray-300 hover:text-white transition">
          &larr; Início
        </a>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        @auth
          <a href="{{ route('account.index') }}"
             class="text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3.5 py-1.5 rounded-full transition">
            Minha Conta
          </a>
        @else
          <a href="{{ route('login') }}"
             class="text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3.5 py-1.5 rounded-full transition">
            Entrar
          </a>
          <a href="{{ route('register') }}"
             class="text-xs font-bold text-white bg-red-600 hover:bg-red-500 px-3.5 py-1.5 rounded-full transition">
            Criar conta
          </a>
        @endauth
      </div>
    </div>
  </header>
@include('partials.hub-menu')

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
        <input type="search" name="q" value="{{ $query }}" autofocus
               placeholder="Buscar por título, sinopse ou categoria..."
               class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 rounded-full pl-12 pr-28 py-3 text-sm text-white placeholder-gray-400 focus:outline-none transition">
        <button type="submit"
                class="absolute right-1.5 bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-5 py-2 rounded-full transition cursor-pointer">
          Buscar
        </button>
      </div>
    </form>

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

</body>
</html>