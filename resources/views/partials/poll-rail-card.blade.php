@php
  $currentUserId = auth()->id();
  $votedOptionId = $poll->userVotedOptionId($currentUserId, null);
  $hasVoted = $votedOptionId !== null;
  $showResults = $hasVoted || (bool) $poll->show_results_before_vote;
  $totalVotes = (int) $poll->options->sum('votes_count');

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

<div class="poll-card flex-none w-64 md:w-72 aspect-video rounded-lg bg-[#141418] border border-white/15 p-3 flex flex-col justify-between overflow-hidden shadow-md dark:shadow-lg relative"{!! $cardStyleAttr !!}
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

  <div class="flex items-start justify-between gap-2 min-w-0">
    <div class="min-w-0">
      <div class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-red-400">
        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
        <span>Enquete</span>
      </div>
      <h3 class="text-xs sm:text-[13px] font-bold text-white leading-snug line-clamp-2 mt-0.5"{!! $optText !== '' ? ' style="color:' . e($optText) . ';"' : '' !!}>
        {{ $poll->title }}
      </h3>
    </div>

    <span class="poll-total-badge text-[10px] font-semibold text-gray-300 bg-white/5 border border-white/10 px-2 py-0.5 rounded-full shrink-0">
      <span class="poll-total-count">{{ $totalVotes }}</span> {{ $totalVotes === 1 ? 'voto' : 'votos' }}
    </span>
  </div>

  <div class="poll-options space-y-1.5 overflow-y-auto no-scrollbar my-1">
    @foreach($poll->options as $option)
      @php
        $optVotes = (int) $option->votes_count;
        $percent = $totalVotes > 0 ? round(($optVotes / $totalVotes) * 100, 1) : 0;
        $isSelected = (int) $votedOptionId === (int) $option->id;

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
              class="poll-option-btn group relative w-full text-left rounded-md border px-2.5 py-1.5 overflow-hidden transition cursor-pointer {{ $isSelected ? 'border-red-500 bg-red-600/15' : 'border-white/10 bg-white/[0.04] hover:border-white/30 hover:bg-white/[0.08]' }}">

        <div class="poll-bar-fill absolute inset-y-0 left-0 transition-all duration-500 pointer-events-none {{ $isSelected ? 'bg-red-600/30' : 'bg-white/10' }}"
             style="width: {{ $showResults ? $percent : 0 }}%; {{ $barBgStyle }}"></div>

        <div class="relative z-10 flex items-center justify-between gap-2">
          <span class="text-[11px] font-semibold text-white truncate"{!! $labelStyleAttr !!}>
            {{ $option->label }}
          </span>
          <span class="poll-stat-text text-[10px] font-bold tabular-nums shrink-0 {{ $showResults ? 'text-gray-200' : 'hidden text-gray-200' }}"{!! $labelStyleAttr !!}>
            <span class="poll-percent">{{ $percent }}%</span>
          </span>
        </div>
      </button>
    @endforeach
  </div>

  <p class="poll-feedback text-[10px] text-gray-400 truncate"{!! $optText !== '' ? ' style="color:' . e($optText) . ';opacity:0.75;"' : '' !!}>
    @if($hasVoted)
      Voto registrado.
    @elseif($poll->show_results_before_vote)
      Clique para votar.
    @else
      Vote para ver o resultado.
    @endif
  </p>
</div>

@once
  <script src="{{ asset('js/poll-voting.js') }}?v={{ filemtime(public_path('js/poll-voting.js')) }}" defer></script>
@endonce
