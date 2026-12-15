/* FINCORE Field - receipt printing.
 *
 * Receipts are printed as text in the printer's own font (ESC/POS), so they are sharp and fast on
 * small thermal printers. Paper: 80 mm (48 characters a line), 58 mm (32) or 48 mm (24); the
 * small text size fits more characters (64 / 42 / 32).
 *
 * Three ways to reach a printer:
 *   bt     - Bluetooth printer straight from the app (Chrome on Android, Bluetooth LE printers).
 *   rawbt  - the free RawBT app, for printers that only use classic Bluetooth.
 *   system - the phone's own print screen (any printer with a print service; prints Sinhala/Tamil too).
 * Printer fonts carry only English letters, so names in other scripts print on the phone print screen only.
 */
(() => {
  'use strict';
  const COLS = { 80: { small: 64, normal: 48, large: 48 }, 58: { small: 42, normal: 32, large: 32 }, 48: { small: 32, normal: 24, large: 24 } };
  const PRINT_MM = { 80: 72, 58: 48, 48: 40 };
  // Bluetooth LE services used by common receipt printers (the first writable characteristic is used).
  const SERVICES = ['000018f0-0000-1000-8000-00805f9b34fb', 'e7810a71-73ae-499d-8c15-faa9aef0c3f2', '49535343-fe7d-4ae5-8fa9-9fafd205e455',
    '0000ff00-0000-1000-8000-00805f9b34fb', '0000ffe0-0000-1000-8000-00805f9b34fb', '0000fee7-0000-1000-8000-00805f9b34fb',
    '0000ae30-0000-1000-8000-00805f9b34fb', '0000ae3a-0000-1000-8000-00805f9b34fb', '0000af30-0000-1000-8000-00805f9b34fb'];
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const escH = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const cols = (cfg) => (COLS[cfg.paper] || COLS[58])[cfg.font] || 32;

  /** Text the printer font can show: English letters, digits and signs. */
  function ascii(s) {
    return String(s ?? '').replace(/[‘’]/g, "'").replace(/[“”]/g, '"').replace(/[–—]/g, '-').replace(/ /g, ' ')
      .normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^\x20-\x7e]/g, '').replace(/\s+/g, ' ').trim();
  }
  function wrap(s, n) {
    const out = []; let line = '';
    for (const w of String(s).split(' ')) {
      if (!w) continue;
      if (w.length > n) { if (line) { out.push(line); line = ''; } for (let i = 0; i < w.length; i += n) out.push(w.slice(i, i + n)); continue; }
      if ((line ? line.length + 1 : 0) + w.length > n) { out.push(line); line = w; } else line = line ? line + ' ' + w : w;
    }
    if (line) out.push(line);
    return out.length ? out : [''];
  }

  /**
   * Receipt as lines: {t, a: 'l'|'c', b: bold, h: tall}. `plain` keeps every script (phone print screen);
   * otherwise text is reduced to what printer fonts carry.
   */
  function lines(r, cfg, plain) {
    const n = cols(cfg); const T = plain ? (s) => String(s ?? '').replace(/\s+/g, ' ').trim() : ascii;
    const L = []; const add = (t, a = 'l', b = false, h = false) => L.push({ t, a, b, h });
    const rule = (c) => add(c.repeat(n));
    const kv = (k, v, b = false, h = false) => {
      k = T(k); v = T(v); if (!v) return;
      if (k.length + v.length + 1 <= n) add(k + ' '.repeat(n - k.length - v.length) + v, 'l', b, h);
      else { add(k, 'l', b); wrap(v, n).forEach((x) => add(' '.repeat(Math.max(0, n - x.length)) + x, 'l', b, h)); }
    };
    if (cfg.header !== false) {
      wrap(T(r.company) || 'FINCORE', n).forEach((x) => add(x, 'c', true, true));
      if (r.address) wrap(T(r.address), n).forEach((x) => add(x, 'c'));
      if (r.phone) add(T('Tel: ' + r.phone), 'c');
    }
    rule('=');
    add(r.title || 'PAYMENT RECEIPT', 'c', true);
    if (r.reprint) add('(COPY)', 'c');
    rule('-');
    if (r.receipt_no) kv('Receipt No', r.receipt_no, true); else kv('Ref', r.ref);
    kv('Date', r.date + (r.time ? ' ' + r.time : ''));
    rule('-');
    const name = T(r.customer);
    if (name) { if (name.length + 10 <= n) kv('Customer', name); else { add('Customer'); wrap(name, n).forEach((x) => add(x, 'l', true)); } }
    kv('Customer No', r.customer_no);
    kv('Loan No', r.loan_no);
    if (r.acct_no) kv('Savings A/C', r.acct_no);
    if (r.center) kv('Center', r.center);
    rule('-');
    kv(r.paid_label || 'PAID', r.amount, true, true);
    kv(r.balance_label || 'Balance', r.balance);
    if (r.arrears) kv('Arrears', r.arrears);
    if (r.still_due) kv('Still due', r.still_due);
    if (r.next_due) kv('Next due', r.next_due);
    rule('-');
    kv('Collected by', r.officer);
    if (r.note) wrap(T(r.note), n).forEach((x) => add(x));
    if (!r.receipt_no && r.ref) wrap('Receipt number is given when the phone syncs.', n).forEach((x) => add(x, 'c'));
    add('');
    add('.'.repeat(Math.min(n, 20)), 'c');
    add('Customer signature', 'c');
    add('');
    if (r.footer) wrap(T(r.footer), n).forEach((x) => add(x, 'c'));
    add('Powered by FINCORE', 'c');
    return L;
  }

  /** ESC/POS bytes for one or more receipts (each cut after printing). */
  function escpos(list, cfg) {
    const out = []; const push = (...b) => b.forEach((x) => out.push(x));
    const text = (s) => { for (const ch of s) push(ch.charCodeAt(0) & 0x7f); };
    push(0x1b, 0x40, 0x1b, 0x74, 0x00); // reset, code page 437
    push(0x1b, 0x4d, cfg.font === 'small' ? 1 : 0); // font B (small) or A
    for (const r of list) {
      for (const l of lines(r, cfg, false)) {
        push(0x1b, 0x61, l.a === 'c' ? 1 : 0);
        push(0x1b, 0x45, l.b ? 1 : 0);
        push(0x1d, 0x21, (l.h || cfg.font === 'large') ? 0x01 : 0x00); // tall letters keep the same width
        text(l.t); push(0x0a);
      }
      push(0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00, 0x1b, 0x61, 0x00);
      push(0x1b, 0x64, 4); // feed so the paper clears the tear bar
      push(0x1d, 0x56, 0x42, 0x00); // cut (printers without a cutter ignore it)
    }
    return new Uint8Array(out);
  }

  // ------------------------------------------------------------------ Bluetooth (Web Bluetooth, LE)
  const BT = {
    device: null, ch: null,
    get supported() { return !!(navigator.bluetooth && navigator.bluetooth.requestDevice); },
    get connected() { return !!(this.ch && this.device && this.device.gatt && this.device.gatt.connected); },
    get name() { return (this.device && this.device.name) || localStorage.getItem('fcf_bt_name') || ''; },
    async attach(dev) {
      this.device = dev; this.ch = null;
      if (!dev._fcfWatch) { dev._fcfWatch = true; dev.addEventListener('gattserverdisconnected', () => { if (this.device === dev) this.ch = null; }); }
      const server = await dev.gatt.connect();
      const services = await server.getPrimaryServices();
      for (const s of services) {
        let chars = []; try { chars = await s.getCharacteristics(); } catch (e) { continue; }
        const c = chars.find((x) => x.properties.writeWithoutResponse) || chars.find((x) => x.properties.write);
        if (c) { this.ch = c; break; }
      }
      if (!this.ch) { try { dev.gatt.disconnect(); } catch (e) { /* ignore */ } throw new Error('nochar'); }
      localStorage.setItem('fcf_bt_id', dev.id); localStorage.setItem('fcf_bt_name', dev.name || 'Printer');
    },
    /** Connect to the printer chosen before; with ask=true the phone shows its printer list (needs a tap). */
    async connect(ask) {
      if (this.connected) return true;
      if (!this.supported) throw new Error('nobt');
      if (this.device) { try { await this.attach(this.device); return true; } catch (e) { if (!ask) throw e; } }
      if (!ask && navigator.bluetooth.getDevices) {
        const id = localStorage.getItem('fcf_bt_id');
        const dev = id ? (await navigator.bluetooth.getDevices()).find((d) => d.id === id) : null;
        if (dev) { await this.attach(dev); return true; }
      }
      if (!ask) throw new Error('notconnected');
      const dev = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: SERVICES });
      await this.attach(dev);
      return true;
    },
    forget() { try { if (this.device) this.device.gatt.disconnect(); } catch (e) { /* ignore */ } this.device = null; this.ch = null; localStorage.removeItem('fcf_bt_id'); localStorage.removeItem('fcf_bt_name'); },
    async write(bytes) {
      const c = this.ch; const fast = c.properties.writeWithoutResponse;
      const size = fast ? 20 : 180;
      for (let i = 0; i < bytes.length; i += size) {
        const part = bytes.slice(i, i + size);
        if (fast) { await c.writeValueWithoutResponse(part); await sleep(12); }
        else if (c.writeValueWithResponse) await c.writeValueWithResponse(part); else await c.writeValue(part);
      }
    },
  };

  // ------------------------------------------------------------------ RawBT app (classic Bluetooth printers)
  function rawbt(bytes) {
    let bin = ''; for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
    const b64 = btoa(bin);
    location.href = 'intent:base64,' + b64 + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
  }

  // ------------------------------------------------------------------ phone print screen
  // Printed from the page itself (not a frame) so it works in Safari on iPhone/iPad as well as Chrome.
  function systemPrint(list, cfg) {
    const n = cols(cfg); const mm = PRINT_MM[cfg.paper] || 48;
    const px = Math.max(7, Math.min(16, (mm * 3.78) / (n * 0.6)));
    let box = document.getElementById('fcprint');
    if (!box) { box = document.createElement('div'); box.id = 'fcprint'; document.body.appendChild(box); }
    box.innerHTML = `<style>
      #fcprint{display:none}
      @media print{@page{size:${cfg.paper}mm auto;margin:0}html,body{background:#fff!important;height:auto!important;overflow:visible!important}
        body>*:not(#fcprint){display:none!important}#fcprint{display:block!important}}
      #fcprint .rc{width:${mm}mm;margin:0 auto;padding:2mm 0 6mm;font:${px.toFixed(2)}px/1.25 "Courier New",Courier,"Noto Sans Sinhala","Noto Sans Tamil",monospace;color:#000;white-space:pre}
      #fcprint .rc+.rc{break-before:page;page-break-before:always}
      #fcprint .c{text-align:center}#fcprint .b{font-weight:700}#fcprint .h{font-weight:700;transform:scaleY(1.45);margin:.22em 0}</style>` +
      list.map((r) => '<div class="rc">' + lines(r, cfg, true).map((l) =>
        `<div class="${l.a === 'c' ? 'c' : ''}${l.b ? ' b' : ''}${l.h || cfg.font === 'large' ? ' h' : ''}">${escH(l.t) || '&nbsp;'}</div>`).join('') + '</div>').join('');
    window.print(); // opens the print preview; must run straight after the tap (no waiting before it)
  }
  const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

  /** Print receipts with the chosen printer. Throws Error('nobt' | 'notconnected' | 'nochar' | other). */
  async function print(list, cfg) {
    if (!list.length) return;
    const copies = Math.max(1, Math.min(3, +cfg.copies || 1));
    const all = []; for (const r of list) for (let i = 0; i < copies; i++) all.push(i ? { ...r, reprint: true } : r);
    if (cfg.method === 'system' || (cfg.method === 'bt' && !BT.supported) || (cfg.method === 'rawbt' && isIOS)) return systemPrint(all, cfg);
    const bytes = escpos(all, cfg);
    if (cfg.method === 'rawbt') return rawbt(bytes);
    await BT.connect(false).catch(async (e) => { if (e.message === 'nobt') throw e; await BT.connect(true); });
    await BT.write(bytes);
  }

  window.FCP = { print, lines, escpos, cols, BT, isIOS };
})();
