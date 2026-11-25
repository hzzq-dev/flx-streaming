<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $series->title }} — Fluxo Streaming</title>
  @php
    $heroImage = $series->backdrop_src ?: $series->poster_src ?: $firstEpisode?->backdrop_src;
    $ogDesc = \Illuminate\Support\Str::limit(strip_tags($series->description ?: "Assista a todos os episódios de {$series->title} no Fluxo Streaming."), 155);
    $seriesSchema = array_filter([
      '@context' => 'https://schema.org',
      '@type' => 'TVSeries',
      'name' => $series->title,
      'description' => $ogDesc,
      'image' => $heroImage ?: null,
      'numberOfSeasons' => $seasons->count(),
      'numberOfEpisodes' => $episodes->count(),
      'url' => route('series.show', $series->slug),
    ]);
  @endphp
  <meta property="og:type" content="video.tv_show">
  <meta property="og:site_name" content="Fluxo Streaming">
  <meta property="og:title" content="{{ $series->title }} — Fluxo Streaming">
  <meta property="og:description" content="{{ $ogDesc }}">
  <meta property="og:url" content="{{ route('series.show', $series->slug) }}">
  @if($heroImage)
    <meta property="og:image" content="{{ $heroImage }}">
    <meta name="twitter:card" content="summary_large_image">
  @endif

  <script type="application/ld+json">{!! json_encode($seriesSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#0a0a0c">
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script src="https://cdn.tailwindcss.com"></script>
  @include('partials.tracking-head')
</head>
<body class="bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen">

  <!-- Navbar -->
  <header class="sticky top-0 z-40 h-14 px-4 md:px-10 flex items-center justify-between border-b border-white/10 bg-[#0a0a0c]/95 backdrop-blur-md">
    <a href="{{ route('home') }}" class="text-sm text-gray-300 hover:text-white transition">
      &larr; Voltar ao catálogo
    </a>
    <a href="{{ route('home') }}" class="text-lg font-black tracking-wider text-red-600">FLUXO</a>
    <div class="flex items-center gap-2">
      <a href="{{ route('search') }}" title="Buscar" aria-label="Buscar"
         class="w-9 h-9 rounded-full hover:bg-white/10 flex items-center justify-center text-gray-200 hover:text-white transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
      </a>
      @auth
        <a href="{{ route('my-list') }}" class="hidden sm:inline text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-full transition">
          Minha Lista
        </a>
        <a href="{{ route('account.index') }}" class="text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-full transition">
          Minha Conta
        </a>
      @else
        <a href="{{ route('login') }}" class="text-xs font-semibold text-gray-200 hover:text-white bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-full transition">
          Entrar
        </a>
      @endauth
    </div>
  </header>

  <!-- Hero da Série -->
  <section class="relative w-full min-h-[340px] md:min-h-[420px] flex items-end overflow-hidden border-b border-white/10">
    @if($heroImage)
      <img src="{{ $heroImage }}" alt="{{ $series->title }}"
           class="absolute inset-0 w-full h-full object-cover object-center opacity-50">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-[#0a0a0c] via-[#0a0a0c]/70 to-black/30"></div>

    <div class="relative z-10 max-w-[1400px] w-full mx-auto px-4 md:px-10 py-10 space-y-4">
      <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-gray-300">
        <span class="bg-red-600 text-white uppercase tracking-wider px-2 py-0.5 rounded text-[10px] font-bold">Série</span>
        <span>{{ $seasons->count() }} {{ $seasons->count() === 1 ? 'temporada' : 'temporadas' }}</span>
        <span>&bull;</span>
        <span>{{ $episodes->count() }} {{ $episodes->count() === 1 ? 'episódio' : 'episódios' }}</span>
      </div>

      <h1 class="text-3xl md:text-5xl font-black tracking-tight text-white max-w-3xl">
        {{ $series->title }}
      </h1>

      @if($series->description)
        <p class="text-sm md:text-base text-gray-300 max-w-2xl leading-relaxed">
          {{ $series->description }}
        </p>
      @endif

      @if($firstEpisode)
        <div class="pt-2">
          <a href="{{ route('watch', $firstEpisode->slug) }}"
             class="inline-flex items-center gap-2 bg-white hover:bg-gray-200 text-black font-bold text-sm px-6 py-3 rounded-full transition shadow-lg">
            <span>&#9654;</span>
            <span>Assistir Episódio {{ $firstEpisode->episode_number ?: 1 }}</span>
          </a>
        </div>
      @endif
    </div>
  </section>

  <!-- Abas de Temporadas e Grade de Episódios -->
  <main class="max-w-[1400px] mx-auto px-4 md:px-10 py-8 space-y-6">
    @if($seasons->count() > 1)
      <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($seasons->keys() as $idx => $seasonNum)
          <button type="button"
                  data-season-tab="{{ $seasonNum }}"
                  class="season-tab-btn shrink-0 text-xs font-bold px-4 py-2 rounded-full border transition cursor-pointer {{ $idx === 0 ? 'bg-red-600 border-red-500 text-white' : 'bg-white/5 border-white/15 text-gray-300 hover:text-white' }}">
            Temporada {{ $seasonNum }}
          </button>
        @endforeach
      </div>
    @endif

    @forelse($seasons as $seasonNum => $seasonEpisodes)
      <div data-season-panel="{{ $seasonNum }}" class="season-panel grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 {{ $loop->first ? '' : 'hidden' }}">
        @foreach($seasonEpisodes as $ep)
          <a href="{{ route('watch', $ep->slug) }}"
             class="group bg-white/[0.03] border border-white/10 hover:border-white/30 rounded-xl overflow-hidden transition flex flex-col">
            <div class="relative aspect-video bg-zinc-900 overflow-hidden">
              @if($ep->backdrop_src || $ep->poster_src)
                <img src="{{ $ep->backdrop_src ?: $ep->poster_src }}" alt="{{ $ep->title }}"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
              @endif
              @if($ep->duration)
                <span class="absolute bottom-2 right-2 bg-black/80 text-white text-[11px] font-semibold px-2 py-0.5 rounded">
                  {{ $ep->duration }}
                </span>
              @endif
            </div>
            <div class="p-3.5 space-y-1 flex-1">
              <p class="text-[11px] font-bold uppercase tracking-wider text-red-400">
                @if($ep->episode_number)
                  Episódio {{ $ep->episode_number }}
                @else
                  Episódio
                @endif
              </p>
              <h2 class="text-sm font-bold text-white group-hover:text-red-400 transition line-clamp-1">
                {{ $ep->title }}
              </h2>
              @if($ep->description)
                <p class="text-xs text-gray-400 line-clamp-2">{{ $ep->description }}</p>
              @endif
            </div>
          </a>
        @endforeach
      </div>
    @empty
      <p class="text-sm text-gray-400 py-8">Nenhum episódio publicado nesta série ainda.</p>
    @endforelse
  </main>

  <script>
    (function () {
      const tabs = document.querySelectorAll('.season-tab-btn');
      const panels = document.querySelectorAll('.season-panel');
      if (tabs.length <= 1) return;

      tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
          const target = btn.dataset.seasonTab;
          tabs.forEach((t) => {
            const active = t.dataset.seasonTab === target;
            t.classList.toggle('bg-red-600', active);
            t.classList.toggle('border-red-500', active);
            t.classList.toggle('text-white', active);
            t.classList.toggle('bg-white/5', !active);
            t.classList.toggle('border-white/15', !active);
            t.classList.toggle('text-gray-300', !active);
          });
          panels.forEach((p) => {
            p.classList.toggle('hidden', p.dataset.seasonPanel !== target);
          });
        });
      });
    })();
  </script>

</body>
</html>