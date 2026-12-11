/* FINCORE service worker for the web system: caches static files only. Financial pages are
   never served from cache. The phone app lives in app/ with its own service worker; the old
   field page address (still used by phones that installed it) is sent to the app, also offline. */
const CACHE = 'fincore-v4';
const SHELL = [
  'assets/css/app.css', 'assets/js/app.js', 'assets/img/logo-word-t.png', 'assets/img/icon-192.png', 'assets/img/favicon.png',
  'assets/vendor/bootstrap/bootstrap.min.css', 'assets/vendor/bootstrap/bootstrap.bundle.min.js',
  'assets/vendor/bootstrap-icons/bootstrap-icons.min.css', 'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
];
self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => Promise.all(SHELL.map((u) => c.add(u).catch(() => null)))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith('fincore-') && k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin === location.origin && url.pathname.includes('/app/')) return; // the app's own worker
  if (url.origin === location.origin && url.searchParams.get('r') === 'collections/field' && req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => Response.redirect(new URL('app/', self.registration.scope).href, 302)));
    return;
  }
  const isStatic = SHELL.some((s) => req.url.endsWith(s)) || /\/assets\//.test(url.pathname) || url.hostname.endsWith('gstatic.com') || url.hostname.endsWith('googleapis.com');
  if (isStatic) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((r) => { if (r.ok || r.type === 'opaque') { const c = r.clone(); caches.open(CACHE).then((ca) => ca.put(req, c)); } return r; })));
  }
});
