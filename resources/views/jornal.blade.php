@extends('layouts.app', [
  'includeThemeStyles' => true,
  'showNavbar' => true,
  'showHubMenu' => false,
  'showAudioBar' => true,
  'showFooter' => true,
])

@section('title', ($edition ? $edition->displayTitle() : 'Jornal O Sul — Edição Digital') . ' | Fluxo')

@section('body_class', 'bg-[#0a0a0c] text-white antialiased selection:bg-red-600 selection:text-white min-h-screen')

@push('styles')
<style>
  :root {
    --flx-nav-h: 62px;
    --flx-page-top: 4px;
  }
  .flx-jornal-page {
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
    padding: var(--flx-page-top) 6px 36px;
  }
  .flx-jornal-hero {
    background: #121217;
    border: 1px solid rgba(255, 255, 255, 0.09);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 18px 46px rgba(0, 0, 0, 0.5);
  }
  .flx-jornal-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 7px 12px;
    background: rgba(255, 255, 255, 0.03);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  }
  .flx-jornal-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    min-width: 0;
  }
  .flx-jornal-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 9999px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    white-space: nowrap;
  }
  .flx-jornal-badge.is-today {
    background: rgba(220, 38, 38, 0.18);
    color: #fca5a5;
    border: 1px solid rgba(248, 113, 113, 0.38);
  }
  .flx-jornal-badge.is-archive {
    background: rgba(245, 158, 11, 0.16);
    color: #fcd34d;
    border: 1px solid rgba(251, 191, 36, 0.35);
  }
  .flx-jornal-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .flx-jornal-date-pill {
    font-size: 0.78rem;
    color: rgba(255, 255, 255, 0.65);
    font-weight: 600;
    white-space: nowrap;
  }
  .flx-jornal-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
  }
  .flx-j-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: 31px;
    padding: 0 11px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 600;
    color: #ffffff;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    text-decoration: none;
    cursor: pointer;
    user-select: none;
    transition: background 0.16s ease, border-color 0.16s ease;
  }
  .flx-j-btn:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: rgba(255, 255, 255, 0.28);
  }
  .flx-j-btn.is-active {
    background: rgba(220, 38, 38, 0.28);
    border-color: rgba(248, 113, 113, 0.55);
  }
  .flx-j-btn.is-primary {
    background: #dc2626;
    border-color: #ef4444;
  }
  .flx-j-btn.is-primary:hover {
    background: #b91c1c;
  }
  .flx-j-page-indicator {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 31px;
    padding: 0 10px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 700;
    background: rgba(0, 0, 0, 0.38);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: rgba(255, 255, 255, 0.9);
  }
  .flx-j-page-input {
    width: 42px;
    text-align: center;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 5px;
    color: #fff;
    font-size: 11.5px;
    font-weight: 700;
    padding: 1px 3px;
  }

  /* Palco do Flipbook ocupando o máximo da tela */
  .flx-flip-shell {
    position: relative;
    background: radial-gradient(circle at center, #1b1c22 0%, #0e0e13 100%);
    overflow: hidden;
  }
  .flx-flip-shell:fullscreen {
    display: flex;
    flex-direction: column;
    height: 100vh;
    width: 100vw;
    background: #0b0b0f;
  }
  .flx-flip-viewport {
    position: relative;
    width: 100%;
    height: calc(100dvh - var(--flx-nav-h) - 56px);
    min-height: 460px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    touch-action: pan-y;
    cursor: zoom-in;
    user-select: none;
    -webkit-user-select: none;
  }
  .flx-flip-shell:fullscreen .flx-flip-viewport {
    flex: 1;
    height: 100vh;
  }
  .flx-flip-shell.is-zoomed .flx-flip-viewport {
    touch-action: none;
    cursor: grab;
  }
  .flx-flip-shell.is-dragging .flx-flip-viewport {
    cursor: grabbing;
  }
  .flx-flip-shell.is-zoomed .flx-flip-book,
  .flx-flip-shell.is-pinching .flx-flip-book {
    pointer-events: none;
  }
  .flx-flip-pan-layer {
    transform-origin: center center;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .flx-flip-pan-layer.is-animated {
    will-change: transform;
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
  }
  .flx-flip-shell.is-dragging .flx-flip-pan-layer,
  .flx-flip-shell.is-pinching .flx-flip-pan-layer {
    will-change: transform;
  }
  .flx-flip-center-shift {
    transition: transform 0.26s ease;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .flx-flip-book {
    margin: 0 auto;
  }
  .flx-flip-page {
    background: #ffffff;
    overflow: hidden;
    box-shadow: inset 0 0 14px rgba(0, 0, 0, 0.12);
  }
  .flx-flip-page img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
    user-select: none;
    -webkit-user-drag: none;
    pointer-events: none;
    background: #ffffff;
  }

  .flx-nav-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 25;
    width: 40px;
    height: 40px;
    border-radius: 9999px;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(12, 12, 16, 0.72);
    backdrop-filter: blur(8px);
    color: #ffffff;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.16s ease, transform 0.14s ease, opacity 0.16s ease;
  }
  .flx-nav-arrow:hover {
    background: rgba(220, 38, 38, 0.9);
    transform: translateY(-50%) scale(1.06);
  }
  .flx-nav-arrow.prev { left: 10px; }
  .flx-nav-arrow.next { right: 10px; }

  /* Dica flutuante quando o zoom está ativo */
  .flx-zoom-hud {
    position: absolute;
    left: 50%;
    bottom: 12px;
    transform: translateX(-50%);
    z-index: 26;
    display: none;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 9999px;
    background: rgba(10, 10, 14, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.18);
    backdrop-filter: blur(10px);
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.9);
    white-space: nowrap;
  }
  .flx-flip-shell.is-zoomed .flx-zoom-hud {
    display: inline-flex;
  }
  .flx-zoom-hud button {
    background: rgba(220, 38, 38, 0.9);
    color: #fff;
    border: 0;
    border-radius: 9999px;
    padding: 2px 9px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
  }

  /* Gaveta de Miniaturas (oculta por padrão, abre sobreposta sem diminuir o jornal) */
  .flx-thumbs-bar {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 30;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    overflow-x: auto;
    background: rgba(10, 10, 14, 0.92);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-top: 1px solid rgba(255, 255, 255, 0.14);
    box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.55);
  }
  .flx-thumbs-bar.is-hidden {
    display: none;
  }
  .flx-thumb-item {
    flex: 0 0 auto;
    width: 60px;
    background: transparent;
    border: 2px solid transparent;
    border-radius: 8px;
    padding: 2px;
    cursor: pointer;
    text-align: center;
    transition: border-color 0.16s ease, transform 0.14s ease;
  }
  .flx-thumb-item:hover {
    transform: translateY(-2px);
    border-color: rgba(255, 255, 255, 0.35);
  }
  .flx-thumb-item.is-active {
    border-color: #ef4444;
    background: rgba(239, 68, 68, 0.18);
  }
  .flx-thumb-item img {
    width: 100%;
    aspect-ratio: 3 / 4.2;
    object-fit: cover;
    border-radius: 4px;
    display: block;
    background: #23232b;
  }
  .flx-thumb-num {
    display: block;
    margin-top: 2px;
    font-size: 10px;
    font-weight: 700;
    color: rgba(255, 255, 255, 0.78);
  }

  /* Seção Edições Anteriores */
  .flx-archive-section {
    max-width: 1440px;
    margin: 34px auto 0;
    padding: 0 10px;
  }
  .flx-archive-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 18px;
  }
  .flx-archive-title {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 800;
  }
  .flx-archive-subtitle {
    margin: 4px 0 0;
    font-size: 0.86rem;
    color: rgba(255, 255, 255, 0.62);
  }
  .flx-archive-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .flx-archive-input,
  .flx-archive-select {
    height: 36px;
    padding: 0 12px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-size: 13px;
  }
  .flx-archive-select option {
    background: #141418;
    color: #ffffff;
  }
  .flx-archive-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 16px;
  }
  .flx-archive-card {
    display: flex;
    flex-direction: column;
    background: rgba(255, 255, 255, 0.035);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 14px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .flx-archive-card:hover {
    transform: translateY(-4px);
    border-color: rgba(239, 68, 68, 0.65);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.45);
  }
  .flx-archive-cover {
    position: relative;
    aspect-ratio: 3 / 4.2;
    background: #18181f;
    overflow: hidden;
  }
  .flx-archive-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
  }
  .flx-archive-card:hover .flx-archive-cover img {
    transform: scale(1.03);
  }
  .flx-archive-date-tag {
    position: absolute;
    left: 8px;
    top: 8px;
    padding: 3px 8px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 800;
    background: rgba(10, 10, 14, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #ffffff;
  }
  .flx-archive-pages-tag {
    position: absolute;
    right: 8px;
    bottom: 8px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
    background: rgba(10, 10, 14, 0.82);
    color: rgba(255, 255, 255, 0.85);
  }
  .flx-archive-info {
    padding: 10px 12px 12px;
  }
  .flx-archive-card-title {
    margin: 0;
    font-size: 0.86rem;
    font-weight: 700;
    line-height: 1.3;
    color: #ffffff;
  }
  .flx-archive-empty {
    padding: 28px 18px;
    text-align: center;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px dashed rgba(255, 255, 255, 0.14);
    color: rgba(255, 255, 255, 0.65);
    font-size: 0.9rem;
  }

  /* Fallback iframe */
  .flx-fallback-frame-box {
    width: 100%;
    height: calc(100dvh - var(--flx-nav-h) - 56px);
    min-height: 520px;
    background: #141418;
  }
  .flx-fallback-iframe {
    width: 100%;
    height: 100%;
    border: 0;
    display: block;
  }

  .flx-desktop-only {
    display: inline-flex;
  }

  @media (max-width: 768px) {
    .flx-jornal-page {
      padding: var(--flx-page-top) 2px 28px;
    }
    .flx-jornal-hero {
      border-radius: 8px;
    }
    .flx-jornal-topbar {
      padding: 6px 8px;
      gap: 6px;
    }
    .flx-jornal-date-pill,
    .flx-desktop-only {
      display: none !important;
    }
    .flx-jornal-title {
      font-size: 0.9rem;
    }
    .flx-j-btn {
      height: 29px;
      padding: 0 9px;
      font-size: 11px;
    }
    .flx-j-page-indicator {
      height: 29px;
      padding: 0 8px;
      font-size: 11px;
    }
    .flx-flip-viewport {
      height: calc(100dvh - var(--flx-nav-h) - 82px);
      min-height: 420px;
    }
    .flx-nav-arrow {
      width: 34px;
      height: 34px;
      font-size: 17px;
    }
    .flx-nav-arrow.prev { left: 6px; }
    .flx-nav-arrow.next { right: 6px; }
    .flx-archive-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }
  }

  /* FLX_MOBILE_NAV_PATCH */
  :root { --flx-topbar-h: 44px; }
  .flx-mobile-only { display: none; }
  .flx-flip-viewport {
    height: calc(100dvh - var(--flx-nav-h, 0px) - var(--flx-topbar-h, 44px) - var(--flx-page-top, 4px) - 8px) !important;
  }
  @media (max-width: 768px) {
    body. #flx-main-header {
      display: none !important;
    }
    .flx-mobile-only {
      display: inline-flex !important;
    }
    .flx-jornal-topbar {
      flex-wrap: nowrap !important;
      padding: 5px 8px !important;
      gap: 6px !important;
    }
    .flx-jornal-meta {
      flex-wrap: nowrap !important;
      flex-shrink: 0 !important;
      gap: 5px !important;
    }
    .flx-jornal-badge,
    .flx-jornal-title,
    .flx-jornal-date-pill,
    .flx-desktop-only {
      display: none !important;
    }
    .flx-jornal-toolbar {
      flex-wrap: nowrap !important;
      overflow-x: auto !important;
      scrollbar-width: none;
      gap: 5px !important;
      min-width: 0;
      justify-content: flex-end;
    }
    .flx-jornal-toolbar::-webkit-scrollbar { display: none; }
    .flx-j-btn, .flx-j-page-indicator {
      flex-shrink: 0 !important;
      white-space: nowrap !important;
    }
    .flx-flip-viewport {
      min-height: 380px !important;
    }
  }

  /* FLX_SINGLE_ROW_TOOLBAR */
  .flx-jornal-topbar {
    flex-wrap: nowrap !important;
    gap: 8px !important;
    padding: 6px 10px !important;
    min-height: 42px;
  }
  .flx-jornal-meta {
    flex-wrap: nowrap !important;
    min-width: 0;
    overflow: hidden;
    gap: 7px !important;
  }
  .flx-jornal-toolbar {
    flex-wrap: nowrap !important;
    flex-shrink: 0;
    gap: 5px !important;
  }
  .flx-j-btn.flx-icon-btn {
    width: 31px !important;
    padding: 0 !important;
    font-size: 15px !important;
    line-height: 1 !important;
  }
  .flx-j-btn.flx-fs-icon {
    font-size: 16px !important;
  }
  @media (max-width: 768px) {
    .flx-jornal-topbar {
      padding: 5px 6px !important;
      gap: 4px !important;
      min-height: 40px;
    }
    .flx-jornal-toolbar {
      overflow-x: visible !important;
      gap: 4px !important;
    }
    .flx-j-btn,
    .flx-j-page-indicator {
      height: 30px !important;
    }
    .flx-j-btn.flx-icon-btn,
    .flx-j-btn.flx-thumbs-btn {
      width: 30px !important;
      padding: 0 !important;
      font-size: 15px !important;
    }
    .flx-j-page-indicator {
      padding: 0 7px !important;
      gap: 3px !important;
      font-size: 11px !important;
    }
    .flx-j-page-input {
      width: 34px !important;
      font-size: 11px !important;
      padding: 1px 2px !important;
    }
  }

  /* FLX_MOBILE_META_RESTORE */
  @media (max-width: 768px) {
    .flx-jornal-topbar {
      flex-wrap: wrap !important;
      padding: 5px 8px !important;
      row-gap: 5px !important;
      column-gap: 6px !important;
    }
    .flx-jornal-meta {
      width: 100%;
      display: flex !important;
      flex-wrap: nowrap !important;
      align-items: center !important;
      gap: 6px !important;
      overflow: hidden;
    }
    .flx-jornal-badge {
      display: inline-flex !important;
      padding: 2px 7px !important;
      font-size: 9.5px !important;
      flex-shrink: 0;
    }
    .flx-jornal-title {
      display: inline-flex !important;
      font-size: 0.85rem !important;
      flex-shrink: 0;
    }
    .flx-jornal-date-pill {
      display: inline-flex !important;
      font-size: 0.74rem !important;
      color: rgba(255, 255, 255, 0.72) !important;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .flx-jornal-toolbar {
      width: 100%;
      justify-content: space-between !important;
    }
  }

  /* FLX_MOBILE_UX_TIGHTEN */
  @media (max-width: 768px) {
    .flx-jornal-page {
      padding: var(--flx-page-top, 2px) 4px 20px !important;
    }
    .flx-jornal-topbar {
      padding: 4px 6px !important;
      row-gap: 4px !important;
    }
    .flx-flip-viewport {
      height: calc(100dvh - var(--flx-nav-h, 0px) - var(--flx-topbar-h, 68px) - var(--flx-page-top, 2px) - 4px) !important;
      min-height: 440px !important;
    }
  }

  /* FLX_CENTER_META_AND_ZOOM_PCT */
  .flx-j-btn.flx-zoom-pct {
    display: inline-flex !important;
    min-width: 46px;
    padding: 0 8px !important;
    font-size: 11px !important;
    font-variant-numeric: tabular-nums;
  }
  @media (max-width: 768px) {
    .flx-jornal-topbar {
      flex-wrap: wrap !important;
      justify-content: center !important;
      padding: 6px 8px !important;
      row-gap: 6px !important;
    }
    .flx-jornal-meta {
      width: 100%;
      display: flex !important;
      flex-wrap: wrap !important;
      align-items: center !important;
      justify-content: center !important;
      text-align: center;
      gap: 6px !important;
      overflow: visible !important;
    }
    .flx-jornal-badge {
      display: inline-flex !important;
      justify-content: center !important;
    }
    .flx-jornal-title {
      display: inline-block !important;
      font-size: 0.9rem !important;
      white-space: normal !important;
      text-align: center;
    }
    .flx-jornal-date-pill {
      display: inline-block !important;
      font-size: 0.76rem !important;
      white-space: nowrap !important;
    }
    .flx-jornal-toolbar {
      width: 100%;
      flex-wrap: wrap !important;
      justify-content: center !important;
      gap: 5px !important;
    }
    .flx-j-btn.flx-zoom-pct {
      display: inline-flex !important;
      height: 30px !important;
      min-width: 42px;
      padding: 0 7px !important;
      font-size: 10.5px !important;
    }
  }

  /* FLX_PSEUDO_FULLSCREEN */
  .flx-jornal-hero.is-pseudo-fullscreen {
    position: fixed !important;
    inset: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    max-width: 100vw !important;
    max-height: 100vh !important;
    z-index: 9999 !important;
    margin: 0 !important;
    border-radius: 0 !important;
    border: 0 !important;
    background: #0e0e13 !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
  }
  .flx-jornal-hero.is-pseudo-fullscreen .flx-jornal-topbar {
    flex: 0 0 auto;
    background: #14141b;
    z-index: 30;
  }
  .flx-jornal-hero.is-pseudo-fullscreen .flx-flip-shell {
    flex: 1 1 auto !important;
    width: 100% !important;
    height: auto !important;
    min-height: 0 !important;
  }
  .flx-jornal-hero.is-pseudo-fullscreen .flx-flip-viewport {
    width: 100% !important;
    height: 100% !important;
    min-height: 0 !important;
  }

  /* FLX_MOBILE_SINGLE_SWIPE_FIX */
  .flx-flip-shell.is-single-mode .flx-flip-book {
    pointer-events: none;
  }
</style>
@endpush

@section('content')
<main class="flx-jornal-page">
  @if($edition && count($pages) > 0)
    {{-- DESTAQUE PRINCIPAL: EDIÇÃO DO DIA (OU EDIÇÃO SELECIONADA) --}}
    <section class="flx-jornal-hero" aria-label="Leitor do Jornal O Sul">
      <div class="flx-jornal-topbar">
        <div class="flx-jornal-meta">
          @if($isTodayEdition)
            <span class="flx-jornal-badge is-today">ED DIA</span>
          @else
            <span class="flx-jornal-badge is-archive"><span class="flx-desktop-only">Edição Anterior</span><span class="flx-mobile-only">ED ANT</span></span>
            @if($latestEdition)
              <a href="{{ route('jornal.index') }}" class="flx-j-btn is-primary">
                ← Edição do Dia
              </a>
            @endif
          @endif

          <h1 class="flx-jornal-title">{{ $edition->displayTitle() }}</h1>
          <span class="flx-jornal-date-pill">{{ $edition->formattedDate() }} • {{ count($pages) }} págs.</span>
        </div>

        <div class="flx-jornal-toolbar">
          <div class="flx-j-page-indicator">
            <span class="flx-desktop-only">Pág.</span>
            <input type="number" id="flx-page-jump" class="flx-j-page-input" min="1" max="{{ count($pages) }}" value="{{ min($initialPage, count($pages)) }}" aria-label="Ir para página">
            <span>/ {{ count($pages) }}</span>
          </div>

          <button type="button" id="flx-zoom-out" class="flx-j-btn flx-icon-btn" title="Diminuir zoom" aria-label="Diminuir zoom">−</button>
          <button type="button" id="flx-zoom-reset" class="flx-j-btn flx-zoom-pct" title="Voltar para 100%">100%</button>
          <button type="button" id="flx-zoom-in" class="flx-j-btn flx-icon-btn" title="Aumentar zoom" aria-label="Aumentar zoom">+</button>
          <button type="button" id="flx-spread-toggle" class="flx-j-btn flx-desktop-only" title="Alternar entre página dupla e página única">1 pág.</button>
          <button type="button" id="flx-thumbs-toggle" class="flx-j-btn flx-thumbs-btn" aria-expanded="false" title="Miniaturas" aria-label="Miniaturas"><span class="flx-desktop-only">Miniaturas</span><span class="flx-mobile-only" aria-hidden="true">▦</span></button>
          <button type="button" id="flx-fs-btn" class="flx-j-btn flx-icon-btn flx-fs-icon" title="Tela cheia" aria-label="Tela cheia">⛶</button>

          @if($edition->pdfUrl())
            <button type="button" id="flx-pdf-modal-open" class="flx-j-btn" title="Salvar como PDF">
              PDF ↓
            </button>
          @endif

          @if($archiveEditions->total() > 0)
            <a href="#edicoes-anteriores" class="flx-j-btn flx-desktop-only">
              Anteriores ↓
            </a>
          @endif
        </div>
      </div>

      <div id="flx-flip-shell" class="flx-flip-shell">
        <button type="button" id="flx-prev-btn" class="flx-nav-arrow prev" aria-label="Página anterior">‹</button>
        <button type="button" id="flx-next-btn" class="flx-nav-arrow next" aria-label="Próxima página">›</button>
<div id="flx-flip-viewport" class="flx-flip-viewport" title="Duplo clique ou pinça para dar zoom">
          <div id="flx-flip-pan-layer" class="flx-flip-pan-layer">
            <div id="flx-flip-center-shift" class="flx-flip-center-shift">
              <div id="flx-flip-book" class="flx-flip-book"></div>
            </div>
          </div>
        </div>

        <div class="flx-zoom-hud" aria-live="polite">
          <span id="flx-zoom-hud-text">Arraste para mover</span>
          <button type="button" id="flx-zoom-hud-reset">100%</button>
        </div>

        {{-- Miniaturas ocultas por padrão --}}
        <div id="flx-thumbs-bar" class="flx-thumbs-bar no-scrollbar is-hidden" aria-label="Miniaturas das páginas">
          @foreach($pages as $p)
            <button
              type="button"
              class="flx-thumb-item {{ $loop->first ? 'is-active' : '' }}"
              data-page-index="{{ $loop->index }}"
              title="Ir para página {{ $p['number'] }}"
            >
              <img src="{{ $p['thumb'] }}" alt="Página {{ $p['number'] }}" loading="lazy">
              <span class="flx-thumb-num">{{ $p['number'] }}</span>
            </button>
          @endforeach
        </div>
      </div>
    </section>

    {{-- SEÇÃO DEDICADA: EDIÇÕES ANTERIORES --}}
    <section id="edicoes-anteriores" class="flx-archive-section" aria-label="Edições Anteriores">
      <div class="flx-archive-header">
        <div>
          <h2 class="flx-archive-title">Edições Anteriores</h2>
          <p class="flx-archive-subtitle">
            Consulte o acervo digital do Jornal O Sul por data ou edição.
          </p>
        </div>

        <form method="GET" action="{{ $isTodayEdition ? route('jornal.index') : route('jornal.show', $edition) }}#edicoes-anteriores" class="flx-archive-filters">
          @if($availableMonths->count() > 0)
            <select name="mes" class="flx-archive-select" onchange="this.form.submit()" aria-label="Filtrar por mês">
              <option value="">Todos os meses</option>
              @foreach($availableMonths as $ym)
                @php
                  [$y, $m] = explode('-', $ym);
                  $monthNames = [
                    '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril',
                    '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
                    '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro',
                  ];
                  $label = ($monthNames[$m] ?? $m) . ' / ' . $y;
                @endphp
                <option value="{{ $ym }}" @selected($selectedMonth === $ym)>{{ $label }}</option>
              @endforeach
            </select>
          @endif

          <input
            type="search"
            name="q"
            value="{{ $search }}"
            placeholder="Buscar data (dd/mm/aaaa) ou título..."
            class="flx-archive-input"
          >

          <button type="submit" class="flx-j-btn">Filtrar</button>

          @if($selectedMonth !== '' || $search !== '')
            <a href="{{ $isTodayEdition ? route('jornal.index') : route('jornal.show', $edition) }}#edicoes-anteriores" class="flx-j-btn">
              Limpar
            </a>
          @endif
        </form>
      </div>

      @if($archiveEditions->count() > 0)
        <div class="flx-archive-grid">
          @foreach($archiveEditions as $item)
            <a href="{{ route('jornal.show', $item) }}" class="flx-archive-card">
              <div class="flx-archive-cover">
                @if($item->coverUrl())
                  <img src="{{ $item->coverUrl() }}" alt="{{ $item->displayTitle() }}" loading="lazy">
                @endif
                <span class="flx-archive-date-tag">{{ $item->formattedDate() }}</span>
                <span class="flx-archive-pages-tag">{{ $item->pages_count }} págs.</span>
              </div>
              @php $jornalBoxColor = \App\Models\SiteSetting::current()->theme()['jornal_title_color'] ?? '#0074e8'; @endphp
<div class="flx-archive-info" style="background: {{ $jornalBoxColor }} !important;">
                @php $jornalTitleColor = \App\Models\SiteSetting::current()->theme()['jornal_title_color'] ?? '#0074e8'; @endphp
<h3 class="flx-archive-card-title" style="color: #ffffff !important;">{{ $item->displayTitle() }}</h3>
              </div>
            </a>
          @endforeach
        </div>

        @if($archiveEditions->hasPages())
          <div style="margin-top: 24px;">
            {{ $archiveEditions->fragment('edicoes-anteriores')->links() }}
          </div>
        @endif
      @else
        <div class="flx-archive-empty">
          @if($selectedMonth !== '' || $search !== '')
            Nenhuma edição anterior encontrada para esse filtro.
          @else
            Ainda não há edições anteriores no acervo. Assim que novas edições forem publicadas no painel, elas aparecerão aqui automaticamente.
          @endif
        </div>
      @endif
    </section>
  @else
    {{-- FALLBACK ENQUANTO NENHUMA EDIÇÃO FOI SUBIDA NO PAINEL --}}
    @php
      $flipUrl = 'https://flip.osul.com.br/index-h5.html' . ($initialPage > 1 ? '#page=' . $initialPage : '');
    @endphp
    <section class="flx-jornal-hero">
      <div class="flx-jornal-topbar">
        <div class="flx-jornal-meta">
          <span class="flx-jornal-badge is-today">ED DIA</span>
          <h1 class="flx-jornal-title">Jornal O Sul — Edição Digital</h1>
        </div>
        <div class="flx-jornal-toolbar">
          @if(auth()->user()?->is_admin)
            <a href="{{ url('/admin/newspaper-editions/create') }}" class="flx-j-btn is-primary">
              + Subir 1ª Edição no Fluxo
            </a>
          @endif
          <a href="{{ $flipUrl }}" target="_blank" rel="noopener noreferrer" class="flx-j-btn">
            Abrir em nova aba ↗
          </a>
        </div>
      </div>

      <div class="flx-fallback-frame-box">
        <iframe
          src="{{ $flipUrl }}"
          title="Jornal O Sul — Edição Digital"
          class="flx-fallback-iframe"
          allow="fullscreen"
          allowfullscreen
        ></iframe>
      </div>
    </section>
  @endif
</main>
@endsection

@if($edition && count($pages) > 0)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.min.js"></script>
<script>
  (function () {
    // 1. Cola a área do jornal logo abaixo do menu sem duplicar o espaçamento
        // FLX_MOBILE_NAV_JS
    function syncNavbarHeight() {
      const hdr = document.getElementById('flx-main-header');
      let navH = 0;
      let isFixedNav = false;

      if (hdr) {
        const st = window.getComputedStyle(hdr);
        if (st.display !== 'none' && st.visibility !== 'hidden') {
          navH = Math.round(hdr.getBoundingClientRect().height);
          isFixedNav = (st.position === 'fixed');
        }
      }

      const mainEl = document.querySelector('.flx-jornal-page');
      const mainOffsetTop = mainEl ? Math.round(mainEl.offsetTop) : 0;
      const overlap = (navH > 0 && isFixedNav) ? Math.max(0, navH - mainOffsetTop) : 0;
      const gap = window.innerWidth <= 768 ? 2 : 4;

      const topbarEl = document.querySelector('.flx-jornal-topbar');
      const topbarH = topbarEl ? Math.round(topbarEl.getBoundingClientRect().height) : 44;

      document.documentElement.style.setProperty('--flx-nav-h', navH + 'px');
      document.documentElement.style.setProperty('--flx-topbar-h', topbarH + 'px');
      document.documentElement.style.setProperty('--flx-page-top', (overlap + gap) + 'px');
    }
    syncNavbarHeight();

    const pages = @json($pages);
    const editionTitle = @json($edition->displayTitle());
    const totalPages = pages.length;
    if (!totalPages) return;

    const shell = document.getElementById('flx-flip-shell');
    const viewport = document.getElementById('flx-flip-viewport');
    const panLayer = document.getElementById('flx-flip-pan-layer');
    const centerShift = document.getElementById('flx-flip-center-shift');
    // let: o container é recriado a cada rebuild (StPageFlip.destroy() remove o elemento do DOM)
    let bookEl = document.getElementById('flx-flip-book');
    const pageJump = document.getElementById('flx-page-jump');
    const prevBtn = document.getElementById('flx-prev-btn');
    const nextBtn = document.getElementById('flx-next-btn');
    const zoomInBtn = document.getElementById('flx-zoom-in');
    const zoomOutBtn = document.getElementById('flx-zoom-out');
    const zoomResetBtn = document.getElementById('flx-zoom-reset');
    const zoomHudReset = document.getElementById('flx-zoom-hud-reset');
    const spreadToggle = document.getElementById('flx-spread-toggle');
    const thumbsBar = document.getElementById('flx-thumbs-bar');
    const thumbsToggle = document.getElementById('flx-thumbs-toggle');
    const fsBtn = document.getElementById('flx-fs-btn');
    const thumbButtons = Array.from(document.querySelectorAll('.flx-thumb-item'));

    let currentIndex = Math.max(0, Math.min(totalPages - 1, ({{ (int) $initialPage }} - 1)));
    const hashMatch = window.location.hash.match(/#(?:pagina|page)=(\d+)/i);
    if (hashMatch) {
      const hPage = parseInt(hashMatch[1], 10);
      if (hPage >= 1 && hPage <= totalPages) currentIndex = hPage - 1;
    }

    let pageRatio = 0.72;
    let pageFlip = null;
    let forceSinglePage = false;
    let isSingleMode = window.innerWidth < 768;
    let bookW = 500;
    let bookH = 700;

    // Estado de Zoom e Arraste (Pan)
    const MIN_ZOOM = 1;
    const MAX_ZOOM = 3.5;
    let zoom = 1;
    let panX = 0;
    let panY = 0;

    function clampPan() {
      if (zoom <= 1.01) {
        panX = 0;
        panY = 0;
        return;
      }
      const vw = viewport.clientWidth || 1;
      const vh = viewport.clientHeight || 1;
      const visibleContentW = (!isSingleMode && currentIndex === 0) ? (bookW / 2) : bookW;
      const maxX = Math.max(40, ((visibleContentW * zoom) - vw) / 2 + 50);
      const maxY = Math.max(40, ((bookH * zoom) - vh) / 2 + 50);
      panX = Math.max(-maxX, Math.min(maxX, panX));
      panY = Math.max(-maxY, Math.min(maxY, panY));
    }

    let zoomAnimTimer = null;
    function applyTransform(animated) {
      clampPan();
      if (zoomAnimTimer) {
        clearTimeout(zoomAnimTimer);
        zoomAnimTimer = null;
      }
      panLayer.classList.toggle('is-animated', Boolean(animated));
      if (animated) {
        zoomAnimTimer = setTimeout(() => {
          panLayer.classList.remove('is-animated');
          zoomAnimTimer = null;
        }, 250);
      }
      panLayer.style.transform = zoom <= 1.01
        ? ''
        : 'translate(' + panX.toFixed(1) + 'px, ' + panY.toFixed(1) + 'px) scale(' + zoom.toFixed(3) + ')';

      const zoomed = zoom > 1.02;
      shell.classList.toggle('is-zoomed', zoomed);
      if (zoomResetBtn) zoomResetBtn.textContent = Math.round(zoom * 100) + '%';
    }

    function setZoomAt(targetZoom, clientX, clientY, animated) {
      const nextZoom = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, targetZoom));
      if (nextZoom <= 1.02) {
        zoom = 1;
        panX = 0;
        panY = 0;
        applyTransform(animated);
        return;
      }

      const rect = viewport.getBoundingClientRect();
      const cx = rect.left + rect.width / 2;
      const cy = rect.top + rect.height / 2;
      const dx = (typeof clientX === 'number' ? clientX : cx) - cx;
      const dy = (typeof clientY === 'number' ? clientY : cy) - cy;

      const scaleFactor = nextZoom / zoom;
      panX = dx - (dx - panX) * scaleFactor;
      panY = dy - (dy - panY) * scaleFactor;
      zoom = nextZoom;
      applyTransform(animated);
    }

    function resetZoom(animated) {
      setZoomAt(1, null, null, animated);
    }

    function updateCoverCentering() {
      if (isSingleMode) {
        centerShift.style.transform = '';
        return;
      }
      if (currentIndex === 0) {
        centerShift.style.transform = 'translateX(-25%)';
      } else if (totalPages % 2 === 0 && currentIndex === totalPages - 1) {
        centerShift.style.transform = 'translateX(25%)';
      } else {
        centerShift.style.transform = 'translateX(0%)';
      }
    }

    function syncUI(idx) {
      currentIndex = Math.max(0, Math.min(totalPages - 1, idx));
      if (pageJump) pageJump.value = String(currentIndex + 1);
      updateCoverCentering();

      thumbButtons.forEach((btn, i) => {
        btn.classList.toggle('is-active', i === currentIndex);
      });

      const activeThumb = thumbButtons[currentIndex];
      if (activeThumb && thumbsBar && !thumbsBar.classList.contains('is-hidden')) {
        activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
      }

      if (window.history && window.history.replaceState) {
        const nextHash = '#pagina=' + (currentIndex + 1);
        if (window.location.hash !== nextHash) {
          window.history.replaceState(null, '', window.location.pathname + window.location.search + nextHash);
        }
      }
    }

    function computePageSize() {
      const availW = Math.max(260, viewport.clientWidth - 16);
      const availH = Math.max(320, viewport.clientHeight - 12);
      const portraitScreen = window.innerWidth < 900 || availH > availW * 0.92;
      isSingleMode = forceSinglePage || portraitScreen;

      let pW, pH;
      if (isSingleMode) {
        pH = Math.floor(availH);
        pW = Math.floor(pH * pageRatio);
        if (pW > availW) {
          pW = Math.floor(availW);
          pH = Math.floor(pW / pageRatio);
        }
        bookW = pW;
        bookH = pH;
      } else {
        pH = Math.floor(availH);
        pW = Math.floor(pH * pageRatio);
        if (pW * 2 > availW) {
          pW = Math.floor(availW / 2);
          pH = Math.floor(pW / pageRatio);
        }
        bookW = pW * 2;
        bookH = pH;
      }

      if (spreadToggle) {
        spreadToggle.textContent = forceSinglePage ? '2 págs.' : '1 pág.';
        spreadToggle.classList.toggle('is-active', forceSinglePage);
      }

      return { width: Math.max(200, pW), height: Math.max(280, pH) };
    }

    function renderFallbackPage(idx) {
      const nodes = Array.from(bookEl.querySelectorAll('.flx-flip-page'));
      nodes.forEach((node, i) => {
        node.style.display = i === idx ? 'block' : 'none';
        node.style.width = bookW + 'px';
        node.style.height = bookH + 'px';
      });
    }

    let pageImgs = [];

    function hydrateNearbyPages(centerIdx) {
      if (!pageImgs.length) return;
      const base = Math.max(0, Math.min(totalPages - 1, Number(centerIdx) || 0));
      const offsets = [0, 1, -1, 2, 3, -2, 4, 5, -3];
      offsets.forEach((off, order) => {
        const i = base + off;
        if (i < 0 || i >= pageImgs.length) return;
        const img = pageImgs[i];
        if (!img || img.dataset.loaded === '1' || !img.dataset.src) return;
        img.dataset.loaded = '1';
        const load = () => {
          if (order <= 2) img.fetchPriority = 'high';
          img.src = img.dataset.src;
        };
        if (order <= 2) {
          load();
        } else {
          setTimeout(load, (order - 2) * 90);
        }
      });
    }

    function buildFlipbook() {
      resetZoom(false);

      if (pageFlip) {
        try { pageFlip.destroy(); } catch (_) {}
        pageFlip = null;
      }

      // pageFlip.destroy() faz block.remove(): o #flx-flip-book sai do DOM e reutilizá-lo
      // deixava o jornal invisível após qualquer rebuild (resize, rotação, 1/2 páginas).
      // Por isso o container é sempre recriado do zero.
      if (bookEl && bookEl.isConnected) bookEl.remove();
      bookEl = document.createElement('div');
      bookEl.id = 'flx-flip-book';
      bookEl.className = 'flx-flip-book';
      centerShift.appendChild(bookEl);

      pageImgs = [];
      const frag = document.createDocumentFragment();
      pages.forEach((p, idx) => {
        const div = document.createElement('div');
        div.className = 'flx-flip-page';
        div.dataset.density = (idx === 0 || idx === totalPages - 1) ? 'hard' : 'soft';

        const img = document.createElement('img');
        img.dataset.src = p.image;
        img.alt = editionTitle + ' — Página ' + p.number;
        img.decoding = 'async';
        img.addEventListener('error', () => {
          const tries = parseInt(img.dataset.retry || '0', 10);
          if (tries >= 3 || !img.dataset.src) return;
          img.dataset.retry = String(tries + 1);
          const sep = img.dataset.src.includes('?') ? '&' : '?';
          setTimeout(() => {
            img.src = img.dataset.src + sep + '_r=' + (tries + 1);
          }, 500 * (tries + 1));
        });
        pageImgs[idx] = img;
        div.appendChild(img);
        frag.appendChild(div);
      });
      bookEl.appendChild(frag);
      hydrateNearbyPages(currentIndex);

      const dims = computePageSize();
      shell.classList.toggle('is-single-mode', isSingleMode);

      if (typeof St === 'undefined' || !St.PageFlip) {
        renderFallbackPage(currentIndex);
        syncUI(currentIndex);
        return;
      }

      pageFlip = new St.PageFlip(bookEl, {
        width: dims.width,
        height: dims.height,
        size: 'fixed',
        showCover: true,
        usePortrait: isSingleMode,
        disableFlipByClick: true,
        mobileScrollSupport: true,
        maxShadowOpacity: 0.4,
        flippingTime: 550,
        startPage: currentIndex,
      });

      pageFlip.loadFromHTML(bookEl.querySelectorAll('.flx-flip-page'));
      pageFlip.on('flip', (e) => {
        resetZoom(false);
        hydrateNearbyPages(e.data);
        syncUI(e.data);
      });
      syncUI(currentIndex);
    }

    function animateSingleSlide(dir) {
      if (!isSingleMode || !bookEl || typeof bookEl.animate !== 'function' || !dir) return;
      const offset = dir === 'prev' ? '-26px' : '26px';
      try {
        bookEl.animate(
          [
            { transform: 'translate3d(' + offset + ', 0, 0)', opacity: 0.84 },
            { transform: 'translate3d(0, 0, 0)', opacity: 1 }
          ],
          { duration: 190, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
        );
      } catch (_) {}
    }

    function goToPage(idx, dir) {
      hydrateNearbyPages(idx);
      const safe = Math.max(0, Math.min(totalPages - 1, idx));
      if (safe === currentIndex && pageFlip) return;
      const slideDir = dir || (safe < currentIndex ? 'prev' : 'next');
      resetZoom(false);
      if (pageFlip) {
        if (isSingleMode) {
          if (typeof pageFlip.turnToPage === 'function') {
            pageFlip.turnToPage(safe);
          } else if (safe < currentIndex && typeof pageFlip.turnToPrevPage === 'function') {
            pageFlip.turnToPrevPage();
          } else if (safe > currentIndex && typeof pageFlip.turnToNextPage === 'function') {
            pageFlip.turnToNextPage();
          } else {
            pageFlip.flip(safe);
          }
          animateSingleSlide(slideDir);
        } else {
          pageFlip.flip(safe);
        }
      } else {
        renderFallbackPage(safe);
        animateSingleSlide(slideDir);
      }
      syncUI(safe);
    }

    function goPrevPage() {
      resetZoom(false);
      if (currentIndex <= 0) return;
      if (pageFlip && !isSingleMode) {
        pageFlip.flipPrev();
      } else {
        goToPage(currentIndex - 1, 'prev');
      }
    }

    function goNextPage() {
      resetZoom(false);
      if (currentIndex >= totalPages - 1) return;
      if (pageFlip && !isSingleMode) {
        pageFlip.flipNext();
      } else {
        goToPage(currentIndex + 1, 'next');
      }
    }

    // --- INTERAÇÃO PC: Duplo clique + Arraste (Pan) + Roda do mouse ---
    viewport.addEventListener('dblclick', (e) => {
      if (e.target.closest('button')) return;
      e.preventDefault();
      if (zoom <= 1.05) {
        setZoomAt(2.25, e.clientX, e.clientY, true);
      } else {
        resetZoom(true);
      }
    });

    let mouseDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let dragPanStartX = 0;
    let dragPanStartY = 0;

    viewport.addEventListener('mousedown', (e) => {
      if (e.button !== 0 || zoom <= 1.02) return;
      e.preventDefault();
      mouseDragging = true;
      dragStartX = e.clientX;
      dragStartY = e.clientY;
      dragPanStartX = panX;
      dragPanStartY = panY;
      shell.classList.add('is-dragging');
    });

    window.addEventListener('mousemove', (e) => {
      if (!mouseDragging) return;
      panX = dragPanStartX + (e.clientX - dragStartX);
      panY = dragPanStartY + (e.clientY - dragStartY);
      applyTransform(false);
    });

    window.addEventListener('mouseup', () => {
      if (!mouseDragging) return;
      mouseDragging = false;
      shell.classList.remove('is-dragging');
    });

    viewport.addEventListener('wheel', (e) => {
      const shouldZoom = e.ctrlKey || e.metaKey || zoom > 1.02 || Boolean(document.fullscreenElement);
      if (!shouldZoom) return;
      e.preventDefault();
      const factor = e.deltaY < 0 ? 1.18 : (1 / 1.18);
      setZoomAt(zoom * factor, e.clientX, e.clientY, false);
    }, { passive: false });

    // --- INTERAÇÃO CELULAR: Pinça (2 dedos) + Arraste (1 dedo) + Toque duplo ---
    let isPinching = false;
    let pinchStartDist = 0;
    let pinchStartZoom = 1;
    let pinchLastMidX = 0;
    let pinchLastMidY = 0;

    let touchPanning = false;
    let touchSwiping = false;
    let touchSwipeAxis = null;
    let touchStartX = 0;
    let touchStartY = 0;
    let touchLastX = 0;
    let touchStartTime = 0;
    let touchPanStartX = 0;
    let touchPanStartY = 0;
    let touchMoved = false;
    let lastTapTime = 0;
    let lastTapX = 0;
    let lastTapY = 0;

    function touchDist(t1, t2) {
      return Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);
    }

    function clearSwipePreview() {
      if (isSingleMode) {
        centerShift.style.transition = '';
        centerShift.style.transform = '';
      }
    }

    viewport.addEventListener('touchstart', (e) => {
      if (e.touches.length === 2) {
        e.preventDefault();
        isPinching = true;
        touchPanning = false;
        touchSwiping = false;
        touchSwipeAxis = null;
        clearSwipePreview();
        shell.classList.add('is-pinching');
        pinchStartDist = touchDist(e.touches[0], e.touches[1]) || 1;
        pinchStartZoom = zoom;
        pinchLastMidX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
        pinchLastMidY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
      } else if (e.touches.length === 1) {
        touchMoved = false;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
        touchLastX = touchStartX;
        touchStartTime = Date.now();
        touchSwipeAxis = null;
        if (zoom > 1.02) {
          touchPanning = true;
          touchSwiping = false;
          touchPanStartX = panX;
          touchPanStartY = panY;
        } else if (isSingleMode) {
          touchPanning = false;
          touchSwiping = true;
        } else {
          touchPanning = false;
          touchSwiping = false;
        }
      }
    }, { passive: false });

    viewport.addEventListener('touchmove', (e) => {
      if (isPinching && e.touches.length === 2) {
        e.preventDefault();
        const dist = touchDist(e.touches[0], e.touches[1]) || 1;
        const midX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
        const midY = (e.touches[0].clientY + e.touches[1].clientY) / 2;

        panX += (midX - pinchLastMidX);
        panY += (midY - pinchLastMidY);
        pinchLastMidX = midX;
        pinchLastMidY = midY;

        setZoomAt(pinchStartZoom * (dist / pinchStartDist), midX, midY, false);
      } else if (e.touches.length === 1) {
        const dx = e.touches[0].clientX - touchStartX;
        const dy = e.touches[0].clientY - touchStartY;
        touchLastX = e.touches[0].clientX;
        if (Math.hypot(dx, dy) > 10) touchMoved = true;

        if (touchPanning && zoom > 1.02) {
          e.preventDefault();
          panX = touchPanStartX + dx;
          panY = touchPanStartY + dy;
          applyTransform(false);
        } else if (touchSwiping && isSingleMode && zoom <= 1.02) {
          if (!touchSwipeAxis && (Math.abs(dx) > 10 || Math.abs(dy) > 10)) {
            touchSwipeAxis = Math.abs(dx) > Math.abs(dy) * 1.1 ? 'h' : 'v';
          }
          if (touchSwipeAxis === 'h') {
            e.preventDefault();
            const dragPx = Math.max(-85, Math.min(85, dx * 0.35));
            centerShift.style.transition = 'none';
            centerShift.style.transform = 'translate3d(' + dragPx.toFixed(1) + 'px, 0, 0)';
          }
        }
      }
    }, { passive: false });

    viewport.addEventListener('touchend', (e) => {
      if (e.touches.length < 2 && isPinching) {
        isPinching = false;
        shell.classList.remove('is-pinching');
        if (zoom <= 1.08) resetZoom(true);
      }

      if (e.touches.length === 0) {
        const wasHorizontalSwipe = touchSwiping && touchSwipeAxis === 'h' && isSingleMode && zoom <= 1.02;
        const endX = (e.changedTouches && e.changedTouches[0]) ? e.changedTouches[0].clientX : touchLastX;
        const dx = endX - touchStartX;
        const dt = Math.max(1, Date.now() - touchStartTime);
        const velocity = Math.abs(dx) / dt;

        touchPanning = false;
        touchSwiping = false;
        touchSwipeAxis = null;
        clearSwipePreview();

        if (wasHorizontalSwipe) {
          if (Math.abs(dx) >= 40 || (Math.abs(dx) >= 22 && velocity > 0.32)) {
            if (dx < 0) {
              goNextPage();
            } else {
              goPrevPage();
            }
          }
          return;
        }

        if (!touchMoved && e.changedTouches.length === 1) {
          const now = Date.now();
          const tx = e.changedTouches[0].clientX;
          const ty = e.changedTouches[0].clientY;
          if (now - lastTapTime < 300 && Math.hypot(tx - lastTapX, ty - lastTapY) < 32) {
            e.preventDefault();
            if (zoom <= 1.05) {
              setZoomAt(2.35, tx, ty, true);
            } else {
              resetZoom(true);
            }
            lastTapTime = 0;
          } else {
            lastTapTime = now;
            lastTapX = tx;
            lastTapY = ty;
          }
        }
      }
    }, { passive: false });

    viewport.addEventListener('touchcancel', () => {
      isPinching = false;
      touchPanning = false;
      touchSwiping = false;
      touchSwipeAxis = null;
      shell.classList.remove('is-pinching');
      clearSwipePreview();
    }, { passive: true });

    // --- BOTÕES DA BARRA ---
    prevBtn?.addEventListener('click', () => goPrevPage());
    nextBtn?.addEventListener('click', () => goNextPage());

    pageJump?.addEventListener('change', () => {
      const target = parseInt(pageJump.value, 10);
      if (!isNaN(target)) goToPage(target - 1);
    });

    zoomInBtn?.addEventListener('click', () => setZoomAt(zoom + 0.45, null, null, true));
    zoomOutBtn?.addEventListener('click', () => setZoomAt(zoom - 0.45, null, null, true));
    zoomResetBtn?.addEventListener('click', () => resetZoom(true));
    zoomHudReset?.addEventListener('click', () => resetZoom(true));

    spreadToggle?.addEventListener('click', () => {
      forceSinglePage = !forceSinglePage;
      buildFlipbook();
      syncFsButtonAndScale();
    });

    thumbsToggle?.addEventListener('click', () => {
      const hidden = thumbsBar.classList.toggle('is-hidden');
      thumbsToggle.classList.toggle('is-active', !hidden);
      thumbsToggle.setAttribute('aria-expanded', String(!hidden));
      if (!hidden && thumbButtons[currentIndex]) {
        thumbButtons[currentIndex].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
      }
    });

    thumbButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const idx = parseInt(btn.dataset.pageIndex || '0', 10);
        goToPage(idx);
      });
    });

    fsBtn?.addEventListener('click', () => {
      if (!document.fullscreenElement) {
        togglePseudoFullscreen();
      } else {
        (document.exitFullscreen || document.webkitExitFullscreen || (() => {})).call(document);
      }
    });

            const heroEl = document.querySelector('.flx-jornal-hero');
    let isPseudoFs = false;

    function syncFsButtonAndScale() {
      if (fsBtn) {
        fsBtn.textContent = isPseudoFs ? '✕' : '⛶';
        fsBtn.title = isPseudoFs ? 'Sair da tela cheia' : 'Tela cheia';
        fsBtn.setAttribute('aria-label', fsBtn.title);
      }
      if (!isPseudoFs) {
        centerShift.style.scale = '';
        updateCoverCentering();
        return;
      }
      const vw = viewport.clientWidth || window.innerWidth;
      const vh = viewport.clientHeight || window.innerHeight;
      const activeW = (!isSingleMode && currentIndex === 0) ? (bookW / 2) : bookW;
      const scaleW = activeW > 0 ? (vw - 24) / activeW : 1;
      const scaleH = bookH > 0 ? (vh - 16) / bookH : 1;
      const fitScale = Math.max(0.5, Math.min(2.2, Math.min(scaleW, scaleH)));
      centerShift.style.scale = fitScale.toFixed(3);
      updateCoverCentering();
    }

    function togglePseudoFullscreen() {
      if (!heroEl) return;
      isPseudoFs = !isPseudoFs;
      heroEl.classList.toggle('is-pseudo-fullscreen', isPseudoFs);
      document.documentElement.style.overflow = isPseudoFs ? 'hidden' : '';
      resetZoom(false);
      requestAnimationFrame(() => {
        syncFsButtonAndScale();
        setTimeout(syncFsButtonAndScale, 80);
      });
    }

    window.flxExitJornalFullscreen = function () {
      if (isPseudoFs) togglePseudoFullscreen();
    };

document.addEventListener('keydown', (e) => {
      if (e.target && (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable)) return;
      if (e.ctrlKey || e.metaKey || e.altKey) return;
      if (e.key === 'ArrowRight') {
        e.preventDefault();
        goNextPage();
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        goPrevPage();
      } else if (e.key === '+' || e.key === '=') {
        e.preventDefault();
        setZoomAt(zoom + 0.4, null, null, true);
      } else if (e.key === '-') {
        e.preventDefault();
        setZoomAt(zoom - 0.4, null, null, true);
      } else if (e.key === '0' || e.key === 'Escape') {
        if (zoom > 1.02) resetZoom(true); else if (isPseudoFs) togglePseudoFullscreen();
        else if (!thumbsBar.classList.contains('is-hidden')) thumbsToggle.click();
      }
    });

    let resizeTimer = null;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        syncNavbarHeight();
        buildFlipbook();
        // em tela cheia, a escala (fitScale) depende de bookW/bookH, que o rebuild acabou de mudar
        syncFsButtonAndScale();
      }, 180);
    });

    // Mede proporção real da página 1 antes de inicializar (com fallback rápido)
    let started = false;
    function startOnce() {
      if (started) return;
      started = true;
      buildFlipbook();
    }

    const probe = new Image();
    probe.onload = () => {
      if (probe.naturalWidth > 0 && probe.naturalHeight > 0) {
        pageRatio = Math.max(0.55, Math.min(0.95, probe.naturalWidth / probe.naturalHeight));
      }
      startOnce();
    };
    probe.onerror = startOnce;
    probe.src = pages[0].image;
    setTimeout(startOnce, 600);
  })();
</script>
<script>
  (function () {
    const pingUrl = @json(route('jornal.ping', $edition));
    const csrfToken = @json(csrf_token());
    const storageKey = 'flx_jornal_reader_key';

    let readerKey = '';
    try {
      readerKey = localStorage.getItem(storageKey) || '';
      if (!/^[a-zA-Z0-9_-]{8,48}$/.test(readerKey)) {
        readerKey = (window.crypto && crypto.randomUUID)
          ? crypto.randomUUID().replace(/-/g, '')
          : (Date.now().toString(36) + Math.random().toString(36).slice(2, 14));
        localStorage.setItem(storageKey, readerKey);
      }
    } catch (_) {}

    let pendingSeconds = 0;
    let lastActivity = Date.now();
    const IDLE_LIMIT_MS = 90000;

    function markActivity() {
      lastActivity = Date.now();
    }

    ['pointerdown', 'keydown', 'wheel', 'touchstart', 'scroll'].forEach((evt) => {
      window.addEventListener(evt, markActivity, { passive: true });
    });

    function flush(useBeacon) {
      if (pendingSeconds < 1) return;
      const secs = Math.min(60, pendingSeconds);
      pendingSeconds = 0;

      const fd = new FormData();
      fd.append('_token', csrfToken);
      fd.append('seconds', String(secs));
      if (readerKey) fd.append('reader_key', readerKey);

      if (useBeacon && navigator.sendBeacon) {
        navigator.sendBeacon(pingUrl, fd);
        return;
      }

      fetch(pingUrl, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        keepalive: true,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      }).catch(() => {});
    }

    setInterval(() => {
      if (document.visibilityState === 'visible' && (Date.now() - lastActivity) < IDLE_LIMIT_MS) {
        pendingSeconds += 1;
        if (pendingSeconds >= 15) {
          flush(false);
        }
      }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') {
        flush(true);
      } else {
        markActivity();
      }
    });

    window.addEventListener('pagehide', () => flush(true));
  })();
</script>

@if($edition->pdfUrl())
<div id="flx-pdf-modal"
     style="display:none;position:fixed;inset:0;z-index:10050;background:rgba(5,6,10,0.84);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:16px;"
     role="dialog" aria-modal="true" aria-labelledby="flx-pdf-modal-title">
  <div style="width:100%;max-width:680px;max-height:92vh;overflow-y:auto;background:#12141c;border:1px solid rgba(255,255,255,0.12);border-radius:18px;box-shadow:0 24px 64px rgba(0,0,0,0.7);color:#f8fafc;font-family:system-ui,-apple-system,sans-serif;">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.1);">
      <div>
        <h3 id="flx-pdf-modal-title" style="margin:0;font-size:16px;font-weight:800;color:#fff;">Salvar como PDF</h3>
        <p style="margin:3px 0 0;font-size:12px;color:#94a3b8;">{{ $edition->displayTitle() }} • {{ count($pages) }} páginas</p>
      </div>
      <button type="button" id="flx-pdf-modal-close" aria-label="Fechar"
              style="width:32px;height:32px;border-radius:9999px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.06);color:#fff;font-size:18px;line-height:1;cursor:pointer;">
        &times;
      </button>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px;padding:20px;">
      <div style="display:flex;flex-direction:column;gap:10px;">
        <label id="flx-pdf-opt-left-wrap" style="display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:12px;background:#181b25;border:1px solid rgba(255,255,255,0.1);cursor:pointer;">
          <input type="radio" name="flx_pdf_mode" value="left" id="flx-pdf-opt-left" style="accent-color:#0074e8;width:16px;height:16px;">
          <span style="font-size:13px;font-weight:600;color:#f1f5f9;" id="flx-pdf-opt-left-label">Salvar pág. esquerda</span>
        </label>

        <label id="flx-pdf-opt-right-wrap" style="display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:12px;background:#181b25;border:1px solid rgba(255,255,255,0.1);cursor:pointer;">
          <input type="radio" name="flx_pdf_mode" value="right" id="flx-pdf-opt-right" style="accent-color:#0074e8;width:16px;height:16px;">
          <span style="font-size:13px;font-weight:600;color:#f1f5f9;" id="flx-pdf-opt-right-label">Salvar pág. direita</span>
        </label>

        <label style="display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:12px;background:#181b25;border:1px solid rgba(255,255,255,0.1);cursor:pointer;">
          <input type="radio" name="flx_pdf_mode" value="all" id="flx-pdf-opt-all" style="accent-color:#0074e8;width:16px;height:16px;">
          <span style="font-size:13px;font-weight:600;color:#f1f5f9;">Salvar todas as páginas ({{ count($pages) }})</span>
        </label>

        <div style="padding:11px 14px;border-radius:12px;background:#181b25;border:1px solid rgba(255,255,255,0.1);display:flex;flex-direction:column;gap:8px;">
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="radio" name="flx_pdf_mode" value="custom" id="flx-pdf-opt-custom" style="accent-color:#0074e8;width:16px;height:16px;">
            <span style="font-size:13px;font-weight:600;color:#f1f5f9;">Páginas</span>
          </label>
          <input type="text" id="flx-pdf-custom-input" placeholder="Ex.: 1,2 ou 3-8"
                 style="width:100%;box-sizing:border-box;padding:8px 11px;border-radius:8px;border:1px solid rgba(255,255,255,0.16);background:#0c0e14;color:#fff;font-size:13px;outline:none;">
          <span style="font-size:11px;color:#94a3b8;">Use vírgulas ou intervalos (ex.: 1, 4-6, 12).</span>
        </div>

        <p id="flx-pdf-error" style="margin:2px 0 0;font-size:12px;color:#f87171;min-height:16px;"></p>
      </div>

      <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:#0b0d12;border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:14px;min-height:260px;">
        <div id="flx-pdf-preview-box" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;"></div>
        <span id="flx-pdf-preview-caption" style="font-size:12px;color:#cbd5e1;font-weight:600;"></span>
      </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid rgba(255,255,255,0.1);">
      <button type="button" id="flx-pdf-cancel-btn"
              style="padding:9px 16px;border-radius:9999px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.06);color:#e2e8f0;font-size:13px;font-weight:600;cursor:pointer;">
        Cancelar
      </button>
      <button type="button" id="flx-pdf-save-btn"
              style="padding:9px 22px;border-radius:9999px;border:none;background:#0074e8;color:#fff;font-size:13px;font-weight:700;cursor:pointer;">
        Salvar PDF
      </button>
    </div>
  </div>
</div>

<script>
  (function () {
    const openBtn = document.getElementById('flx-pdf-modal-open');
    const modal = document.getElementById('flx-pdf-modal');
    const closeBtn = document.getElementById('flx-pdf-modal-close');
    const cancelBtn = document.getElementById('flx-pdf-cancel-btn');
    const saveBtn = document.getElementById('flx-pdf-save-btn');
    const optLeft = document.getElementById('flx-pdf-opt-left');
    const optLeftWrap = document.getElementById('flx-pdf-opt-left-wrap');
    const optLeftLabel = document.getElementById('flx-pdf-opt-left-label');
    const optRight = document.getElementById('flx-pdf-opt-right');
    const optRightWrap = document.getElementById('flx-pdf-opt-right-wrap');
    const optRightLabel = document.getElementById('flx-pdf-opt-right-label');
    const optAll = document.getElementById('flx-pdf-opt-all');
    const optCustom = document.getElementById('flx-pdf-opt-custom');
    const customInput = document.getElementById('flx-pdf-custom-input');
    const previewBox = document.getElementById('flx-pdf-preview-box');
    const previewCaption = document.getElementById('flx-pdf-preview-caption');
    const errorEl = document.getElementById('flx-pdf-error');
    const pageJump = document.getElementById('flx-page-jump');
    const spreadToggle = document.getElementById('flx-spread-toggle');

    if (!openBtn || !modal) return;

    const pdfEndpoint = @json(route('jornal.pdf', $edition->slug, false));
    const allPages = @json($pages);
    const maxPages = allPages.length;
    let currentLeft = null;
    let currentRight = null;

    function getCurrentSpread() {
      const p = Math.max(1, Math.min(maxPages, parseInt(pageJump?.value || '1', 10) || 1));
      const isSingle = window.innerWidth < 768 || (spreadToggle && spreadToggle.classList.contains('is-active'));

      if (isSingle) {
        return { isSingle: true, left: null, right: p };
      }
      if (p === 1) {
        return { isSingle: false, left: null, right: 1 };
      }
      if (maxPages % 2 === 0 && p === maxPages) {
        return { isSingle: false, left: maxPages, right: null };
      }
      if (p % 2 === 0) {
        return { isSingle: false, left: p, right: (p + 1 <= maxPages ? p + 1 : null) };
      }
      return { isSingle: false, left: p - 1, right: p };
    }

    function parseCustomPages(raw) {
      const clean = String(raw || '').replace(/\s+/g, '');
      if (!clean || !/^[0-9,\-]+$/.test(clean)) return [];
      const out = [];
      const seen = new Set();
      for (const part of clean.split(',')) {
        if (!part) continue;
        if (part.includes('-')) {
          const b = part.split('-');
          if (b.length !== 2 || !b[0] || !b[1]) return [];
          let s = parseInt(b[0], 10);
          let e = parseInt(b[1], 10);
          if (s < 1 || e < 1 || s > maxPages || e > maxPages) return [];
          if (s > e) [s, e] = [e, s];
          for (let i = s; i <= e; i++) {
            if (!seen.has(i)) { seen.add(i); out.push(i); }
          }
        } else {
          const n = parseInt(part, 10);
          if (n < 1 || n > maxPages) return [];
          if (!seen.has(n)) { seen.add(n); out.push(n); }
        }
      }
      return out;
    }

    function selectedMode() {
      const checked = modal.querySelector('input[name="flx_pdf_mode"]:checked');
      return checked ? checked.value : 'all';
    }

    function renderPreview() {
      errorEl.textContent = '';
      const mode = selectedMode();
      let nums = [];
      let caption = '';

      if (mode === 'left' && currentLeft) {
        nums = [currentLeft];
        caption = `Página ${currentLeft} (esquerda)`;
      } else if (mode === 'right' && currentRight) {
        nums = [currentRight];
        caption = `Página ${currentRight}`;
      } else if (mode === 'all') {
        nums = [1];
        caption = `Edição completa (${maxPages} páginas)`;
      } else if (mode === 'custom') {
        const parsed = parseCustomPages(customInput.value);
        if (parsed.length === 0) {
          previewBox.innerHTML = '<div style="font-size:12px;color:#94a3b8;text-align:center;padding:24px;">Digite páginas válidas entre 1 e ' + maxPages + '</div>';
          previewCaption.textContent = '';
          return;
        }
        nums = parsed.slice(0, 2);
        caption = parsed.length === 1
          ? `Página ${parsed[0]}`
          : `${parsed.length} páginas selecionadas (${parsed.slice(0, 5).join(', ')}${parsed.length > 5 ? '…' : ''})`;
      }

      previewBox.innerHTML = nums.map((n) => {
        const pg = allPages[n - 1];
        const src = pg ? (pg.thumb || pg.image) : '';
        return `<img src="${src}" alt="Página ${n}" style="max-height:245px;max-width:${nums.length > 1 ? '48%' : '82%'};border-radius:8px;border:2px solid #0074e8;box-shadow:0 8px 24px rgba(0,0,0,0.45);object-fit:contain;background:#fff;">`;
      }).join('');
      previewCaption.textContent = caption;
    }

    function openModal() {
      const spread = getCurrentSpread();
      currentLeft = spread.left;
      currentRight = spread.right;

      // Configura opção esquerda
      optLeft.disabled = !currentLeft;
      optLeftWrap.style.opacity = currentLeft ? '1' : '0.45';
      optLeftWrap.style.cursor = currentLeft ? 'pointer' : 'not-allowed';
      optLeftLabel.textContent = currentLeft ? `Salvar pág. esquerda (Pág. ${currentLeft})` : 'Salvar pág. esquerda (indisponível)';

      // Configura opção direita / atual
      optRight.disabled = !currentRight;
      optRightWrap.style.opacity = currentRight ? '1' : '0.45';
      optRightWrap.style.cursor = currentRight ? 'pointer' : 'not-allowed';
      optRightLabel.textContent = currentRight
        ? (spread.isSingle ? `Salvar página atual (Pág. ${currentRight})` : `Salvar pág. direita (Pág. ${currentRight})`)
        : 'Salvar pág. direita (indisponível)';

      // Sugestão inicial no campo personalizado
      if (currentLeft && currentRight) {
        customInput.value = `${currentLeft},${currentRight}`;
      } else {
        customInput.value = String(currentRight || currentLeft || 1);
      }

      // Seleciona padrão ativo
      if (currentRight) {
        optRight.checked = true;
      } else if (currentLeft) {
        optLeft.checked = true;
      } else {
        optAll.checked = true;
      }

      modal.style.display = 'flex';
      renderPreview();
    }

    function closeModal() {
      modal.style.display = 'none';
    }

    openBtn.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
    });

    [optLeft, optRight, optAll, optCustom].forEach((el) => {
      el?.addEventListener('change', renderPreview);
    });

    customInput?.addEventListener('focus', () => {
      optCustom.checked = true;
      renderPreview();
    });
    customInput?.addEventListener('input', () => {
      optCustom.checked = true;
      renderPreview();
    });

    saveBtn?.addEventListener('click', () => {
      const mode = selectedMode();
      let pagesParam = 'all';

      if (mode === 'left') {
        if (!currentLeft) return;
        pagesParam = String(currentLeft);
      } else if (mode === 'right') {
        if (!currentRight) return;
        pagesParam = String(currentRight);
      } else if (mode === 'custom') {
        const parsed = parseCustomPages(customInput.value);
        if (parsed.length === 0) {
          errorEl.textContent = `Informe páginas válidas entre 1 e ${maxPages} (ex.: 1,2 ou 3-8).`;
          customInput.focus();
          return;
        }
        pagesParam = customInput.value.replace(/\s+/g, '');
      }

      const originalLabel = saveBtn.textContent;
      saveBtn.textContent = 'Gerando PDF...';
      saveBtn.disabled = true;

      const url = `${pdfEndpoint}?pages=${encodeURIComponent(pagesParam)}`;
      window.location.href = url;

      setTimeout(() => {
        saveBtn.textContent = originalLabel;
        saveBtn.disabled = false;
        closeModal();
      }, 1600);
    });
  })();
</script>
@endif
@endpush
@endif
