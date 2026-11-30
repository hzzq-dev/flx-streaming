@if (!empty($liveStations) && $liveStations->isNotEmpty())
    <section style="max-width:1280px; margin:0 auto; padding:24px 24px 8px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="display:inline-block; width:9px; height:9px; border-radius:999px; background:#e11d48;"></span>
                <h2 style="margin:0; font-size:20px; font-weight:800; color:#f3f4f6;">Rádios ao Vivo</h2>
            </div>
            <a href="{{ route('audio.index') }}" style="font-size:13px; font-weight:600; color:#fb7185; text-decoration:none;">
                Ver todas as emissoras →
            </a>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:16px;">
            @foreach ($liveStations as $station)
                @php
                    $currentProgram = method_exists($station, 'currentProgram') ? $station->currentProgram() : null;
                    $nextProgram = method_exists($station, 'nextProgram') ? $station->nextProgram() : null;
                    $liveTitle = $currentProgram
                        ? ($currentProgram->program_name . ' — ' . $station->name)
                        : ('Transmissão ao Vivo — ' . $station->name);
                    $playerCover = $station->logo_src ?: ($station->cover_src ?? '');
                @endphp
                <div style="background:#141821; border:1px solid rgba(255,255,255,0.08); border-radius:12px; padding:14px; display:flex; flex-direction:column; gap:10px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                            @if ($station->logo_src)
                                <img
                                    src="{{ $station->logo_src }}"
                                    alt="Logo {{ $station->name }}"
                                    style="width:36px; height:36px; border-radius:8px; object-fit:contain; background:#0f1117; border:1px solid rgba(255,255,255,0.08); padding:3px; flex-shrink:0;"
                                >
                            @endif
                            <strong style="font-size:16px; color:#f3f4f6; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                {{ $station->name }}
                            </strong>
                        </div>
                        <span style="font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:rgba(225,29,72,0.18); color:#fb7185; flex-shrink:0;">
                            AO VIVO
                        </span>
                    </div>

                    @if ($currentProgram)
                        @php $progPct = $currentProgram->progressPercent(); @endphp
                        <div style="font-size:12px; color:#fbbf24; font-weight:600; background:rgba(251,191,36,0.08); border:1px solid rgba(251,191,36,0.2); padding:6px 10px; border-radius:8px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:baseline; justify-content:space-between; gap:4px 8px;">
                                <span>
                                    <strong>{{ $currentProgram->program_name }}</strong>
                                    @if ($currentProgram->host_name)
                                        <span style="color:#d1d5db; font-weight:400;">— {{ $currentProgram->host_name }}</span>
                                    @endif
                                </span>
                                <span style="color:#9ca3af; font-weight:400; white-space:nowrap;">
                                    {{ substr((string) $currentProgram->start_time, 0, 5) }}–{{ substr((string) $currentProgram->end_time, 0, 5) }}
                                </span>
                            </div>
                            @php
  $rpTheme = \App\Models\SiteSetting::current()->theme();
  $rpEnabled = (bool) ($rpTheme['radio_progress_enabled'] ?? true);
  $rpHeight = max(2, min(10, (int) ($rpTheme['radio_progress_height'] ?? 4)));
  $rpColor = (!empty($rpTheme['radio_progress_use_station_color']) && !empty($station->accent_color))
      ? trim((string) $station->accent_color)
      : (filled($rpTheme['radio_progress_color'] ?? null) ? trim((string) $rpTheme['radio_progress_color']) : '#f59e0b');
@endphp
@if($rpEnabled)
  <div style="width:100%; height:{{ $rpHeight }}px; border-radius:9999px; background:rgba(148,163,184,0.28); overflow:hidden; margin-top:6px;" aria-hidden="true">
    <div class="js-program-progress"
         data-start="{{ substr((string) $currentProgram->start_time, 0, 5) }}"
         data-end="{{ substr((string) $currentProgram->end_time, 0, 5) }}"
         style="width:{{ $progPct }}%; height:100%; border-radius:9999px; background:{{ $rpColor }}; transition:width 0.5s ease;"></div>
  </div>
@endif
                        </div>
                    @endif

                    @if ($nextProgram)
                        <div style="font-size:11px; color:#9ca3af; display:flex; align-items:baseline; justify-content:space-between; gap:8px; padding:0 4px;">
                            <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                <strong style="color:#d1d5db;">A seguir:</strong>
                                {{ $nextProgram->program_name }}
                            </span>
                        </div>
                    @endif

                    <div style="margin-top:auto; display:flex; flex-wrap:wrap; gap:8px; padding-top:4px;">
                        <button
                            type="button"
                            class="js-play-audio"
                            style="display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 12px; border-radius:8px; border:none; font-weight:600; font-size:13px; cursor:pointer; background:#e11d48; color:#fff;"
                            data-kind="station"
                            data-id="{{ $station->id }}"
                            data-station-id="{{ $station->id }}"
                            data-station-name="{{ $station->name }}"
                            data-title="{{ $liveTitle }}"
                            data-audio-url="{{ $station->stream_url }}"
                            data-cover="{{ $playerCover }}"
                        >
                            ▶ Ouvir Ao Vivo
                        </button>

                                                <a
                            href="{{ route('audio.show', $station->slug) }}"
                            title="Ver programação e detalhes da emissora"
                            aria-label="Ver página da emissora {{ $station->name }}"
                            style="display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:9999px; background:rgba(255,255,255,0.1); color:#f3f4f6; text-decoration:none; font-weight:700; font-size:18px; line-height:1; flex-shrink:0;"
                        >
                            +
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif