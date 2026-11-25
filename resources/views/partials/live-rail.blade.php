@php
  $liveItems = [];
  if (isset($liveVideos)) {
    if ($liveVideos instanceof \__PHP_Incomplete_Class) {
      $liveItems = json_decode(json_encode($liveVideos), true) ?? [];
    } elseif (is_array($liveVideos)) {
      $liveItems = $liveVideos;
    } elseif ($liveVideos instanceof \Traversable) {
      foreach ($liveVideos as $lv) {
        $liveItems[] = $lv;
      }
    } elseif (is_object($liveVideos) && method_exists($liveVideos, 'all')) {
      $liveItems = $liveVideos->all();
    }
  }
@endphp

@if(count($liveItems) > 0)
<section class="px-4 md:px-14 space-y-3">
  <div class="flex items-center gap-2.5">
    <span class="relative flex h-2.5 w-2.5">
      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-500 opacity-75"></span>
      <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-600"></span>
    </span>
    <h2 class="text-base md:text-lg font-bold text-white">Ao Vivo Agora</h2>
  </div>

  <div class="flex gap-3.5 overflow-x-auto no-scrollbar py-2 scroll-smooth">
    @foreach($liveItems as $rawItem)
      @php
        if ($rawItem instanceof \__PHP_Incomplete_Class) {
          $rawItem = json_decode(json_encode($rawItem), true) ?? [];
        }
        $item = is_array($rawItem) ? (object) $rawItem : $rawItem;
        if (! is_object($item) || empty($item->slug) || empty($item->title)) {
          continue;
        }
        $catObj = $item->category ?? null;
        if ($catObj instanceof \__PHP_Incomplete_Class) {
          $catObj = json_decode(json_encode($catObj), true) ?? [];
        }
        $catName = is_object($catObj) ? ($catObj->name ?? 'Ao Vivo') : (is_array($catObj) ? ($catObj['name'] ?? 'Ao Vivo') : 'Ao Vivo');
        $yearStr = '';
        if (!empty($item->created_at)) {
          if (is_object($item->created_at) && method_exists($item->created_at, 'format')) {
            $yearStr = $item->created_at->format('Y');
          } elseif (is_string($item->created_at)) {
            $yearStr = substr($item->created_at, 0, 4);
          }
        }
        $imgSrc = ($item->backdrop_src ?? null) ?: ($item->poster_src ?? null);
        $cardData = [
          'id' => $item->id ?? 0,
          'title' => $item->title,
          'logo' => $item->logo_src ?? null,
          'description' => ($item->description ?? null) ?: 'Transmissão ao vivo no Fluxo Streaming.',
          'watchUrl' => route('watch', $item->slug),
          'toggleUrl' => route('lists.toggle', $item->slug, false),
          'image' => $imgSrc,
          'previewSrc' => $item->preview_video_url ?? null,
          'youtubeId' => $item->youtube_id ?? null,
          'category' => $catName,
          'duration' => 'AO VIVO',
          'year' => $yearStr,
        ];
      @endphp
      <a href="{{ route('watch', $item->slug) }}"
         data-video="{{ json_encode($cardData) }}"
         class="video-card group relative flex-none w-64 md:w-72 aspect-video bg-zinc-900 rounded-lg overflow-hidden border border-red-500/40 hover:border-red-500 transition duration-200 shadow-lg">
        @if($imgSrc)
          <img src="{{ $imgSrc }}" alt="{{ $item->title }}"
               class="w-full h-full object-cover">
        @endif

        <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 bg-red-600 text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded shadow">
          <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
          AO VIVO
        </span>

        <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/95 via-black/60 to-transparent">
          <h3 class="text-sm font-semibold truncate text-white">{{ $item->title }}</h3>
          @if($catName)
            <span class="text-[11px] text-gray-300">{{ $catName }}</span>
          @endif
        </div>
      </a>
    @endforeach
  </div>
</section>
@endif