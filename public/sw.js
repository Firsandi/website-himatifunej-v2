const CACHE_NAME = 'himatif-pwa-v2';
const STATIC_ASSETS = [
  '/manifest.webmanifest',
  '/img/logo.png',
  '/img/pwa-192.png',
  '/img/pwa-512.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Cache-first only for hashed Vite build assets and static images
  if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/img/')) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) return cached;
        return fetch(request).then((response) => {
          if (response.ok) {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          }
          return response;
        });
      })
    );
    return;
  }

  // Network-first for HTML / dynamic Laravel routes so CSRF & data stay fresh
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() =>
        new Response(
          '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — HIMATIF</title><style>body{font-family:system-ui,sans-serif;background:#FAF5EB;color:#0B2538;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;text-align:center}.card{background:#fff;border:1px solid #DDD4C0;border-radius:24px;padding:28px;max-width:340px}button{margin-top:16px;background:#8C2518;color:#fff;border:0;border-radius:999px;padding:10px 20px;font-weight:700;cursor:pointer}</style></head><body><div class="card"><h2>Sedang Offline</h2><p style="font-size:14px;color:#5F6368">Periksa koneksi internet Anda lalu muat ulang halaman.</p><button onclick="location.reload()">Muat Ulang</button></div></body></html>',
          { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )
      )
    );
  }
});

self.addEventListener('push', (event) => {
  let payload = {
    title: 'Notifikasi HIMATIF',
    body: 'Ada pembaruan baru di dashboard.',
    url: '/dashboard/notifikasi',
    icon: '/img/pwa-192.png',
    badge: '/img/pwa-192.png',
    tag: 'himatif-notif',
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      payload = { ...payload, ...parsed };
    } catch (e) {
      payload.body = event.data.text();
    }
  }

  event.waitUntil(
    self.registration.showNotification(payload.title, {
      body: payload.body,
      icon: payload.icon || '/img/pwa-192.png',
      badge: payload.badge || '/img/pwa-192.png',
      tag: payload.tag || 'himatif-notif',
      data: { url: payload.url || '/dashboard/notifikasi' },
      renotify: true,
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const rawTarget = (event.notification.data && event.notification.data.url) || '/dashboard/notifikasi';
  let targetUrl = '/dashboard/notifikasi';
  try {
    const resolved = new URL(rawTarget, self.location.origin);
    if (resolved.origin === self.location.origin) {
      targetUrl = resolved.href;
    }
  } catch (e) {}

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
      for (const client of windowClients) {
        if ('focus' in client) {
          client.focus();
          if ('navigate' in client) {
            return client.navigate(targetUrl);
          }
          return client;
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
      return undefined;
    })
  );
});
