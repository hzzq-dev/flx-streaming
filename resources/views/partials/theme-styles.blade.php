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
    $fontFamily = $theme['font_family'] ?? 'system';
    $googleFonts = ['Inter', 'Outfit', 'Plus Jakarta Sans', 'Poppins', 'Montserrat', 'Space Grotesk'];
    $loadGoogleFont = in_array($fontFamily, $googleFonts, true);
    $hoverScale = match ($theme['card_hover_scale'] ?? 'subtle') {
        'none' => '1',
        'strong' => '1.06',
        default => '1.03',
    };
    $cardShadow = match ($theme['card_shadow'] ?? 'soft') {
        'none' => 'none',
        'strong' => '0 16px 36px -8px rgba(0,0,0,0.65)',
        default => '0 8px 22px -6px rgba(0,0,0,0.38)',
    };
@endphp

@if(!empty($theme['enabled']))
@if($loadGoogleFont)
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family={{ urlencode($fontFamily) }}:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
@endif
<style id="flx-custom-theme">
    :root {
        --flx-bg: {{ $theme['bg_color'] ?? '#0a0a0c' }};
        --flx-surface: {{ $theme['surface_color'] ?? '#141821' }};
        --flx-text: {{ $theme['text_color'] ?? '#ffffff' }};
        --flx-muted: {{ $theme['muted_text_color'] ?? '#9ca3af' }};
        --flx-accent: {{ $theme['accent_color'] ?? '#e50914' }};
        --flx-border: {{ $hexToRgba($theme['border_color'] ?? '#ffffff', $theme['border_opacity'] ?? 12) }};
        --flx-nav-bg: {{ $hexToRgba($theme['nav_bg_color'] ?? '#0a0a0c', $theme['nav_opacity'] ?? 90) }};
        --flx-nav-text: {{ $theme['nav_text_color'] ?? '#e5e7eb' }};
        --flx-rail-bg: {{ $hexToRgba($theme['rail_bg_color'] ?? '#141821', $theme['rail_opacity'] ?? 0) }};
        --flx-glass-bg: {{ $hexToRgba($theme['glass_color'] ?? '#141821', $theme['glass_opacity'] ?? 80) }};
        --flx-glass-blur: {{ (int) ($theme['glass_blur'] ?? 12) }}px;
        --flx-radius: {{ (int) ($theme['card_radius'] ?? 12) }}px;
        --flx-card-shadow: {{ $cardShadow }};
    }

    body {
        background-color: var(--flx-bg) !important;
        color: var(--flx-text) !important;
        @if($loadGoogleFont)
        font-family: '{{ $fontFamily }}', ui-sans-serif, system-ui, sans-serif !important;
        @endif
    }

    header.sticky {
        background-color: var(--flx-nav-bg) !important;
        border-color: var(--flx-border) !important;
        backdrop-filter: blur(var(--flx-glass-blur)) !important;
    }

    header.sticky nav a:not(.flx-nav-colored-active):not(.flx-nav-text-active) {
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
    header.sticky nav a:not(.flx-nav-colored-active):hover {
        border-bottom-color: var(--flx-accent) !important;
    }
    @endif

    #home-default-content section {
        @if((int) ($theme['rail_opacity'] ?? 0) > 0)
            background-color: var(--flx-rail-bg);
            border: 1px solid var(--flx-border);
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

    .text-gray-400, .text-gray-500 {
        color: var(--flx-muted);
    }

    .video-card,
    #hover-card,
    #home-live-radios-rail > div {
        border-radius: var(--flx-radius) !important;
        border-color: var(--flx-border) !important;
        box-shadow: var(--flx-card-shadow) !important;
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
    }

    .video-card:hover {
        transform: scale({{ $hoverScale }});
    }

    #home-live-radios-rail > div:not(.flx-radio-card-art),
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
<style id="flx-a11y-focus">
    :is(a, button, input, select, textarea, [tabindex]):focus-visible {
        outline: 2px solid var(--flx-accent, #e11d48) !important;
        outline-offset: 2px !important;
    }
</style>
<style id="flx-player-toggles">
    @if(($theme['player_show_share'] ?? true) === false)
        button[aria-label="Compartilhar"], button[title="Compartilhar"] { display: none !important; }
    @endif
    @if(($theme['player_show_embed'] ?? true) === false)
        #btn-open-embed { display: none !important; }
    @endif
    @if(($theme['player_show_miniplayer'] ?? true) === false)
        #flx-mini-close-btn { display: none !important; }
        .flx-mini-player, .is-mini-player { position: static !important; width: 100% !important; height: auto !important; }
    @endif
</style>
<script>
    window.__flxPlayerShowEndsAt = {{ ($theme['player_show_ends_at'] ?? true) ? 'true' : 'false' }};
    window.__flxPlayerShowMiniplayer = {{ ($theme['player_show_miniplayer'] ?? true) ? 'true' : 'false' }};
</script>