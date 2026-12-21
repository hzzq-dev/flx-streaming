<x-filament-widgets::widget>
    @php
        $data = $this->heatmapData;
        $stations = $this->stations;
        $selectedStationName = $this->stationId === 'all'
            ? 'Todas as rádios'
            : ($stations[$this->stationId] ?? 'Emissora');
    @endphp

    <x-filament::section>
        <style>
            .flx-hm-header {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-start;
                justify-content: space-between;
                gap: 14px;
                margin-bottom: 16px;
            }
            .flx-hm-title {
                font-size: 14px;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                margin: 0;
            }
            .flx-hm-sub {
                font-size: 12px;
                opacity: 0.72;
                margin-top: 3px;
            }
            .flx-hm-right {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }
            .flx-hm-controls {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .flx-hm-select {
                font-size: 12px;
                font-weight: 500;
                padding: 6px 28px 6px 10px;
                border-radius: 8px;
                border: 1px solid rgba(113, 113, 122, 0.35);
                background-color: transparent;
                color: inherit;
                cursor: pointer;
                min-height: 34px;
            }
            .dark .flx-hm-select option {
                background-color: #18181b;
                color: #f4f4f5;
            }
            .flx-hm-legend {
                display: flex;
                flex-direction: column;
                gap: 3px;
                min-width: 155px;
            }
            .flx-hm-legend-bar {
                height: 12px;
                width: 100%;
                border-radius: 3px;
                background: linear-gradient(90deg, #4ba4aa 0%, #76b386 35%, #e3bb4a 65%, #ea9249 85%, #eb724e 100%);
            }
            .flx-hm-legend-labels {
                display: flex;
                justify-content: space-between;
                font-size: 11px;
                font-weight: 600;
                opacity: 0.78;
                font-variant-numeric: tabular-nums;
            }
            .flx-hm-scroll {
                width: 100%;
                overflow-x: auto;
                padding-bottom: 4px;
            }
            .flx-hm-grid {
                display: grid;
                grid-template-columns: 58px repeat(24, minmax(36px, 1fr));
                gap: 5px;
                min-width: 960px;
                align-items: center;
            }
            .flx-hm-hour {
                text-align: center;
                font-size: 11px;
                font-weight: 600;
                opacity: 0.65;
                padding-bottom: 4px;
                font-variant-numeric: tabular-nums;
            }
            .flx-hm-day {
                font-size: 12px;
                font-weight: 600;
                opacity: 0.78;
                white-space: nowrap;
                padding-right: 6px;
            }
            .flx-hm-cell {
                height: 31px;
                border-radius: 3px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
                transition: transform 0.12s ease, box-shadow 0.12s ease;
                cursor: default;
                user-select: none;
            }
            .flx-hm-cell:hover {
                transform: scale(1.07);
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
                z-index: 2;
                position: relative;
            }
            .flx-hm-footer {
                margin-top: 12px;
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                gap: 8px;
                font-size: 11px;
                opacity: 0.72;
            }
        </style>

        <div class="flx-hm-header">
            <div>
                <h3 class="flx-hm-title">Mapa de Calor — Audiência das Rádios</h3>
                <div class="flx-hm-sub">
                    {{ $selectedStationName }} · {{ $data['metricLabel'] }}
                    @if($data['peak'])
                        · Pico: <strong>{{ number_format($data['peak']['value'], 0, ',', '.') }}</strong> ({{ $data['peak']['label'] }})
                    @endif
                </div>
            </div>

            <div class="flx-hm-right">
                <div class="flx-hm-controls">
                    <select wire:model.live="stationId" class="flx-hm-select" aria-label="Selecionar rádio">
                        <option value="all">Todas as rádios</option>
                        @foreach($stations as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="days" class="flx-hm-select" aria-label="Período">
                        <option value="7">Últimos 7 dias</option>
                        <option value="14">Últimos 14 dias</option>
                        <option value="30">Últimos 30 dias</option>
                    </select>

                    <select wire:model.live="metric" class="flx-hm-select" aria-label="Métrica">
                        <option value="unique_listeners">Ouvintes únicos / hora</option>
                        <option value="peak_listeners">Pico simultâneo</option>
                        <option value="plays_count">Plays iniciados</option>
                    </select>
                </div>

                <div class="flx-hm-legend" aria-label="Escala de intensidade">
                    <div class="flx-hm-legend-bar"></div>
                    <div class="flx-hm-legend-labels">
                        <span>0</span>
                        <span>{{ $data['max'] > 0 ? $data['maxFormatted'] : '—' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="flx-hm-scroll" wire:loading.class="opacity-60">
            <div class="flx-hm-grid">
                <div></div>
                @foreach($data['hours'] as $hour)
                    <div class="flx-hm-hour">{{ $hour }}</div>
                @endforeach

                @foreach($data['rows'] as $row)
                    <div class="flx-hm-day" title="{{ $row['full'] }}">{{ $row['label'] }}</div>
                    @foreach($row['cells'] as $cell)
                        <div
                            class="flx-hm-cell"
                            style="background-color: {{ $cell['bg'] }}; color: {{ $cell['fg'] }};"
                            title="{{ $cell['tooltip'] }}"
                        >
                            {{ $cell['formatted'] }}
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>

        <div class="flx-hm-footer">
            <span>Passe o mouse sobre um horário para ver o número exato{{ $this->stationId !== 'all' ? ' e o programa na grade' : '' }}.</span>
            @if($data['max'] === 0)
                <span>Coleta horária ativada agora — os blocos começam a preencher conforme novos ouvintes entram nas rádios.</span>
            @else
                <span>Total acumulado no período: {{ number_format($data['total'], 0, ',', '.') }}</span>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
