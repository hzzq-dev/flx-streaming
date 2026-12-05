// Push (OneSignal) mora NESTE arquivo: só um service worker controla o escopo "/".
// Se o OneSignal registrasse /OneSignalSDKWorker.js à parte, ele e este arquivo
// se substituiriam a cada visita (PWA perde o offline, ou o push para de funcionar).
try { importScripts('https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js'); } catch (_) {}

// O admin reescreve esta linha (syncPwaIcons) para invalidar o cache quando o ícone muda.
const CACHE_NAME = 'fluxo-pwa-v1796490969';

// Sem precache: o layout e o manifest pedem ícones/manifest/favicon sempre com "?v=<versão>",
// então URLs sem query nunca eram usadas (só custavam ~200 KB a cada atualização do SW).
// A tela offline é inline (OFFLINE_HTML) e os ícones entram no cache sob demanda abaixo.
const PRECACHE_URLS = [];

const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Fluxo — Sem conexão</title>
  <style>
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #09090b; color: #f4f4f5; font-family: system-ui, sans-serif; text-align: center; padding: 24px; }
    h1 { color: #e50914; letter-spacing: 0.08em; margin: 0 0 8px; }
    p { color: #a1a1aa; font-size: 14px; margin: 0 0 20px; }
    button { background: #f4f4f5; color: #09090b; border: 0; padding: 10px 22px; border-radius: 999px; font-weight: 700; cursor: pointer; }
  </style>
</head>
<body>
  <div>
    <h1>FLUXO</h1>
    <p>Você está sem conexão com a internet no momento.</p>
    <button onclick="location.reload()">Tentar novamente</button>
  </div>
</body>
</html>`;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS))
      .catch(() => {})
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // Nunca intercepta POST, streaming (Range/mídia), domínios externos, API ou painel Filament
  if (
    req.method !== 'GET' ||
    req.headers.has('range') ||
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/admin') ||
    url.pathname.startsWith('/livewire') ||
    url.pathname.startsWith('/telemetria') ||
    url.pathname.startsWith('/api') ||
    url.pathname.startsWith('/storage') ||
    /\.(mp3|aac|ogg|m4a|m3u8|ts|mp4|webm)$/i.test(url.pathname)
  ) {
    return;
  }

  // Navegação: sempre tenta rede primeiro e cai para tela offline se perder conexão
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => new Response(OFFLINE_HTML, {
        headers: { 'Content-Type': 'text/html; charset=utf-8' }
      }))
    );
    return;
  }

  // Ícones e manifest: stale-while-revalidate
  if (
    url.pathname.startsWith('/icons/') ||
    url.pathname === '/manifest.webmanifest' ||
    url.pathname === '/favicon.png'
  ) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const net = fetch(req).then((res) => {
          if (res && res.ok) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((c) => c.put(req, clone));
          }
          return res;
        }).catch(() => cached);
        return cached || net;
      })
    );
    return;
  }

  // CSS/JS locais: network-first (evita código velho preso em cache, mas funciona offline)
  if (url.pathname.startsWith('/css/') || url.pathname.startsWith('/js/')) {
    event.respondWith(
      fetch(req).then((res) => {
        if (res && res.ok) {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((c) => c.put(req, clone));
        }
        return res;
      }).catch(() => caches.match(req))
    );
  }
});
