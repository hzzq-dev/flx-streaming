<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $station->name }} — {{ $settings->site_name ?? 'Fluxo' }}</title>
    @include('partials.tracking-head')
    <style>
        body { margin:0; font-family: system-ui, -apple-system, sans-serif; background:#0b0d12; color:#f3f4f6; padding-bottom:100px; }
        .flx-nav { display:flex; align-items:center; justify-content:space-between; padding:16px 32px; background:#0f1117; border-bottom:1px solid rgba(255,255,255,0.08); }
        .flx-nav a { color:#e5e7eb; text-decoration:none; font-weight:600; margin-left:18px; font-size:14px; }
        .flx-container { max-width:1100px; margin:0 auto; padding:32px 24px; }
        .flx-hero { display:flex; flex-wrap:wrap; gap:24px; align-items:center; background:#141821; border:1px solid rgba(255,255,255,0.08); border-radius:16px; padding:24px; margin-bottom:32px; }
        .flx-hero img { width:160px; height:160px; border-radius:14px; object-fit:cover; background:#1f2430; }
        .flx-ep { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:16px 20px; background:#141821; border:1px solid rgba(255,255,255,0.08); border-radius:12px; margin-bottom:12px; }
        .flx-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:10px 16px; border-radius:8px; border:none; font-weight:600; font-size:13px; cursor:pointer; }
        .flx-btn-live { background:#e11d48; color:#fff; }
        .flx-btn-sec { background:rgba(255,255,255,0.1); color:#fff; }
    </style>
  @include('partials.theme-styles')
</head>
<body>
    <header class="flx-nav">
        <a href="{{ route('home') }}" style="margin-left:0; font-size:18px; font-weight:800; color:#fff;">
            {{ $settings->site_name ?? 'FLUXO' }}
        </a>
        <nav>
            <a href="{{ route('home') }}">TV e Vídeos</a>
            <a href="{{ route('audio.index') }}" style="color:#fb7185;">← Todas as Emissoras</a>
        </nav>
    </header>

    <main class="flx-container">
        <section class="flx-hero">
            @if ($station->cover_src)
                <img src="{{ $station->cover_src }}" alt="{{ $station->name }}">
            @endif
            <div style="flex:1; min-width:240px;">
                <h1 style="font-size:28px; font-weight:800; margin:0 0 8px;">{{ $station->name }}</h1>
                @if ($station->description)
                    <p style="color:#9ca3af; margin:0 0 16px; line-height:1.5;">{{ $station->description }}</p>
                @endif

                @if ($station->is_live_enabled && filled($station->stream_url))
                    <button
                        type="button"
                        class="flx-btn flx-btn-live js-play-audio"
                        data-kind="station"
                        data-id="{{ $station->id }}"
                        data-station-id="{{ $station->id }}"
                        data-station-name="{{ $station->name }}"
                        data-title="Transmissão ao Vivo — {{ $station->name }}"
                        data-audio-url="{{ $station->stream_url }}"
                        data-cover="{{ $station->cover_src ?? '' }}"
                    >
                        ▶ Ouvir Transmissão ao Vivo
                    </button>
                @endif
            </div>
        </section>

        <h2 style="font-size:20px; font-weight:700; margin:0 0 16px;">Programas e Podcasts</h2>

        @if ($episodes->isEmpty())
            <div style="padding:24px; border-radius:12px; background:#141821; color:#9ca3af;">
                Nenhum episódio publicado para esta emissora ainda.
            </div>
        @else
            @foreach ($episodes as $episode)
                <div class="flx-ep">
                    <div style="min-width:0;">
                        <h3 style="font-size:16px; font-weight:700; margin:0 0 4px;">{{ $episode->title }}</h3>
                        @if ($episode->description)
                            <p style="font-size:13px; color:#9ca3af; margin:0 0 4px;">{{ $episode->description }}</p>
                        @endif
                        @if ($episode->duration)
                            <span style="font-size:12px; color:#6b7280;">Duração: {{ $episode->duration }}</span>
                        @endif
                    </div>

                    @if (filled($episode->audio_src))
                        <button
                            type="button"
                            class="flx-btn flx-btn-sec js-play-audio"
                            data-kind="episode"
                            data-id="{{ $episode->id }}"
                            data-station-id="{{ $station->id }}"
                            data-station-name="{{ $station->name }}"
                            data-title="{{ $episode->title }}"
                            data-audio-url="{{ $episode->audio_src }}"
                            data-cover="{{ $episode->cover_src ?? '' }}"
                        >
                            ▶ Ouvir
                        </button>
                    @endif
                </div>
            @endforeach
        @endif
    </main>

    @include('partials.audio-player-bar')

    <script>
        document.querySelectorAll('.js-play-audio').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (typeof window.flxPlayAudio === 'function') {
                    window.flxPlayAudio({
                        kind: btn.dataset.kind,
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
    </script>
</body>
</html>