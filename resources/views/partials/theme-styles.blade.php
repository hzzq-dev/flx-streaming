@php
    $theme = ($settings ?? \App\Models\SiteSetting::current())->theme();
    $hexToRgba = static function (?string $hex, $opacity): string {
        $hex = ltrim(trim((string) $hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            $hex = '0a0a0c';
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $a = max(0, min(100, (int) $opacity)) / 100;
        return "rgba({$r}, {$g}, {$b}, {$a})";
    };
@endphp

@if(!empty($theme['enabled']))
<style id="flx-custom-theme">
    :root {
        --flx-bg: {{ $theme['bg_color'] }};
        --flx-text: {{ $theme['text_color'] }};
        --flx-accent: {{ $theme['accent_color'] }};
        --flx-nav-bg: {{ $hexToRgba($theme['nav_bg_color'], $theme['nav_opacity']) }};
        --flx-nav-text: {{ $theme['nav_text_color'] }};
        --flx-rail-bg: {{ $hexToRgba($theme['rail_bg_color'], $theme['rail_opacity']) }};
        --flx-glass-bg: {{ $hexToRgba($theme['glass_color'], $theme['glass_opacity']) }};
        --flx-glass-blur: {{ (int) $theme['glass_blur'] }}px;
        --flx-radius: {{ (int) $theme['card_radius'] }}px;
    }

    body {
        background-color: var(--flx-bg) !important;
        color: var(--flx-text) !important;
    }

    header.sticky {
        background-color: var(--flx-nav-bg) !important;
        backdrop-filter: blur(var(--flx-glass-blur)) !important;
    }

    header.sticky nav a {
        color: var(--flx-nav-text) !important;
        @if(($theme['nav_style'] ?? 'pill') === 'square')
            border-radius: 4px !important;
        @elseif(($theme['nav_style'] ?? 'pill') === 'underline')
            border-radius: 0 !important;
            background: transparent !important;
            border-bottom: 2px solid transparent;
        @elseif(($theme['nav_style'] ?? 'pill') === 'minimal')
            border-radius: 0 !important;
            background: transparent !important;
        @else
            border-radius: 9999px !important;
        @endif
    }

    @if(($theme['nav_style'] ?? 'pill') === 'underline')
    header.sticky nav a:hover {
        border-bottom-color: var(--flx-accent) !important;
    }
    @endif

    #home-default-content section {
        @if((int) $theme['rail_opacity'] > 0)
            background-color: var(--flx-rail-bg);
            backdrop-filter: blur(var(--flx-glass-blur));
            border-radius: var(--flx-radius);
            padding-top: 1rem;
            padding-bottom: 1rem;
            margin-left: 1rem;
            margin-right: 1rem;
        @endif
    }

    #home-default-content section h2 {
        color: var(--flx-text) !important;
    }

    .video-card,
    #hover-card,
    #home-live-radios-rail > div {
        border-radius: var(--flx-radius) !important;
    }

    #home-live-radios-rail > div,
    #flx-audio-bar {
        background-color: var(--flx-glass-bg) !important;
        backdrop-filter: blur(var(--flx-glass-blur)) !important;
    }

    .bg-red-600 {
        background-color: var(--flx-accent) !important;
    }
    .js-play-audio {
        background-color: {{ $theme['radio_btn_bg_color'] ?? '#e11d48' }} !important;
        color: {{ $theme['radio_btn_text_color'] ?? '#ffffff' }} !important;
        border-radius: var(--flx-radius) !important;
    }
</style>
@endif
