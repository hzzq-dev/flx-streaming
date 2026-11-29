@auth
  @php
    $unreadCount = auth()->user()->unreadNotifications()->count();
    $recentNotifications = auth()->user()->notifications()->latest()->limit(10)->get();
  @endphp

  <div class="relative inline-block" data-notif-wrapper>
    <button type="button"
            data-notif-toggle
            aria-label="Notificações"
            class="relative inline-flex items-center justify-center w-8 h-8 rounded-full text-[#36322b] dark:text-gray-200 hover:text-[#24211c] dark:hover:text-white bg-[#efeae0] hover:bg-[#e5dfd2] dark:bg-white/10 dark:hover:bg-white/15 transition">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
      </svg>
      @if($unreadCount > 0)
        <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center leading-none">
          {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
      @endif
    </button>

    <div data-notif-panel
         class="hidden fixed inset-x-3 top-16 w-auto sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 rounded-xl bg-white dark:bg-[#1a1a1f] shadow-xl ring-1 ring-black/10 dark:ring-white/10 overflow-hidden z-50">
      <div class="flex items-center justify-between gap-2 px-4 py-2.5 border-b border-gray-200 dark:border-white/10">
        <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">Notificações</span>
        <div class="flex items-center gap-3">
          @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
              @csrf
              <button type="submit" class="text-[11px] font-medium text-amber-600 dark:text-amber-400 hover:underline">
                Marcar lidas
              </button>
            </form>
          @endif
          @if($recentNotifications->isNotEmpty())
            <form method="POST" action="{{ route('notifications.clearAll') }}">
              @csrf
              <button type="submit" class="text-[11px] font-medium text-red-600 dark:text-red-400 hover:underline">
                Limpar
              </button>
            </form>
          @endif
        </div>
      </div>

      <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-white/5">
        @forelse($recentNotifications as $notif)
          <form method="POST" action="{{ route('notifications.open', $notif->id) }}">
            @csrf
            <button type="submit" class="w-full text-left block px-4 py-3 hover:bg-gray-50 dark:hover:bg-white/5 transition {{ is_null($notif->read_at) ? 'bg-amber-50/60 dark:bg-amber-500/10' : '' }}">
            <div class="flex items-start justify-between gap-2">
              <p class="text-xs font-semibold text-gray-900 dark:text-white leading-snug">
                {{ $notif->data['title'] ?? 'Notificação' }}
              </p>
              @if(is_null($notif->read_at))
                <span class="mt-1 w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
              @endif
            </div>
            @if(!empty($notif->data['body']))
              <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5 line-clamp-2">
                {{ $notif->data['body'] }}
              </p>
            @endif
            <p class="text-[10px] text-gray-400 mt-1">
              {{ $notif->created_at->diffForHumans() }}
            </p>
          </button>
          </form>
        @empty
          <div class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
            Nenhuma notificação por enquanto.
          </div>
        @endforelse
      </div>
    </div>
  </div>

  @once
    <script>
      document.addEventListener('click', function (e) {
        const toggle = e.target.closest('[data-notif-toggle]');
        if (toggle) {
          const wrapper = toggle.closest('[data-notif-wrapper]');
          const panel = wrapper ? wrapper.querySelector('[data-notif-panel]') : null;
          if (panel) panel.classList.toggle('hidden');
          return;
        }
        if (!e.target.closest('[data-notif-wrapper]')) {
          document.querySelectorAll('[data-notif-panel]').forEach(p => p.classList.add('hidden'));
        }
      });
    </script>
  @endonce
@endauth
