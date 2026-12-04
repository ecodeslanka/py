/* Service worker: caches the app shell so it opens fast and installs as an app. */
const CACHE = 'tuition-v1';
const SHELL = ['assets/vendor/jquery.min.js', 'assets/vendor/select2.min.js', 'assets/vendor/select2.min.css', 'assets/css/app.css', 'assets/js/app.js', 'assets/icons/icon-192.png', 'assets/icons/icon-512.png'];
self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL.map((p) => new URL(p, self.registration.scope).href))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    // static assets: cache first
    if (url.origin === location.origin && url.pathname.includes('/assets/')) {
        e.respondWith(caches.match(req, { ignoreSearch: true }).then((r) => r || fetch(req).then((res) => {
            const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); return res;
        })));
        return;
    }
    // pages: network first, offline fallback
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => new Response('<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;display:grid;place-items:center;height:100vh;margin:0;background:#f4f5fb;color:#1e1b3a;text-align:center"><div><h2>You are offline</h2><p>Check your internet connection and try again.</p><button onclick="location.reload()" style="padding:10px 18px;border:0;border-radius:10px;background:#4f46e5;color:#fff;font-weight:600">Retry</button></div>', { headers: { 'Content-Type': 'text/html' } })));
    }
});
