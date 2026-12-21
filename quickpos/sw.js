/* QuickPOS service worker: the app opens offline. API calls always go to the network. */
const CACHE = 'quickpos-v3';
const SHELL = [
  './', 'manifest.json', 'assets/css/app.css', 'assets/vendor/html5-qrcode.min.js',
  'assets/icons/icon-192.png', 'assets/icons/icon-512.png',
  ...['lib', 'store', 'scanner', 'printer', 'app', 'pages/auth', 'pages/pos', 'pages/items', 'pages/grn', 'pages/reports', 'pages/admin'].map((f) => `assets/js/${f}.js`),
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin || url.pathname.includes('/api/')) return;

  // App page: network first, fall back to the cached shell when offline
  if (req.mode === 'navigate') {
    if (url.pathname !== new URL('./', self.registration.scope).pathname) return; // e.g. /admin is not part of the offline app
    e.respondWith(fetch(req).then((res) => {
      const copy = res.clone();
      caches.open(CACHE).then((c) => c.put('./', copy));
      return res;
    }).catch(() => caches.match('./')));
    return;
  }

  // Static files are versioned with ?v=: exact cache hit first, else network (and cache it),
  // and when offline any cached copy of the same file.
  e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
    if (res.ok) { const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); }
    return res;
  }).catch(() => caches.match(req, { ignoreSearch: true }))));
});
