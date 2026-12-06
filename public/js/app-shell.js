(function () {
  if (window.__flxAppShellInitialized) return;
  window.__flxAppShellInitialized = true;

  const SHELL_SELECTOR = '#flx-app-shell';
  const EXCLUDED_PREFIXES = [
    '/admin',
    '/watch',
    '/assistir',
    '/login',
    '/register',
    '/logout',
    '/forgot-password',
    '/reset-password',
    '/verify-email',
    '/two-factor',
    '/embed',
    '/livewire',
    '/filament',
  ];

  // Cache de scripts externos já carregados (ex.: page-flip CDN) e cache de texto de scripts locais
  const loadedExternalScripts = new Set();
  const localScriptSourceCache = new Map();

  document.querySelectorAll('script[src]').forEach((s) => {
    try {
      const u = new URL(s.getAttribute('src'), window.location.origin);
      if (u.origin !== window.location.origin) {
        loadedExternalScripts.add(u.href);
      }
    } catch (_) {}
  });

  // Barra fina de progresso no topo (feedback instantâneo no mobile)
  const progressBar = document.createElement('div');
  progressBar.id = 'flx-shell-progress';
  progressBar.style.cssText = [
    'position:fixed',
    'top:0',
    'left:0',
    'height:2px',
    'width:0%',
    'background:#dc2626',
    'z-index:99999',
    'pointer-events:none',
    'opacity:0',
    'transition:width 0.22s ease, opacity 0.22s ease',
  ].join(';');
  document.body.appendChild(progressBar);

  let progressTimer = null;
  function startProgress() {
    clearTimeout(progressTimer);
    progressBar.style.opacity = '1';
    progressBar.style.width = '28%';
    progressTimer = setTimeout(() => {
      progressBar.style.width = '72%';
    }, 180);
  }

  function endProgress() {
    clearTimeout(progressTimer);
    progressBar.style.width = '100%';
    progressTimer = setTimeout(() => {
      progressBar.style.opacity = '0';
      setTimeout(() => {
        progressBar.style.width = '0%';
      }, 220);
    }, 140);
  }

  function isExcludedPath(pathname) {
    if (!pathname) return true;
    const p = pathname.toLowerCase();
    for (const prefix of EXCLUDED_PREFIXES) {
      if (p === prefix || p.startsWith(prefix + '/')) return true;
    }
    // /playlists (índice) entra no App Shell; /playlists/{slug} tem player próprio (showAudioBar=false)
    if (/^\/playlists\/[^\/]+/i.test(p)) return true;
    // Downloads de PDF do jornal ou arquivos diretos
    if (/\/pdf$/i.test(p) || /\.(pdf|mp3|mp4|m3u8|zip|png|jpe?g|webp|svg|xml|json)$/i.test(p)) {
      return true;
    }
    return false;
  }

  function shouldInterceptUrl(urlObj) {
    if (!urlObj) return false;
    if (urlObj.origin !== window.location.origin) return false;
    if (urlObj.protocol !== 'http:' && urlObj.protocol !== 'https:') return false;
    if (isExcludedPath(urlObj.pathname)) return false;
    return true;
  }

  function cleanupCurrentPage() {
    try {
      if (typeof window.flxExitJornalFullscreen === 'function') {
        window.flxExitJornalFullscreen();
      }
    } catch (_) {}

    if (typeof window.__flxShellCleanup === 'function') {
      try { window.__flxShellCleanup(); } catch (_) {}
    }

    // Remove estilos inline residuais de modais / tela cheia
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
  }

  function getHeadStyleNodes(doc) {
    const start = doc.querySelector('meta[name="flx-head-styles-start"]');
    const end = doc.querySelector('meta[name="flx-head-styles-end"]');
    if (!start || !end) return null;
    const nodes = [];
    let cur = start.nextSibling;
    while (cur && cur !== end) {
      nodes.push(cur);
      cur = cur.nextSibling;
    }
    return { start, end, nodes };
  }

  function syncHeadStyles(nextDoc) {
    const curRange = getHeadStyleNodes(document);
    const nextRange = getHeadStyleNodes(nextDoc);
    if (!curRange || !nextRange) return;

    curRange.nodes.forEach((n) => {
      if (n.parentNode) n.parentNode.removeChild(n);
    });

    const frag = document.createDocumentFragment();
    nextRange.nodes.forEach((n) => {
      if (n.nodeType === Node.ELEMENT_NODE && n.tagName === 'SCRIPT') return;
      frag.appendChild(document.importNode(n, true));
    });
    curRange.end.parentNode.insertBefore(frag, curRange.end);
  }

  function wrapInlineScriptSafely(code) {
    const trimmed = String(code || '').trim();
    if (!trimmed) return '';

    // Scripts que já são IIFE podem rodar direto
    if (/^(?:[;!+]?\s*\(\s*(?:async\s+)?function\b|\(\s*(?:async\s+)?\([^)]*\)\s*=>)/.test(trimmed)) {
      return trimmed;
    }

    // Extrai declarações de funções top-level para expor em window (preserva onclick="..." do HTML)
    const exportedFns = [];
    const fnRe = /^[ \t]*(?:async[ \t]+)?function[ \t]+([A-Za-z_$][\w$]*)[ \t]*\(/gm;
    let m;
    while ((m = fnRe.exec(trimmed)) !== null) {
      if (m[1] && !exportedFns.includes(m[1])) {
        exportedFns.push(m[1]);
      }
    }

    const exportsCode = exportedFns
      .map((name) => 'if (typeof ' + name + ' === "function") window.' + name + ' = ' + name + ';')
      .join('\n');

    return '(function(){\n' + trimmed + '\n' + exportsCode + '\n})();';
  }

  function runInlineCode(code) {
    const wrapped = wrapInlineScriptSafely(code);
    if (!wrapped) return;
    const s = document.createElement('script');
    s.textContent = wrapped;
    document.body.appendChild(s);
    s.remove();
  }

  function loadExternalScriptOnce(url) {
    if (loadedExternalScripts.has(url)) return Promise.resolve();
    return new Promise((resolve) => {
      const s = document.createElement('script');
      s.src = url;
      s.async = false;
      s.onload = () => {
        loadedExternalScripts.add(url);
        resolve();
      };
      s.onerror = () => resolve();
      document.head.appendChild(s);
    });
  }

  async function runLocalScript(url) {
    let code = localScriptSourceCache.get(url);
    if (typeof code !== 'string') {
      const res = await fetch(url, { credentials: 'same-origin' });
      if (!res.ok) return;
      code = await res.text();
      localScriptSourceCache.set(url, code);
    }
    runInlineCode(code);
  }

  async function executeShellScripts(shellEl) {
    const scripts = Array.from(shellEl.querySelectorAll('script'));
    if (typeof window.__flxShellBeginCapture === 'function') {
      window.__flxShellBeginCapture();
    }

    try {
      for (const oldScript of scripts) {
        const type = (oldScript.getAttribute('type') || '').trim().toLowerCase();
        if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
          // Mantém application/json e application/ld+json intactos no DOM
          continue;
        }

        const srcAttr = oldScript.getAttribute('src');
        if (srcAttr) {
          let resolved;
          try {
            resolved = new URL(srcAttr, window.location.href);
          } catch (_) {
            continue;
          }
          // Nunca reexecuta scripts permanentes da casca
          if (/\/js\/(audio-player-bar|app-shell)\.js/i.test(resolved.pathname)) {
            continue;
          }
          if (resolved.origin !== window.location.origin) {
            await loadExternalScriptOnce(resolved.href);
          } else {
            try {
              await runLocalScript(resolved.href);
            } catch (e) {
              console.warn('[AppShell] Falha ao executar script local:', resolved.href, e);
            }
          }
        } else {
          try {
            runInlineCode(oldScript.textContent || '');
          } catch (e) {
            console.warn('[AppShell] Erro em script inline da página:', e);
          }
        }
      }
    } finally {
      if (typeof window.__flxShellEndCapture === 'function') {
        window.__flxShellEndCapture();
      }
    }
  }

  function notifyAnalyticsAndAds() {
    // 1. GA4 page_view virtual
    try {
      if (typeof window.gtag === 'function') {
        window.gtag('event', 'page_view', {
          page_title: document.title,
          page_location: window.location.href,
          page_path: window.location.pathname + window.location.search,
        });
      }
    } catch (_) {}

    // 2. Google Ad Manager (GPT) refresh nos slots visíveis da nova página
    try {
      if (window.googletag && Array.isArray(window.googletag.cmd)) {
        window.googletag.cmd.push(function () {
          try {
            const pubads = window.googletag.pubads();
            const allSlots = typeof pubads.getSlots === 'function' ? pubads.getSlots() : [];
            const activeSlots = allSlots.filter((slot) => {
              const id = typeof slot.getSlotElementId === 'function' ? slot.getSlotElementId() : '';
              return Boolean(id && document.getElementById(id));
            });

            if (typeof pubads.setTargeting === 'function') {
              pubads.setTargeting('PAGINA', window.location.pathname === '/' ? 'home' : 'interna');
            }

            if (activeSlots.length > 0) {
              activeSlots.forEach((slot) => {
                try {
                  window.googletag.display(slot.getSlotElementId());
                } catch (_) {}
              });
              if (typeof pubads.refresh === 'function') {
                pubads.refresh(activeSlots);
              }
            }
          } catch (_) {}
        });
      }
    } catch (_) {}
  }

  function scrollAfterNavigation(urlObj) {
    if (urlObj.hash && urlObj.hash.length > 1) {
      const id = decodeURIComponent(urlObj.hash.slice(1));
      const target = document.getElementById(id);
      if (target) {
        target.scrollIntoView({ behavior: 'auto', block: 'start' });
        return;
      }
    }
    window.scrollTo(0, 0);
  }

  let activeController = null;

  async function navigate(rawUrl, options) {
    const opts = options || {};
    let targetUrl;
    try {
      targetUrl = new URL(rawUrl, window.location.href);
    } catch (_) {
      window.location.href = rawUrl;
      return;
    }

    if (!shouldInterceptUrl(targetUrl)) {
      window.location.href = targetUrl.href;
      return;
    }

    const currentShell = document.querySelector(SHELL_SELECTOR);
    if (!currentShell || currentShell.dataset.shellAudio !== '1') {
      window.location.href = targetUrl.href;
      return;
    }

    // Mesma URL mudando apenas o #hash: deixa rolar suavemente sem fetch
    if (
      targetUrl.pathname === window.location.pathname &&
      targetUrl.search === window.location.search &&
      targetUrl.hash
    ) {
      if (!opts.isPopState) {
        window.history.pushState({ flxShell: true }, '', targetUrl.href);
      }
      scrollAfterNavigation(targetUrl);
      return;
    }

    if (activeController) {
      try { activeController.abort(); } catch (_) {}
    }
    activeController = new AbortController();
    const timeoutId = setTimeout(() => {
      try { activeController.abort(); } catch (_) {}
    }, 8500);

    startProgress();

    try {
      const res = await fetch(targetUrl.href, {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-FLX-Shell': '1',
          'Accept': 'text/html,application/xhtml+xml',
        },
        signal: activeController.signal,
      });

      clearTimeout(timeoutId);

      // Se houve redirecionamento para fora do shell ou erro HTTP, faz carga tradicional
      const finalUrl = new URL(res.url || targetUrl.href, window.location.origin);
      const contentType = (res.headers.get('content-type') || '').toLowerCase();
      if (!res.ok || !contentType.includes('text/html') || !shouldInterceptUrl(finalUrl)) {
        window.location.href = finalUrl.href;
        return;
      }

      const html = await res.text();
      const parser = new DOMParser();
      const nextDoc = parser.parseFromString(html, 'text/html');
      const nextShell = nextDoc.querySelector(SHELL_SELECTOR);

      // Só mantém no App Shell se a página destino também usa a barra global de áudio
      if (!nextShell || nextShell.dataset.shellAudio !== '1') {
        window.location.href = finalUrl.href;
        return;
      }

      // 1. Limpa timers/listeners da página anterior
      cleanupCurrentPage();

      // 2. Atualiza título, classes do body e estilos específicos do <head>
      if (nextDoc.title) {
        document.title = nextDoc.title;
      }
      if (nextDoc.body) {
        document.body.className = nextDoc.body.className;
      }
      syncHeadStyles(nextDoc);

      // 3. Troca o miolo da página mantendo o #flx-audio-bar intacto fora do shell
      currentShell.innerHTML = nextShell.innerHTML;
      currentShell.dataset.shellAudio = nextShell.dataset.shellAudio || '1';

      // 4. Atualiza histórico da barra de endereços
      if (!opts.isPopState) {
        const pushHref = finalUrl.pathname + finalUrl.search + (targetUrl.hash || finalUrl.hash || '');
        window.history.pushState({ flxShell: true }, '', pushHref);
      }

      // 5. Reexecuta scripts da nova página com captura limpa de efeitos
      await executeShellScripts(currentShell);

      // 6. Sincroniza botão PWA, altura do player de áudio, rolagem, GA4 e GAM
      if (typeof window.__flxSyncInstallBtn === 'function') {
        try { window.__flxSyncInstallBtn(); } catch (_) {}
      }
      window.dispatchEvent(new Event('resize'));
      scrollAfterNavigation(finalUrl.hash ? finalUrl : targetUrl);
      notifyAnalyticsAndAds();
      document.dispatchEvent(new CustomEvent('flx:navigated', { detail: { url: window.location.href } }));
    } catch (err) {
      clearTimeout(timeoutId);
      if (err && err.name === 'AbortError') return;
      window.location.href = targetUrl.href;
    } finally {
      endProgress();
    }
  }

  // Intercepta cliques em links internos
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

    const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!link) return;
    if (link.hasAttribute('download') || link.hasAttribute('data-no-shell')) return;
    if (link.target && link.target.toLowerCase() !== '_self') return;

    const rawHref = (link.getAttribute('href') || '').trim();
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
      return;
    }

    let urlObj;
    try {
      urlObj = new URL(link.href, window.location.href);
    } catch (_) {
      return;
    }

    if (!shouldInterceptUrl(urlObj)) return;

    const shell = document.querySelector(SHELL_SELECTOR);
    if (!shell || shell.dataset.shellAudio !== '1') return;

    e.preventDefault();
    navigate(urlObj.href);
  });

  // Intercepta formulários GET internos (ex.: busca global na navbar)
  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if (form.hasAttribute('data-no-shell')) return;
    const method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method !== 'get') return;
    if (form.target && form.target.toLowerCase() !== '_self') return;

    const shell = document.querySelector(SHELL_SELECTOR);
    if (!shell || shell.dataset.shellAudio !== '1') return;

    let actionUrl;
    try {
      actionUrl = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    } catch (_) {
      return;
    }
    if (!shouldInterceptUrl(actionUrl)) return;

    const fd = new FormData(form);
    const params = new URLSearchParams();
    fd.forEach((value, key) => {
      if (typeof value === 'string') params.append(key, value);
    });
    actionUrl.search = params.toString();

    e.preventDefault();
    navigate(actionUrl.href);
  });

  // Botão Voltar / Avançar do navegador e gesto de borda no iOS
  window.addEventListener('popstate', () => {
    const shell = document.querySelector(SHELL_SELECTOR);
    if (!shell || shell.dataset.shellAudio !== '1') {
      window.location.reload();
      return;
    }
    navigate(window.location.href, { isPopState: true });
  });

  window.flxNavigate = navigate;
})();
