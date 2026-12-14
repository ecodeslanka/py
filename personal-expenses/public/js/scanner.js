/* =====================================================================
   Document scanner — runs fully in the browser (no libraries).
   detect()  : finds the paper's 4 corners in a photo
   warp()    : crops + straightens the paper (perspective correction)
   enhance() : makes it look like a clean scanned copy (colour or B&W)
   ===================================================================== */
'use strict';

const Scanner = (() => {
  const WORK_MAX = 2000; // longest side of the working image

  /** Load a photo File into a canvas (EXIF orientation applied by the browser). */
  function load(file) {
    return new Promise((resolve, reject) => {
      const url = URL.createObjectURL(file);
      const img = new Image();
      img.onload = () => {
        const s = Math.min(1, WORK_MAX / Math.max(img.naturalWidth, img.naturalHeight));
        const c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.naturalWidth * s));
        c.height = Math.max(1, Math.round(img.naturalHeight * s));
        const ctx = c.getContext('2d');
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        resolve(c);
      };
      img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Could not read this image')); };
      img.src = url;
    });
  }

  const fullQuad = (c) => [[0, 0], [c.width, 0], [c.width, c.height], [0, c.height]];

  /* ---------------- detection ---------------- */
  function boxBlur(src, w, h, r) {
    const tmp = new Float32Array(w * h); const out = new Float32Array(w * h);
    for (let y = 0; y < h; y++) {
      let acc = 0; const row = y * w;
      for (let x = -r; x <= r; x++) acc += src[row + Math.min(w - 1, Math.max(0, x))];
      for (let x = 0; x < w; x++) {
        tmp[row + x] = acc / (2 * r + 1);
        acc += src[row + Math.min(w - 1, x + r + 1)] - src[row + Math.max(0, x - r)];
      }
    }
    for (let x = 0; x < w; x++) {
      let acc = 0;
      for (let y = -r; y <= r; y++) acc += tmp[Math.min(h - 1, Math.max(0, y)) * w + x];
      for (let y = 0; y < h; y++) {
        out[y * w + x] = acc / (2 * r + 1);
        acc += tmp[Math.min(h - 1, y + r + 1) * w + x] - tmp[Math.max(0, y - r) * w + x];
      }
    }
    return out;
  }

  /** Separable max (isMax) or min filter with a square window of radius r. */
  function morph(src, w, h, r, isMax) {
    const tmp = new Float32Array(w * h); const out = new Float32Array(w * h);
    for (let y = 0; y < h; y++) {
      const row = y * w;
      for (let x = 0; x < w; x++) {
        let m = src[row + x];
        const a = Math.max(0, x - r); const b = Math.min(w - 1, x + r);
        if (isMax) { for (let k = a; k <= b; k++) if (src[row + k] > m) m = src[row + k]; }
        else { for (let k = a; k <= b; k++) if (src[row + k] < m) m = src[row + k]; }
        tmp[row + x] = m;
      }
    }
    for (let x = 0; x < w; x++) {
      for (let y = 0; y < h; y++) {
        let m = tmp[y * w + x];
        const a = Math.max(0, y - r); const b = Math.min(h - 1, y + r);
        if (isMax) { for (let k = a; k <= b; k++) if (tmp[k * w + x] > m) m = tmp[k * w + x]; }
        else { for (let k = a; k <= b; k++) if (tmp[k * w + x] < m) m = tmp[k * w + x]; }
        out[y * w + x] = m;
      }
    }
    return out;
  }

  function otsu(vals) {
    const hist = new Array(256).fill(0);
    for (const v of vals) hist[Math.max(0, Math.min(255, v | 0))]++;
    const total = vals.length; let sum = 0;
    for (let i = 0; i < 256; i++) sum += i * hist[i];
    let sumB = 0; let wB = 0; let best = 0; let t = 127;
    for (let i = 0; i < 256; i++) {
      wB += hist[i]; if (!wB) continue;
      const wF = total - wB; if (!wF) break;
      sumB += i * hist[i];
      const mB = sumB / wB; const mF = (sum - sumB) / wF;
      const between = wB * wF * (mB - mF) * (mB - mF);
      if (between > best) { best = between; t = i; }
    }
    return t;
  }

  const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
  function hull(pts) {
    pts = pts.slice().sort((a, b) => a[0] - b[0] || a[1] - b[1]);
    const lo = []; const up = [];
    for (const p of pts) { while (lo.length >= 2 && cross(lo[lo.length - 2], lo[lo.length - 1], p) <= 0) lo.pop(); lo.push(p); }
    for (let i = pts.length - 1; i >= 0; i--) { const p = pts[i]; while (up.length >= 2 && cross(up[up.length - 2], up[up.length - 1], p) <= 0) up.pop(); up.push(p); }
    lo.pop(); up.pop();
    return lo.concat(up);
  }
  const area = (q) => { let a = 0; for (let i = 0; i < q.length; i++) { const p = q[i]; const n = q[(i + 1) % q.length]; a += p[0] * n[1] - n[0] * p[1]; } return Math.abs(a) / 2; };
  function convex(q) {
    let sign = 0;
    for (let i = 0; i < 4; i++) {
      const c = cross(q[i], q[(i + 1) % 4], q[(i + 2) % 4]);
      if (Math.abs(c) < 1e-6) return false;
      if (!sign) sign = Math.sign(c); else if (Math.sign(c) !== sign) return false;
    }
    return true;
  }

  /** Order 4 points as top-left, top-right, bottom-right, bottom-left. */
  function order(q) {
    const cx = q.reduce((s, p) => s + p[0], 0) / 4; const cy = q.reduce((s, p) => s + p[1], 0) / 4;
    const s = q.slice().sort((a, b) => Math.atan2(a[1] - cy, a[0] - cx) - Math.atan2(b[1] - cy, b[0] - cx));
    let k = 0; for (let i = 1; i < 4; i++) if (s[i][0] + s[i][1] < s[k][0] + s[k][1]) k = i;
    return [0, 1, 2, 3].map((i) => s[(k + i) % 4]);
  }

  /** Largest-area quadrilateral using points of the convex hull. */
  function bestQuad(h) {
    const pick = (f) => h.reduce((b, p) => (f(p) > f(b) ? p : b), h[0]);
    let q = [pick((p) => -(p[0] + p[1])), pick((p) => p[0] - p[1]), pick((p) => p[0] + p[1]), pick((p) => p[1] - p[0])];
    let best = area(q);
    for (let it = 0; it < 4; it++) {
      let improved = false;
      for (let k = 0; k < 4; k++) {
        for (const p of h) {
          const t = q.slice(); t[k] = p;
          if (!convex(t)) continue;
          const a = area(t);
          if (a > best + 0.5) { best = a; q = t; improved = true; }
        }
      }
      if (!improved) break;
    }
    return q;
  }

  /** Returns [[x,y] x4] (tl,tr,br,bl) in canvas pixels, or null when no document is found. */
  function detect(canvas) {
    const S = 360;
    const sc = Math.min(1, S / Math.max(canvas.width, canvas.height));
    const w = Math.max(8, Math.round(canvas.width * sc)); const h = Math.max(8, Math.round(canvas.height * sc));
    const c = document.createElement('canvas'); c.width = w; c.height = h;
    const ctx = c.getContext('2d'); ctx.drawImage(canvas, 0, 0, w, h);
    const d = ctx.getImageData(0, 0, w, h).data;
    const N = w * h;
    const score = new Float32Array(N);
    for (let i = 0, j = 0; i < N; i++, j += 4) {
      const r = d[j]; const g = d[j + 1]; const b = d[j + 2];
      const lum = 0.299 * r + 0.587 * g + 0.114 * b;
      const sat = Math.max(r, g, b) - Math.min(r, g, b);
      score[i] = lum - 0.6 * sat; // paper = bright and low colour
    }
    const bl = boxBlur(boxBlur(score, w, h, 2), w, h, 2);
    const t = otsu(bl);
    const mask = new Uint8Array(N);
    for (let i = 0; i < N; i++) mask[i] = bl[i] > t ? 1 : 0;

    // largest connected bright region
    const label = new Int32Array(N); let best = 0; let bestCount = 0; let cur = 0;
    const stack = new Int32Array(N);
    for (let i = 0; i < N; i++) {
      if (!mask[i] || label[i]) continue;
      cur++; let sp = 0; let count = 0; stack[sp++] = i; label[i] = cur;
      while (sp) {
        const p = stack[--sp]; count++;
        const x = p % w; const y = (p / w) | 0;
        if (x > 0 && mask[p - 1] && !label[p - 1]) { label[p - 1] = cur; stack[sp++] = p - 1; }
        if (x < w - 1 && mask[p + 1] && !label[p + 1]) { label[p + 1] = cur; stack[sp++] = p + 1; }
        if (y > 0 && mask[p - w] && !label[p - w]) { label[p - w] = cur; stack[sp++] = p - w; }
        if (y < h - 1 && mask[p + w] && !label[p + w]) { label[p + w] = cur; stack[sp++] = p + w; }
      }
      if (count > bestCount) { bestCount = count; best = cur; }
    }
    if (!best || bestCount < N * 0.1 || bestCount > N * 0.97) return null;

    const pts = [];
    for (let y = 0; y < h; y++) {
      let mn = -1; let mx = -1;
      for (let x = 0; x < w; x++) if (label[y * w + x] === best) { if (mn < 0) mn = x; mx = x; }
      if (mn >= 0) { pts.push([mn, y]); if (mx !== mn) pts.push([mx + 1, y]); }
    }
    const hl = hull(pts);
    if (hl.length < 4) return null;
    const q = bestQuad(hl);
    if (area(q) < N * 0.08) return null;
    // pull corners ~1.2% towards the centre so no table/shadow sliver is left at the edges
    const o = order(q);
    const cx = o.reduce((t, p) => t + p[0], 0) / 4; const cy = o.reduce((t, p) => t + p[1], 0) / 4;
    return o.map(([x, y]) => {
      const ix = x + (cx - x) * 0.012; const iy = y + (cy - y) * 0.012;
      return [Math.min(canvas.width, Math.max(0, ix / sc)), Math.min(canvas.height, Math.max(0, iy / sc))];
    });
  }

  /* ---------------- perspective warp ---------------- */
  function homography(src, dst) {
    const A = [];
    for (let i = 0; i < 4; i++) {
      const [x, y] = src[i]; const [X, Y] = dst[i];
      A.push([x, y, 1, 0, 0, 0, -x * X, -y * X, X]);
      A.push([0, 0, 0, x, y, 1, -x * Y, -y * Y, Y]);
    }
    for (let c = 0; c < 8; c++) {
      let p = c;
      for (let r = c + 1; r < 8; r++) if (Math.abs(A[r][c]) > Math.abs(A[p][c])) p = r;
      [A[c], A[p]] = [A[p], A[c]];
      const dv = A[c][c]; if (Math.abs(dv) < 1e-10) return null;
      for (let k = c; k < 9; k++) A[c][k] /= dv;
      for (let r = 0; r < 8; r++) {
        if (r === c) continue;
        const f = A[r][c]; if (!f) continue;
        for (let k = c; k < 9; k++) A[r][k] -= f * A[c][k];
      }
    }
    return A.map((r) => r[8]);
  }

  function warp(src, quad, maxSide = 2000) {
    const [tl, tr, br, bl] = quad;
    const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
    let W = Math.max(dist(tl, tr), dist(bl, br)); let H = Math.max(dist(tl, bl), dist(tr, br));
    const s = Math.min(1, maxSide / Math.max(W, H));
    W = Math.max(1, Math.round(W * s)); H = Math.max(1, Math.round(H * s));
    const hm = homography([[0, 0], [W, 0], [W, H], [0, H]], quad);
    const out = document.createElement('canvas'); out.width = W; out.height = H;
    if (!hm) { out.getContext('2d').drawImage(src, 0, 0, W, H); return out; }
    const sw = src.width; const sh = src.height;
    const sd = src.getContext('2d').getImageData(0, 0, sw, sh).data;
    const img = out.getContext('2d').createImageData(W, H); const od = img.data;
    const [a, b, c, d, e, f, g, hh] = hm;
    let o = 0;
    for (let v = 0; v < H; v++) {
      const vv = v + 0.5;
      for (let u = 0; u < W; u++, o += 4) {
        const uu = u + 0.5;
        const z = g * uu + hh * vv + 1;
        let x = (a * uu + b * vv + c) / z - 0.5; let y = (d * uu + e * vv + f) / z - 0.5;
        if (x < 0) x = 0; else if (x > sw - 1.001) x = sw - 1.001;
        if (y < 0) y = 0; else if (y > sh - 1.001) y = sh - 1.001;
        const x0 = x | 0; const y0 = y | 0; const fx = x - x0; const fy = y - y0;
        const i00 = (y0 * sw + x0) * 4; const i10 = i00 + 4; const i01 = i00 + sw * 4; const i11 = i01 + 4;
        const w00 = (1 - fx) * (1 - fy); const w10 = fx * (1 - fy); const w01 = (1 - fx) * fy; const w11 = fx * fy;
        od[o] = sd[i00] * w00 + sd[i10] * w10 + sd[i01] * w01 + sd[i11] * w11;
        od[o + 1] = sd[i00 + 1] * w00 + sd[i10 + 1] * w10 + sd[i01 + 1] * w01 + sd[i11 + 1] * w11;
        od[o + 2] = sd[i00 + 2] * w00 + sd[i10 + 2] * w10 + sd[i01 + 2] * w01 + sd[i11 + 2] * w11;
        od[o + 3] = 255;
      }
    }
    out.getContext('2d').putImageData(img, 0, 0);
    return out;
  }

  /* ---------------- scan look ---------------- */
  /** mode: 'original' | 'color' | 'bw' */
  function enhance(src, mode) {
    const W = src.width; const H = src.height;
    const out = document.createElement('canvas'); out.width = W; out.height = H;
    const octx = out.getContext('2d');
    octx.drawImage(src, 0, 0);
    if (mode === 'original') return out;
    const img = octx.getImageData(0, 0, W, H); const p = img.data;

    // Paper brightness map ("background"): remove the text with a morphological
    // closing (max filter then min filter). Unlike a blur this keeps the sharp
    // edge of a shadow in place, so the shadow can be divided out completely.
    const ms = Math.min(1, 700 / Math.max(W, H));
    const mw = Math.max(4, Math.round(W * ms)); const mh = Math.max(4, Math.round(H * ms));
    const sc = document.createElement('canvas'); sc.width = mw; sc.height = mh;
    const sctx = sc.getContext('2d'); sctx.imageSmoothingQuality = 'high'; sctx.drawImage(src, 0, 0, mw, mh);
    const sd = sctx.getImageData(0, 0, mw, mh).data;
    const L = new Float32Array(mw * mh);
    for (let i = 0, j = 0; i < L.length; i++, j += 4) L[i] = 0.299 * sd[j] + 0.587 * sd[j + 1] + 0.114 * sd[j + 2];
    const rad = Math.max(3, Math.round(Math.max(mw, mh) / 90));
    // extra small min-filter: at a shadow edge prefer the darker (shadow) side, so no grey line is left
    const paper = morph(morph(morph(L, mw, mh, rad, true), mw, mh, rad, false), mw, mh, 2, false);

    // Paper colour cast (yellow light, tinted paper): average colour of paper pixels.
    let sr = 0; let sg = 0; let sb = 0; let sl = 0;
    for (let i = 0, j = 0; i < L.length; i++, j += 4) {
      if (L[i] >= paper[i] * 0.92 && paper[i] > 30) { sr += sd[j]; sg += sd[j + 1]; sb += sd[j + 2]; sl += L[i]; }
    }
    const kr = sl ? sr / sl : 1; const kg = sl ? sg / sl : 1; const kb = sl ? sb / sl : 1;
    const bgAt = (x, y) => {
      const gx = Math.max(0, Math.min(mw - 1.001, (x + 0.5) * ms - 0.5)); const gy = Math.max(0, Math.min(mh - 1.001, (y + 0.5) * ms - 0.5));
      const x0 = gx | 0; const y0 = gy | 0; const fx = gx - x0; const fy = gy - y0;
      const i = y0 * mw + x0; const x1 = x0 + 1 < mw ? 1 : 0; const y1 = y0 + 1 < mh ? mw : 0;
      return paper[i] * (1 - fx) * (1 - fy) + paper[i + x1] * fx * (1 - fy) + paper[i + y1] * (1 - fx) * fy + paper[i + x1 + y1] * fx * fy;
    };

    const lo = mode === 'bw' ? 70 : 35; const hi = mode === 'bw' ? 215 : 238;
    const curve = new Uint8ClampedArray(256 * 4);
    for (let v = 0; v < curve.length; v++) {
      let t = (v / 4 - lo) / (hi - lo); t = Math.max(0, Math.min(1, t));
      curve[v] = Math.round(255 * Math.pow(t, mode === 'bw' ? 1.25 : 1.1));
    }
    for (let y = 0; y < H; y++) {
      for (let x = 0; x < W; x++) {
        const i = (y * W + x) * 4;
        const bgl = Math.max(28, bgAt(x, y));
        const r = (p[i] / (bgl * kr)) * 255;
        const g = (p[i + 1] / (bgl * kg)) * 255;
        const b = (p[i + 2] / (bgl * kb)) * 255;
        if (mode === 'bw') {
          const l = curve[Math.min(1023, Math.round((0.299 * r + 0.587 * g + 0.114 * b) * 4))];
          p[i] = p[i + 1] = p[i + 2] = l;
        } else {
          p[i] = curve[Math.min(1023, Math.round(r * 4))];
          p[i + 1] = curve[Math.min(1023, Math.round(g * 4))];
          p[i + 2] = curve[Math.min(1023, Math.round(b * 4))];
        }
      }
    }
    octx.putImageData(img, 0, 0);
    return out;
  }

  function rotate(src, turns) {
    turns = ((turns % 4) + 4) % 4;
    if (!turns) return src;
    const c = document.createElement('canvas');
    c.width = turns % 2 ? src.height : src.width;
    c.height = turns % 2 ? src.width : src.height;
    const ctx = c.getContext('2d');
    ctx.translate(c.width / 2, c.height / 2);
    ctx.rotate((turns * Math.PI) / 2);
    ctx.drawImage(src, -src.width / 2, -src.height / 2);
    return c;
  }

  function toFile(canvas, name, quality = 0.88) {
    return new Promise((resolve, reject) => canvas.toBlob((b) => {
      if (!b) return reject(new Error('Could not save image'));
      resolve(new File([b], String(name || 'scan').replace(/\.\w+$/, '') + '-scan.jpg', { type: 'image/jpeg' }));
    }, 'image/jpeg', quality));
  }

  /** One-shot: photo File -> scanned File. */
  async function auto(file, mode = 'color') {
    const work = await load(file);
    const quad = detect(work) || fullQuad(work);
    const flat = warp(work, quad);
    const done = enhance(flat, mode);
    return { file: await toFile(done, file.name), quad, mode, rot: 0 };
  }

  return { load, detect, warp, enhance, rotate, toFile, auto, fullQuad, order, convex };
})();
