const CACHE_NAME = 'fluxo-pwa-v1796391763';

const PRECACHE_URLS = [
  '/manifest.webmanifest',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/favicon.png'
];

const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Fluxo — Sem conexão</title>
  <style>
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0a0a0c; color: #fff; font-family: system-ui, sans-serif; text-align: center; padding: 24px; }
    h1 { color: #e50914; letter-spacing: 0.08em; margin: 0 0 8px; }
    p { color: #a1a1aa; font-size: 14px; margin: 0 0 20px; }
    button { background: #fff; color: #000; border: 0; padding: 10px 22px; border-radius: 999px; font-weight: 700; cursor: pointer; }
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
