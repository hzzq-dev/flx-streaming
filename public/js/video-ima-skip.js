(function () {
    'use strict';

    const STYLE_ID = 'flx-vjs-skip-style';

    function injectStyles() {
        if (document.getElementById(STYLE_ID)) return;
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .video-js .flx-vjs-skip-dock {
                --flx-skip-right: 0px;
                --flx-skip-bottom: 34px;
                position: absolute !important;
                right: var(--flx-skip-right) !important;
                bottom: var(--flx-skip-bottom) !important;
                z-index: 2147483640 !important;
                display: none;
                align-items: center !important;
                justify-content: center !important;
                min-width: 178px !important;
                min-height: 54px !important;
                padding: 8px 14px !important;
                box-sizing: border-box !important;
                background: #09090b !important;
                border: 1px solid rgba(255, 255, 255, 0.14) !important;
                border-right: 0 !important;
                border-radius: 12px 0 0 12px !important;
                box-shadow: -4px 8px 24px rgba(0, 0, 0, 0.55) !important;
                pointer-events: auto !important;
            }
            .video-js button.flx-vjs-skip-btn {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 6px !important;
                min-width: 132px !important;
                min-height: 34px !important;
                padding: 7px 15px !important;
                margin: 0 !important;
                border: 0 !important;
                border-radius: 9999px !important;
                background: #f59e0b !important;
                color: #09090b !important;
                font-family: inherit !important;
                font-size: 12px !important;
                font-weight: 800 !important;
                letter-spacing: 0.01em !important;
                line-height: 1 !important;
                text-shadow: none !important;
                white-space: nowrap !important;
                cursor: pointer !important;
                pointer-events: auto !important;
                user-select: none !important;
                transition: transform 0.15s ease, opacity 0.15s ease, background-color 0.15s ease !important;
            }
            .video-js button.flx-vjs-skip-btn:hover:not(:disabled) {
                background: #fbbf24 !important;
                transform: scale(1.04) !important;
            }
            .video-js button.flx-vjs-skip-btn:disabled {
                background: #18181b !important;
                color: #f4f4f5 !important;
                border: 1px solid rgba(255, 255, 255, 0.22) !important;
                opacity: 1 !important;
                cursor: not-allowed !important;
                transform: none !important;
            }
            @media (max-width: 640px) {
                .video-js.vjs-ad-playing .ima-skip-container,
                .video-js.vjs-ad-playing .ima-skip-button,
                .video-js.vjs-ad-playing [class*="skip-button"],
                .video-js.vjs-ad-playing [class*="skipButton"],
                .video-js.vjs-ad-playing [class*="videoAdUiSkip"],
                .video-js.vjs-ad-playing [id*="skip"],
                .video-js.vjs-ad-playing [data-testid*="skip"] {
                    opacity: 0 !important;
                    pointer-events: none !important;
                    visibility: hidden !important;
                }
                .video-js.vjs-ad-playing .flx-vjs-skip-dock::before {
                    content: "";
                    position: absolute;
                    top: -1px;
                    bottom: -1px;
                    right: 100%;
                    width: 82px;
                    background: #09090b;
                    border: 1px solid rgba(255, 255, 255, 0.14);
                    border-right: 0;
                    border-radius: 12px 0 0 12px;
                    pointer-events: none;
                }
                .video-js .flx-vjs-skip-dock {
                    --flx-skip-bottom: 30px;
                    min-width: 156px !important;
                    min-height: 46px !important;
                    padding: 6px 10px !important;
                }
                .video-js button.flx-vjs-skip-btn {
                    min-width: 114px !important;
                    min-height: 30px !important;
                    font-size: 11px !important;
                    padding: 6px 12px !important;
                }
            }
        `;
        document.head.appendChild(style);
    }

    window.flxAttachVideoImaSkip = function flxAttachVideoImaSkip(player, options) {
        if (!player || player.__flxImaSkipAttached) return null;
        player.__flxImaSkipAttached = true;

        const opts = Object.assign({
            fallbackSkipAfterSeconds: 0,
            right: null,
            bottom: null,
            top: null,
        }, options || {});

        injectStyles();

        const container = typeof player.el === 'function' ? player.el() : null;
        if (!container) return null;

        const dock = document.createElement('div');
        dock.className = 'flx-vjs-skip-dock';

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flx-vjs-skip-btn';
        btn.setAttribute('aria-label', 'Pular anúncio');
        btn.textContent = 'Pular anúncio';
        dock.appendChild(btn);

        if (opts.right !== null) dock.style.setProperty('--flx-skip-right', String(opts.right));
        if (opts.bottom !== null) dock.style.setProperty('--flx-skip-bottom', String(opts.bottom));
        if (opts.top !== null) {
            dock.style.setProperty('bottom', 'auto', 'important');
            dock.style.setProperty('top', String(opts.top), 'important');
        }

        container.appendChild(dock);

        const boundManagers = new WeakSet();
        let activeAdsManager = null;
        let pollTimer = null;
        let adEnded = true;
        let skipping = false;
        let adSkippable = false;
        let skipOffset = -1;
        let adDuration = 0;
        let adStartedAt = 0;

        const ensureOnTop = () => {
            if (dock.parentNode !== container || container.lastElementChild !== dock) {
                container.appendChild(dock);
            }
        };

        const clearPoll = () => {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        };

        const hideButton = () => {
            clearPoll();
            adEnded = true;
            skipping = false;
            adSkippable = false;
            skipOffset = -1;
            adDuration = 0;
            adStartedAt = 0;
            dock.style.display = 'none';
            btn.disabled = false;
            btn.textContent = 'Pular anúncio';
        };

        const getManagerFromPlayer = () => {
            try {
                if (player.ima) {
                    if (typeof player.ima.getAdsManager === 'function') {
                        const m = player.ima.getAdsManager();
                        if (m) return m;
                    }
                    if (player.ima.controller && player.ima.controller.sdkImpl && player.ima.controller.sdkImpl.adsManager) {
                        return player.ima.controller.sdkImpl.adsManager;
                    }
                }
            } catch (e) {}
            return null;
        };

        const syncSkipUi = (elapsedOverride) => {
            if (adEnded || skipping || !activeAdsManager) return;

            const canSkipNow =
                typeof activeAdsManager.getAdSkippableState === 'function' &&
                Boolean(activeAdsManager.getAdSkippableState());

            if (canSkipNow) {
                if (dock.style.display === 'none') ensureOnTop();
                btn.textContent = 'Pular anúncio';
                btn.disabled = false;
                dock.style.display = 'flex';
                return;
            }

            const effectiveOffset = (adSkippable && skipOffset >= 0)
                ? skipOffset
                : (opts.fallbackSkipAfterSeconds > 0 ? opts.fallbackSkipAfterSeconds : -1);

            if (effectiveOffset >= 0) {
                let elapsed = Number.isFinite(elapsedOverride) ? elapsedOverride : -1;
                if (elapsed < 0 && typeof activeAdsManager.getRemainingTime === 'function') {
                    const rem = Number(activeAdsManager.getRemainingTime());
                    if (adDuration > 0 && rem >= 0) {
                        elapsed = Math.max(0, adDuration - rem);
                    }
                }
                if (elapsed < 0 && adStartedAt > 0) {
                    elapsed = (Date.now() - adStartedAt) / 1000;
                }
                if (elapsed < 0) elapsed = 0;

                const left = Math.ceil(effectiveOffset - elapsed);
                if (dock.style.display === 'none') ensureOnTop();
                btn.textContent = left > 0 ? ('Pular em ' + left + 's') : 'Pular anúncio';
                btn.disabled = left > 0;
                dock.style.display = 'flex';
            }
        };

        const activateForAd = (manager, ad) => {
            activeAdsManager = manager;
            adEnded = false;
            skipping = false;
            adStartedAt = Date.now();
            dock.style.display = 'none';
            btn.disabled = false;
            ensureOnTop();

            const currentAd = ad || (typeof manager.getCurrentAd === 'function' ? manager.getCurrentAd() : null);
            adSkippable = Boolean(currentAd && typeof currentAd.isSkippable === 'function' && currentAd.isSkippable());
            skipOffset = (currentAd && typeof currentAd.getSkipTimeOffset === 'function') ? Number(currentAd.getSkipTimeOffset()) : -1;
            adDuration = (currentAd && typeof currentAd.getDuration === 'function') ? Number(currentAd.getDuration()) : 0;

            syncSkipUi(0);
            clearPoll();
            pollTimer = setInterval(() => syncSkipUi(), 400);
        };

        const bindAdsManager = (manager) => {
            if (!manager || !window.google || !window.google.ima) return;
            activeAdsManager = manager;
            if (boundManagers.has(manager)) return;
            boundManagers.add(manager);

            const AdEvent = window.google.ima.AdEvent.Type;
            const AdErrorEvent = window.google.ima.AdErrorEvent.Type;

            manager.addEventListener(AdEvent.STARTED, (adEvent) => {
                const ad = adEvent && typeof adEvent.getAd === 'function' ? adEvent.getAd() : null;
                activateForAd(manager, ad);
            });

            manager.addEventListener(AdEvent.AD_PROGRESS, (adEvent) => {
                if (adEnded) activateForAd(manager, null);
                const data = adEvent && typeof adEvent.getAdData === 'function' ? adEvent.getAdData() : null;
                if (data && Number.isFinite(data.duration) && data.duration > 0) {
                    adDuration = Number(data.duration);
                    syncSkipUi(Number(data.currentTime || 0));
                } else {
                    syncSkipUi();
                }
            });

            manager.addEventListener(AdEvent.SKIPPABLE_STATE_CHANGED, () => syncSkipUi());
            manager.addEventListener(AdEvent.SKIPPED, hideButton);
            manager.addEventListener(AdEvent.COMPLETE, hideButton);
            manager.addEventListener(AdEvent.ALL_ADS_COMPLETED, hideButton);
            manager.addEventListener(AdEvent.CONTENT_RESUME_REQUESTED, hideButton);
            manager.addEventListener(AdErrorEvent.AD_ERROR, hideButton);
        };

        const tryGrabManager = (isAlreadyPlaying) => {
            const mgr = getManagerFromPlayer();
            if (!mgr) return null;
            bindAdsManager(mgr);
            if (isAlreadyPlaying && adEnded) {
                activateForAd(mgr, null);
            }
            return mgr;
        };

        ['mousedown', 'pointerdown', 'touchstart', 'click'].forEach((evt) => {
            dock.addEventListener(evt, (e) => {
                e.stopPropagation();
            }, { passive: evt !== 'click' });
        });

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (btn.disabled || skipping || adEnded) return;

            const mgr = tryGrabManager(false) || activeAdsManager;
            skipping = true;
            btn.disabled = true;
            btn.textContent = 'Pulando...';
            clearPoll();

            try {
                if (mgr && typeof mgr.skip === 'function') {
                    mgr.skip();
                }
            } catch (err) {}

            setTimeout(() => {
                if (adEnded) return;
                try {
                    if (mgr && typeof mgr.stop === 'function') {
                        mgr.stop();
                    }
                } catch (err) {}

                setTimeout(() => {
                    if (adEnded) return;
                    try {
                        if (mgr && typeof mgr.discardAdBreak === 'function') {
                            mgr.discardAdBreak();
                        }
                    } catch (err) {}
                    try {
                        if (player.ads && typeof player.ads.isInAdMode === 'function' && player.ads.isInAdMode()) {
                            player.ads.endLinearAdMode();
                        }
                    } catch (err) {}
                    hideButton();
                    try { player.trigger('adskip'); } catch (err) {}
                    try { player.trigger('adend'); } catch (err) {}
                    try {
                        const p = player.play();
                        if (p && typeof p.catch === 'function') p.catch(() => {});
                    } catch (err) {}
                }, 260);
            }, 180);
        });

        player.on('ads-manager', (response) => {
            if (response && response.adsManager) {
                bindAdsManager(response.adsManager);
            } else {
                tryGrabManager(false);
            }
        });

        ['adstart', 'ads-ad-started'].forEach((evt) => {
            player.on(evt, () => {
                tryGrabManager(true);
            });
        });

        ['adend', 'ads-ad-ended', 'adserror', 'adskip', 'adtimeout', 'contentresumed', 'ended'].forEach((evt) => {
            player.on(evt, hideButton);
        });

        return { bindAdsManager, tryGrabManager, hideButton };
    };
})();
