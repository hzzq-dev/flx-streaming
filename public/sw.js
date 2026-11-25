const CACHE_NAME = 'fluxo-pwa-v1';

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

self.addEventListener('install', () => {
  self.skipWaiting();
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

  // Nunca intercepta POST (telemetria/login), streaming com Range, domínios externos (R2/GAM) nem o painel Filament
  if (
    req.method !== 'GET' ||
    req.headers.has('range') ||
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/admin') ||
    url.pathname.startsWith('/livewire') ||
    url.pathname.startsWith('/telemetria')
  ) {
    return;
  }

  // Para navegações de página: busca sempre online e só mostra a tela offline se cair a internet
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => new Response(OFFLINE_HTML, {
        headers: { 'Content-Type': 'text/html; charset=utf-8' },
      }))
    );
  }
});