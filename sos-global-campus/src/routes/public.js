const express = require('express');
const QRCode = require('qrcode');
const db = require('../db');
const payhere = require('../services/payhere');
const studentsSvc = require('../services/students');
const notify = require('../services/notify');
const { monthLabel, money } = require('../helpers');

const router = express.Router();

async function qr(text, size = 240) {
  return QRCode.toDataURL(text, { margin: 1, width: size, color: { dark: '#1E2B2E', light: '#FFFFFF' } });
}

// Privacy Policy and Terms (public)
const legal = require('../services/legal');
router.get('/privacy', (req, res) => res.render('legal', { title: 'Privacy Policy', doc: legal.privacy(res.locals.S) }));
router.get('/terms', (req, res) => res.render('legal', { title: 'Terms & Conditions', doc: legal.terms(res.locals.S) }));

// Digital student ID card (link sent by SMS)
router.get('/card/:token', async (req, res, next) => {
  try {
    const st = await db.one('SELECT id FROM students WHERE card_token=?', [req.params.token]);
    if (!st) return res.status(404).render('error', { title: 'Card not found', message: 'This ID card link is invalid.' });
    const s = await studentsSvc.getFull(st.id);
    res.render('card', { title: 'Student ID ' + s.student_id, s, qr: await qr(s.student_id, 320) });
  } catch (e) { next(e); }
});

router.get('/qr/:text.png', async (req, res, next) => {
  try {
    const buf = await QRCode.toBuffer(String(req.params.text).slice(0, 60), { margin: 1, width: 300 });
    res.type('png').set('Cache-Control', 'public, max-age=86400').send(buf);
  } catch (e) { next(e); }
});

// Printable receipt
router.get('/receipt/:no', async (req, res, next) => {
  try {
    const p = await db.one(`SELECT p.*, s.student_id AS sid, s.name AS sname, s.card_token, s.mobile, c.name AS class_name, b.name AS branch_name, u.name AS staff
      FROM payments p JOIN students s ON s.id=p.student_id JOIN classes c ON c.id=p.class_id LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN users u ON u.id=p.approved_by
      WHERE p.receipt_no=? AND p.status='approved'`, [req.params.no]);
    const allowed = p && (req.user || (req.student && req.student.id === p.student_id) || (req.query.t && p.card_token.startsWith(req.query.t) && req.query.t.length >= 10));
    if (!allowed) return res.status(404).render('error', { title: 'Receipt not found', message: 'This receipt is not available.' });
    if (req.user && !req.user.perms.includes('students.contact')) p.mobile = null; // staff without contact permission
    p.item = p.pay_type === 'admission' ? 'Admission fee' : p.pay_type === 'course' ? 'Course fee' : `Class fee — ${monthLabel(p.month)}`;
    res.render('receipt', { title: 'Receipt ' + p.receipt_no, p, qr: await qr(`${notify.baseUrl(res.locals.S)}/receipt/${p.receipt_no}?t=${p.card_token.slice(0, 10)}`, 200) });
  } catch (e) { next(e); }
});

// PayHere server-to-server notification
router.post('/payhere/notify', async (req, res) => {
  try {
    const b = req.body;
    if (!(await payhere.verify(b))) return res.status(400).send('bad signature');
    const pays = await db.query('SELECT * FROM payments WHERE order_ref=?', [b.order_id]);
    if (!pays.length) return res.send('ok');
    const expected = pays.reduce((a, p) => a + Number(p.amount), 0);
    if (String(b.status_code) === '2') {
      if (Math.abs(expected - Number(b.payhere_amount)) > 0.009 || b.payhere_currency !== 'LKR') {
        await db.query("UPDATE payments SET note=? WHERE order_ref=?", [`Amount mismatch: paid ${b.payhere_currency} ${b.payhere_amount}`, b.order_id]);
        return res.send('amount mismatch');
      }
      for (const p of pays) {
        await db.update('payments', { gateway_ref: b.payment_id || null }, 'id=?', [p.id]);
        await studentsSvc.approvePayment(p.id, null);
      }
    } else if (['-1', '-2', '-3'].includes(String(b.status_code))) {
      await db.query("UPDATE payments SET status='rejected', reject_reason='Online payment failed/cancelled' WHERE order_ref=? AND status='pending'", [b.order_id]);
    }
    res.send('ok');
  } catch (e) { console.error(e); res.status(500).send('error'); }
});

router.get('/manifest.webmanifest', (req, res) => {
  const S = res.locals.S;
  res.type('application/manifest+json').send(JSON.stringify({
    id: '/', name: S.institute_name, short_name: 'SOS Campus', start_url: '/', scope: '/', display: 'standalone', orientation: 'portrait',
    background_color: '#FCFBF7', theme_color: '#5B868D', description: S.tagline, lang: 'en', categories: ['education'],
    icons: [
      { src: '/img/icon-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' },
      { src: '/img/icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
      { src: '/img/icon-192.png', sizes: '192x192', type: 'image/png', purpose: 'maskable' },
      { src: '/img/icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
    ],
    // long-press the app icon on Android for these shortcuts
    shortcuts: [
      { name: 'Pay fees', short_name: 'Pay', url: '/portal/payments', icons: [{ src: '/img/icon-192.png', sizes: '192x192' }] },
      { name: 'My class', short_name: 'Class', url: '/portal/class', icons: [{ src: '/img/icon-192.png', sizes: '192x192' }] },
      { name: 'Notifications', short_name: 'Alerts', url: '/portal/notifications', icons: [{ src: '/img/icon-192.png', sizes: '192x192' }] },
    ],
  }));
});

router.money = money;
module.exports = router;
