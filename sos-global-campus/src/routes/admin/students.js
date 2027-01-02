const bcrypt = require('bcryptjs');
const db = require('../../db');
const studentsSvc = require('../../services/students');
const notify = require('../../services/notify');
const sms = require('../../services/sms');
const settings = require('../../services/settings');
const { uploads, url } = require('../../middleware/upload');
const { normalizeMobile, isValidLKMobile, todayLK, fill, currentMonth, displayMobile, token, money } = require('../../helpers');

function csvOut(res, name, headers, rows) {
  const esc = (v) => `"${String(v == null ? '' : v).replace(/"/g, '""')}"`;
  const out = [headers.map(esc).join(',')].concat(rows.map(r => r.map(esc).join(','))).join('\r\n');
  res.set('Content-Disposition', `attachment; filename="${name}.csv"`).type('text/csv').send('\ufeff' + out);
}
const authRoutes = require('../auth');

module.exports = (router, can) => {
  // Build the WHERE for the student list (shared by the page and CSV export)
  function studentFilter(req) {
    const f = req.query; const w = ['1=1']; const p = [];
    if (f.q) {
      if (req.user.perms.includes('students.contact')) { w.push('(s.student_id LIKE ? OR s.name LIKE ? OR s.mobile LIKE ? OR s.parent_mobile LIKE ?)'); const q = `%${f.q.trim().replace(/^0/, '')}%`; p.push(q, q, q, q); }
      else { w.push('(s.student_id LIKE ? OR s.name LIKE ?)'); const q = `%${f.q.trim()}%`; p.push(q, q); }
    }
    if (f.branch) { w.push('s.branch_id=?'); p.push(f.branch); }
    if (f.class) { w.push('s.class_id=?'); p.push(f.class); }
    if (f.type) { w.push('s.class_type=?'); p.push(f.type); }
    if (f.noclass === '1') w.push('s.class_id IS NULL');
    if (f.shareable === '1') w.push('s.shareable=1');
    if (f.shareable === '0') w.push('s.shareable=0');
    if (f.link === 'any') w.push('s.reg_link_id IS NOT NULL');
    else if (f.link) { w.push('s.reg_link_id=?'); p.push(f.link); }
    if (/^\d{4}-\d{2}-\d{2}$/.test(f.from || '')) { w.push('DATE(s.created_at)>=?'); p.push(f.from); }
    if (/^\d{4}-\d{2}-\d{2}$/.test(f.to || '')) { w.push('DATE(s.created_at)<=?'); p.push(f.to); }
    if (f.photo === '0') w.push('(s.photo IS NULL OR s.photo=\'\')');
    const fm = /^\d{4}-\d{2}$/.test(f.fmonth || '') ? f.fmonth : currentMonth();
    const paidSql = `EXISTS (SELECT 1 FROM payments p WHERE p.student_id=s.id AND p.class_id=s.class_id AND p.pay_type='monthly' AND p.month=? AND p.status='approved')`;
    if (f.fee === 'paid') { w.push(paidSql); p.push(fm); }
    if (f.fee === 'unpaid') { w.push(`s.class_id IS NOT NULL AND s.class_start<=? AND NOT ${paidSql}`); p.push(fm, fm); }
    if (f.admission === 'pending') {
      w.push(`EXISTS (SELECT 1 FROM classes ac WHERE ac.id=s.class_id AND ac.admission_enabled=1 AND ac.admission_fee>0 AND NOT (s.admission_exempt_class <=> ac.id))
        AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.student_id=s.id AND p.class_id=s.class_id AND p.pay_type='admission' AND (p.status='approved' OR (p.status='pending' AND p.method<>'online')))`);
    }
    if (f.admission === 'paid') w.push(`EXISTS (SELECT 1 FROM payments p WHERE p.student_id=s.id AND p.class_id=s.class_id AND p.pay_type='admission' AND p.status='approved')`);
    if (f.status === 'all') {} else w.push(f.status === 'inactive' ? "s.status='inactive'" : "s.status='active'");
    return { where: w.join(' AND ') + req.bw, p, fm };
  }

  router.get('/students', can('students.view'), async (req, res, next) => {
    try {
      const f = req.query;
      const { where, p, fm } = studentFilter(req);
      const sql = `SELECT s.*, b.name branch_name, c.name class_name, l.label link_label FROM students s LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN reg_links l ON l.id=s.reg_link_id
        WHERE ${where} ORDER BY s.id DESC`;
      if (f.csv) {
        const rows = await db.query(sql, p);
        const cc = req.user.perms.includes('students.contact');
        return csvOut(res, 'students', ['Student ID', 'Name', 'Mobile', 'WhatsApp', 'Email', 'Type', 'Branch', 'Class', 'Joined class', 'Parent', 'Parent mobile', 'Shareable income', 'Registration link', 'Status', 'Registered'],
          rows.map(r => [r.student_id, r.name, cc ? displayMobile(r.mobile) : '', cc ? displayMobile(r.whatsapp) : '', cc ? r.email : '', r.class_type, r.branch_name || 'Online', r.class_name, r.class_joined, cc ? r.parent_name : '', cc ? displayMobile(r.parent_mobile) : '', r.shareable ? 'Yes' : 'No', r.link_label || '', r.status, r.created_at]));
      }
      const page = Math.max(1, Number(f.page) || 1); const per = 40;
      const [{ n }] = await db.query(`SELECT COUNT(*) n FROM students s WHERE ${where}`, p);
      const [{ sh }] = await db.query(`SELECT COUNT(*) sh FROM students s WHERE ${where} AND s.shareable=1`, p);
      const rows = await db.query(sql + ' LIMIT ? OFFSET ?', [...p, per, (page - 1) * per]);
      const branches = await db.query('SELECT * FROM branches ORDER BY name');
      const classes = await db.query('SELECT id, name FROM classes WHERE active=1 ORDER BY name');
      const links = await db.query('SELECT id, label FROM reg_links ORDER BY id DESC');
      const more = ['shareable', 'fee', 'admission', 'link', 'from', 'to', 'noclass', 'photo'].some(k => f[k]) || f.status === 'all';
      res.render('admin/students', { title: 'Students', rows, total: n, shareCount: Number(sh), page, pages: Math.ceil(n / per), f, fm, branches, classes, links, more });
    } catch (e) { next(e); }
  });

  async function formData(req) {
    const branches = await db.query('SELECT * FROM branches WHERE active=1 ORDER BY name');
    const classes = await db.query('SELECT id, name, class_type, branch_id, monthly_fee FROM classes WHERE active=1 ORDER BY name');
    return { branches: req.user.branch_id ? branches.filter(b => b.id === req.user.branch_id) : branches, classes };
  }

  router.get('/students/new', can('students.manage'), async (req, res) => {
    res.render('admin/student-form', { title: 'Add student', s: { class_type: 'physical', branch_id: req.user.branch_id }, ...(await formData(req)) });
  });
  router.get('/students/:id/edit', can('students.manage'), async (req, res) => {
    const s = await db.one('SELECT * FROM students WHERE id=?', [req.params.id]);
    if (!s) return res.redirect('/admin/students');
    res.render('admin/student-form', { title: 'Edit student', s, ...(await formData(req)) });
  });

  // fee card (full / half / free / custom) — only for staff with "students.fee"
  function feeFields(req, b) {
    if (!req.user.perms.includes('students.fee')) return null;
    const type = ['full', 'half', 'free', 'custom'].includes(b.fee_type) ? b.fee_type : 'full';
    let custom = null;
    if (type === 'custom') {
      custom = Number(b.fee_custom);
      if (b.fee_custom === '' || isNaN(custom) || custom < 0) throw new Error('Enter the custom monthly fee amount');
    }
    return { fee_type: type, fee_custom: custom };
  }

  router.post('/students/save', can('students.manage'), uploads.photo.single('photo'), async (req, res) => {
    const b = req.body;
    try {
      if (!b.id) {
        if (b.consent !== '1') throw new Error('Confirm that consent was obtained from the student / parent');
        const fee = feeFields(req, b);
        const cls = b.class_id ? await db.one('SELECT * FROM classes WHERE id=?', [b.class_id]) : null;
        const r = await authRoutes.createStudent(b, { admin: true, shareable: b.shareable === '1', photo: req.file ? url('students', req.file) : null, class_id: cls ? cls.id : null, class_joined: /^\d{4}-\d{2}-\d{2}$/.test(b.class_joined || '') ? b.class_joined : null, inform: b.inform === '1', consent: b.consent === '1' });
        if (fee) await db.update('students', fee, 'id=?', [r.id]);
        req.flash('success', `Student ${r.studentId} created.` + (b.inform === '1' ? ` Login details (ID, PIN ${r.pin}, link) sent by SMS & WhatsApp.` : ` PIN: ${r.pin}`));
        return res.redirect('/admin/students/' + r.id);
      }
      const type = b.class_type === 'online' ? 'online' : 'physical';
      const data = {
        name: b.name.trim(), class_type: type,
        branch_id: type === 'physical' ? Number(b.branch_id) || null : null,
        status: b.status === 'inactive' ? 'inactive' : 'active',
      };
      if (req.user.perms.includes('students.contact')) { // contact details can only be changed by staff who may see them
        const mobile = normalizeMobile(b.mobile);
        if (!isValidLKMobile(mobile)) throw new Error('Invalid mobile number');
        Object.assign(data, { mobile, whatsapp: normalizeMobile(b.whatsapp) || mobile, email: b.email || null, parent_name: b.parent_name || null, parent_mobile: normalizeMobile(b.parent_mobile) || null });
      }
      if (b.shareable_field === '1') data.shareable = b.shareable === '1' ? 1 : 0;
      if (b.pin) { if (!/^\d{6}$/.test(b.pin)) throw new Error('PIN must be 6 digits'); data.pin_hash = await bcrypt.hash(b.pin, 10); }
      if (req.file) data.photo = url('students', req.file);
      if (b.remove_photo === '1') data.photo = null;
      const old = await db.one('SELECT * FROM students WHERE id=?', [b.id]);
      const newClass = Number(b.class_id) || null;
      const joinedIn = /^\d{4}-\d{2}-\d{2}$/.test(b.class_joined || '') ? b.class_joined : null;
      if (newClass !== old.class_id) {
        data.class_id = newClass; data.admission_exempt_class = null; data.course_exempt_class = null;
        data.class_joined = newClass ? (joinedIn || todayLK()) : null;
        data.class_start = newClass ? data.class_joined.slice(0, 7) : null;
      } else if (newClass && joinedIn) { data.class_joined = joinedIn; data.class_start = joinedIn.slice(0, 7); }
      Object.assign(data, feeFields(req, b) || {});
      await db.update('students', data, 'id=?', [b.id]);
      req.flash('success', 'Student updated');
      res.redirect('/admin/students/' + b.id);
    } catch (e) { req.flash('error', e.message); res.redirect(b.id ? `/admin/students/${b.id}/edit` : '/admin/students/new'); }
  });

  router.get('/students/:id', can('students.view'), async (req, res, next) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      if (!st) return res.redirect('/admin/students');
      if (req.user.branch_id && st.branch_id && st.branch_id !== req.user.branch_id) return res.redirect('/admin/students');
      const led = await studentsSvc.ledger(st);
      const pays = await db.query(`SELECT p.*, c.name class_name, u.name staff FROM payments p JOIN classes c ON c.id=p.class_id LEFT JOIN users u ON u.id=p.approved_by WHERE p.student_id=? AND NOT (p.method='online' AND p.status<>'approved') ORDER BY p.id DESC`, [st.id]);
      const att = await db.query('SELECT a.*, c.name class_name FROM attendance a JOIN classes c ON c.id=a.class_id WHERE a.student_id=? ORDER BY a.att_date DESC LIMIT 60', [st.id]);
      const classes = await db.query(`SELECT id, name FROM classes WHERE active=1 AND class_type=? ${st.class_type === 'physical' ? 'AND branch_id=' + Number(st.branch_id || 0) : ''} ORDER BY name`, [st.class_type]);
      const regLink = st.reg_link_id ? await db.one('SELECT id, label FROM reg_links WHERE id=?', [st.reg_link_id]) : null;
      const exams = await db.query(`SELECT e.*, c.name class_name, m.marks, m.absent, m.remark FROM exam_marks m JOIN exams e ON e.id=m.exam_id JOIN classes c ON c.id=e.class_id
        WHERE m.student_id=? ORDER BY e.exam_date DESC, e.id DESC LIMIT 20`, [st.id]);
      const history = await db.query('SELECT h.*, c.name class_name, c.monthly_fee, t.name to_name FROM student_class_history h JOIN classes c ON c.id=h.class_id LEFT JOIN classes t ON t.id=h.moved_to WHERE h.student_id=? ORDER BY h.start_month DESC, h.id DESC', [st.id]);
      const sched = await db.one("SELECT u.*, c.name to_name FROM class_upgrades u JOIN classes c ON c.id=u.to_class WHERE u.student_id=? AND u.status='scheduled' ORDER BY u.id DESC LIMIT 1", [st.id]);
      const practice = await db.query(`SELECT a.*, e.title FROM practice_attempts a JOIN practice_exams e ON e.id=a.exam_id WHERE a.student_id=? AND a.submitted_at IS NOT NULL ORDER BY a.id DESC LIMIT 10`, [st.id]);
      const nextFirst = require('../../helpers').addMonths(require('../../helpers').currentMonth(), 1) + '-01';
      const absents = await db.query('SELECT a.*, u.name by_name FROM absent_months a LEFT JOIN users u ON u.id=a.marked_by WHERE a.student_id=? ORDER BY a.month DESC', [st.id]);
      res.render('admin/student-view', { absents, title: st.name, st, led, pays, att, classes, regLink, exams, history, sched, practice, nextFirst });
    } catch (e) { next(e); }
  });

  router.post('/students/:id/delete', can('students.manage'), async (req, res) => {
    const id = req.params.id;
    const [r] = await db.query('SELECT COUNT(*) n FROM payments WHERE student_id=? AND status=\'approved\'', [id]);
    if (r.n > 0 && req.body.force !== '1') {
      await db.query("UPDATE students SET status='inactive' WHERE id=?", [id]);
      req.flash('success', 'Student has payment history and was deactivated (not deleted).');
      return res.redirect('/admin/students/' + id);
    }
    { const old = await db.one('SELECT * FROM students WHERE id=?', [id]); if (old) { delete old.pin_hash; delete old.card_token; await require('../../services/audit').log(req, 'delete', 'student', id, `Deleted student ${old.student_id} ${old.name}`, old); } }
    for (const t of ['payments', 'attendance', 'otps', 'absent_months']) await db.query(`DELETE FROM ${t} WHERE student_id=?`, [id]);
    await db.query("DELETE FROM push_subscriptions WHERE owner_type='student' AND owner_id=?", [id]);
    await db.query('DELETE FROM students WHERE id=?', [id]);
    req.flash('success', 'Student deleted');
    res.redirect('/admin/students');
  });

  router.post('/students/:id/reset-pin', can('students.manage'), async (req, res) => {
    const st = await studentsSvc.getFull(req.params.id);
    const pin = String(Math.floor(100000 + Math.random() * 900000));
    await db.query('UPDATE students SET pin_hash=? WHERE id=?', [await bcrypt.hash(pin, 10), st.id]);
    const S = await settings.all();
    const r = await sms.send(st.mobile, `${S.institute_name}: Your new login PIN is ${pin}. Student ID ${st.student_id}.`, { force: true });
    req.flash(r.ok ? 'success' : 'error', r.ok ? 'New PIN sent by SMS' : `New PIN is ${pin} (SMS failed: ${r.message})`);
    res.redirect('/admin/students/' + st.id);
  });

  router.post('/students/:id/resend', can('students.view'), async (req, res) => {
    const st = await studentsSvc.getFull(req.params.id);
    const S = await settings.all();
    const msg = fill(S.tpl_register, { institute: S.institute_name, name: st.name, student_id: st.student_id, card_url: `${notify.baseUrl(S)}/card/${st.card_token}` });
    const r = await sms.send(st.mobile, msg, { force: true });
    req.flash(r.ok ? 'success' : 'error', r.ok ? 'Student ID card SMS sent' : 'SMS failed: ' + r.message);
    res.redirect('/admin/students/' + st.id);
  });

  // Mark a month as absent: no fee for it; the student carries on and pays the next month
  router.post('/students/:id/absent', can('students.absent'), async (req, res) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      if (req.user.branch_id && st.branch_id && st.branch_id !== req.user.branch_id) throw new Error('This student belongs to another branch');
      await require('../../services/absent').mark(req, st, req.body.month, req.body.reason);
      req.flash('success', 'Marked absent. No fee is due for that month; the student pays from the next month.');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });
  router.post('/students/:id/absent/:month/delete', can('students.absent'), async (req, res) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      await require('../../services/absent').unmark(req, st, req.params.month);
      req.flash('success', 'Absent mark removed. That month is due again.');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });

  // Clear a month (waive) — counts as paid without money
  router.post('/students/:id/waive', can('payments.approve'), async (req, res) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      const led = await studentsSvc.ledger(st);
      const item = led.items.find(i => i.key === req.body.key);
      if (!item || item.status === 'paid' || item.status === 'waived' || item.status === 'free' || item.status === 'absent') throw new Error('Nothing to clear');
      if (item.payment && item.payment.status === 'pending') await db.query("UPDATE payments SET status='rejected', reject_reason='Cleared by office' WHERE id=?", [item.payment.id]);
      const id = await db.insert('payments', { student_id: st.id, class_id: item.classId, pay_type: item.type, month: item.month, amount: 0, method: 'waived', status: 'pending', note: req.body.note || 'Cleared by office', created_by: req.user.id });
      await studentsSvc.approvePayment(id, req.user.id);
      req.flash('success', `${item.label} cleared`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });

  router.post('/students/:id/cash', can('payments.collect'), async (req, res) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      const led = await studentsSvc.ledger(st);
      if (!led.payable || led.payable.key !== req.body.key) throw new Error('Collect the oldest due first' + (led.payable ? ': ' + led.payable.label : ''));
      const it = led.payable;
      const id = await db.insert('payments', { student_id: st.id, class_id: it.classId, pay_type: it.type, month: it.month, amount: Number(req.body.amount) || it.amount, method: 'cash', status: 'pending', created_by: req.user.id });
      const p = await studentsSvc.approvePayment(id, req.user.id);
      req.flash('success', `Cash recorded for ${it.label}. Receipt ${p.receipt_no}`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });

  // Record an admission fee by hand (cash / bank slip / cleared), any amount
  router.post('/students/:id/admission', can('payments.collect', 'payments.approve'), async (req, res) => {
    try {
      const st = await studentsSvc.getFull(req.params.id);
      if (!st || !st.class_id) throw new Error('Assign a class first — the admission fee is recorded for the student\'s class');
      const method = ['cash', 'slip', 'waived'].includes(req.body.method) ? req.body.method : 'cash';
      if (method === 'waived' && !req.user.perms.includes('payments.approve')) throw new Error('Only staff who can approve payments can clear an admission fee');
      const amount = method === 'waived' ? 0 : Number(req.body.amount);
      if (method !== 'waived' && !(amount > 0)) throw new Error('Enter the admission fee amount');
      const done = await db.one("SELECT id, receipt_no FROM payments WHERE student_id=? AND class_id=? AND pay_type='admission' AND status='approved'", [st.id, st.class_id]);
      if (done) throw new Error('Admission fee is already recorded' + (done.receipt_no ? ' (receipt ' + done.receipt_no + ')' : '') + '. Delete that payment first to record it again.');
      await db.query("UPDATE payments SET status='rejected', reject_reason='Replaced by office entry' WHERE student_id=? AND class_id=? AND pay_type='admission' AND status='pending'", [st.id, st.class_id]);
      const note = [(req.body.note || '').trim(), /^\d{4}-\d{2}-\d{2}$/.test(req.body.paid_on || '') && req.body.paid_on !== todayLK() ? 'Paid on ' + req.body.paid_on : ''].filter(Boolean).join(' · ').slice(0, 250) || null;
      const id = await db.insert('payments', { student_id: st.id, class_id: st.class_id, pay_type: 'admission', month: null, amount, method, status: 'pending', note, created_by: req.user.id });
      const p = await studentsSvc.approvePayment(id, req.user.id);
      req.flash('success', method === 'waived' ? 'Admission fee cleared' : `Admission fee LKR ${money(amount)} recorded. Receipt ${p.receipt_no}`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });

  router.post('/students/:id/attend', can('attendance.manage', 'attendance.mark'), async (req, res) => {
    const st = await studentsSvc.getFull(req.params.id);
    const d = req.body.date || new Date().toISOString().slice(0, 10);
    if (st.class_id) await db.query('INSERT IGNORE INTO attendance (student_id, class_id, att_date, month, mode, marked_by) VALUES (?,?,?,?,?,?)', [st.id, st.class_id, d, d.slice(0, 7), 'manual', req.user.id]);
    req.flash('success', 'Attendance marked for ' + d);
    res.redirect('/admin/students/' + st.id);
  });

};
