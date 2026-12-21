/* Receipt rendering + printing.
 * The receipt is drawn on a canvas (so Sinhala text prints correctly) and sent to
 * the printer as an ESC/POS raster image:
 *   - Bluetooth (BLE) thermal printer directly from Chrome (Web Bluetooth)
 *   - RawBT app (Android) for classic Bluetooth / USB printers
 *   - System print dialog (any printer / PDF)
 */
'use strict';

const BLE_SERVICES = [
  '000018f0-0000-1000-8000-00805f9b34fb', 'e7810a71-73ae-499d-8c15-faa9aef0c3f2', '49535343-fe7d-4ae5-8fa9-9fafd205e455',
  '0000ff00-0000-1000-8000-00805f9b34fb', '0000ffe0-0000-1000-8000-00805f9b34fb', '0000fee7-0000-1000-8000-00805f9b34fb',
  '0000ae30-0000-1000-8000-00805f9b34fb', '0000af30-0000-1000-8000-00805f9b34fb', '0000ff80-0000-1000-8000-00805f9b34fb',
];

const Printer = {
  device: null, ch: null,

  settings() {
    return Object.assign({ mode: 'ble', width: App.shop?.printer_width || 58, copies: 1, auto: false, chunk: 180, delay: 6, sinhala: +(App.shop?.print_sinhala ?? 1) === 1, feed: 4, cut: true },
      Local.get('printer', {}));
  },
  save(s) { Local.set('printer', Object.assign(this.settings(), s)); },

  /* ---------------- receipt drawing ---------------- */
  render(bill, opt = {}) {
    const st = Object.assign(this.settings(), opt);
    const W = +st.width === 80 ? 576 : 384;
    const shop = App.shop || {};
    const base = W === 576 ? 24 : 21;
    const pad = 4;
    const fam = '"Noto Sans Sinhala","Iskoola Pota",Roboto,Arial,sans-serif';
    const ops = []; // collect draw operations first to know the height
    const c = document.createElement('canvas');
    const g = c.getContext('2d');
    let y = 6;
    const font = (size, bold) => `${bold ? '700' : '400'} ${size}px ${fam}`;
    const wrap = (text, size, bold, maxW) => {
      g.font = font(size, bold);
      const words = String(text).split(/\s+/); const lines = []; let cur = '';
      for (const w of words) {
        const t = cur ? cur + ' ' + w : w;
        if (g.measureText(t).width <= maxW || !cur) cur = t; else { lines.push(cur); cur = w; }
      }
      if (cur) lines.push(cur);
      return lines;
    };
    const text = (t, { size = base, bold = false, align = 'left' } = {}) => {
      for (const ln of wrap(t, size, bold, W - pad * 2)) { ops.push({ k: 't', t: ln, y: y + size, size, bold, align }); y += Math.round(size * 1.3); }
    };
    const lr = (l, r, { size = base, bold = false } = {}) => {
      g.font = font(size, bold);
      const rw = g.measureText(r).width;
      const lines = wrap(l, size, bold, W - pad * 2 - rw - 10);
      lines.forEach((ln, i) => { ops.push({ k: 't', t: ln, y: y + size, size, bold, align: 'left' }); if (i === lines.length - 1) ops.push({ k: 't', t: r, y: y + size, size, bold, align: 'right' }); y += Math.round(size * 1.3); });
    };
    const line = (dash = true) => { ops.push({ k: 'l', y: y + 6, dash }); y += 14; };
    const gap = (h = 6) => { y += h; };

    text(shop.name || 'Shop', { size: base + 10, bold: true, align: 'center' });
    if (shop.receipt_header) text(shop.receipt_header, { size: base - 2, align: 'center' });
    else if (shop.address) text(shop.address, { size: base - 2, align: 'center' });
    if (shop.mobile) text('Tel: 0' + String(shop.mobile).replace(/^0/, ''), { size: base - 2, align: 'center' });
    line(false);
    lr('Bill: ' + (bill.invoice_no || bill.temp_no || ''), dt(bill.sold_at), { size: base - 2 });
    if (bill.cashier) lr('Cashier: ' + bill.cashier, '', { size: base - 2 });
    if (bill.customer_name) lr('Customer: ' + bill.customer_name, '', { size: base - 2 });
    if (bill.status === 'void') text('*** VOID ***', { size: base + 6, bold: true, align: 'center' });
    line();
    let saved = 0;
    for (const l of bill.lines) {
      const nm = st.sinhala && l.name_si ? l.name_si : l.name;
      text(nm, { size: base, bold: true });
      const mrp = num(l.sell_price);
      if (mrp > num(l.price)) saved += (mrp - num(l.price)) * num(l.qty);
      lr(`  ${fq(l.qty)} x ${fmt(l.price)}${mrp > num(l.price) ? '  (' + fmt(mrp) + ')' : ''}`, fmt(l.line_total), { size: base - 1 });
    }
    line();
    lr('Sub Total', fmt(bill.subtotal));
    if (num(bill.discount) > 0) lr('Discount', '-' + fmt(bill.discount));
    lr('TOTAL', (shop.currency || 'Rs.') + ' ' + fmt(bill.total), { size: base + 6, bold: true });
    gap(4);
    for (const p of (bill.payments || [])) lr(p.method.toUpperCase() + (p.reference ? ' ' + p.reference : ''), fmt(num(p.amount) + (p.method === 'cash' ? num(bill.change_amount) : 0)), { size: base - 1 });
    if (num(bill.change_amount) > 0) lr('Balance (Change)', fmt(bill.change_amount), { bold: true });
    if (bill.customer_balance !== undefined && bill.customer_id && num(bill.customer_balance) > 0) lr('Total due by customer', fmt(bill.customer_balance), { size: base - 1 });
    saved += num(bill.discount);
    if (saved > 0.009) { gap(4); text('You saved ' + (shop.currency || 'Rs.') + ' ' + fmt(saved) + ' !', { bold: true, align: 'center' }); }
    line();
    text(`Items: ${bill.lines.length}   Qty: ${fq(bill.lines.reduce((a, l) => a + num(l.qty), 0))}`, { size: base - 3, align: 'center' });
    if (shop.receipt_footer) text(shop.receipt_footer, { size: base - 1, align: 'center' });
    if (!bill.invoice_no && bill.temp_no) text('(Offline bill - will sync)', { size: base - 5, align: 'center' });
    text('Powered by QuickPOS Cloud', { size: base - 6, align: 'center' });
    gap(10);

    c.width = W; c.height = Math.ceil(y);
    g.fillStyle = '#fff'; g.fillRect(0, 0, W, c.height);
    g.fillStyle = '#000'; g.strokeStyle = '#000';
    for (const o of ops) {
      if (o.k === 't') {
        g.font = font(o.size, o.bold);
        g.textAlign = o.align;
        g.fillText(o.t, o.align === 'center' ? W / 2 : o.align === 'right' ? W - pad : pad, o.y);
      } else {
        g.lineWidth = 2; g.setLineDash(o.dash ? [6, 4] : []);
        g.beginPath(); g.moveTo(pad, o.y); g.lineTo(W - pad, o.y); g.stroke();
      }
    }
    return c;
  },

  /* ---------------- ESC/POS raster ---------------- */
  escpos(canvas, st) {
    const W = canvas.width, H = canvas.height, bw = W / 8;
    const px = canvas.getContext('2d').getImageData(0, 0, W, H).data;
    const parts = [new Uint8Array([0x1b, 0x40])]; // init
    const strip = 128;
    for (let y0 = 0; y0 < H; y0 += strip) {
      const h = Math.min(strip, H - y0);
      const out = new Uint8Array(8 + bw * h);
      out.set([0x1d, 0x76, 0x30, 0x00, bw & 255, bw >> 8, h & 255, h >> 8]);
      for (let y = 0; y < h; y++) for (let x = 0; x < W; x++) {
        const i = ((y0 + y) * W + x) * 4;
        if (px[i] * 0.3 + px[i + 1] * 0.59 + px[i + 2] * 0.11 < 150) out[8 + y * bw + (x >> 3)] |= 0x80 >> (x & 7);
      }
      parts.push(out);
    }
    parts.push(new Uint8Array([0x1b, 0x64, Math.max(0, +st.feed || 0)]));
    if (st.cut) parts.push(new Uint8Array([0x1d, 0x56, 0x42, 0x00]));
    const len = parts.reduce((a, p) => a + p.length, 0);
    const all = new Uint8Array(len); let o = 0;
    for (const p of parts) { all.set(p, o); o += p.length; }
    return all;
  },

  /* ---------------- Bluetooth LE ---------------- */
  async connect(forceChoose = false) {
    if (!navigator.bluetooth) throw new Error('Bluetooth printing needs Chrome on Android (or use RawBT mode).');
    if (this.ch && this.device?.gatt?.connected && !forceChoose) return this.ch;
    let dev = forceChoose ? null : this.device;
    if (!dev && !forceChoose && navigator.bluetooth.getDevices) {
      const saved = Local.get('bt_name');
      const list = await navigator.bluetooth.getDevices();
      dev = list.find((d) => d.name === saved) || null;
    }
    if (!dev) {
      dev = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: BLE_SERVICES });
    }
    const server = await dev.gatt.connect();
    let found = null;
    const services = await server.getPrimaryServices();
    for (const s of services) {
      const chs = await s.getCharacteristics().catch(() => []);
      for (const ch of chs) if (ch.properties.writeWithoutResponse || ch.properties.write) { found = ch; break; }
      if (found) break;
    }
    if (!found) throw new Error('This Bluetooth device has no printer channel');
    this.device = dev; this.ch = found;
    Local.set('bt_name', dev.name || '');
    dev.addEventListener('gattserverdisconnected', () => { this.ch = null; });
    return found;
  },

  async sendBLE(bytes, st) {
    const ch = await this.connect();
    const size = Math.max(20, +st.chunk || 180);
    const noResp = ch.properties.writeWithoutResponse;
    for (let i = 0; i < bytes.length; i += size) {
      const part = bytes.slice(i, i + size);
      if (noResp && ch.writeValueWithoutResponse) await ch.writeValueWithoutResponse(part);
      else await ch.writeValue(part);
      if (+st.delay) await new Promise((r) => setTimeout(r, +st.delay));
    }
  },

  /* ---------------- other modes ---------------- */
  sendRawBT(bytes) {
    let bin = '';
    for (let i = 0; i < bytes.length; i += 0x8000) bin += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
    window.location.href = 'rawbt:base64,' + btoa(bin);
  },

  systemPrint(canvas, st) {
    let area = $('#print-area');
    if (!area) { area = document.createElement('div'); area.id = 'print-area'; document.body.appendChild(area); }
    area.innerHTML = `<style>@page { size: ${st.width}mm auto; margin: 0 }</style><img src="${canvas.toDataURL()}" style="width:${st.width - 4}mm">`;
    setTimeout(() => { window.print(); setTimeout(() => { area.innerHTML = ''; }, 1000); }, 200);
  },

  async print(bill, opt = {}) {
    const st = Object.assign(this.settings(), opt);
    const canvas = this.render(bill, st);
    try {
      if (st.mode === 'system') return this.systemPrint(canvas, st);
      const bytes = this.escpos(canvas, st);
      for (let n = 0; n < Math.max(1, +st.copies || 1); n++) {
        if (st.mode === 'rawbt') this.sendRawBT(bytes); else await this.sendBLE(bytes, st);
      }
      toast('Printed', 'ok');
    } catch (e) {
      if (e.name === 'NotFoundError') return; // user cancelled the device chooser
      toast('Print failed: ' + e.message, 'err');
      this.ch = null;
    }
  },

  async share(bill) {
    const canvas = this.render(bill);
    const blob = await new Promise((r) => canvas.toBlob(r, 'image/png'));
    const file = new File([blob], (bill.invoice_no || 'bill') + '.png', { type: 'image/png' });
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try { await navigator.share({ files: [file], title: 'Bill ' + (bill.invoice_no || '') }); } catch (e) { /* cancelled */ }
    } else {
      const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = file.name; a.click();
    }
  },

  testBill() {
    return {
      invoice_no: 'TEST-001', sold_at: nowSql(), cashier: App.user?.name, subtotal: 450, discount: 0, total: 450, change_amount: 50,
      lines: [
        { name: 'Sample Item (Rice 1kg)', name_si: 'සහල් 1kg', qty: 2, price: 200, sell_price: 220, line_total: 400 },
        { name: 'Soap', name_si: 'සබන්', qty: 1, price: 50, sell_price: 50, line_total: 50 },
      ],
      payments: [{ method: 'cash', amount: 450 }],
    };
  },
};
