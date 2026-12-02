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

          $cardBg = trim((string) ($poll->card_bg_color ?? ''));
          $cardBorder = trim((string) ($poll->card_border_color ?? ''));
          $optBg = trim((string) ($poll->option_bg_color ?? ''));
          $optHoverBg = trim((string) ($poll->option_hover_bg_color ?? ''));
          $optText = trim((string) ($poll->option_text_color ?? ''));
          $barColor = trim((string) ($poll->progress_bar_color ?? ''));

          $cardStyleParts = [];
          if ($cardBg !== '') { $cardStyleParts[] = 'background-color:' . e($cardBg); }
          if ($cardBorder !== '') { $cardStyleParts[] = 'border-color:' . e($cardBorder); }
          $cardStyleAttr = $cardStyleParts !== [] ? ' style="' . implode(';', $cardStyleParts) . '"' : '';
        @endphp

        <div class="poll-card rounded-2xl bg-[#141418] border border-white/10 p-5 sm:p-6 shadow-xl space-y-4"{!! $cardStyleAttr !!}
             data-poll-id="{{ $poll->id }}"
             data-vote-url="{{ route('polls.vote', $poll, false) }}"
             data-csrf-token="{{ csrf_token() }}"
             data-show-results="{{ $poll->show_results_before_vote ? '1' : '0' }}"
             data-voted-option="{{ $votedOptionId ?? '' }}">

          @if($optHoverBg !== '')
            <style>
              .poll-card[data-poll-id="{{ $poll->id }}"] .poll-option-btn:hover {
                background-color: {{ e($optHoverBg) }} !important;
              }
            </style>
          @endif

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
              <h3 class="text-base sm:text-lg font-extrabold text-white"{!! $optText !== '' ? ' style="color:' . e($optText) . ';"' : '' !!}>
                {{ $poll->title }}
              </h3>
              @if($poll->description)
                <p class="text-xs sm:text-sm text-gray-300 leading-relaxed"{!! $optText !== '' ? ' style="color:' . e($optText) . ';opacity:0.8;"' : '' !!}>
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
                $optImgUrl = method_exists($option, 'imageUrl') ? $option->imageUrl() : null;

                $btnStyleParts = [];
                if ($isSelected && $optHoverBg !== '') {
                  $btnStyleParts[] = 'background-color:' . e($optHoverBg);
                } elseif (! $isSelected && $optBg !== '') {
                  $btnStyleParts[] = 'background-color:' . e($optBg);
                }
                if ($isSelected && $barColor !== '') {
                  $btnStyleParts[] = 'border-color:' . e($barColor);
                } elseif ($cardBorder !== '') {
                  $btnStyleParts[] = 'border-color:' . e($cardBorder);
                }
                $btnStyleAttr = $btnStyleParts !== [] ? ' style="' . implode(';', $btnStyleParts) . '"' : '';

                $barBgStyle = $barColor !== ''
                  ? 'background-color:' . e($barColor) . ';opacity:' . ($showResults ? ($isSelected ? '0.45' : '0.25') : '0') . ';'
                  : 'opacity:' . ($showResults ? '1' : '0') . ';';

                $labelStyleAttr = $optText !== '' ? ' style="color:' . e($optText) . ';"' : '';
              @endphp

              <button type="button"
                      data-option-id="{{ $option->id }}"{!! $btnStyleAttr !!}
                      class="poll-option-btn group relative w-full text-left rounded-xl border px-4 py-3 overflow-hidden transition cursor-pointer {{ $isSelected ? 'border-red-500 bg-red-600/15' : 'border-white/10 bg-white/[0.03] hover:border-white/30 hover:bg-white/[0.06]' }}">

                <div class="poll-bar-fill absolute inset-y-0 left-0 transition-all duration-500 pointer-events-none {{ $isSelected ? 'bg-red-600/30' : 'bg-white/10' }}"
                     style="width: {{ $showResults ? $percent : 0 }}%; {{ $barBgStyle }}"></div>

                <div class="relative z-10 flex items-center justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <span class="poll-check-dot w-4 h-4 rounded-full border flex items-center justify-center text-[10px] shrink-0 {{ $isSelected ? 'border-red-400 bg-red-600 text-white' : 'border-gray-500 text-transparent' }}">
                      &#10003;
                    </span>
                    @if($optImgUrl)
                      <img src="{{ $optImgUrl }}"
                           alt="{{ $option->label }}"
                           class="w-12 h-12 sm:w-14 sm:h-14 rounded-lg object-cover border border-white/15 shrink-0">
                    @endif
                    <span class="text-sm font-semibold text-white truncate"{!! $labelStyleAttr !!}>
                      {{ $option->label }}
                    </span>
                  </div>

                  <span class="poll-stat-text text-xs font-bold tabular-nums shrink-0 {{ $showResults ? 'text-gray-200' : 'hidden text-gray-200' }}"{!! $labelStyleAttr !!}>
                    <span class="poll-percent">{{ $percent }}%</span>
                    <span class="opacity-70 font-normal">({{ $optVotes }})</span>
                  </span>
                </div>
              </button>
            @endforeach
          </div>

          <p class="poll-feedback text-xs text-gray-400 min-h-[1rem]"{!! $optText !== '' ? ' style="color:' . e($optText) . ';opacity:0.75;"' : '' !!}>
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

  @once
  <script src="{{ asset('js/poll-voting.js') }}?v={{ filemtime(public_path('js/poll-voting.js')) }}" defer></script>
@endonce
@endif