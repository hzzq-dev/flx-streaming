@extends('layouts.app', ['showHubMenu' => true])

@section('title', 'Playlists — Fluxo Streaming')
@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen flex flex-col')

@section('content')
  <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 md:px-10 py-8 space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-white/10 pb-5">
      <div>
        <p class="text-xs font-bold uppercase tracking-widest text-red-500">Fluxo Áudio</p>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white mt-1">Playlists</h1>
        <p class="text-sm text-zinc-400 mt-1">Seleções musicais contínuas para ouvir direto no Fluxo.</p>
      </div>
    </div>

    @if($playlists->isEmpty())
      <div class="rounded-2xl bg-zinc-900/60 border border-white/10 p-10 text-center space-y-2">
        <p class="text-base font-semibold text-zinc-200">Nenhuma playlist publicada ainda.</p>
        <p class="text-xs text-zinc-400">Em breve novas seleções musicais estarão disponíveis por aqui.</p>
      </div>
    @else
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
        @foreach($playlists as $pl)
          <a href="{{ route('playlists.show', $pl->slug) }}"
             class="group rounded-2xl bg-zinc-900/70 hover:bg-zinc-900 border border-white/10 hover:border-white/20 p-3.5 transition flex flex-col">
            <div class="relative aspect-square rounded-xl overflow-hidden bg-zinc-800 mb-3 shadow-lg">
              @if($pl->cover_src)
                <img src="{{ $pl->cover_src }}" alt="{{ $pl->title }}" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
              @else
                <div class="w-full h-full flex items-center justify-center"
                     style="background: linear-gradient(135deg, {{ $pl->accent_color ?: '#e50914' }}55, #18181b);">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-white/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z" />
                  </svg>
                </div>
              @endif
              <span class="absolute bottom-2.5 right-2.5 w-10 h-10 rounded-full bg-red-600 text-white flex items-center justify-center shadow-xl opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 ml-0.5" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M8 5v14l11-7z"/>
                </svg>
              </span>
            </div>

            <h2 class="text-sm font-bold text-white truncate">{{ $pl->title }}</h2>
            <p class="text-xs text-zinc-400 line-clamp-2 mt-1 flex-1">{{ $pl->description ?: 'Playlist oficial Fluxo' }}</p>

            <div class="flex items-center justify-between gap-2 mt-3 pt-2.5 border-t border-white/10 text-[11px] text-zinc-400">
              <span>{{ $pl->tracks_count }} {{ $pl->tracks_count === 1 ? 'faixa' : 'faixas' }}</span>
              @if($pl->tracks_count > 0 && $pl->ai_tracks_count === $pl->tracks_count)
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-semibold">100% IA</span>
              @elseif($pl->ai_tracks_count > 0)
                <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300 border border-sky-500/30 font-semibold">Contém IA</span>
              @endif
            </div>
          </a>
        @endforeach
      </div>
    @endif
  </main>
@endsection