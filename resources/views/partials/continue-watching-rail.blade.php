@if(isset($continueWatching) && $continueWatching->isNotEmpty())
<section id="continue-watching-section" class="px-4 md:px-14 space-y-3">
  <h2 class="text-base md:text-lg font-bold text-gray-100">Continuar assistindo</h2>

  <div id="continue-watching-list" class="flex gap-3.5 overflow-x-auto no-scrollbar py-2 scroll-smooth">
    @foreach($continueWatching as $progress)
      @php
        $item = $progress->video;
      @endphp
      @if($item)
      <div class="cw-card group relative flex-none w-64 md:w-72 aspect-video bg-zinc-900 rounded-lg overflow-hidden border border-white/10 hover:border-white/35 transition duration-200 shadow-lg">
        <a href="{{ route('watch', $item->slug) }}" class="block w-full h-full">
          @if($item->backdrop_src || $item->poster_src)
            <img src="{{ $item->backdrop_src ?: $item->poster_src }}" alt="{{ $item->title }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
          @endif

          <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/35 to-black/15"></div>

          <!-- Ícone de Play central no hover -->
          <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
            <span class="w-12 h-12 rounded-full bg-white/90 text-black flex items-center justify-center shadow-xl">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 fill-current ml-0.5" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            </span>
          </div>

          <!-- Título e tempo restante -->
          <div class="absolute inset-x-0 bottom-2 px-3 pb-1.5">
            <h3 class="text-sm font-semibold truncate text-white drop-shadow">{{ $item->title }}</h3>
            <p class="text-[11px] text-gray-300">{{ $progress->remaining_label }}</p>
          </div>

          <!-- Barra de progresso vermelha na base -->
          <div class="absolute inset-x-0 bottom-0 h-1 bg-white/25">
            <div class="h-full bg-red-600" style="width: {{ $progress->percent }}%;"></div>
          </div>
        </a>

        <!-- Botão X para remover da fila -->
        <button type="button"
                data-remove-url="{{ route('videos.progress.destroy', $item, false) }}"
                title="Remover de Continuar assistindo"
                class="cw-remove-btn absolute top-2 right-2 z-10 w-7 h-7 rounded-full bg-black/70 hover:bg-black text-gray-200 hover:text-white border border-white/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition cursor-pointer">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
      @endif
    @endforeach
  </div>
</section>

<script>
  (function () {
    const section = document.getElementById('continue-watching-section');
    const list = document.getElementById('continue-watching-list');
    if (!section || !list) return;

    const csrfToken = @json(csrf_token());

    list.querySelectorAll('.cw-remove-btn').forEach((btn) => {
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        e.stopPropagation();

        const card = btn.closest('.cw-card');
        btn.disabled = true;

        try {
          const res = await fetch(btn.dataset.removeUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
          });

          if (res.ok && card) {
            card.remove();
            if (!list.querySelector('.cw-card')) {
              section.remove();
            }
          }
        } catch (err) {
          btn.disabled = false;
        }
      });
    });
  })();
</script>
@endif