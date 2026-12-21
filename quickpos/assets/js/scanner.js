/* Camera barcode scanner (html5-qrcode, uses the fast native BarcodeDetector when the phone supports it) */
'use strict';

const Scanner = {
  active: null,

  formats() {
    const F = window.Html5QrcodeSupportedFormats || {};
    return ['EAN_13', 'EAN_8', 'UPC_A', 'UPC_E', 'CODE_128', 'CODE_39', 'CODE_93', 'ITF', 'CODABAR', 'QR_CODE'].map((k) => F[k]).filter((v) => v !== undefined);
  },

  /**
   * Start the camera inside `box` (a .scanbox element). onCode(code) is called for each new code.
   * Returns a controller: {stop(), torch(), pause(ms)}
   */
  async start(box, onCode, { continuous = true } = {}) {
    await this.stop();
    if (!window.Html5Qrcode) { toast('Scanner library not loaded', 'err'); return null; }
    let reader = $('.reader', box);
    if (!reader) {
      reader = document.createElement('div');
      reader.className = 'reader';
      reader.id = 'reader-' + Math.random().toString(36).slice(2, 8);
      box.prepend(reader);
      box.insertAdjacentHTML('beforeend', '<div class="frame"></div><div class="laser"></div><div class="flash"></div>');
    }
    const msg = $('.msg', box);
    const h = new Html5Qrcode(reader.id, { formatsToSupport: this.formats(), verbose: false, experimentalFeatures: { useBarCodeDetectorIfSupported: true } });
    let last = '', lastAt = 0, paused = false, torchOn = false;
    const ctl = {
      h,
      async stop() { try { if (h.isScanning) await h.stop(); h.clear(); } catch (e) { /* ignore */ } if (Scanner.active === ctl) Scanner.active = null; },
      pause(ms = 1200) { paused = true; setTimeout(() => { paused = false; }, ms); },
      async torch() {
        try { torchOn = !torchOn; await h.applyVideoConstraints({ advanced: [{ torch: torchOn }] }); } catch (e) { toast('Flash light not supported on this camera'); }
      },
    };
    const ok = (code) => {
      const now = Date.now();
      if (paused) return;
      if (code === last && now - lastAt < 2000) return; // ignore the same code held in front of the camera
      last = code; lastAt = now;
      const fl = $('.flash', box);
      if (fl) { fl.classList.add('on'); setTimeout(() => fl.classList.remove('on'), 60); }
      onCode(code.trim());
      if (!continuous) ctl.stop();
    };
    const w = box.clientWidth || 320;
    try {
      await h.start({ facingMode: 'environment' }, {
        fps: 12,
        qrbox: (vw, vh) => ({ width: Math.max(160, Math.floor(vw * 0.78)), height: Math.max(90, Math.floor(vh * 0.42)) }),
        aspectRatio: box.clientHeight ? w / box.clientHeight : undefined,
        disableFlip: true,
      }, ok, () => {});
      if (msg) msg.textContent = 'Point camera at barcode';
    } catch (e) {
      if (msg) msg.textContent = 'Camera not available';
      toast('Camera permission needed to scan. ' + (location.protocol !== 'https:' && location.hostname !== 'localhost' ? 'Use HTTPS.' : ''), 'err');
      return null;
    }
    this.active = ctl;
    return ctl;
  },

  async stop() { if (this.active) await this.active.stop(); this.active = null; },

  /** Full screen one-shot scan. Resolves with the code or null. */
  scanOnce(title = 'Scan barcode') {
    return new Promise((resolve) => {
      let done = false, ctl = null;
      const s = sheet(`<h2><button class="ib" data-close>${ic('back')}</button>${esc(title)}</h2>
        <div class="scanbox" style="height:56vh;max-height:none;border-radius:18px">
          <div class="ctrl"><button class="ib" id="so-torch">${ic('torch')}</button></div><div class="msg">Starting camera…</div></div>
        <div class="f mt"><label>Or type the code</label><div class="ingrp"><input class="in" id="so-in" inputmode="text" placeholder="Barcode / item code">
        <button class="ib" id="so-ok">${ic('check')}</button></div></div>`, {
        full: true,
        onClose: () => { ctl && ctl.stop(); if (!done) resolve(null); },
      });
      const finish = (code) => { if (done || !code) return; done = true; beep(); s.close(); resolve(code); };
      this.start($('.scanbox', s.el), finish, { continuous: false }).then((c) => { ctl = c; });
      $('#so-torch', s.el).onclick = () => ctl && ctl.torch();
      $('#so-ok', s.el).onclick = () => finish($('#so-in', s.el).value.trim());
      $('#so-in', s.el).addEventListener('keydown', (e) => e.key === 'Enter' && finish(e.target.value.trim()));
    });
  },
};
