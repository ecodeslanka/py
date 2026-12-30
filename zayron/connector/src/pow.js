/* Proof of work: find n so that sha256(challenge + ":" + n) starts with `bits` zero bits. */
function zySha(s) {
  var K = zySha.K, i, j;
  if (!K) {
    K = zySha.K = []; zySha.H = [];
    for (var c = 2; K.length < 64; c++) {
      var p = true;
      for (j = 2; j * j <= c; j++) if (c % j === 0) { p = false; break; }
      if (p) {
        if (zySha.H.length < 8) zySha.H.push((Math.pow(c, 1 / 2) % 1 * 4294967296) | 0);
        K.push((Math.pow(c, 1 / 3) % 1 * 4294967296) | 0);
      }
    }
  }
  var l = s.length, w = new Array(((l + 8 >> 6) + 1) * 16);
  for (i = 0; i < w.length; i++) w[i] = 0;
  for (i = 0; i < l; i++) w[i >> 2] |= s.charCodeAt(i) << (24 - i % 4 * 8);
  w[l >> 2] |= 0x80 << (24 - l % 4 * 8);
  w[w.length - 1] = l * 8;
  var h = zySha.H.slice(), m = [];
  for (j = 0; j < w.length; j += 16) {
    var a = h[0], b = h[1], d = h[3], e = h[4], f = h[5], g = h[6], q = h[7], cc = h[2];
    for (i = 0; i < 64; i++) {
      if (i < 16) m[i] = w[j + i];
      else {
        var x = m[i - 15], y = m[i - 2];
        m[i] = (((x >>> 7 | x << 25) ^ (x >>> 18 | x << 14) ^ x >>> 3) + m[i - 7] + ((y >>> 17 | y << 15) ^ (y >>> 19 | y << 13) ^ y >>> 10) + m[i - 16]) | 0;
      }
      var t1 = (q + ((e >>> 6 | e << 26) ^ (e >>> 11 | e << 21) ^ (e >>> 25 | e << 7)) + (e & f ^ ~e & g) + K[i] + m[i]) | 0;
      var t2 = (((a >>> 2 | a << 30) ^ (a >>> 13 | a << 19) ^ (a >>> 22 | a << 10)) + (a & b ^ a & cc ^ b & cc)) | 0;
      q = g; g = f; f = e; e = (d + t1) | 0; d = cc; cc = b; b = a; a = (t1 + t2) | 0;
    }
    h[0] = h[0] + a | 0; h[1] = h[1] + b | 0; h[2] = h[2] + cc | 0; h[3] = h[3] + d | 0;
    h[4] = h[4] + e | 0; h[5] = h[5] + f | 0; h[6] = h[6] + g | 0; h[7] = h[7] + q | 0;
  }
  return h;
}
function zySolve(challenge, bits, done) {
  var n = 0;
  (function step() {
    var end = Date.now() + 40;
    do {
      if (zySha(challenge + ":" + n)[0] >>> (32 - bits) === 0) return done(n);
      n++;
    } while (Date.now() < end);
    setTimeout(step, 0);
  })();
}
