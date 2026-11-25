@if(isset($seriesEpisodes) && $seriesEpisodes->count() > 1)
  @php
    $bySeason = $seriesEpisodes->groupBy(fn ($ep) => $ep->season_number ?: 1);
  @endphp

  <section class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-lg font-bold text-white">
        @if($video->series)
          <a href="{{ route('series.show', $video->series->slug) }}" class="hover:text-red-400 transition">
            {{ $video->series->title }} &rsaquo;
          </a>
        @else
          Episódios
        @endif
      </h2>
      <span class="text-xs text-gray-400">
        {{ $seriesEpisodes->count() }} episódios
      </span>
    </div>

    @foreach($bySeason as $season => $episodes)
      <div class="space-y-2.5">
        @if($bySeason->count() > 1)
          <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">
            Temporada {{ $season }}
          </h3>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
          @foreach($episodes as $ep)
            @php $isCurrent = $ep->id === $video->id; @endphp
            <a href="{{ route('watch', $ep->slug) }}"
               class="flex items-center gap-3 p-2.5 rounded-xl border transition {{ $isCurrent ? 'bg-red-600/15 border-red-500/60' : 'bg-white/[0.03] border-white/10 hover:border-white/30' }}">
              <div class="relative w-28 aspect-video rounded-lg overflow-hidden bg-zinc-900 shrink-0">
                @if($ep->backdrop_src || $ep->poster_src)
                  <img src="{{ $ep->backdrop_src ?: $ep->poster_src }}" alt="{{ $ep->title }}"
                       class="w-full h-full object-cover">
                @endif
                @if($isCurrent)
                  <span class="absolute bottom-1 left-1 bg-red-600 text-white text-[9px] font-bold uppercase px-1.5 py-0.5 rounded">
                    Assistindo
                  </span>
                @endif
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold text-gray-400">
                  @if($ep->episode_number)
                    Episódio {{ $ep->episode_number }}
                  @endif
                  @if($ep->duration)
                    &bull; {{ $ep->duration }}
                  @endif
                </p>
                <p class="text-sm font-semibold text-white truncate">{{ $ep->title }}</p>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    @endforeach
  </section>
@endif