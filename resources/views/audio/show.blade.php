@extends('layouts.app', ['includeThemeStyles' => true])

@section('title', $station->name . ' — ' . ($settings->site_name ?? 'Fluxo'))
@section('body_class', '')

@push('meta')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@if ($showAds && filled($settings->ads_head_code))
        {!! $settings->ads_head_code !!}
    @endif
@endpush


@push('styles')
<style>
        .flx-nav { display:flex; align-items:center; justify-content:space-between; padding:16px 24px; background:#0f1117; border-bottom:1px solid rgba(255,255,255,0.08); position:sticky; top:0; z-index:40; }
        .flx-nav a { color:#e5e7eb; text-decoration:none; font-weight:600; margin-left:18px; font-size:14px; }
        .flx-nav a:hover { color:#fff; }
        .flx-container { max-width:1240px; margin:0 auto; padding:28px 20px; }
        .flx-hero-full { position:relative; width:100%; overflow:hidden; background:linear-gradient(135deg, #141821 0%, #0f131c 100%); border-bottom:1px solid rgba(255,255,255,0.08); color:#ffffff !important; }
        .flx-hero-full h1, .flx-hero-full .flx-hero-desc, .flx-hero-full .flx-hero-next, .flx-hero-full .flx-hero-next strong { color:#ffffff !important; }
        .flx-hero-full.has-banner h1, .flx-hero-full.has-banner .flx-hero-desc, .flx-hero-full.has-banner .flx-hero-next { text-shadow:0 1px 4px rgba(0,0,0,0.65); }
        .flx-hero-bg { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; object-position:center; z-index:0; }
        .flx-hero-overlay { position:absolute; inset:0; background:linear-gradient(90deg, rgba(11,13,18,0.95) 0%, rgba(11,13,18,0.84) 58%, rgba(11,13,18,0.50) 100%); z-index:1; }
        .flx-hero-inner { position:relative; z-index:2; max-width:1240px; margin:0 auto; padding:36px 20px; display:flex; flex-wrap:wrap; gap:24px; align-items:center; }
        .flx-hero-cover { width:150px; height:150px; border-radius:14px; object-fit:cover; background:#1f2430; flex-shrink:0; box-shadow:0 12px 30px rgba(0,0,0,0.45); }
        .flx-badge-live { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; background:rgba(15,19,28,0.82) !important; backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); border:1px solid rgba(244,63,94,0.6); color:#ffffff !important; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:10px; }
        .flx-dot { width:7px; height:7px; border-radius:50%; background:#f43f5e; display:inline-block; animation:flxPulse 1.4s infinite; }
        @keyframes flxPulse { 0%,100% { opacity:1; } 50% { opacity:0.35; } }
        .flx-now-box { display:inline-flex; flex-wrap:wrap; align-items:center; gap:8px; padding:10px 14px; border-radius:10px; background:rgba(12,15,22,0.88) !important; backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); box-shadow:0 8px 24px rgba(0,0,0,0.4); color:#ffffff !important; font-size:13px; margin:0 0 16px; }
        .flx-now-box strong, .flx-now-box span { color:#ffffff !important; }
        .flx-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:11px 18px; border-radius:10px; border:none; font-weight:700; font-size:13px; cursor:pointer; transition:opacity .2s; }
        .flx-btn:hover { opacity:0.9; }
        .flx-btn-live { background:#e11d48; color:#fff; }
        .flx-btn-sec { background:rgba(255,255,255,0.1); color:#fff; }

        .flx-ad-banner { margin-bottom:24px; padding:12px; border-radius:14px; background:#121620; border:1px solid rgba(255,255,255,0.06); text-align:center; overflow:hidden; }
        .flx-ad-label { display:block; font-size:10px; text-transform:uppercase; letter-spacing:0.08em; color:#6b7280; margin-bottom:8px; }

        .flx-grid { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start; }
        @media (max-width: 960px) { .flx-grid { grid-template-columns:1fr; } }

        .flx-card { background:#141821; border:1px solid rgba(255,255,255,0.08); border-radius:16px; padding:20px; margin-bottom:24px; }
        .flx-card-title { font-size:18px; font-weight:800; margin:0 0 16px; display:flex; align-items:center; justify-content:space-between; gap:12px; }

        .flx-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px; }
        .flx-tab { padding:7px 12px; border-radius:8px; border:1px solid rgba(255,255,255,0.08); background:#0f131b; color:#9ca3af; font-size:12px; font-weight:700; cursor:pointer; }
        .flx-tab.active { background:#e11d48; border-color:#e11d48; color:#fff; }

        .flx-sched-item { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:12px 14px; border-radius:12px; background:#0f131b; border:1px solid rgba(255,255,255,0.06); margin-bottom:10px; }
        .flx-sched-item.is-now { border-color:rgba(225,29,72,0.55); background:rgba(225,29,72,0.08); }
        .flx-sched-time { font-size:12px; font-weight:800; color:#fda4af; background:rgba(225,29,72,0.14); padding:5px 10px; border-radius:8px; white-space:nowrap; }

        .flx-hosts-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:12px; }
        .flx-host { display:flex; align-items:center; gap:12px; padding:12px; border-radius:12px; background:#0f131b; border:1px solid rgba(255,255,255,0.06); }
        .flx-host-avatar { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg, #e11d48, #7c3aed); color:#fff; font-weight:800; font-size:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }

        .flx-ep { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 16px; background:#0f131b; border:1px solid rgba(255,255,255,0.06); border-radius:12px; margin-bottom:10px; }
        .flx-station-mini { display:flex; align-items:center; gap:12px; padding:10px; border-radius:12px; background:#0f131b; border:1px solid rgba(255,255,255,0.06); text-decoration:none; color:#f3f4f6; margin-bottom:10px; transition:border-color .2s; }
        .flx-station-mini:hover { border-color:rgba(255,255,255,0.25); }
        .flx-station-mini img { width:48px; height:48px; border-radius:10px; object-fit:cover; background:#1f2430; flex-shrink:0; }
    </style>
@endpush

@section('content')
@php
        $now = now();
        $todayDow = (int) $now->dayOfWeek;
        $currentHm = $now->format('H:i');
        $daysMap = [
            0 => 'Dom',
            1 => 'Seg',
            2 => 'Ter',
            3 => 'Qua',
            4 => 'Qui',
            5 => 'Sex',
            6 => 'Sáb',
        ];
    @endphp

    {{-- CABEÇALHO DA EMISSORA (LARGURA TOTAL) --}}
    <section class="flx-hero-full {{ $station->banner_src ? 'has-banner' : '' }}">
        @if ($station->banner_src)
            <img src="{{ $station->banner_src }}" alt="{{ $station->name }}" class="flx-hero-bg">
            <div class="flx-hero-overlay"></div>
        @endif
        <div class="flx-hero-inner">
            @if ($station->cover_src)
                <img src="{{ $station->cover_src }}" alt="{{ $station->name }}" class="flx-hero-cover">
            @endif
            <div style="flex:1; min-width:240px;">
                @if ($station->is_live_enabled)
                    <div class="flx-badge-live">
                        <span class="flx-dot"></span> No Ar Agora
                    </div>
                @endif

                <h1 style="font-size:28px; font-weight:800; margin:0 0 8px; color:#ffffff;">{{ $station->name }}</h1>

                @if ($station->description)
                    <p class="flx-hero-desc" style="color:#ffffff; margin:0 0 14px; line-height:1.5;">{{ $station->description }}</p>
                @endif

                @if ($currentProgram)
                    @php $progPct = $currentProgram->progressPercent(); @endphp
                    <div class="flx-now-box">
                        <div>
                            <strong style="color:#fff;">{{ $currentProgram->program_name }}</strong>
                            @if (filled($currentProgram->host_name))
                                <span style="color:#ffffff;">— {{ $currentProgram->host_name }}</span>
                            @endif
                            <span style="color:#ffffff; font-size:12px;">
                                ({{ substr((string) $currentProgram->start_time, 0, 5) }} – {{ substr((string) $currentProgram->end_time, 0, 5) }})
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

                @php
                    $nextProgram = method_exists($station, 'nextProgram') ? $station->nextProgram() : null;
                @endphp
                @if ($nextProgram)
                    <div class="flx-hero-next" style="font-size:12px; color:#ffffff; margin:0 0 12px;">
                        <strong style="color:#ffffff;">A seguir:</strong>
                        {{ $nextProgram->program_name }}
                    </div>
                @endif

                <div>
                    @if ($station->is_live_enabled && filled($station->stream_url))
                        <button
                            type="button"
                            class="flx-btn flx-btn-live js-play-audio"
                            data-kind="station"
                            data-id="{{ $station->id }}"
                            data-station-id="{{ $station->id }}"
                            data-station-name="{{ $station->name }}"
                            data-title="{{ $currentProgram ? $currentProgram->program_name . ' — ' . $station->name : 'Transmissão ao Vivo — ' . $station->name }}"
                            data-audio-url="{{ $station->stream_url }}"
                            data-cover="{{ $station->cover_src ?? '' }}"
                        >
                            ▶ Ouvir Transmissão ao Vivo
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <main class="flx-container">
        <style id="flx-audio-ad-polish">
            .flx-ad-banner {
                margin-top: 12px !important;
                margin-bottom: 14px !important;
                padding: 0 !important;
            }
            .flx-radio-mid-ad-wrap {
                margin-top: 12px !important;
                margin-bottom: 12px !important;
            }
            .flx-ad-banner iframe,
            .flx-ad-banner ins,
            .flx-ad-banner img,
            .flx-ad-banner > div,
            .flx-radio-mid-ad-slot,
            .flx-radio-mid-ad-slot iframe,
            .flx-radio-mid-ad-slot ins,
            .flx-radio-mid-ad-slot img,
            .flx-radio-mid-ad-slot > div {
                border-radius: 10px !important;
                overflow: hidden !important;
            }
        </style>

        {{-- PUBLICIDADE HORIZONTAL (MESMO SLOT DA HOME) --}}
        @if ($showAds && filled($settings->ad_radio_banner_code))
            <div class="flx-ad-banner">
                {!! $settings->ad_radio_banner_code !!}
            </div>
        @endif

        <div class="flx-grid">
            {{-- COLUNA PRINCIPAL --}}
            <div>
                {{-- GRADE DE PROGRAMAÇÃO --}}
                <section class="flx-card">
                    <h2 class="flx-card-title">
                        <span>Grade de Programação</span>
                        <span style="font-size:12px; color:#9ca3af; font-weight:600;">Horário de Brasília</span>
                    </h2>

                    @if ($schedules->isEmpty())
                        <p style="color:#9ca3af; font-size:14px; margin:0;">
                            Nenhuma programação cadastrada para esta emissora ainda.
                        </p>
                    @else
                        <div class="flx-tabs" id="flx-day-tabs">
                            @foreach ($daysMap as $dow => $label)
                                <button type="button"
                                        class="flx-tab {{ $dow === $todayDow ? 'active' : '' }}"
                                        data-dow="{{ $dow }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>

                        <div id="flx-schedule-list">
                            @foreach ($schedules as $sched)
                                @php
                                    $isNow = $sched->isOnAirAt($todayDow, $currentHm);
                                    $schedDow = $sched->day_of_week === null ? 'all' : (string) $sched->day_of_week;
                                @endphp
                                <div class="flx-sched-item {{ $isNow ? 'is-now' : '' }}"
                                     data-sched-dow="{{ $schedDow }}">
                                    <div style="min-width:0;">
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <strong style="font-size:15px; color:#fff;">{{ $sched->program_name }}</strong>
                                            @if ($isNow)
                                                <span style="font-size:10px; font-weight:800; color:#fff; background:#e11d48; padding:2px 7px; border-radius:999px; text-transform:uppercase;">No Ar</span>
                                            @endif
                                        </div>
                                        @if (filled($sched->host_name))
                                            <div style="font-size:13px; color:#9ca3af; margin-top:3px;">
                                                Apresentação: {{ $sched->host_name }}
                                            </div>
                                        @endif
                                    </div>
                                    <span class="flx-sched-time">
                                        {{ substr((string) $sched->start_time, 0, 5) }} – {{ substr((string) $sched->end_time, 0, 5) }}
                                    </span>
                                </div>
                            @endforeach
                            <p id="flx-schedule-empty" style="display:none; color:#9ca3af; font-size:14px; margin:8px 0 0;">
                                Nenhum programa cadastrado para este dia.
                            </p>
                        </div>
                    @endif
                </section>

                {{-- COMUNICADORES --}}
                @if ($hosts->isNotEmpty())
                    <section class="flx-card">
                        <h2 class="flx-card-title">Comunicadores</h2>
                        <div class="flx-hosts-grid">
                                                        @foreach ($hosts as $host)
                                <div class="flx-host">
                                    @if (!empty($host->photo))
                                        <img src="{{ $host->photo }}" alt="{{ $host->name }}"
                                             style="width:52px; height:52px; border-radius:50%; object-fit:cover; flex-shrink:0; border:2px solid rgba(255,255,255,0.12);">
                                    @else
                                        <div class="flx-host-avatar">
                                            {{ mb_strtoupper(mb_substr($host->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div style="min-width:0; flex:1;">
                                        <div style="font-size:14px; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            {{ $host->name }}
                                        </div>
                                        @php
                                            $subtitle = !empty($host->role) ? $host->role : implode(' • ', $host->programs ?? []);
                                        @endphp
                                        @if ($subtitle !== '')
                                            <div style="font-size:12px; color:#9ca3af; margin-top:2px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                                {{ $subtitle }}
                                            </div>
                                        @endif
                                        @if (!empty($host->instagram_url))
                                            <a href="{{ $host->instagram_url }}" target="_blank" rel="noopener noreferrer"
                                               style="display:inline-block; margin-top:4px; font-size:11px; font-weight:600; color:#fda4af; text-decoration:none;">
                                                Instagram ↗
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($showAds && filled($settings->ad_radio_middle_banner_code))
                    <style>
                        .flx-radio-mid-ad-wrap {
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                            margin: 20px 0;
                            width: 100%;
                        }
                        .flx-radio-mid-ad-slot {
                            width: 100%;
                            max-width: 728px;
                            min-height: 90px;
                            max-height: 250px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            overflow: hidden;
                        }
                        @media (max-width: 767px) {
                            .flx-radio-mid-ad-slot {
                                max-width: 320px;
                                min-height: 50px;
                                max-height: 100px;
                            }
                        }
                    </style>
                    <div class="flx-radio-mid-ad-wrap">
                        <div class="flx-radio-mid-ad-slot">
                            {!! $settings->ad_radio_middle_banner_code !!}
                        </div>
                    </div>
                @endif

                {{-- PROGRAMAS E PODCASTS --}}
                <section class="flx-card">
                    <h2 class="flx-card-title">Programas e Podcasts</h2>

                    @if ($episodes->isEmpty())
                        <p style="color:#9ca3af; font-size:14px; margin:0;">
                            Nenhum episódio publicado para esta emissora ainda.
                        </p>
                    @else
                        @foreach ($episodes as $episode)
                            <div class="flx-ep">
                                <div style="min-width:0; flex:1;">
                                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:0 0 4px;">
                                        <h3 style="font-size:15px; font-weight:700; margin:0;">{{ $episode->title }}</h3>
                                        @if ($episode->is_youtube)
                                            <span style="display:inline-flex; align-items:center; padding:2px 7px; border-radius:999px; background:rgba(220,38,38,0.2); border:1px solid rgba(248,113,113,0.45); color:#fecaca; font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.04em;">
                                                YouTube
                                            </span>
                                        @endif
                                    </div>
                                    @if ($episode->description)
                                        <p style="font-size:13px; color:#9ca3af; margin:0 0 4px;">{{ $episode->description }}</p>
                                    @endif
                                    @if ($episode->duration)
                                        <span style="font-size:12px; color:#6b7280;">Duração: {{ $episode->duration }}</span>
                                    @endif
                                </div>

                                @if ($episode->is_youtube || filled($episode->audio_src))
                                    <button
                                        type="button"
                                        class="flx-btn flx-btn-sec js-play-audio"
                                        data-kind="episode"
                                        data-source-type="{{ $episode->is_youtube ? 'youtube' : 'file' }}"
                                        data-youtube-id="{{ $episode->youtube_id ?? '' }}"
                                        data-id="{{ $episode->id }}"
                                        data-station-id="{{ $station->id }}"
                                        data-station-name="{{ $station->name }}"
                                        data-title="{{ $episode->title }}"
                                        data-audio-url="{{ $episode->is_youtube ? ($episode->youtube_url ?? '') : $episode->audio_src }}"
                                        data-cover="{{ $episode->cover_src ?? '' }}"
                                    >
                                        {{ $episode->is_youtube ? '▶ Assistir' : '▶ Ouvir' }}
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </section>
            </div>

            {{-- COLUNA LATERAL (PUBLICIDADE + OUTRAS EMISSORAS) --}}
            <aside>
@if ($otherStations->isNotEmpty())
                    <div class="flx-card">
                        <h2 class="flx-card-title" style="font-size:16px;">Outras Emissoras</h2>
                        @foreach ($otherStations as $other)
                            <a href="{{ route('audio.show', $other->slug) }}" class="flx-station-mini">
                                @if ($other->cover_src)
                                    <img src="{{ $other->cover_src }}" alt="{{ $other->name }}">
                                @endif
                                <div style="min-width:0; flex:1;">
                                    <div style="font-size:14px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ $other->name }}
                                    </div>
                                    <div style="font-size:11px; color:#9ca3af; margin-top:2px;">
                                        {{ $other->is_live_enabled ? '● Ao Vivo' : 'Rádio' }}
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </aside>
        </div>
    </main>

    <script>
        document.querySelectorAll('.js-play-audio').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (typeof window.flxPlayAudio === 'function') {
                    window.flxPlayAudio({
                        kind: btn.dataset.kind,
                        sourceType: btn.dataset.sourceType || '',
                        youtubeId: btn.dataset.youtubeId || '',
                        id: Number(btn.dataset.id),
                        stationId: Number(btn.dataset.stationId),
                        stationName: btn.dataset.stationName,
                        title: btn.dataset.title,
                        audioUrl: btn.dataset.audioUrl,
                        cover: btn.dataset.cover,
                    });
                }
            });
        });

        // Filtro da Grade de Programação por dia da semana
        (function () {
            const tabs = document.querySelectorAll('#flx-day-tabs .flx-tab');
            const items = document.querySelectorAll('#flx-schedule-list .flx-sched-item');
            const emptyMsg = document.getElementById('flx-schedule-empty');
            if (!tabs.length || !items.length) return;

            function filterByDay(dow) {
                let visible = 0;
                items.forEach(function (el) {
                    const itemDow = el.getAttribute('data-sched-dow');
                    const show = itemDow === 'all' || itemDow === String(dow);
                    el.style.display = show ? 'flex' : 'none';
                    if (show) visible++;
                });
                if (emptyMsg) {
                    emptyMsg.style.display = visible === 0 ? 'block' : 'none';
                }
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    filterByDay(tab.getAttribute('data-dow'));
                });
            });

            const activeTab = document.querySelector('#flx-day-tabs .flx-tab.active');
            if (activeTab) {
                filterByDay(activeTab.getAttribute('data-dow'));
            }
        })();
    </script>
@endsection
