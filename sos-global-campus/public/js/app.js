/* SOS Global Campus — client */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const icons = () => window.lucide && lucide.createIcons();
  window.SOS = { icons };
  icons();

  // Drawer (mobile)
  $$('[data-drawer]').forEach(b => b.addEventListener('click', () => document.body.classList.toggle('drawer')));
  const bd = $('.drawer-backdrop'); if (bd) bd.addEventListener('click', () => document.body.classList.remove('drawer'));

  // Flash auto hide
  $$('.flash').forEach(f => setTimeout(() => { f.style.transition = 'opacity .5s'; f.style.opacity = '0'; setTimeout(() => f.remove(), 500); }, 7000));

  // Modals
  $$('[data-open]').forEach(b => b.addEventListener('click', (e) => {
    e.preventDefault();
    const d = $(b.dataset.open); if (!d) return;
    if (b.dataset.fill) { try { const v = JSON.parse(b.dataset.fill); for (const [k, val] of Object.entries(v)) { $$(`[name="${k}"]`, d).forEach(el => { if (el.type === 'checkbox') el.checked = Array.isArray(val) ? val.includes(el.value) : String(val) === el.value; else el.value = val == null ? '' : val; }); } } catch (err) { console.warn(err); } }
    else if (b.dataset.reset !== undefined) { const f = $('form', d); if (f) f.reset(); $$('input[type=hidden][name=id]', d).forEach(i => i.value = ''); }
    $$('[data-title]', d).forEach(t => t.textContent = b.dataset.titleText || t.dataset.title);
    d.showModal(); d.dispatchEvent(new Event('opened'));
  }));
  $$('dialog.modal').forEach(d => {
    d.addEventListener('click', e => { if (e.target === d) d.close(); });
    $$('[data-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
  });

  // Confirm
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
    const btn = $('button[type=submit],button:not([type])', f);
    if (btn && !f.dataset.noLock) { setTimeout(() => { btn.disabled = true; btn.dataset.txt = btn.innerHTML; btn.innerHTML = '<span class="spin"></span> Please wait…'; }, 10); }
  });

  // Check all
  $$('[data-checkall]').forEach(c => c.addEventListener('change', () => $$(c.dataset.checkall).forEach(x => x.checked = c.checked)));

  // Physical / online toggle
  function syncType() {
    const v = ($('input[name=class_type]:checked') || {}).value;
    $$('[data-show-type]').forEach(el => el.classList.toggle('hidden', el.dataset.showType !== v));
    $$('select[data-class-filter] option[data-type]').forEach(o => {
      const br = ($('select[name=branch_id]') || {}).value;
      o.hidden = o.dataset.type !== v || (v === 'physical' && br && o.dataset.branch !== br);
    });
  }
  $$('input[name=class_type]').forEach(r => r.addEventListener('change', syncType));
  $$('select[name=branch_id]').forEach(r => r.addEventListener('change', syncType));
  syncType();

  // Same mobile buttons
  $$('[data-copy-from]').forEach(b => b.addEventListener('click', () => {
    const src = $(b.dataset.copyFrom), dst = $(b.dataset.copyTo);
    if (src && dst) { dst.value = src.value; dst.dispatchEvent(new Event('input')); b.classList.add('on'); }
  }));

  // Digits only
  $$('input[data-digits]').forEach(i => i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, '').slice(0, Number(i.dataset.digits) || 10); }));

  // Client-side image compression (lower quality option)
  $$('input[type=file][data-compress]').forEach(inp => inp.addEventListener('change', async () => {
    const f = inp.files[0]; if (!f || !f.type.startsWith('image/')) return;
    const qSel = inp.dataset.qualitySelect ? $(inp.dataset.qualitySelect) : null;
    const q = qSel ? qSel.value : (inp.dataset.compress || 'medium');
    const preset = { low: [320, 0.55], medium: [600, 0.72], high: [1200, 0.85] }[q] || [600, 0.72];
    try {
      const img = await new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = URL.createObjectURL(f); });
      const scale = Math.min(1, preset[0] / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = Math.round(img.width * scale); c.height = Math.round(img.height * scale);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', preset[1]));
      const out = new File([blob], (f.name.replace(/\.\w+$/, '') || 'photo') + '.jpg', { type: 'image/jpeg' });
      const dt = new DataTransfer(); dt.items.add(out); inp.files = dt.files;
      const pv = inp.dataset.preview && $(inp.dataset.preview);
      if (pv) { pv.innerHTML = ''; const im = new Image(); im.src = URL.createObjectURL(out); pv.appendChild(im); }
      const info = inp.parentElement.querySelector('.hint');
      if (info) info.textContent = `Compressed: ${(f.size / 1024).toFixed(0)} KB → ${(out.size / 1024).toFixed(0)} KB (${q} quality)`;
    } catch (e) { console.warn('compress failed', e); }
  }));

  // Banner preview
  $$('input[type=file][data-img-preview]').forEach(inp => inp.addEventListener('change', () => {
    const pv = $(inp.dataset.imgPreview); const f = inp.files[0];
    if (pv && f) { pv.innerHTML = ''; const im = new Image(); im.src = URL.createObjectURL(f); pv.appendChild(im); pv.classList.remove('hidden'); }
  }));

  // ---------- Live notifications ----------
  const live = document.body.dataset.live;
  if (live) {
    const toasts = document.createElement('div'); toasts.className = 'toasts'; document.body.appendChild(toasts);
    let lastId = Number(localStorage.getItem('sos_last_n') || 0);
    let first = true;
    let pollTimer = null;
    async function poll() {
      try {
        const r = await fetch('/api/notifications?since=' + (first ? 0 : lastId), { headers: { Accept: 'application/json' } });
        if (r.status === 401) { clearInterval(pollTimer); return; } // logged out
        if (!r.ok) return;
        const j = await r.json();
        $$('[data-unread]').forEach(el => { el.textContent = j.unread > 99 ? '99+' : j.unread; el.classList.toggle('hidden', !j.unread); });
        $$('[data-pending]').forEach(el => { el.textContent = j.pending; el.classList.toggle('hidden', !j.pending); });
        const fresh = j.items.filter(n => n.id > lastId && !n.read);
        if (!first || lastId) fresh.slice(0, 3).reverse().forEach(showToast);
        if (j.items.length) lastId = Math.max(lastId, ...j.items.map(n => n.id));
        localStorage.setItem('sos_last_n', lastId);
        first = false;
      } catch (e) { }
    }
    function showToast(n) {
      const t = document.createElement('div'); t.className = 'toast';
      t.innerHTML = (n.image ? `<img src="${n.image}" alt="">` : '<div class="ic"><i data-lucide="bell-ring"></i></div>') + `<div><b></b><span></span></div>`;
      t.querySelector('b').textContent = n.title; t.querySelector('span').textContent = (n.body || '').slice(0, 120);
      t.onclick = () => location.href = n.link || (live === 'student' ? '/portal/notifications?id=' + n.id : '/admin/notifications');
      toasts.appendChild(t); icons();
      if (navigator.vibrate) navigator.vibrate(60);
      setTimeout(() => { t.style.transition = 'opacity .5s, transform .5s'; t.style.opacity = 0; t.style.transform = 'translateY(-10px)'; setTimeout(() => t.remove(), 500); }, 8000);
    }
    poll(); pollTimer = setInterval(poll, 25000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
  }

  // ---------- Service worker + push ----------
  const b64ToU8 = (b) => { const p = '='.repeat((4 - b.length % 4) % 4); const s = atob((b + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...s].map(c => c.charCodeAt(0))); };
  async function enablePush(silent) {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) { if (!silent) alert('Push notifications are not supported on this browser. On iPhone, first tap Share → "Add to Home Screen", then open the app from your home screen.'); return; }
    const reg = await navigator.serviceWorker.ready;
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') { if (!silent) alert('Notifications are blocked. Please allow them in your browser settings.'); return; }
    const { key } = await (await fetch('/api/vapid')).json();
    let sub = await reg.pushManager.getSubscription();
    if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToU8(key) });
    await fetch('/api/push/subscribe', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ s: btoa(JSON.stringify(sub)) }) });
    $$('[data-push-card]').forEach(c => c.classList.add('hidden'));
    if (!silent) { const t = $('.toasts'); if (t) { const d = document.createElement('div'); d.className = 'toast'; d.innerHTML = '<div class="ic"><i data-lucide="check"></i></div><div><b>Notifications enabled</b><span>You will receive alerts like a mobile app.</span></div>'; t.appendChild(d); icons(); setTimeout(() => d.remove(), 5000); } }
  }
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).then(async () => {
      if (live && 'Notification' in window) {
        if (Notification.permission === 'granted') enablePush(true).catch(() => {});
        else $$('[data-push-card]').forEach(c => c.classList.remove('hidden'));
      }
    }).catch(() => {});
  }
  $$('[data-enable-push]').forEach(b => b.addEventListener('click', () => enablePush(false).catch(e => alert(e.message))));

  // ---------- Install app + notifications guide (first load / after login) ----------
  const ua = navigator.userAgent || '';
  const isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isAndroid = /android/i.test(ua);
  const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  const pushOK = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  const perm = () => ('Notification' in window ? Notification.permission : 'unsupported');
  const ls = { get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} } };
  let deferred = null;
  const installWaiters = [];
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferred = e;
    $$('[data-install]').forEach(b => b.classList.remove('hidden'));
    installWaiters.splice(0).forEach(f => f());
  });
  window.addEventListener('appinstalled', () => { deferred = null; ls.set('sos_installed', '1'); $$('[data-install]').forEach(b => b.classList.add('hidden')); });
  const waitInstall = (ms) => new Promise(r => { if (deferred) return r(); installWaiters.push(r); setTimeout(r, ms); });
  async function doInstall() {
    if (!deferred) return false;
    deferred.prompt();
    const c = await deferred.userChoice.catch(() => ({}));
    deferred = null;
    if (c && c.outcome === 'accepted') ls.set('sos_installed', '1');
    return c && c.outcome === 'accepted';
  }
  $$('[data-install]').forEach(b => b.addEventListener('click', async () => { if (deferred) { await doInstall(); b.classList.add('hidden'); } else if (isIOS) openGuide(true); }));

  const SHARE_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-3px"><path d="M12 3v13"/><path d="m7 8 5-5 5 5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>';
  const logo = '<img src="/img/icon-192.png" alt="" class="ob-icon">';

  function sheet(html) {
    let el = $('#obSheet');
    if (!el) {
      el = document.createElement('div'); el.id = 'obSheet'; el.className = 'ob-wrap';
      el.innerHTML = '<div class="ob-back"></div><div class="ob-card" role="dialog" aria-modal="true"></div>';
      document.body.appendChild(el);
      el.querySelector('.ob-back').addEventListener('click', closeGuide);
    }
    el.querySelector('.ob-card').innerHTML = '<div class="ob-grab"></div>' + html;
    requestAnimationFrame(() => el.classList.add('on'));
    icons();
    return el.querySelector('.ob-card');
  }
  function closeGuide() { const el = $('#obSheet'); if (el) { el.classList.remove('on'); setTimeout(() => el.remove(), 300); } }

  // Step 1: install
  function stepInstall() {
    if (standalone) return false;
    if (deferred) { // Android Chrome / desktop Chrome / Edge: real install button
      const c = sheet(`${logo}<h3>Install the SOS Campus app</h3>
        <p class="soft">Add the app to your ${isAndroid ? 'phone home screen' : 'computer'} — opens full screen, faster, and works like a mobile app.</p>
        <ul class="ob-list"><li><i data-lucide="zap"></i>One tap to open your class</li><li><i data-lucide="bell-ring"></i>Payment approvals & class alerts</li><li><i data-lucide="smartphone"></i>Home-screen shortcut</li></ul>
        <div class="ob-btns"><button class="btn lg block" data-ob="install"><i data-lucide="download"></i>Install app</button><button class="btn ghost block" data-ob="skip">Not now</button></div>`);
      c.querySelector('[data-ob=install]').onclick = async () => { await doInstall(); next(); };
      c.querySelector('[data-ob=skip]').onclick = () => { ls.set('sos_install_skip', Date.now()); next(); };
      return true;
    }
    if (isIOS) { // Safari has no install API: show the steps
      const c = sheet(`${logo}<h3>Add SOS Campus to your Home Screen</h3>
        <p class="soft">Install the app to open it like a normal app${pushOK || isIOS ? ' and get notifications' : ''}.</p>
        <ol class="ob-steps"><li>Tap the <b>Share</b> button ${SHARE_SVG} at the bottom of Safari</li><li>Scroll down and tap <b>Add to Home Screen</b> <i data-lucide="square-plus"></i></li><li>Tap <b>Add</b>, then open <b>SOS Campus</b> from your Home Screen</li></ol>
        <div class="ob-btns"><button class="btn lg block" data-ob="ok"><i data-lucide="check"></i>Got it</button><button class="btn ghost block" data-ob="skip">Not now</button></div>`);
      c.querySelector('[data-ob=ok]').onclick = () => { ls.set('sos_install_skip', Date.now()); closeGuide(); }; // notifications only work after installing on iPhone
      c.querySelector('[data-ob=skip]').onclick = () => { ls.set('sos_install_skip', Date.now()); closeGuide(); };
      return true;
    }
    return false;
  }

  // Step 2: notifications
  function stepNotify() {
    if (!pushOK) return false;
    const p = perm();
    if (p === 'granted') { enablePush(true).catch(() => {}); return false; }
    if (p === 'default') {
      const c = sheet(`<div class="ob-bell"><i data-lucide="bell-ring"></i></div><h3>Turn on notifications</h3>
        <p class="soft">Get class Zoom links, payment approvals, receipts and important notices instantly — like a mobile app.</p>
        <div class="ob-btns"><button class="btn lg block" data-ob="allow"><i data-lucide="bell"></i>Allow notifications</button><button class="btn ghost block" data-ob="later">Later</button></div>`);
      c.querySelector('[data-ob=allow]').onclick = async () => { try { await enablePush(false); } catch (e) {} closeGuide(); };
      c.querySelector('[data-ob=later]').onclick = closeGuide;
      return true;
    }
    // denied: browser will not ask again, show how to turn it on
    const steps = isIOS
      ? '<li>Open iPhone <b>Settings</b> → <b>Notifications</b></li><li>Tap <b>SOS Campus</b></li><li>Turn on <b>Allow Notifications</b></li>'
      : isAndroid
        ? '<li>Tap the <b>⋮</b> menu (or the icon left of the web address)</li><li>Tap <b>Site settings</b> / <b>Permissions</b> → <b>Notifications</b></li><li>Choose <b>Allow</b>, then come back here</li>'
        : '<li>Click the icon left of the web address</li><li>Set <b>Notifications</b> to <b>Allow</b></li><li>Reload this page</li>';
    const c = sheet(`<div class="ob-bell off"><i data-lucide="bell-off"></i></div><h3>Notifications are blocked</h3>
      <p class="soft">You will miss class links and payment approvals. Please allow notifications:</p><ol class="ob-steps">${steps}</ol>
      <div class="ob-btns"><button class="btn lg block" data-ob="ok">OK</button></div>`);
    c.querySelector('[data-ob=ok]').onclick = closeGuide;
    return true;
  }

  let stage = 0;
  function next() { stage++; if (stage === 1) { if (!stepNotify()) closeGuide(); } else closeGuide(); }
  async function openGuide(force) {
    stage = 0;
    if (!standalone && !isIOS) await waitInstall(2500); // Chrome fires the install event a moment after load
    const recentlySkipped = Date.now() - Number(ls.get('sos_install_skip') || 0) < 3 * 86400000;
    if ((force || !recentlySkipped) && stepInstall()) return;
    stage = 1; if (!stepNotify()) closeGuide();
  }
  window.SOS.openGuide = openGuide;

  if (document.body.dataset.who) {
    const firstVisit = !ls.get('sos_seen_guide');
    const afterLogin = document.body.dataset.onboard === '1';
    const needsNotify = pushOK && perm() !== 'granted' && !(isIOS && !standalone);
    if (afterLogin || firstVisit || (needsNotify && Date.now() - Number(ls.get('sos_notify_ask') || 0) > 86400000)) {
      ls.set('sos_seen_guide', '1'); ls.set('sos_notify_ask', Date.now());
      setTimeout(() => openGuide(afterLogin), 800);
    }
  }
  $$('[data-open-guide]').forEach(b => b.addEventListener('click', () => openGuide(true)));

  // Mark notifications read on page
  if ($('[data-mark-read]')) fetch('/api/notifications/read', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' }).then(() => $$('[data-unread]').forEach(el => el.classList.add('hidden')));
})();
