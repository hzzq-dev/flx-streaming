@php
    use App\Models\NewspaperEdition;
    use App\Models\RadioStation;
    use App\Models\SiteSetting;
    use App\Models\Video;

    $getFn = isset($get) && is_callable($get) ? $get : null;
    $rawData = (isset($this) && isset($this->data) && is_array($this->data)) ? $this->data : [];

    $val = static function (string $key, mixed $default = null) use ($getFn, $rawData) {
        if ($getFn !== null) {
            $v = $getFn($key);
            return $v !== null ? $v : $default;
        }
        return $rawData[$key] ?? $default;
    };

    $title = trim((string) $val('title', ''));
    $headline = trim((string) $val('headline', ''));
    $subtitle = trim((string) $val('subtitle', ''));
    $highlight = trim((string) $val('highlight_label', ''));
    $ctaLabel = trim((string) $val('cta_label', 'Mais detalhes')) ?: 'Mais detalhes';
    $ctaUrl = trim((string) $val('cta_url', ''));
    $footnoteTop = trim((string) $val('footnote_top', ''));
    $footnoteBottom = trim((string) $val('footnote_bottom', ''));
    $fromColor = trim((string) $val('bg_color_from', '#c2410c')) ?: '#c2410c';
    $toColor = trim((string) $val('bg_color_to', '#18181b')) ?: '#18181b';

    $shadowSetting = $val('hero_shadow');
    if (blank($shadowSetting)) {
        $theme = SiteSetting::current()->theme();
        $shadowSetting = $theme['hero_shadow'] ?? 'medium';
    }
    $shadowOpacity = match ((string) $shadowSetting) {
        'none' => 0,
        'soft' => 0.45,
        'strong' => 1,
        default => 0.72,
    };

    // Resolve imagem de fundo (salva ou recém-enviada no upload temporário)
    $bgRaw = $val('background_image');
    $bgSrc = null;
    $bgItem = is_array($bgRaw) ? reset($bgRaw) : $bgRaw;
    if (is_object($bgItem) && method_exists($bgItem, 'temporaryUrl')) {
        try {
            $bgSrc = $bgItem->temporaryUrl();
        } catch (\Throwable $e) {
            $bgSrc = null;
        }
    } elseif (is_string($bgItem) && trim($bgItem) !== '') {
        $bgItem = trim($bgItem);
        $bgSrc = (str_starts_with($bgItem, 'http') || str_starts_with($bgItem, '/'))
            ? $bgItem
            : '/storage/' . ltrim($bgItem, '/');
    }

    $resolveAsset = static function (?string $path): ?string {
        if (! $path || trim($path) === '') {
            return null;
        }
        $path = trim($path);
        return (str_starts_with($path, 'http') || str_starts_with($path, '/'))
            ? $path
            : '/storage/' . ltrim($path, '/');
    };

    $cards = [];

    $radioIds = collect(is_array($val('radio_ids')) ? $val('radio_ids') : [])
        ->map(fn ($id) => (int) $id)
        ->filter()
        ->take(3);

    if ($radioIds->isNotEmpty()) {
        $radios = RadioStation::whereIn('id', $radioIds)->get()->keyBy('id');
        foreach ($radioIds as $rid) {
            $r = $radios->get($rid);
            if (! $r) {
                continue;
            }
            $cards[] = (object) [
                'type' => 'radio',
                'title' => $r->name,
                'thumb' => $resolveAsset($r->cover_path),
                'logo' => $resolveAsset($r->logo_path),
                'accent' => $r->accent_color ?: '#18181b',
                'is_live' => (bool) $r->is_live_enabled,
                'is_yt' => false,
            ];
        }
    }

    $videoIds = collect(is_array($val('video_ids')) ? $val('video_ids') : [])
        ->map(fn ($id) => (int) $id)
        ->filter()
        ->take(3);

    if ($videoIds->isNotEmpty()) {
        $videos = Video::whereIn('id', $videoIds)->get()->keyBy('id');
        foreach ($videoIds as $vid) {
            $v = $videos->get($vid);
            if (! $v) {
                continue;
            }
            $thumbSrc = ($v->poster_src ?? null) ?: ($v->backdrop_src ?? null);
            $cards[] = (object) [
                'type' => 'video',
                'title' => $v->title,
                'thumb' => $thumbSrc,
                'logo' => $v->logo_src ?? null,
                'accent' => '#18181b',
                'is_live' => false,
                'is_yt' => $thumbSrc && str_contains($thumbSrc, 'i.ytimg.com'),
            ];
        }
    }

        $jornalBoxColor = SiteSetting::current()->theme()['jornal_title_color'] ?? '#0074e8';
    $jornalCount = min(3, max(0, (int) $val('jornal_count', 0)));
    if ($jornalCount > 0) {
        $editions = NewspaperEdition::published()
            ->orderByDesc('edition_date')
            ->orderByDesc('id')
            ->take($jornalCount)
            ->get();
        foreach ($editions as $ed) {
            $cards[] = (object) [
                'type' => 'jornal',
                'title' => $ed->displayTitle(),
                'thumb' => $ed->coverUrl(),
                'logo' => null,
                'accent' => $jornalBoxColor,
                'box_color' => $jornalBoxColor,
                'date' => $ed->formattedDate(),
                'is_live' => false,
                'is_yt' => false,
            ];
        }
    }

    $cards = array_slice($cards, 0, 3);
    $cardCount = count($cards);
    $cardWidth = match ($cardCount) {
        1 => '210px',
        2 => '175px',
        default => '150px',
    };
@endphp

<div class="flx-bp-wrap">
    <style>
        .flx-bp-wrap {
            width: 100%;
        }
        .flx-bp-stage {
            position: relative;
            width: 100%;
            min-height: 360px;
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            align-items: center;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.12);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .flx-bp-bg-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }
        .flx-bp-shadow {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.45) 55%, rgba(0, 0, 0, 0.3) 100%);
        }
        .flx-bp-glow {
            position: absolute;
            top: 0;
            bottom: 0;
            right: 0;
            width: 50%;
            opacity: 0.3;
            pointer-events: none;
            background: radial-gradient(circle at 70% 35%, rgba(255, 215, 120, 0.55), transparent 65%);
            clip-path: polygon(28% 0, 100% 0, 100% 100%, 0 100%);
        }
        .flx-bp-content {
            position: relative;
            z-index: 2;
            width: 100%;
            padding: 32px 36px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
        }
        .flx-bp-left {
            flex: 1 1 280px;
            max-width: 460px;
            min-width: 0;
        }
        .flx-bp-title {
            margin: 0;
            font-size: 24px;
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #ffffff;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
        }
        .flx-bp-headline {
            margin: 8px 0 0;
            font-size: 40px;
            line-height: 1.04;
            font-weight: 900;
            letter-spacing: -0.025em;
            color: #ffffff;
            text-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }
        .flx-bp-subtitle {
            margin: 8px 0 0;
            font-size: 16px;
            line-height: 1.35;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.95);
        }
        .flx-bp-highlight {
            margin: 8px 0 0;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #fcd34d;
        }
        .flx-bp-cta-wrap {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .flx-bp-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(24, 24, 27, 0.82);
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            padding: 10px 22px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        .flx-bp-cta-muted {
            opacity: 0.45;
            border-style: dashed;
        }
        .flx-bp-cta-hint {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.72);
        }
        .flx-bp-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 12px;
            flex-shrink: 0;
        }
        .flx-bp-stage[data-card-count="1"] .flx-bp-right {
            flex: 1 1 320px;
            max-width: 520px;
            min-width: 0;
            width: 100%;
        }
        .flx-bp-stage[data-card-count="1"] .flx-bp-cards {
            width: 100%;
        }
                .flx-bp-stage[data-card-count="1"] .flx-bp-card[data-card-type="jornal"] {
            width: 195px !important;
            aspect-ratio: 3 / 4.45 !important;
            max-height: 285px !important;
            margin-left: auto;
        }
        .flx-bp-card[data-card-type="jornal"] {
            display: flex;
            flex-direction: column;
            aspect-ratio: 3 / 4.45;
        }
        .flx-bp-card[data-card-type="jornal"] .flx-bp-jornal-cover {
            position: relative;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            background: #0f131a;
        }
        .flx-bp-card[data-card-type="jornal"] .flx-bp-jornal-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top center;
            display: block;
        }
        .flx-bp-jornal-date {
            position: absolute;
            top: 8px;
            left: 8px;
            z-index: 3;
            padding: 3px 7px;
            border-radius: 6px;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
        }
        .flx-bp-jornal-bar {
            padding: 7px 9px;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex-shrink: 0;
        }
        .flx-bp-stage[data-card-count="1"] .flx-bp-card {
            width: 100% !important;
            aspect-ratio: 16 / 9;
            max-height: 250px;
        }
        .flx-bp-cards {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .flx-bp-card {
            position: relative;
            aspect-ratio: 3 / 4;
            border-radius: 14px;
            overflow: hidden;
            background: #18181b;
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.16);
            flex-shrink: 0;
        }
        .flx-bp-card img.flx-bp-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
        }
        .flx-bp-card img.flx-bp-thumb.is-yt {
            transform: scale(1.35);
        }
        .flx-bp-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            z-index: 3;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #ffffff;
        }
        .flx-bp-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #ef4444;
        }
        .flx-bp-card-grad {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.92) 0%, rgba(0, 0, 0, 0.25) 45%, transparent 100%);
        }
        .flx-bp-card-footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 5px;
            z-index: 2;
        }
        .flx-bp-card-logo {
            max-height: 36px;
            max-width: 82%;
            object-fit: contain;
            filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.85));
        }
        .flx-bp-card-title {
            font-size: 12px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
        }
        .flx-bp-listen-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            font-size: 10px;
            font-weight: 600;
        }
        .flx-bp-empty-cards {
            width: 190px;
            aspect-ratio: 3 / 4;
            border-radius: 14px;
            border: 1.5px dashed rgba(255, 255, 255, 0.28);
            background: rgba(0, 0, 0, 0.18);
            color: rgba(255, 255, 255, 0.68);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 16px;
            font-size: 12px;
            line-height: 1.4;
        }
        .flx-bp-footnotes {
            text-align: right;
            font-size: 11px;
            line-height: 1.3;
        }
        .flx-bp-footnotes p {
            margin: 0;
        }
        .flx-bp-fn-top {
            color: rgba(255, 255, 255, 0.62);
        }
        .flx-bp-fn-bottom {
            color: rgba(255, 255, 255, 0.92);
            font-weight: 500;
        }
    </style>

    <div class="flx-bp-stage" data-card-count="{{ $cardCount }}"
         style="background: linear-gradient(115deg, {{ e($fromColor) }} 0%, {{ e($fromColor) }} 55%, {{ e($toColor) }} 100%);">

        @if($bgSrc)
            <img src="{{ $bgSrc }}" alt="Fundo do banner" class="flx-bp-bg-img">
            <div class="flx-bp-shadow" style="opacity: {{ $shadowOpacity }};"></div>
        @else
            <div class="flx-bp-glow"></div>
        @endif

        <div class="flx-bp-content">
            <div class="flx-bp-left">
                <h2 class="flx-bp-title">
                    {{ $title !== '' ? $title : 'Título superior do banner' }}
                </h2>

                @if($headline !== '')
                    <p class="flx-bp-headline">{{ $headline }}</p>
                @endif

                @if($subtitle !== '')
                    <p class="flx-bp-subtitle">{{ $subtitle }}</p>
                @endif

                @if($highlight !== '')
                    <p class="flx-bp-highlight">{{ $highlight }}</p>
                @endif

                @if($ctaUrl !== '')
                    <div class="flx-bp-cta-wrap">
                        <span class="flx-bp-cta">{{ $ctaLabel }}</span>
                    </div>
                @elseif($ctaLabel !== '')
                    <div class="flx-bp-cta-wrap">
                        <span class="flx-bp-cta flx-bp-cta-muted">{{ $ctaLabel }}</span>
                        <span class="flx-bp-cta-hint">Preencha "Link do botão" para exibir no site</span>
                    </div>
                @endif
            </div>

            <div class="flx-bp-right">
                @if($cardCount > 0)
                    <div class="flx-bp-cards">
                        @foreach($cards as $card)
                            @if($card->type === 'jornal')
                                <div class="flx-bp-card" data-card-type="jornal" style="width: {{ $cardWidth }};">
                                    <div class="flx-bp-jornal-cover">
                                        @if($card->thumb)
                                            <img src="{{ $card->thumb }}" alt="{{ $card->title }}">
                                        @endif
                                        @if(! empty($card->date))
                                            <span class="flx-bp-jornal-date" style="background: {{ e($card->box_color) }};">{{ $card->date }}</span>
                                        @endif
                                    </div>
                                    <div class="flx-bp-jornal-bar" style="background: {{ e($card->box_color) }};">
                                        {{ $card->title }}
                                    </div>
                                </div>
                            @else
                                <div class="flx-bp-card" data-card-type="{{ $card->type }}"
                                     style="width: {{ $cardWidth }}; @if($card->type === 'radio' && ! $card->thumb) background: linear-gradient(145deg, {{ e($card->accent) }} 0%, #18181b 100%); @endif">
                                    @if($card->thumb)
                                        <img src="{{ $card->thumb }}" alt="{{ $card->title }}"
                                             class="flx-bp-thumb {{ $card->is_yt ? 'is-yt' : '' }}">
                                    @endif

                                    @if($card->type === 'radio')
                                        <div class="flx-bp-badge">
                                            @if($card->is_live)
                                                <span class="flx-bp-dot"></span>
                                                Ao Vivo
                                            @else
                                                Rádio
                                            @endif
                                        </div>
                                    @endif

                                    <div class="flx-bp-card-grad"></div>

                                    <div class="flx-bp-card-footer">
                                        @if(! empty($card->logo))
                                            <img src="{{ $card->logo }}" alt="{{ $card->title }}" class="flx-bp-card-logo">
                                        @endif
                                        <span class="flx-bp-card-title">{{ $card->title }}</span>
                                        @if($card->type === 'radio')
                                            <span class="flx-bp-listen-pill">▶ Ouvir</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="flx-bp-empty-cards">
                        Selecione até 3 vídeos, rádios ou edições do Jornal O Sul acima para pré-visualizar os cards aqui
                    </div>
                @endif

                @if($footnoteTop !== '' || $footnoteBottom !== '')
                    <div class="flx-bp-footnotes">
                        @if($footnoteTop !== '')
                            <p class="flx-bp-fn-top">{{ $footnoteTop }}</p>
                        @endif
                        @if($footnoteBottom !== '')
                            <p class="flx-bp-fn-bottom">{{ $footnoteBottom }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
