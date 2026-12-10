/* FINCORE service worker: caches the app shell and the field collection page so
   officers can open it offline. Financial data is never served from cache except the
   field page shell; the field list itself is kept in the officer's device storage. */
const CACHE = 'fincore-v3';
const SHELL = [
  'assets/css/app.css', 'assets/js/app.js', 'assets/img/logo-word-t.png', 'assets/img/icon-192.png', 'assets/img/favicon.png',
  'assets/vendor/bootstrap/bootstrap.min.css', 'assets/vendor/bootstrap/bootstrap.bundle.min.js',
  'assets/vendor/bootstrap-icons/bootstrap-icons.min.css', 'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
];
self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => Promise.all(SHELL.map((u) => c.add(u).catch(() => null)))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  const isField = url.origin === location.origin && url.searchParams.get('r') === 'collections/field';
  const isStatic = SHELL.some((s) => req.url.endsWith(s)) || /\/assets\//.test(url.pathname) || url.hostname.endsWith('gstatic.com') || url.hostname.endsWith('googleapis.com');
  if (isField) {
    // network first, fall back to the cached field page when offline
    e.respondWith(fetch(req).then((r) => { if (r.ok && !r.redirected) { const c = r.clone(); caches.open(CACHE).then((ca) => ca.put('field-page', c)); } return r; })
      .catch(() => caches.match('field-page')));
  } else if (isStatic) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((r) => { if (r.ok || r.type === 'opaque') { const c = r.clone(); caches.open(CACHE).then((ca) => ca.put(req, c)); } return r; })));
  }
});
