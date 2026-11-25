@php
  $pollItems = [];
  if (isset($activePolls)) {
    if (is_array($activePolls)) {
      $pollItems = $activePolls;
    } elseif (is_object($activePolls) && method_exists($activePolls, 'all')) {
      $pollItems = $activePolls->all();
    }
  }
  $currentUserId = auth()->id();
@endphp

@if(count($pollItems) > 0)
  <section class="px-4 md:px-14 space-y-4" data-poll-container>
    @foreach($pollItems as $poll)
      @php
        $votedOptionId = $poll->userVotedOptionId($currentUserId, null);
        $hasVoted = $votedOptionId !== null;
        $showResults = $hasVoted || (bool) $poll->show_results_before_vote;
        $totalVotes = (int) $poll->options->sum('votes_count');
        $pollContext = $pollContext ?? 'home';
      @endphp

      <div class="poll-card rounded-2xl bg-[#141418] border border-white/10 p-5 sm:p-6 shadow-xl space-y-4"
           data-poll-id="{{ $poll->id }}"
           data-vote-url="{{ route('polls.vote', $poll, false) }}"
           data-show-results="{{ $poll->show_results_before_vote ? '1' : '0' }}"
           data-voted-option="{{ $votedOptionId ?? '' }}">

        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-red-400">
              <span class="w-2 h-2 rounded-full bg-red-500"></span>
              <span>
                @if($pollContext === 'live')
                  Enquete da Transmissão ao Vivo
                @elseif($pollContext === 'video')
                  Enquete do Vídeo
                @else
                  Enquete da Comunidade
                @endif
              </span>
            </div>
            <h3 class="text-base sm:text-lg font-extrabold text-white">
              {{ $poll->title }}
            </h3>
            @if($poll->description)
              <p class="text-xs sm:text-sm text-gray-300 leading-relaxed">
                {{ $poll->description }}
              </p>
            @endif
          </div>

          <span class="poll-total-badge text-xs font-semibold text-gray-300 bg-white/5 border border-white/10 px-3 py-1 rounded-full shrink-0">
            <span class="poll-total-count">{{ $totalVotes }}</span> {{ $totalVotes === 1 ? 'voto' : 'votos' }}
          </span>
        </div>

        <div class="poll-options space-y-2.5">
          @foreach($poll->options as $option)
            @php
              $optVotes = (int) $option->votes_count;
              $percent = $totalVotes > 0 ? round(($optVotes / $totalVotes) * 100, 1) : 0;
              $isSelected = (int) $votedOptionId === (int) $option->id;
            @endphp

            <button type="button"
                    data-option-id="{{ $option->id }}"
                    class="poll-option-btn group relative w-full text-left rounded-xl border px-4 py-3 overflow-hidden transition cursor-pointer {{ $isSelected ? 'border-red-500 bg-red-600/15' : 'border-white/10 bg-white/[0.03] hover:border-white/30 hover:bg-white/[0.06]' }}">

              <div class="poll-bar-fill absolute inset-y-0 left-0 transition-all duration-500 pointer-events-none {{ $isSelected ? 'bg-red-600/30' : 'bg-white/10' }}"
                   style="width: {{ $showResults ? $percent : 0 }}%; opacity: {{ $showResults ? '1' : '0' }};"></div>

              <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="poll-check-dot w-4 h-4 rounded-full border flex items-center justify-center text-[10px] shrink-0 {{ $isSelected ? 'border-red-400 bg-red-600 text-white' : 'border-gray-500 text-transparent' }}">
                    &#10003;
                  </span>
                  <span class="text-sm font-semibold text-white truncate">
                    {{ $option->label }}
                  </span>
                </div>

                <span class="poll-stat-text text-xs font-bold tabular-nums shrink-0 {{ $showResults ? 'text-gray-200' : 'hidden text-gray-200' }}">
                  <span class="poll-percent">{{ $percent }}%</span>
                  <span class="text-gray-400 font-normal">({{ $optVotes }})</span>
                </span>
              </div>
            </button>
          @endforeach
        </div>

        <p class="poll-feedback text-xs text-gray-400 min-h-[1rem]">
          @if($hasVoted)
            Você já votou nesta enquete.
          @elseif($poll->show_results_before_vote)
            Clique em uma opção para votar.
          @else
            Vote para ver a parcial das respostas.
          @endif
        </p>
      </div>
    @endforeach
  </section>

  <script>
    (function () {
      if (window.__fluxoPollsInitialized) return;
      window.__fluxoPollsInitialized = true;

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

      const getVisitorId = () => {
        try {
          let vid = localStorage.getItem('fluxo_vid');
          if (!vid) {
            vid = (window.crypto && crypto.randomUUID)
              ? crypto.randomUUID()
              : 'v_' + Math.random().toString(36).slice(2) + Date.now();
            localStorage.setItem('fluxo_vid', vid);
          }
          return vid;
        } catch (e) {
          return null;
        }
      };

      const renderPollResults = (card, results, feedbackMsg) => {
        if (!card || !results) return;

        const totalVotes = Number(results.total_votes || 0);
        const selectedId = Number(results.selected_option_id || 0);
        const options = Array.isArray(results.options) ? results.options : [];

        const totalCountEl = card.querySelector('.poll-total-count');
        const totalBadgeEl = card.querySelector('.poll-total-badge');
        if (totalCountEl) totalCountEl.textContent = String(totalVotes);
        if (totalBadgeEl && totalBadgeEl.lastChild) {
          totalBadgeEl.lastChild.textContent = ' ' + (totalVotes === 1 ? 'voto' : 'votos');
        }

        const optionMap = new Map(options.map((o) => [Number(o.id), o]));

        card.querySelectorAll('.poll-option-btn').forEach((btn) => {
          const optId = Number(btn.dataset.optionId);
          const optData = optionMap.get(optId);
          const isSelected = selectedId > 0 && optId === selectedId;
          const pct = optData ? Number(optData.percent || 0) : 0;
          const count = optData ? Number(optData.votes_count || 0) : 0;

          btn.classList.toggle('border-red-500', isSelected);
          btn.classList.toggle('bg-red-600/15', isSelected);
          btn.classList.toggle('border-white/10', !isSelected);
          btn.classList.toggle('bg-white/[0.03]', !isSelected);

          const bar = btn.querySelector('.poll-bar-fill');
          if (bar) {
            bar.style.opacity = '1';
            bar.style.width = pct + '%';
            bar.classList.toggle('bg-red-600/30', isSelected);
            bar.classList.toggle('bg-white/10', !isSelected);
          }

          const dot = btn.querySelector('.poll-check-dot');
          if (dot) {
            dot.classList.toggle('border-red-400', isSelected);
            dot.classList.toggle('bg-red-600', isSelected);
            dot.classList.toggle('text-white', isSelected);
            dot.classList.toggle('border-gray-500', !isSelected);
            dot.classList.toggle('text-transparent', !isSelected);
          }

          const statEl = btn.querySelector('.poll-stat-text');
          if (statEl) {
            statEl.classList.remove('hidden');
            const pctEl = statEl.querySelector('.poll-percent');
            if (pctEl) pctEl.textContent = pct + '%';
            const countSpan = statEl.querySelector('span:last-child');
            if (countSpan) countSpan.textContent = '(' + count + ')';
          }
        });

        const feedbackEl = card.querySelector('.poll-feedback');
        if (feedbackEl && feedbackMsg) {
          feedbackEl.textContent = feedbackMsg;
        }
      };

      document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.poll-option-btn');
        if (!btn) return;

        const card = btn.closest('.poll-card');
        if (!card || card.dataset.submitting === '1') return;

        const voteUrl = card.dataset.voteUrl;
        const optionId = Number(btn.dataset.optionId);
        if (!voteUrl || !optionId) return;

        card.dataset.submitting = '1';
        const feedbackEl = card.querySelector('.poll-feedback');
        if (feedbackEl) feedbackEl.textContent = 'Registrando voto...';

        try {
          const res = await fetch(voteUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              option_id: optionId,
              visitor_id: getVisitorId(),
            }),
          });

          const data = await res.json().catch(() => ({}));

          if (!res.ok) {
            if (feedbackEl) feedbackEl.textContent = data.message || 'Não foi possível computar o voto.';
            card.dataset.submitting = '0';
            return;
          }

          renderPollResults(card, data.results, data.message || 'Voto registrado!');
        } catch (err) {
          if (feedbackEl) feedbackEl.textContent = 'Erro de conexão ao enviar o voto.';
        }

        card.dataset.submitting = '0';
      });
    })();
  </script>
@endif