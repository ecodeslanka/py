/* SOS Global Campus service worker: push notifications + safe caching.
 * v4: only successful responses are cached, old caches are deleted on update,
 * pages are always loaded fresh from the server (never served from cache). */
const VERSION = 'sosgc-v4';
const ASSETS = ['/vendor/lucide.min.js', '/img/logo-white.png', '/img/icon-192.png', '/img/mark-white.png', '/offline.html'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then(c => Promise.all(ASSETS.map(a => c.add(a).catch(() => {})))));
  self.skipWaiting();
});

self.addEventListener('activate', (e) => {
  e.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter(k => k !== VERSION).map(k => caches.delete(k))); // removes any bad old cache
    await self.clients.claim();
  })());
});

function cacheIfGood(req, res) {
  if (res && res.ok && res.status === 200 && res.type === 'basic') {
    const copy = res.clone();
    caches.open(VERSION).then(c => c.put(req, copy)).catch(() => {});
  }
  return res;
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const u = new URL(req.url);
  if (u.origin !== location.origin) return;

  // Pages: always from the network. Only if the phone is offline, show the offline page.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }
  // App code & styles: network first (so updates arrive), cached copy only when offline
  if (/^\/(css|js)\//.test(u.pathname)) {
    e.respondWith(fetch(req).then(res => cacheIfGood(req, res)).catch(() => caches.match(req)));
    return;
  }
  // Icons, logo, libraries: cache first, but never keep an error response
  if (/^\/(vendor|img)\//.test(u.pathname)) {
    e.respondWith(caches.match(req).then(hit => hit || fetch(req).then(res => cacheIfGood(req, res))));
  }
  // everything else (API, uploads): normal network
});

self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data.json(); } catch { d = { title: 'SOS Global Campus', body: e.data ? e.data.text() : '' }; }
  const opts = {
    body: d.body || '', icon: d.icon || '/img/icon-192.png', badge: '/img/mark-white.png', image: d.image,
    tag: d.tag, renotify: true, vibrate: [80, 40, 80], data: { url: d.url || '/' },
  };
  e.waitUntil(self.registration.showNotification(d.title || 'SOS Global Campus', opts));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const url = new URL((e.notification.data && e.notification.data.url) || '/', self.location.origin).href;
  e.waitUntil((async () => {
    const list = await clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const c of list) {
      if (c.url.startsWith(self.location.origin) && 'focus' in c) {
        try { await c.focus(); if ('navigate' in c) await c.navigate(url); return; } catch (err) { /* fall through */ }
      }
    }
    return clients.openWindow(url);
  })());
});
