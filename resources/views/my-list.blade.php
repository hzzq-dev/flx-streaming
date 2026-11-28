<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Minha Lista — Fluxo Streaming</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#0a0a0c">
  <script src="https://cdn.tailwindcss.com"></script>
  @include('partials.tracking-head')
</head>
<body class="bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen">

  @php
    $isVip = auth()->check() && auth()->user()->isVipActive();
  @endphp

  <header class="sticky top-0 z-40 h-14 px-4 md:px-10 flex items-center justify-between border-b border-white/10 bg-[#0a0a0c]/95 backdrop-blur-md">
    <a href="{{ route('home') }}" class="text-sm text-gray-300 hover:text-white transition">&larr; Catálogo</a>
    @include('partials.brand-logo', ['size' => 'sm'])
    <div class="flex items-center gap-2">
      @if($isVip)
        <span class="hidden sm:inline text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2.5 py-1 rounded-full">
          VIP
        </span>
      @endif
      <a href="{{ route('search') }}" title="Buscar" aria-label="Buscar"
         class="w-9 h-9 rounded-full hover:bg-white/10 flex items-center justify-center text-gray-200 hover:text-white transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
      </a>
      @include('partials.notification-bell')

          <a href="{{ route('account.index') }}" class="text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-full transition">
        Minha Conta
      </a>
    </div>
  </header>

  <main class="max-w-[1400px] mx-auto px-4 md:px-10 py-8 space-y-12">
    <section>
      <div class="flex items-center justify-between gap-4 mb-4">
        <h1 class="text-2xl font-black">Favoritos</h1>
        <span class="text-xs text-gray-400">{{ $favorites->count() }} {{ $favorites->count() === 1 ? 'título' : 'títulos' }}</span>
      </div>

      @if($favorites->isEmpty())
        <p class="text-sm text-gray-400">Você ainda não adicionou nenhum vídeo aos favoritos.</p>
      @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
          @foreach($favorites as $video)
            <a href="{{ route('watch', $video->slug) }}" class="group rounded-xl overflow-hidden bg-white/[0.03] border border-white/10 hover:border-white/30 transition flex flex-col">
              <div class="aspect-[2/3] bg-zinc-900 overflow-hidden">
                @if($video->poster_src || $video->backdrop_src)
                  <img src="{{ $video->poster_src ?: $video->backdrop_src }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                @endif
              </div>
              <div class="p-2.5 space-y-0.5">
                <h2 class="text-xs font-bold text-white line-clamp-1 group-hover:text-red-400 transition">{{ $video->title }}</h2>
                @if($video->duration || $video->category)
                  <p class="text-[11px] text-gray-400 truncate">
                    {{ collect([$video->category?->name, $video->duration])->filter()->implode(' • ') }}
                  </p>
                @endif
              </div>
            </a>
          @endforeach
        </div>
      @endif
    </section>

    <section>
      <div class="flex items-center justify-between gap-4 mb-4">
        <h2 class="text-2xl font-black">Assistir Mais Tarde</h2>
        <span class="text-xs text-gray-400">{{ $watchLater->count() }} {{ $watchLater->count() === 1 ? 'título' : 'títulos' }}</span>
      </div>

      @if($watchLater->isEmpty())
        <p class="text-sm text-gray-400">Nenhum vídeo salvo em Assistir Mais Tarde.</p>
      @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
          @foreach($watchLater as $video)
            <a href="{{ route('watch', $video->slug) }}" class="group rounded-xl overflow-hidden bg-white/[0.03] border border-white/10 hover:border-white/30 transition flex flex-col">
              <div class="aspect-[2/3] bg-zinc-900 overflow-hidden">
                @if($video->poster_src || $video->backdrop_src)
                  <img src="{{ $video->poster_src ?: $video->backdrop_src }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                @endif
              </div>
              <div class="p-2.5 space-y-0.5">
                <h3 class="text-xs font-bold text-white line-clamp-1 group-hover:text-red-400 transition">{{ $video->title }}</h3>
                @if($video->duration || $video->category)
                  <p class="text-[11px] text-gray-400 truncate">
                    {{ collect([$video->category?->name, $video->duration])->filter()->implode(' • ') }}
                  </p>
                @endif
              </div>
            </a>
          @endforeach
        </div>
      @endif
    </section>
  </main>

  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
      });
    }
  </script>

</body>
</html>