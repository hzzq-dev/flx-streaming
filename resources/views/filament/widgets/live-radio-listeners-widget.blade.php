<x-filament-widgets::widget>
    <div wire:poll.10s>
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.75rem;">
            <h2 style="font-size:1rem; font-weight:700; margin:0;">
                Rádios Ao Vivo Agora — {{ $totalActive }} {{ $totalActive === 1 ? 'ouvinte' : 'ouvintes' }}
            </h2>
        </div>

        <style>
            .flx-radio-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
            }
            @media (min-width: 768px) {
                .flx-radio-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            }
            @media (min-width: 1280px) {
                .flx-radio-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
            }
            .flx-radio-card {
                position: relative;
                overflow: hidden;
                border-radius: 0.75rem;
                min-height: 118px;
                padding: 0.85rem;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                background-size: cover;
                background-position: center;
                border: 1px solid rgba(255, 255, 255, 0.12);
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            }
            .flx-radio-overlay {
                position: absolute;
                inset: 0;
                background: linear-gradient(180deg, rgba(15, 23, 42, 0.55) 0%, rgba(15, 23, 42, 0.88) 100%);
                z-index: 1;
            }
            .flx-radio-content {
                position: relative;
                z-index: 2;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                height: 100%;
                gap: 0.65rem;
            }
            .flx-radio-top {
                display: flex;
                align-items: center;
                gap: 0.55rem;
            }
            .flx-radio-logo {
                width: 36px;
                height: 36px;
                border-radius: 0.5rem;
                object-fit: contain;
                background: rgba(255, 255, 255, 0.92);
                padding: 3px;
                flex-shrink: 0;
            }
            .flx-radio-name {
                color: #ffffff;
                font-size: 0.875rem;
                font-weight: 700;
                line-height: 1.2;
                text-shadow: 0 1px 2px rgba(0,0,0,0.6);
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .flx-radio-bottom {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.4rem;
            }
            .flx-radio-badge {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.2rem 0.55rem;
                border-radius: 9999px;
                font-size: 0.75rem;
                font-weight: 600;
            }
            .flx-radio-badge--live {
                background: rgba(34, 197, 94, 0.25);
                color: #86efac;
                border: 1px solid rgba(34, 197, 94, 0.5);
            }
            .flx-radio-badge--idle {
                background: rgba(255, 255, 255, 0.14);
                color: #e2e8f0;
                border: 1px solid rgba(255, 255, 255, 0.18);
            }
            .flx-radio-dot {
                width: 7px;
                height: 7px;
                border-radius: 9999px;
                background: #4ade80;
            }
            .flx-radio-plays {
                color: rgba(226, 232, 240, 0.85);
                font-size: 0.72rem;
                font-weight: 500;
                white-space: nowrap;
            }
        </style>

        <div class="flx-radio-grid">
            @foreach ($stations as $station)
                @php
                    $live = (int) $station->live_listeners_count;
                    $plays = (int) ($station->plays_count ?? 0);
                    $bgStyle = $station->cover_src
                        ? "background-image: url('{$station->cover_src}');"
                        : "background: linear-gradient(135deg, " . ($station->accent_color ?: '#1e293b') . ", #0f172a);";
                @endphp

                <div class="flx-radio-card" style="{{ $bgStyle }}">
                    <div class="flx-radio-overlay"></div>

                    <div class="flx-radio-content">
                        <div class="flx-radio-top">
                            @if ($station->logo_src)
                                <img src="{{ $station->logo_src }}" alt="{{ $station->name }}" class="flx-radio-logo">
                            @endif
                            <span class="flx-radio-name" title="{{ $station->name }}">{{ $station->name }}</span>
                        </div>

                        <div class="flx-radio-bottom">
                            <span class="flx-radio-badge {{ $live > 0 ? 'flx-radio-badge--live' : 'flx-radio-badge--idle' }}">
                                @if ($live > 0)
                                    <span class="flx-radio-dot"></span>
                                @endif
                                {{ $live }} {{ $live === 1 ? 'ouvinte' : 'ouvintes' }}
                            </span>

                            <span class="flx-radio-plays">
                                {{ number_format($plays, 0, ',', '.') }} plays
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
