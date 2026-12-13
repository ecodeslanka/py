/* FINCORE Field service worker: keeps the app itself on the phone so it opens without internet.
   Customer data and the entries waiting to sync are kept by the app in the phone's database
   (IndexedDB), never in this cache. Map tiles that were viewed are kept for offline use. */
const VERSION = new URL(self.location.href).searchParams.get('v') || '1';
const SHELL = 'fcf-shell-' + VERSION;
const TILES = 'fcf-tiles';
const PRECACHE = ['./', 'app.css', 'app.js', 'print.js', 'i18n.js', 'manifest.webmanifest',
  'vendor/fontawesome/css/fontawesome.min.css', 'vendor/fontawesome/css/solid.min.css', 'vendor/fontawesome/css/brands.min.css',
  'vendor/fontawesome/webfonts/fa-solid-900.woff2', 'vendor/fontawesome/webfonts/fa-brands-400.woff2',
  'vendor/leaflet/leaflet.js', 'vendor/leaflet/leaflet.css', 'vendor/leaflet/images/marker-icon.png', 'vendor/leaflet/images/marker-icon-2x.png', 'vendor/leaflet/images/marker-shadow.png',
  'fonts/inter-latin-400-normal.woff2', 'fonts/inter-latin-500-normal.woff2', 'fonts/inter-latin-600-normal.woff2', 'fonts/inter-latin-700-normal.woff2',
  'fonts/noto-sans-sinhala-sinhala-400-normal.woff2', 'fonts/noto-sans-sinhala-sinhala-600-normal.woff2',
  'fonts/noto-sans-tamil-tamil-400-normal.woff2', 'fonts/noto-sans-tamil-tamil-600-normal.woff2',
  '../assets/img/logo-word-t.png', '../assets/img/icon-192.png', '../assets/img/icon-512.png', '../assets/img/favicon.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(SHELL).then((c) => Promise.all(PRECACHE.map((u) => c.add(new Request(u, { cache: 'reload' })).catch(() => null)))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith('fcf-shell-') && k !== SHELL).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('message', (e) => { if (e.data === 'skipWaiting') self.skipWaiting(); });

const scopePath = new URL(self.registration.scope).pathname;

async function trimTiles() {
  const c = await caches.open(TILES); const keys = await c.keys();
  if (keys.length > 3000) await Promise.all(keys.slice(0, keys.length - 2500).map((k) => c.delete(k)));
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  // Map tiles: cache first, keep what was viewed
  if (/(^|\.)tile\.openstreetmap\.org$/.test(url.hostname)) {
    e.respondWith(caches.open(TILES).then((c) => c.match(req).then((hit) => hit || fetch(req).then((r) => { if (r.ok || r.type === 'opaque') { c.put(req, r.clone()); if (Math.random() < 0.02) trimTiles(); } return r; }).catch(() => new Response('', { status: 504 })))));
    return;
  }
  if (url.origin !== location.origin) return;
  if (url.searchParams.has('r')) return; // API: never cached here
  // The app page: the newest copy from the server when it answers within 4 seconds (so a new version
  // loads by itself), else the copy kept on the phone (offline / weak signal).
  if (req.mode === 'navigate' && url.pathname.startsWith(scopePath)) {
    e.respondWith(caches.open(SHELL).then(async (c) => {
      const hit = await c.match('./');
      const net = fetch(req, { cache: 'no-store' }).then((r) => { if (r.ok && !r.redirected) c.put('./', r.clone()); return r; });
      if (hit) {
        e.waitUntil(net.catch(() => null));
        return Promise.race([net.then((r) => (r.ok && !r.redirected ? r : hit)).catch(() => hit), new Promise((res) => setTimeout(() => res(hit), 4000))]);
      }
      return net.catch(() => new Response('<h3 style="font-family:sans-serif;padding:20px">FINCORE Field needs internet the first time it is opened.</h3>', { headers: { 'Content-Type': 'text/html' } }));
    }));
    return;
  }
  // Files of the app: exact version from the cache, else the network (then cached), else any cached version.
  if (url.pathname.startsWith(scopePath) || url.pathname.includes('/assets/img/')) {
    e.respondWith(caches.open(SHELL).then(async (c) => {
      const hit = await c.match(req);
      if (hit) return hit;
      try {
        const r = await fetch(req);
        if (r.ok) c.put(req, r.clone());
        return r;
      } catch (err) {
        const any = await c.match(req, { ignoreSearch: true });
        if (any) return any;
        throw err;
      }
    }));
  }
});
