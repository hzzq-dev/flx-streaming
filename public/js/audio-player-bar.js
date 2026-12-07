(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.csrfToken) || '';
    const gamVastTemplate = (window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.gamVastTemplate) || '';
    const showAds = Boolean(window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.showAds);
    const hasDefaultAd = Boolean(window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.hasDefaultAd);

    const bar = document.getElementById('flx-audio-bar');
    const audio = document.getElementById('flx-audio-element');
    const imaContainer = document.getElementById('flx-ima-ad-container');
    const coverEl = document.getElementById('flx-audio-cover');
    const badgeEl = document.getElementById('flx-audio-badge');
    const stationEl = document.getElementById('flx-audio-station');
    const titleEl = document.getElementById('flx-audio-title');
    const adLinkEl = document.getElementById('flx-audio-ad-link');
    const adSlotEl = document.getElementById('flx-audio-ad-slot');
    const adDefaultEl = document.getElementById('flx-audio-ad-default');
    const adGamCompanionEl = document.getElementById('flx-audio-ad-gam-companion');
    const adCompanionEl = document.getElementById('flx-audio-ad-companion');
    const adCompanionTitleEl = document.getElementById('flx-audio-ad-companion-title');
    const playPauseBtn = document.getElementById('flx-audio-playpause');
    const FLX_SVG_PLAY = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor" style="margin-left:2px;"><path d="M8 5v14l11-7z"/></svg>';
    const FLX_SVG_PAUSE = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg>';

    const seekEl = document.getElementById('flx-audio-seek');
    const currentEl = document.getElementById('flx-audio-current');
    const durationEl = document.getElementById('flx-audio-duration');
    const skipBtn = document.getElementById('flx-audio-skip');
    const volumeEl = document.getElementById('flx-audio-volume');
    const closeBtn = document.getElementById('flx-audio-close');
    /* FLX_AUDIO_MINIMIZE_INIT */
    const minimizeBtn = document.getElementById('flx-audio-minimize');
    const nowWrapEl = bar ? bar.querySelector('.flx-uplayer-now') : null;
    const FLX_SVG_MINIMIZE = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';
    const FLX_SVG_EXPAND = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>';

    function setMinimized(minimized) {
        if (!bar) return;
        const isMin = Boolean(minimized);
        bar.classList.toggle('is-minimized', isMin);
        if (minimizeBtn) {
            minimizeBtn.innerHTML = isMin ? FLX_SVG_EXPAND : FLX_SVG_MINIMIZE;
            minimizeBtn.setAttribute('aria-label', isMin ? 'Expandir player' : 'Recolher player');
            minimizeBtn.setAttribute('title', isMin ? 'Expandir player' : 'Recolher player no canto');
            minimizeBtn.setAttribute('aria-expanded', isMin ? 'false' : 'true');
        }
        if (typeof syncAudioBarHeight === 'function') {
            syncAudioBarHeight();
        }
    }

    if (minimizeBtn) {
        minimizeBtn.addEventListener('click', () => {
            setMinimized(!bar.classList.contains('is-minimized'));
        });
    }
    if (nowWrapEl) {
        nowWrapEl.addEventListener('click', (e) => {
            if (bar && bar.classList.contains('is-minimized') && !e.target.closest('a, button')) {
                setMinimized(false);
            }
        });
    }

    let pendingMainTrack = null;
    let activePreroll = null;
    let isPlayingPreroll = false;
    let isPlayingGamAd = false;
    let gamPaused = false;
    let imaDisplayContainer = null;
    let imaAdsLoader = null;
    let imaAdsManager = null;
    let gamCountdownTimer = null;
    let activeStationId = null;
    let heartbeatTimer = null;

    function getListenerKey() {
        try {
            let key = localStorage.getItem('flx_listener_key');
            if (!key) {
                key = 'lst_' + Math.random().toString(36).slice(2) + '_' + Date.now().toString(36);
                localStorage.setItem('flx_listener_key', key);
            }
            return key;
        } catch (e) {
            return 'lst_mem_' + Date.now().toString(36);
        }
    }

    function sendStationHeartbeat() {
        if (!activeStationId || isPlayingGamAd || isPlayingPreroll || audio.paused || audio.ended) {
            return;
        }

        postJson(((window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.audioHeartbeatUrl) || ''), {
            station_id: activeStationId,
            listener_key: getListenerKey(),
        });
    }

    function stopHeartbeatLoop() {
        clearInterval(heartbeatTimer);
        heartbeatTimer = null;
    }

    function startHeartbeatLoop() {
        stopHeartbeatLoop();
        if (!activeStationId) return;
        sendStationHeartbeat();
        heartbeatTimer = setInterval(sendStationHeartbeat, 25000);
    }

    function formatTime(sec) {
        if (!isFinite(sec) || sec < 0) return '0:00';
        const m = Math.floor(sec / 60);
        const s = Math.floor(sec % 60);
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function postJson(url, body = {}) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(body),
        }).catch(() => {});
    }

    function destroyGamManager() {
        clearInterval(gamCountdownTimer);
        gamCountdownTimer = null;
        isPlayingGamAd = false;
        gamPaused = false;
        if (imaAdsManager) {
            try { imaAdsManager.destroy(); } catch (e) {}
            imaAdsManager = null;
        }
    }

    function resetAdSlot() {
        if (!adSlotEl) return;
        if (adCompanionEl) adCompanionEl.style.display = 'none';
        if (adGamCompanionEl) {
            adGamCompanionEl.innerHTML = '';
            adGamCompanionEl.style.display = 'none';
        }
        if (adDefaultEl) adDefaultEl.style.display = hasDefaultAd ? 'flex' : 'none';
        adSlotEl.classList.toggle('is-visible', hasDefaultAd);
    }

    function buildGamVastUrl() {
        let url = gamVastTemplate.replace(/\[placeholder\]/gi, encodeURIComponent(window.location.href));
        const ts = String(Date.now());
        if (/[?&]correlator=($|&)/.test(url)) {
            url = url.replace(/([?&]correlator=)($|&)/, '$1' + ts + '$2');
        } else if (!/[?&]correlator=/.test(url)) {
            url += (url.includes('?') ? '&' : '?') + 'correlator=' + ts;
        }
        return url;
    }

            const SESSION_KEY = "flx_audio_session_v1";
    let isRestoringSession = false;

    function saveAudioSession(extra = {}) {
        try {
            if (!window.__flxCurrentTrack || isPlayingPreroll || isPlayingGamAd) return;
            const payload = {
                track: window.__flxCurrentTrack,
                currentTime: (!audio.paused && isFinite(audio.currentTime)) ? audio.currentTime : (extra.currentTime ?? 0),
                paused: audio.paused,
                updatedAt: Date.now(),
                ...extra
            };
            sessionStorage.setItem(SESSION_KEY, JSON.stringify(payload));
        } catch (e) {}
    }

    function clearAudioSession() {
        try {
            sessionStorage.removeItem(SESSION_KEY);
            window.__flxCurrentTrack = null;
        } catch (e) {}
    }

    function restoreAudioSession() {
        try {
            const raw = sessionStorage.getItem(SESSION_KEY);
            if (!raw) return;
            const data = JSON.parse(raw);
            if (!data || !data.track || !data.track.audioUrl) return;
            // Expira após 4 horas de inatividade
            if (data.updatedAt && (Date.now() - data.updatedAt) > 4 * 3600 * 1000) {
                clearAudioSession();
                return;
            }

            isRestoringSession = true;
            window.__flxCurrentTrack = data.track;
            bar.style.display = "block"; setMinimized(false);

            activeStationId = (data.track.kind === "station" && data.track.id) ? Number(data.track.id) : null;
            badgeEl.className = "flx-uplayer-badge-live"; badgeEl.style.color = "#ffffff"; badgeEl.textContent = data.track.kind === "station" ? "AO VIVO" : "PODCAST / ÁUDIO";
            badgeEl.style.background = data.track.kind === "station" ? "#e11d48" : "#2563eb";
            stationEl.textContent = data.track.stationName || "";
            titleEl.textContent = data.track.title || "";

            if (data.track.cover) {
                coverEl.src = data.track.cover;
                coverEl.style.display = "block";
            } else {
                coverEl.style.display = "none";
            }

            seekEl.disabled = data.track.kind === "station";
            durationEl.textContent = data.track.kind === "station" ? "AO VIVO" : "0:00";

            audio.src = data.track.audioUrl;
            audio.volume = (volumeEl ? Number(volumeEl.value) : 1);

            const applySeekAndPlay = () => {
                if (data.track.kind !== "station" && isFinite(data.currentTime) && data.currentTime > 1 && isFinite(audio.duration) && audio.duration > 0) {
                    audio.currentTime = Math.min(data.currentTime, Math.max(0, audio.duration - 1));
                }
                syncMediaSession(data.track);
                if (!data.paused) {
                    audio.play().then(() => {
                        playPauseBtn.innerHTML = FLX_SVG_PAUSE;
                        if (activeStationId) startHeartbeatLoop();
                        isRestoringSession = false;
                    }).catch(() => {
                        playPauseBtn.innerHTML = FLX_SVG_PLAY;
                        isRestoringSession = false;
                    });
                } else {
                    playPauseBtn.innerHTML = FLX_SVG_PLAY;
                    isRestoringSession = false;
                }
            };

            if (data.track.kind !== "station" && data.currentTime > 1) {
                audio.addEventListener("loadedmetadata", applySeekAndPlay, { once: true });
            } else {
                applySeekAndPlay();
            }
        } catch (e) {
            isRestoringSession = false;
        }
    }

    function syncMediaSession(track) {
        if (!("mediaSession" in navigator) || !track) return;
        try {
            const toAbs = (u) => {
                try { return new URL(u, window.location.origin).href; } catch (e) { return u; }
            };
            const coverUrl = toAbs(track.cover || "/icons/icon-512.png");
            const fallbackIcon = toAbs("/icons/icon-512.png");
            const artwork = [{ src: coverUrl, sizes: "512x512" }];
            if (coverUrl !== fallbackIcon) {
                artwork.push({ src: fallbackIcon, sizes: "512x512", type: "image/png" });
            }

            navigator.mediaSession.metadata = new MediaMetadata({
                title: track.title || "Fluxo",
                artist: track.stationName || "Fluxo Streaming",
                album: track.kind === "station" ? "Ao Vivo • Fluxo" : "Episódio • Fluxo",
                artwork
            });

            navigator.mediaSession.setActionHandler("play", () => {
                if (audio.paused) {
                    saveAudioSession({ paused: false });
                    audio.play().catch(() => {});
                }
            });
            navigator.mediaSession.setActionHandler("pause", () => {
                if (!audio.paused) audio.pause();
            });
            navigator.mediaSession.setActionHandler("stop", () => {
                if (closeBtn) closeBtn.click();
                else audio.pause();
                try { navigator.mediaSession.playbackState = "none"; } catch (e) {}
            });

            const isLive = track.kind === "station";
            try {
                navigator.mediaSession.setActionHandler("seekbackward", isLive ? null : (details) => {
                    if (isFinite(audio.currentTime)) {
                        audio.currentTime = Math.max(0, audio.currentTime - (details.seekOffset || 15));
                    }
                });
                navigator.mediaSession.setActionHandler("seekforward", isLive ? null : (details) => {
                    if (isFinite(audio.duration)) {
                        audio.currentTime = Math.min(audio.duration, audio.currentTime + (details.seekOffset || 15));
                    }
                });
            } catch (e) {}

            if (!audio.__flxMediaSessionBound) {
                audio.__flxMediaSessionBound = true;
                audio.addEventListener("play", () => {
                    try { navigator.mediaSession.playbackState = "playing"; } catch (e) {}
                });
                audio.addEventListener("pause", () => {
                    try { navigator.mediaSession.playbackState = audio.src ? "paused" : "none"; } catch (e) {}
                });
                audio.addEventListener("ended", () => {
                    try { navigator.mediaSession.playbackState = "none"; } catch (e) {}
                });
            }
        } catch (e) {}
    }

    function startMainTrack(track) {
        destroyGamManager();
        stopHeartbeatLoop();
        isPlayingPreroll = false;
        activePreroll = null;
        window.__flxCurrentTrack = track;
        activeStationId = (track.kind === 'station' && track.id) ? Number(track.id) : null;
        skipBtn.style.display = 'none';
        adLinkEl.style.display = 'none';
        resetAdSlot();

        badgeEl.className = 'flx-uplayer-badge-live'; badgeEl.style.color = '#ffffff'; skipBtn.disabled = false; skipBtn.textContent = 'Pular anúncio'; badgeEl.textContent = track.kind === 'station' ? 'AO VIVO' : 'PODCAST / ÁUDIO';
        badgeEl.style.background = track.kind === 'station' ? '#e11d48' : '#2563eb';
        stationEl.textContent = track.stationName || '';
        titleEl.textContent = track.title || '';

        if (track.cover) {
            coverEl.src = track.cover;
            coverEl.style.display = 'block';
        } else {
            coverEl.style.display = 'none';
        }

        seekEl.disabled = track.kind === 'station';
        seekEl.value = 0;
        durationEl.textContent = track.kind === 'station' ? 'AO VIVO' : '0:00';

        audio.src = track.audioUrl;
        audio.volume = (volumeEl ? Number(volumeEl.value) : 1);
        syncMediaSession(track);
        saveAudioSession({ paused: false });
        audio.play().catch(() => {});

        if (activeStationId) {
            startHeartbeatLoop();
        }

        postJson(((window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.trackPlayUrl) || ''), {
            kind: track.kind,
            id: track.id,
        });
    }

    function startLocalPreroll(preroll, nextTrack) {
        destroyGamManager();
        stopHeartbeatLoop();
        isPlayingPreroll = true;
        activePreroll = preroll;
        pendingMainTrack = nextTrack;

        badgeEl.className = 'flx-uplayer-badge-ad';
        badgeEl.textContent = 'PUBLICIDADE';
        badgeEl.style.background = '';
        badgeEl.style.color = '';
        stationEl.textContent = nextTrack.stationName || 'Publicidade';
        titleEl.textContent = preroll.title || 'Anúncio';

        if (preroll.click_url) {
            adLinkEl.href = preroll.click_url;
            adLinkEl.style.display = 'inline-block';

            if (adSlotEl && adCompanionEl && adCompanionTitleEl) {
                adCompanionEl.href = preroll.click_url;
                adCompanionTitleEl.textContent = preroll.title || 'Anúncio';
                if (adDefaultEl) adDefaultEl.style.display = 'none';
                if (adGamCompanionEl) adGamCompanionEl.style.display = 'none';
                adCompanionEl.style.display = 'flex';
                adSlotEl.classList.add('is-visible');
            }
        } else {
            adLinkEl.style.display = 'none';
            resetAdSlot();
        }

        seekEl.disabled = true;
        seekEl.value = 0;
        skipBtn.style.display = 'none';

        audio.src = preroll.audio_url;
        audio.play().then(() => {
            postJson('/radios/preroll/' + preroll.id + '/impressao');
        }).catch(() => {
            startMainTrack(nextTrack);
        });
    }

    async function tryLocalPrerollOrMain(track) {
        if (!showAds) {
            startMainTrack(track);
            return;
        }

        const targetType = track.kind === 'station' ? 'live_stream' : 'episodes';
        const params = new URLSearchParams({
            station_id: String(track.stationId || ''),
            type: targetType,
        });

        try {
            const res = await fetch(((window.__FLX_AUDIO_BAR_CFG__ && window.__FLX_AUDIO_BAR_CFG__.prerollUrl) || '') + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();

            if (data && data.preroll && data.preroll.audio_url) {
                startLocalPreroll(data.preroll, track);
                return;
            }
        } catch (e) {}

        startMainTrack(track);
    }

    function logImaDebug(msg) {
        if (!/[?&]addebug=1(&|$)/.test(window.location.search)) return;
        let box = document.getElementById('flx-ima-debug-box');
        if (!box) {
            box = document.createElement('div');
            box.id = 'flx-ima-debug-box';
            box.style.cssText = 'position:fixed; top:8px; left:8px; right:8px; z-index:999999; background:rgba(15,23,42,0.95); color:#fde047; font:11px/1.4 monospace; padding:8px 10px; border-radius:8px; border:1px solid #facc15; max-height:40vh; overflow:auto; white-space:pre-wrap;';
            document.body.appendChild(box);
        }
        box.textContent += (box.textContent ? '\n' : '') + '[' + new Date().toLocaleTimeString() + '] ' + msg;
    }

    function renderGamCompanion(ad) {
        if (!ad || !adSlotEl || !adGamCompanionEl || !window.google || !window.google.ima) return;
        const isMobile = window.innerWidth < 1024;
        const targets = isMobile
            ? [[320, 50], [300, 50], [320, 100], [468, 60]]
            : [[468, 60], [465, 60], [728, 90], [320, 50]];

        const Settings = google.ima.CompanionAdSelectionSettings;
        let html = '';

        try {
            const exact = new Settings();
            exact.resourceType = Settings.ResourceType.ALL;
            exact.creativeType = Settings.CreativeType.ALL;
            exact.sizeCriteria = Settings.SizeCriteria.SELECT_EXACT_MATCH;

            for (const [w, h] of targets) {
                const list = ad.getCompanionAds(w, h, exact) || [];
                if (list.length > 0 && list[0].getContent()) {
                    html = list[0].getContent();
                    logImaDebug('Companion exato: ' + w + 'x' + h);
                    break;
                }
            }

            if (!html) {
                const near = new Settings();
                near.resourceType = Settings.ResourceType.ALL;
                near.creativeType = Settings.CreativeType.ALL;
                near.sizeCriteria = Settings.SizeCriteria.SELECT_NEAR_MATCH;
                const [pw, ph] = isMobile ? [320, 50] : [468, 60];
                const nearList = ad.getCompanionAds(pw, ph, near) || [];
                if (nearList.length > 0 && nearList[0].getContent()) {
                    html = nearList[0].getContent();
                    logImaDebug('Companion aproximado: ' + pw + 'x' + ph);
                }
            }
        } catch (e) {
            logImaDebug('Erro companion: ' + (e && e.message ? e.message : e));
        }

        if (html) {
            if (adDefaultEl) adDefaultEl.style.display = 'none';
            if (adCompanionEl) adCompanionEl.style.display = 'none';
            adGamCompanionEl.innerHTML = html;
            adGamCompanionEl.querySelectorAll('script').forEach((oldScript) => {
                const s = document.createElement('script');
                Array.from(oldScript.attributes).forEach((attr) => s.setAttribute(attr.name, attr.value));
                s.textContent = oldScript.textContent;
                oldScript.parentNode.replaceChild(s, oldScript);
            });
            adGamCompanionEl.style.display = 'flex';
            adSlotEl.classList.add('is-visible');
        } else {
            logImaDebug('Nenhum companion retornado pelo VAST');
        }
    }

    function requestGamAudioAd(track) {
        destroyGamManager();
        stopHeartbeatLoop();
        audio.pause();

        if (!imaDisplayContainer) {
            imaDisplayContainer = new google.ima.AdDisplayContainer(imaContainer, audio);
        }
        try {
            imaDisplayContainer.initialize();
        } catch (e) {
            logImaDebug('Init container falhou: ' + (e && e.message ? e.message : e));
        }

        imaAdsLoader = new google.ima.AdsLoader(imaDisplayContainer);

        const fallback = (errEvent) => {
            if (errEvent && typeof errEvent.getError === 'function') {
                const err = errEvent.getError();
                logImaDebug('IMA AD_ERROR ' + err.getErrorCode() + ' (' + err.getVastErrorCode() + '): ' + err.getMessage());
            } else if (errEvent) {
                logImaDebug('IMA fallback: ' + (errEvent.message || errEvent));
            }
            destroyGamManager();
            tryLocalPrerollOrMain(track);
        };

        imaAdsLoader.addEventListener(google.ima.AdErrorEvent.Type.AD_ERROR, fallback);

        imaAdsLoader.addEventListener(google.ima.AdsManagerLoadedEvent.Type.ADS_MANAGER_LOADED, (event) => {
            logImaDebug('IMA ADS_MANAGER_LOADED');
            try {
                const renderingSettings = new google.ima.AdsRenderingSettings();
                renderingSettings.restoreCustomPlaybackStateOnAdBreakComplete = true;
                imaAdsManager = event.getAdsManager(audio, renderingSettings);
            } catch (e) {
                fallback(e);
                return;
            }

            imaAdsManager.addEventListener(google.ima.AdErrorEvent.Type.AD_ERROR, fallback);

            imaAdsManager.addEventListener(google.ima.AdEvent.Type.STARTED, (adEvent) => {
                logImaDebug('IMA STARTED');
                isPlayingGamAd = true;
                gamPaused = false;
                playPauseBtn.innerHTML = FLX_SVG_PAUSE;
                seekEl.disabled = true;
                seekEl.value = 0;
                skipBtn.style.display = 'none';
                adLinkEl.style.display = 'none';

                const ad = adEvent.getAd();
                badgeEl.className = 'flx-uplayer-badge-ad';
                badgeEl.textContent = 'PUBLICIDADE';
                badgeEl.style.background = '';
                badgeEl.style.color = '';
                stationEl.textContent = track.stationName || 'Publicidade';
                titleEl.textContent = (ad && ad.getTitle()) ? ad.getTitle() : 'Publicidade';

                const gamAdIsSkippable = Boolean(ad && typeof ad.isSkippable === 'function' && ad.isSkippable());
                const gamSkipOffset = (ad && typeof ad.getSkipTimeOffset === 'function') ? Number(ad.getSkipTimeOffset()) : -1;
                const gamAdDuration = (ad && typeof ad.getDuration === 'function') ? Number(ad.getDuration()) : 0;

                const syncGamSkipUi = () => {
                    if (!imaAdsManager || !isPlayingGamAd) return;
                    const canSkipNow = typeof imaAdsManager.getAdSkippableState === 'function' && imaAdsManager.getAdSkippableState();
                    if (canSkipNow) {
                        skipBtn.textContent = 'Pular anúncio';
                        skipBtn.disabled = false;
                        skipBtn.style.display = 'inline-flex';
                        return;
                    }
                    if (gamAdIsSkippable && gamSkipOffset >= 0) {
                        const rem = typeof imaAdsManager.getRemainingTime === 'function' ? Number(imaAdsManager.getRemainingTime()) : -1;
                        const elapsed = (gamAdDuration > 0 && rem >= 0) ? Math.max(0, gamAdDuration - rem) : 0;
                        const left = Math.ceil(gamSkipOffset - elapsed);
                        skipBtn.textContent = left > 0 ? ('Pular em ' + left + 's') : 'Pular anúncio';
                        skipBtn.disabled = left > 0;
                        skipBtn.style.display = 'inline-flex';
                    }
                };

                imaAdsManager.addEventListener(google.ima.AdEvent.Type.SKIPPABLE_STATE_CHANGED, syncGamSkipUi);
                syncGamSkipUi();

                renderGamCompanion(ad);

                clearInterval(gamCountdownTimer);
                gamCountdownTimer = setInterval(() => {
                    if (!imaAdsManager) return;
                    syncGamSkipUi();
                    const rem = Math.max(0, Math.ceil(imaAdsManager.getRemainingTime() || 0));
                    durationEl.textContent = rem > 0 ? ('-' + rem + 's') : 'ANÚNCIO';
                }, 500);
            });

            imaAdsManager.addEventListener(google.ima.AdEvent.Type.ALL_ADS_COMPLETED, () => {
                startMainTrack(track);
            });

            imaAdsManager.addEventListener(google.ima.AdEvent.Type.CONTENT_RESUME_REQUESTED, () => {
                if (isPlayingGamAd) {
                    startMainTrack(track);
                }
            });

            try {
                imaAdsManager.setVolume((volumeEl ? Number(volumeEl.value) : 1));
                imaAdsManager.init(640, 360, google.ima.ViewMode.NORMAL);
                imaAdsManager.start();
            } catch (e) {
                fallback(e);
            }
        });

        const isMobile = window.innerWidth < 1024;
        const adsRequest = new google.ima.AdsRequest();
        adsRequest.adTagUrl = buildGamVastUrl();
        adsRequest.linearAdSlotWidth = 640;
        adsRequest.linearAdSlotHeight = 360;
        adsRequest.nonLinearAdSlotWidth = isMobile ? 320 : 468;
        adsRequest.nonLinearAdSlotHeight = isMobile ? 50 : 60;
        if (typeof adsRequest.setAdWillAutoPlay === 'function') adsRequest.setAdWillAutoPlay(false);
        if (typeof adsRequest.setAdWillPlayMuted === 'function') adsRequest.setAdWillPlayMuted(false);

        logImaDebug('IMA requestAds disparado');
        imaAdsLoader.requestAds(adsRequest);
    }

    window.flxPlayAudio = function (track) {
        if (!track || !track.audioUrl) return;
        bar.style.display = 'block'; setMinimized(false);
        pendingMainTrack = track;

        const hasIma = Boolean(window.google && window.google.ima);
        logImaDebug('Play: showAds=' + Boolean(showAds) + ' vast=' + Boolean(gamVastTemplate) + ' ima=' + hasIma);

        if (showAds && gamVastTemplate && hasIma) {
            requestGamAudioAd(track);
            return;
        }

        logImaDebug('Pulou GAM -> local/main');
        tryLocalPrerollOrMain(track);
    };

    audio.addEventListener('play', () => {
        if (!isPlayingGamAd) {
            playPauseBtn.innerHTML = FLX_SVG_PAUSE;
            if (!isRestoringSession) saveAudioSession({ paused: false });
            if (activeStationId && !isPlayingPreroll) {
                startHeartbeatLoop();
            }
        }
    });

    audio.addEventListener('pause', () => {
        if (!isPlayingGamAd) {
            playPauseBtn.innerHTML = FLX_SVG_PLAY;
            if (!isRestoringSession) saveAudioSession({ paused: true });
        }
        stopHeartbeatLoop();
    });

    audio.addEventListener('timeupdate', () => {
        if (isPlayingGamAd) return;
        currentEl.textContent = formatTime(audio.currentTime);

        if (isPlayingPreroll && activePreroll) {
            const remaining = Math.max(0, Math.ceil((audio.duration || 0) - audio.currentTime));
            durationEl.textContent = isFinite(audio.duration) ? ('-' + remaining + 's') : 'ANÚNCIO';

            if (activePreroll.is_skippable) {
                const wait = Math.max(0, Number(activePreroll.skip_after_seconds || 5));
                if (audio.currentTime >= wait) {
                    skipBtn.textContent = 'Pular anúncio';
                    skipBtn.disabled = false;
                } else {
                    skipBtn.textContent = 'Pular em ' + Math.ceil(wait - audio.currentTime) + 's';
                    skipBtn.disabled = true;
                }
                skipBtn.style.display = 'inline-flex';
            }
            return;
        }

        if (isFinite(audio.duration) && audio.duration > 0) {
            durationEl.textContent = formatTime(audio.duration);
            seekEl.value = String((audio.currentTime / audio.duration) * 100);
        }
    });

    audio.addEventListener('ended', () => {
        stopHeartbeatLoop();
        if (isPlayingPreroll && pendingMainTrack) {
            startMainTrack(pendingMainTrack);
        }
    });

    const hideAudioError = () => {
        const el = document.getElementById('flx-audio-error-banner');
        if (el) el.style.display = 'none';
    };

    const showAudioError = (msg) => {
        const host = audio.parentElement;
        if (!host) return;
        let el = document.getElementById('flx-audio-error-banner');
        if (!el) {
            el = document.createElement('div');
            el.id = 'flx-audio-error-banner';
            el.setAttribute('role', 'alert');
            el.style.cssText = 'display:flex; align-items:center; justify-content:center; gap:10px; background:#7f1d1d; color:#fff; font-size:12px; padding:6px 12px; border-bottom:1px solid rgba(255,255,255,0.15);';
            el.innerHTML = '<span id="flx-audio-error-text"></span><button id="flx-audio-retry-btn" type="button" style="padding:3px 10px; border-radius:6px; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#fff; font-size:11px; font-weight:600; cursor:pointer;">Tentar novamente</button>';
            host.insertBefore(el, host.firstChild);
            el.querySelector('#flx-audio-retry-btn')?.addEventListener('click', () => {
                hideAudioError();
                if (window.__flxCurrentTrack) {
                    startMainTrack(window.__flxCurrentTrack);
                } else {
                    audio.load();
                    audio.play().catch(() => {});
                }
            });
        }
        const txt = el.querySelector('#flx-audio-error-text');
        if (txt) txt.textContent = msg || 'Não foi possível reproduzir o áudio no momento.';
        el.style.display = 'flex';
    };

    audio.addEventListener('playing', hideAudioError);

    audio.addEventListener('error', () => {
        stopHeartbeatLoop();
        if (isPlayingPreroll && pendingMainTrack) {
            startMainTrack(pendingMainTrack);
            return;
        }
        if (!audio.src) return;
        playPauseBtn.innerHTML = FLX_SVG_PLAY;
        showAudioError('Não foi possível reproduzir o áudio. Verifique sua conexão ou tente novamente.');
    });

    skipBtn.addEventListener('click', () => {
        if (skipBtn.disabled) return;
        if (isPlayingGamAd && imaAdsManager) {
            try { imaAdsManager.skip(); } catch (e) {}
            return;
        }
        if (isPlayingPreroll && pendingMainTrack) {
            startMainTrack(pendingMainTrack);
        }
    });

    const trackPrerollClick = () => {
        if (activePreroll && activePreroll.id) {
            postJson('/radios/preroll/' + activePreroll.id + '/clique');
        }
    };

    adLinkEl.addEventListener('click', trackPrerollClick);
    adCompanionEl?.addEventListener('click', trackPrerollClick);

    playPauseBtn.addEventListener('click', () => {
        if (isPlayingGamAd && imaAdsManager) {
            if (gamPaused) {
                imaAdsManager.resume();
                gamPaused = false;
                playPauseBtn.innerHTML = FLX_SVG_PAUSE;
            } else {
                imaAdsManager.pause();
                gamPaused = true;
                playPauseBtn.innerHTML = FLX_SVG_PLAY;
            }
            return;
        }

        if (audio.paused) {
             if (window.__flxCurrentTrack) {
                 syncMediaSession(window.__flxCurrentTrack);
             }
             saveAudioSession({ paused: false });
             audio.play().catch(() => {});
         } else {
            audio.pause();
        }
    });

    seekEl.addEventListener('input', () => {
        if (!isPlayingGamAd && !isPlayingPreroll && isFinite(audio.duration) && audio.duration > 0) {
            audio.currentTime = (Number(seekEl.value) / 100) * audio.duration;
        }
    });
    if (volumeEl) {
        volumeEl.addEventListener('input', () => {
            const vol = Number(volumeEl.value);
            audio.volume = vol;
            if (isPlayingGamAd && imaAdsManager) {
                imaAdsManager.setVolume(vol);
            }
        });
    }
    closeBtn.addEventListener('click', () => {
        clearAudioSession();
        stopHeartbeatLoop();
        activeStationId = null;
        destroyGamManager();
        audio.pause();
        audio.src = '';
        resetAdSlot();
        setMinimized(false); bar.style.display = 'none';
    });
    function syncAudioBarHeight() {
        if (!bar) return;
        const visible = window.getComputedStyle(bar).display !== 'none' && !bar.classList.contains('is-minimized') && bar.offsetHeight > 0;
        const h = visible ? Math.ceil(bar.offsetHeight) : 0;
        document.documentElement.style.setProperty('--audio-bar-height', h + 'px');
        document.body.classList.toggle('flx-has-audio-bar', h > 0);
    };

    if (typeof ResizeObserver !== 'undefined' && bar) {
        new ResizeObserver(syncAudioBarHeight).observe(bar);
    }
    if (typeof MutationObserver !== 'undefined' && bar) {
        new MutationObserver(syncAudioBarHeight).observe(bar, {
            attributes: true,
            attributeFilter: ['style', 'class']
        });
    }
    window.addEventListener('resize', syncAudioBarHeight, { passive: true });
    syncAudioBarHeight();

    restoreAudioSession();
    setInterval(() => { if (!audio.paused) saveAudioSession(); }, 5000);
})();

(function () {
    if (window.__flxProgressInit) return;
    window.__flxProgressInit = true;
    const updateProgramProgressBars = () => {
        const bars = document.querySelectorAll('.js-program-progress');
        if (!bars.length) return;
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'America/Sao_Paulo',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).formatToParts(new Date());
        const map = Object.fromEntries(parts.map((p) => [p.type, Number(p.value)]));
        const nowMin = ((map.hour % 24) * 60) + map.minute + (map.second / 60);
        const toMin = (hm) => {
            const [h, m] = String(hm || '').split(':').map(Number);
            if (!Number.isFinite(h) || !Number.isFinite(m)) return null;
            return (h === 24 && m === 0) ? 1440 : (h * 60) + m;
        };
        bars.forEach((el) => {
            const s = toMin(el.dataset.start);
            const e = toMin(el.dataset.end);
            if (s === null || e === null) return;
            let dur, elapsed;
            if (s <= e) {
                dur = e - s;
                elapsed = nowMin - s;
            } else {
                dur = (1440 - s) + e;
                elapsed = nowMin >= s ? (nowMin - s) : ((1440 - s) + nowMin);
            }
            if (dur <= 0) return;
            const pct = Math.max(0, Math.min(100, Math.round((elapsed / dur) * 100)));
            el.style.width = pct + '%';
        });
    };
    updateProgramProgressBars();
    setInterval(updateProgramProgressBars, 30000);
})();
