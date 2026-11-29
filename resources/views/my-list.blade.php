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

  @include('partials.navbar', ['darkOnly' => true])

  <main class="max-w-[1400px] mx-auto px-4 md:px-10 py-8 space-y-12">
    <section>
      <div class="flex items-center justify-between gap-4 mb-4">
        <h1 class="text-2xl font-black">Favoritos</h1>
        <span class="text-xs text-gray-400">{{ $favorites->count() }} {{ $favorites->count() === 1 ? 'título' : 'títulos' }}</span>
      </div>

      @if($favorites->isEmpty())
        <p class="text-sm text-gray-400">Você ainda não adicionou nenhum vídeo aos favoritos.</p>
      @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          @foreach($favorites as $video)
            <a href="{{ route('watch', $video->slug) }}" class="group rounded-xl overflow-hidden bg-white/[0.03] border border-white/10 hover:border-white/30 transition flex flex-col">
              <div class="aspect-video bg-zinc-900 overflow-hidden">
                @if($video->poster_src || $video->backdrop_src)
                  <img src="{{ $video->backdrop_src ?: $video->poster_src }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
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
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          @foreach($watchLater as $video)
            <a href="{{ route('watch', $video->slug) }}" class="group rounded-xl overflow-hidden bg-white/[0.03] border border-white/10 hover:border-white/30 transition flex flex-col">
              <div class="aspect-video bg-zinc-900 overflow-hidden">
                @if($video->poster_src || $video->backdrop_src)
                  <img src="{{ $video->backdrop_src ?: $video->poster_src }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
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