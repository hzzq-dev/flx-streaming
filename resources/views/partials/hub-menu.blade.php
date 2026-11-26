@php
    $hubSettings = $settings ?? \App\Models\SiteSetting::current();
    $themeData = is_array($hubSettings->theme_settings ?? null)
        ? $hubSettings->theme_settings
        : (json_decode((string) ($hubSettings->theme_settings ?? '{}'), true) ?: []);

    $hub = $themeData['hub_menu'] ?? [];
    $hubEnabled = (bool) ($hub['enabled'] ?? false);
    $hubShowInternal = (bool) ($hub['show_on_internal'] ?? true);
    $hubPosition = in_array(($hub['position'] ?? 'top'), ['top', 'bottom'], true) ? ($hub['position'] ?? 'bottom-right') : 'top';
    $hubShowMobile = (bool) ($hub['show_on_mobile'] ?? true);
    $hubItems = is_array($hub['items'] ?? null) ? array_slice(array_values($hub['items']), 0, 5) : [];

    $isHomePage = request()->routeIs('home');
    $shouldRenderHub = $hubEnabled && count($hubItems) > 0 && ($isHomePage || $hubShowInternal);
@endphp

@if($shouldRenderHub)
<style>
    .flx-hub-wrap.is-top {
        position: sticky;
        top: 74px;
        z-index: 40;
        display: flex;
        justify-content: center;
        padding: 10px 12px;
        pointer-events: none;
    }
    .flx-hub-wrap.is-bottom {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 16px;
        z-index: 45;
        display: flex;
        justify-content: center;
        padding: 0 12px;
        pointer-events: none;
    }
    .flx-hub-pill {
        pointer-events: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px;
        border-radius: 9999px;
        background: rgba(24, 24, 28, 0.76);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        border: 1px solid rgba(255, 255, 255, 0.14);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        max-width: calc(100vw - 24px);
        overflow-x: auto;
        scrollbar-width: none;
    }
    .flx-hub-pill::-webkit-scrollbar {
        display: none;
    }
    .flx-hub-item {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 40px;
        padding: 0 20px;
        border-radius: 9999px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.92rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background 0.2s ease, color 0.2s ease, transform 0.15s ease;
    }
    .flx-hub-item:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }
    .flx-hub-item.is-active {
        background: #ffffff;
        color: #0f1115;
        font-weight: 700;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    .flx-hub-item img {
        max-height: 22px;
        max-width: 96px;
        width: auto;
        object-fit: contain;
        display: block;
    }
    .flx-hub-item.is-active img.invert-on-active {
        filter: brightness(0);
    }
    @media (max-width: 640px) {
        @unless($hubShowMobile)
        .flx-hub-wrap {
            display: none !important;
        }
        @endunless
        .flx-hub-wrap.is-top {
            top: 62px;
            padding: 8px;
        }
        .flx-hub-wrap.is-bottom {
            bottom: 12px;
            padding: 0 8px;
        }
        .flx-hub-item.hide-on-mobile {
            display: none !important;
        }
        .flx-hub-item {
            height: 36px;
            padding: 0 14px;
            font-size: 0.84rem;
        }
        .flx-hub-item img {
            max-height: 18px;
        }
    }
</style>

<div class="flx-hub-wrap is-{{ $hubPosition }}" role="navigation" aria-label="Menu principal flutuante">
    <div class="flx-hub-pill">
        @foreach($hubItems as $item)
            @php
                $rawUrl = trim((string) ($item['url'] ?? '/'));
                $label = trim((string) ($item['label'] ?? 'Item'));
                $logoPath = trim((string) ($item['logo'] ?? ''));
                $newTab = (bool) ($item['new_tab'] ?? false);
                $invertActive = (bool) ($item['invert_on_active'] ?? true);
                $itemShowMobile = (bool) ($item['show_on_mobile'] ?? true);

                $parsedTarget = parse_url($rawUrl);
                $targetPath = '/' . ltrim((string) ($parsedTarget['path'] ?? '/'), '/');
                $currentPath = '/' . ltrim(request()->getPathInfo(), '/');

                $isActive = false;
                if (!str_starts_with($rawUrl, 'http://') && !str_starts_with($rawUrl, 'https://')) {
                    if ($targetPath === $currentPath) {
                        parse_str((string) ($parsedTarget['query'] ?? ''), $targetQuery);
                        if (empty($targetQuery)) {
                            $isActive = empty(request()->query('categoria'));
                        } else {
                            $isActive = true;
                            foreach ($targetQuery as $k => $v) {
                                if ((string) request()->query($k) !== (string) $v) {
                                    $isActive = false;
                                    break;
                                }
                            }
                        }
                    }
                }
            @endphp

            <a
                href="{{ $rawUrl }}"
                class="flx-hub-item {{ $isActive ? 'is-active' : '' }} {{ $itemShowMobile ? '' : 'hide-on-mobile' }}"
                @if($newTab) target="_blank" rel="noopener noreferrer" @endif
                title="{{ $label }}"
            >
                @if($logoPath !== '')
                    <img
                        src="{{ asset('storage/' . ltrim($logoPath, '/')) }}"
                        alt="{{ $label }}"
                        class="{{ $invertActive ? 'invert-on-active' : '' }}"
                    >
                @else
                    <span>{{ $label }}</span>
                @endif
            </a>
        @endforeach
    </div>
</div>
@endif
