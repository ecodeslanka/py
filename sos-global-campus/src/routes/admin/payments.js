const db = require('../../db');
const studentsSvc = require('../../services/students');

module.exports = (router, can) => {
  router.get('/payments', can('payments.view', 'payments.approve'), async (req, res, next) => {
    try {
      const f = { status: 'pending', ...req.query };
      const w = ["NOT (p.method='online' AND p.status<>'approved')"]; const p = [];
      if (f.status && f.status !== 'all') { w.push('p.status=?'); p.push(f.status); }
      if (f.month) { w.push('p.month=?'); p.push(f.month); }
      if (f.method) { w.push('p.method=?'); p.push(f.method); }
      if (f.branch) { w.push('s.branch_id=?'); p.push(f.branch); }
      if (f.class) { w.push('p.class_id=?'); p.push(f.class); }
      if (f.q) { w.push('(s.student_id LIKE ? OR s.name LIKE ? OR p.receipt_no LIKE ?)'); const q = `%${f.q.trim()}%`; p.push(q, q, q); }
      if (f.shareable === '1') w.push('s.shareable=1');
      if (f.shareable === '0') w.push('s.shareable=0');
      if (['monthly', 'course', 'admission'].includes(f.ptype)) { w.push('p.pay_type=?'); p.push(f.ptype); }
      // paid / submitted in month + year
      if (/^\d{4}$/.test(f.year || '')) { w.push('YEAR(COALESCE(p.approved_at, p.created_at))=?'); p.push(Number(f.year)); }
      if (Number(f.mon) >= 1 && Number(f.mon) <= 12) { w.push('MONTH(COALESCE(p.approved_at, p.created_at))=?'); p.push(Number(f.mon)); }
      const rows = await db.query(`SELECT p.*, s.student_id sid, s.name, s.photo, s.shareable, c.name class_name, b.name branch_name, u.name staff
        FROM payments p JOIN students s ON s.id=p.student_id JOIN classes c ON c.id=p.class_id LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN users u ON u.id=p.approved_by
        WHERE ${w.join(' AND ')} ${req.bw} ORDER BY p.status='pending' DESC, p.id DESC LIMIT 300`, p);
      const [counts] = await db.query(`SELECT SUM(p.status='pending') pending FROM payments p JOIN students s ON s.id=p.student_id WHERE p.method<>'online' ${req.bw}`);
      const branches = await db.query('SELECT * FROM branches ORDER BY name');
      const classes = await db.query('SELECT id, name FROM classes ORDER BY name');
      const total = rows.reduce((a, r) => a + Number(r.amount), 0);
      const shareTotal = rows.filter(r => r.shareable).reduce((a, r) => a + Number(r.amount), 0);
      const years = []; for (let y = new Date().getFullYear(); y >= 2023; y--) years.push(String(y));
      res.render('admin/payments', { title: 'Payments', rows, f, branches, classes, counts, total, shareTotal, years });
    } catch (e) { next(e); }
  });

  router.post('/payments/:id/approve', can('payments.approve'), async (req, res) => {
    try { const p = await studentsSvc.approvePayment(req.params.id, req.user.id); req.flash('success', `Approved. Receipt ${p.receipt_no} sent to student.`); }
    catch (e) { req.flash('error', e.message); }
    res.redirect(req.get('referer') || '/admin/payments');
  });

  router.post('/payments/bulk-approve', can('payments.approve'), async (req, res) => {
    const ids = [].concat(req.body.ids || []).map(Number).filter(Boolean);
    let n = 0;
    for (const id of ids) { try { await studentsSvc.approvePayment(id, req.user.id); n++; } catch {} }
    req.flash('success', `${n} payment(s) approved`);
    res.redirect(req.get('referer') || '/admin/payments');
  });

  router.post('/payments/:id/reject', can('payments.approve'), async (req, res) => {
    try { await studentsSvc.rejectPayment(req.params.id, req.user.id, req.body.reason); req.flash('success', 'Payment rejected and student notified'); }
    catch (e) { req.flash('error', e.message); }
    res.redirect(req.get('referer') || '/admin/payments');
  });

  // Delete a payment. Pending / rejected: anyone who approves payments. Approved receipts: needs "Delete payments".
  router.post('/payments/:id/delete', can('payments.approve', 'payments.delete'), async (req, res) => {
    try {
      const p = await db.one('SELECT p.*, s.branch_id FROM payments p JOIN students s ON s.id=p.student_id WHERE p.id=?', [req.params.id]);
      if (!p) throw new Error('Payment not found');
      if (req.user.branch_id && p.branch_id && p.branch_id !== req.user.branch_id) throw new Error('This payment belongs to another branch');
      if (p.status === 'approved' && !req.user.perms.includes('payments.delete')) throw new Error('Approved payments can only be deleted by staff with the "Delete payments" permission');
      { const o = { ...p }; await require('../../services/audit').log(req, 'delete', 'payment', p.id, `Deleted payment ${p.receipt_no || '#' + p.id} LKR ${p.amount} (${p.status})`, o); }
      await db.query('DELETE FROM payments WHERE id=?', [p.id]);
      req.flash('success', `Payment deleted${p.receipt_no ? ' (receipt ' + p.receipt_no + ')' : ''}`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect(req.get('referer') || '/admin/payments');
  });

  router.post('/payments/:id/void', can('settings.manage'), async (req, res) => {
    await db.query("UPDATE payments SET status='rejected', reject_reason=? WHERE id=?", ['Voided: ' + (req.body.reason || 'by admin'), req.params.id]);
    req.flash('success', 'Payment voided');
    res.redirect(req.get('referer') || '/admin/payments');
  });
};
