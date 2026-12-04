/* Tuition Class Manager — shared front-end helpers */
(function () {
    'use strict';
    const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const App = (window.App = { BASE, CSRF });

    App.url = (p) => BASE + '/' + String(p || '').replace(/^\//, '');
    App.esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    App.money = (n) => 'Rs. ' + Number(n || 0).toLocaleString('en-LK', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

    /* ------------------------------------------------------------ API */
    App.api = async function (path, data, method) {
        const opts = { method: method || (data ? 'POST' : 'GET'), headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' }, credentials: 'same-origin' };
        let url = App.url('api/' + path);
        if (data && opts.method === 'GET') {
            url += '?' + new URLSearchParams(data).toString();
        } else if (data) {
            const fd = data instanceof FormData ? data : new FormData();
            if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => fd.append(k, v ?? ''));
            opts.body = fd;
        }
        try {
            const r = await fetch(url, opts);
            const j = await r.json().catch(() => ({ ok: false, error: 'Unexpected server response' }));
            if (r.status === 401) { App.toast(j.error || 'Please log in again', 'bad'); setTimeout(() => location.reload(), 1200); }
            return j;
        } catch (e) {
            return { ok: false, error: 'Network error. Check your connection.' };
        }
    };

    /* ------------------------------------------------------------ Toasts */
    App.toast = function (msg, type) {
        const wrap = document.getElementById('toasts');
        if (!wrap) return alert(msg);
        const t = document.createElement('div');
        t.className = 'toast ' + (type || '');
        t.textContent = msg;
        wrap.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; }, 3200);
        setTimeout(() => t.remove(), 3600);
    };

    /* ------------------------------------------------------------ Sounds / vibration */
    let actx;
    App.beep = function (ok = true) {
        try {
            actx = actx || new (window.AudioContext || window.webkitAudioContext)();
            const o = actx.createOscillator(), g = actx.createGain();
            o.type = 'sine'; o.frequency.value = ok ? 880 : 220;
            g.gain.setValueAtTime(0.15, actx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, actx.currentTime + (ok ? 0.15 : 0.35));
            o.connect(g); g.connect(actx.destination); o.start(); o.stop(actx.currentTime + 0.4);
        } catch (e) { /* ignore */ }
        if (navigator.vibrate) navigator.vibrate(ok ? 60 : [80, 60, 80]);
    };

    /* ------------------------------------------------------------ Modal */
    App.modal = {
        open(id) { const m = document.getElementById(id); if (m) { m.classList.add('open'); m.setAttribute('aria-hidden', 'false'); } },
        close(id) { const m = typeof id === 'string' ? document.getElementById(id) : id; if (m) { m.classList.remove('open'); m.setAttribute('aria-hidden', 'true'); } },
    };
    document.addEventListener('click', (e) => {
        const c = e.target.closest('[data-close]');
        if (c) App.modal.close(c.closest('.modal'));
        if (e.target.classList && e.target.classList.contains('modal')) App.modal.close(e.target);
        const o = e.target.closest('[data-open]');
        if (o) { e.preventDefault(); App.modal.open(o.dataset.open); }
    });

    /* ------------------------------------------------------------ Confirm forms */
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (f.dataset.confirm && !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
        const b = f.querySelector('button[type=submit]:not([data-keep])');
        if (b && !e.defaultPrevented) setTimeout(() => { b.disabled = true; }, 0);
    });

    document.addEventListener('DOMContentLoaded', () => {
    /* ------------------------------------------------------------ Sidebar (mobile) */
        const sb = document.getElementById('sidebar'), scrim = document.getElementById('scrim');
        document.getElementById('menuToggle')?.addEventListener('click', () => { sb.classList.add('open'); scrim.classList.add('open'); });
        scrim?.addEventListener('click', () => { sb.classList.remove('open'); scrim.classList.remove('open'); });

        document.querySelectorAll('[data-autohide]').forEach((el) => setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4500));

    });

    /* ------------------------------------------------------------ Select2 everywhere */
    App.select2 = function (root) {
        if (!window.jQuery || !jQuery.fn.select2) return;
        jQuery(root || document).find('select:not(.no-s2):not(.select2-hidden-accessible)').each(function () {
            const $s = jQuery(this);
            const modal = $s.closest('.modal');
            const create = $s.data('create');
            const opts = {
                width: '100%',
                placeholder: $s.data('placeholder') || $s.find('option[value=""]').text() || 'Select',
                allowClear: !!$s.data('clear'),
                minimumResultsForSearch: $s.data('search') === false ? Infinity : ($s.find('option').length > 6 || create ? 0 : Infinity),
                dropdownParent: modal.length ? modal.find('.modal-box') : jQuery(document.body),
            };
            if (create) {
                opts.tags = true;
                opts.createTag = (p) => {
                    const t = jQuery.trim(p.term);
                    if (!t) return null;
                    return { id: '__new__' + t, text: t, newTag: true };
                };
                opts.templateResult = (d) => d.newTag ? jQuery('<span class="s2-new">+ Create "' + App.esc(d.text) + '"</span>') : d.text;
            }
            if ($s.data('ajax')) {
                opts.ajax = {
                    url: App.url('api/' + $s.data('ajax')), dataType: 'json', delay: 200,
                    data: (p) => ({ q: p.term || '' }), processResults: (d) => ({ results: d.results || [] }),
                };
                opts.minimumInputLength = 0;
                opts.minimumResultsForSearch = 0;
            }
            $s.select2(opts);
            if (create) {
                $s.on('select2:select', async function (e) {
                    const d = e.params.data;
                    if (!d.newTag) return;
                    const r = await App.api('lookup', { type: create, name: d.text });
                    if (r.ok) {
                        $s.find('option[value="' + CSS.escape(d.id) + '"]').remove();
                        // add to every select of same type on the page
                        jQuery('select[data-create="' + create + '"]').each(function () {
                            if (!jQuery(this).find('option[value="' + r.id + '"]').length) jQuery(this).append(new Option(r.text, r.id, false, false));
                        });
                        $s.val(r.id).trigger('change');
                        App.toast(create.charAt(0).toUpperCase() + create.slice(1) + ' "' + r.text + '" created', 'good');
                    } else {
                        App.toast(r.error || 'Could not create', 'bad');
                        $s.val('').trigger('change');
                    }
                });
            }
        });
    };
    if (window.jQuery) jQuery(() => App.select2());

    /* ------------------------------------------------------------ QR / barcode scanner */
    App.Scanner = class {
        constructor(el, onCode) {
            this.el = el; this.onCode = onCode; this.facing = localStorage.getItem('scanFacing') || 'environment';
            this.running = false; this.last = ''; this.lastAt = 0; this.id = el.querySelector('.reader').id;
        }
        async start() {
            if (!window.Html5Qrcode) { App.toast('Scanner library not loaded', 'bad'); return; }
            await this.stop();
            this.qr = this.qr || new Html5Qrcode(this.id, { verbose: false });
            const cfg = { fps: 12, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.7); return { width: s, height: s }; }, aspectRatio: 1 };
            try {
                await this.qr.start({ facingMode: this.facing }, cfg, (txt) => this.found(txt), () => {});
                this.running = true;
                this.el.querySelector('.scan-off')?.classList.add('hidden');
            } catch (err) {
                this.el.querySelector('.scan-off')?.classList.remove('hidden');
                const msg = String(err).includes('NotAllowed') ? 'Camera permission denied. Allow camera access in your browser settings.'
                    : (!window.isSecureContext ? 'Camera needs HTTPS. Open the app over https://' : 'Could not start camera: ' + err);
                App.toast(msg, 'bad');
            }
        }
        async stop() {
            if (this.qr && this.running) { try { await this.qr.stop(); } catch (e) { /* ignore */ } }
            this.running = false;
        }
        async flip() {
            this.facing = this.facing === 'environment' ? 'user' : 'environment';
            localStorage.setItem('scanFacing', this.facing);
            await this.start();
            App.toast(this.facing === 'user' ? 'Front camera' : 'Back camera');
        }
        found(txt) {
            const now = Date.now();
            if (txt === this.last && now - this.lastAt < 3000) return; // debounce same code
            this.last = txt; this.lastAt = now;
            this.onCode(txt);
        }
    };

    /* ------------------------------------------------------------ QR codes inside ID cards */
    App.renderQRs = function (root) {
        if (!window.QRCode) return;
        (root || document).querySelectorAll('[data-qr]:not([data-done])').forEach((el) => {
            el.dataset.done = 1;
            new QRCode(el, { text: el.dataset.qr, width: 300, height: 300, colorDark: '#111127', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
        });
    };

    /* ------------------------------------------------------------ Month boxes renderer */
    App.renderStatus = function (data, opts = {}) {
        const s = data.student, adm = data.admission;
        const canPay = opts.canPay !== false;
        let h = '';
        if (adm && adm.pending) {
            h += `<div class="adm-pending"><div><strong>Admission fee pending</strong><div class="small">Balance ${App.money(adm.balance)} of ${App.money(adm.fee)}</div></div>
                  ${canPay ? `<button class="btn btn-sm" data-pay-adm="${s.id}" data-amount="${adm.balance}">Pay admission</button>` : ''}</div>`;
        }
        if (!data.classes.length) h += '<div class="empty"><p>No classes assigned to this student.</p></div>';
        data.classes.forEach((c) => {
            const marked = (opts.marked || []).includes(c.class_id) || c.today;
            h += `<div class="class-status ${marked ? 'marked' : ''}">
                <div class="cs-head"><div><strong>${App.esc(c.class_name)}</strong>
                <div class="small muted">${App.esc([c.grade, c.teacher].filter(Boolean).join(' · '))} · ${App.esc(c.fee_label)} ${c.fee > 0 ? App.money(c.fee) : ''}</div></div>
                <div class="flex">${c.due > 0 ? `<span class="badge bad">Due ${App.money(c.due)}</span>` : '<span class="badge good">No dues</span>'}
                ${c.today ? `<span class="badge good">✓ Present ${App.esc(c.today)}</span>` : (opts.canMark ? `<button class="btn btn-sm btn-good" data-mark="${s.id}" data-class="${c.class_id}">Mark present</button>` : '')}</div></div>
                <div class="month-boxes">`;
            c.months.forEach((m) => {
                const st = { paid: 'Paid', unpaid: 'Unpaid', partial: 'Part ' + App.money(m.paid), free: 'Free', future: 'Advance' }[m.status];
                const payable = canPay && ['unpaid', 'partial', 'future'].includes(m.status);
                h += `<button type="button" class="mbox ${m.status} ${m.current ? 'current' : ''}" ${payable ? `data-pay="${s.id}" data-class="${c.class_id}" data-month="${m.month}" data-amount="${Math.max(0, m.fee - m.paid)}" data-label="${App.esc(c.class_name)} · ${m.label} ${m.year}"` : ''} title="${m.label} ${m.year}: ${st} · ${m.att} attendance">
                      ${m.att ? `<span class="m-att">${m.att}</span>` : ''}<div class="m-name">${m.label}</div><div class="m-year">${m.year}</div><div class="m-state">${st}</div></button>`;
            });
            h += `</div></div>`;
        });
        h += `<div class="legend mt"><span><i style="background:var(--good-bg);border-color:#a8dcbf"></i>Paid</span><span><i style="background:var(--bad-bg);border-color:#f3b9b4"></i>Unpaid</span><span><i style="background:var(--warn-bg);border-color:#efd29b"></i>Partial</span><span><i style="background:#eef0ff;border-color:#c7cbfb"></i>Free card</span><span><i style="background:#1e1b4b;border-color:#1e1b4b;border-radius:50%"></i>Attendance count</span></div>`;
        return h;
    };

    /* Payment modal shared by pages: requires #payModal in the page */
    App.bindPayments = function (root, onDone) {
        root.addEventListener('click', async (e) => {
            const b = e.target.closest('[data-pay],[data-pay-adm],[data-mark]');
            if (!b) return;
            if (b.dataset.mark) {
                b.disabled = true;
                const r = await App.api('attend', { student_id: b.dataset.mark, class_id: b.dataset.class });
                App.toast(r.ok ? r.message : r.error, r.ok ? 'good' : 'bad');
                if (r.ok) App.beep(true);
                onDone && onDone();
                return;
            }
            const m = document.getElementById('payModal');
            const f = m.querySelector('form');
            f.reset();
            if (b.dataset.payAdm) {
                f.student_id.value = b.dataset.payAdm; f.pay_type.value = 'admission'; f.class_id.value = ''; f.month.value = '';
                m.querySelector('[data-pay-title]').textContent = 'Admission fee';
            } else {
                f.student_id.value = b.dataset.pay; f.pay_type.value = 'class'; f.class_id.value = b.dataset.class; f.month.value = b.dataset.month;
                m.querySelector('[data-pay-title]').textContent = b.dataset.label;
            }
            f.amount.value = b.dataset.amount;
            App.modal.open('payModal');
            setTimeout(() => f.amount.select(), 150);
        });
        const m = document.getElementById('payModal');
        if (m && !m.dataset.bound) {
            m.dataset.bound = 1;
            m.querySelector('form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const f = e.target, btn = f.querySelector('button[type=submit]');
                btn.disabled = true;
                const r = await App.api('pay', new FormData(f));
                btn.disabled = false;
                App.toast(r.ok ? r.message : r.error, r.ok ? 'good' : 'bad');
                if (r.ok) { App.modal.close('payModal'); App.beep(true); onDone && onDone(); }
            });
        }
    };

    /* ------------------------------------------------------------ PWA install */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register(App.url('sw.js')).catch(() => {}));
    }
    document.addEventListener('DOMContentLoaded', () => {
    let deferred = null;
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const banner = document.getElementById('installBanner');
    const dismissed = () => Number(localStorage.getItem('installDismissed') || 0) > Date.now() - 3 * 864e5;
    const showInstall = () => {
        document.querySelectorAll('[data-install]').forEach((b) => b.classList.remove('hidden'));
        if (banner && !dismissed() && document.body.classList.contains('with-nav')) banner.classList.remove('hidden');
    };
    window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; showInstall(); });
    window.addEventListener('appinstalled', () => { banner?.classList.add('hidden'); App.toast('App installed!', 'good'); });
    if (isIOS && !standalone) {
        const hint = document.getElementById('installHint');
        if (hint) hint.textContent = 'Tap Share → Add to Home Screen to install.';
        showInstall();
    }
    document.addEventListener('click', async (e) => {
        if (!e.target.closest('[data-install]')) return;
        if (deferred) {
            deferred.prompt();
            const { outcome } = await deferred.userChoice;
            deferred = null;
            if (outcome === 'accepted') banner?.classList.add('hidden');
        } else if (isIOS) {
            App.modal.open('iosModal');
        } else {
            location.href = App.url('install');
        }
    });
    document.getElementById('installClose')?.addEventListener('click', () => { banner.classList.add('hidden'); localStorage.setItem('installDismissed', Date.now()); });
    });
})();
