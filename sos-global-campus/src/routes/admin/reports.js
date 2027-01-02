const db = require('../../db');
const { currentMonth, todayLK, monthLabel, displayMobile, payLabel, methodLabel, MONTHS } = require('../../helpers');

function csv(res, name, headers, rows) {
  const esc = (v) => `"${String(v == null ? '' : v).replace(/"/g, '""')}"`;
  const out = [headers.map(esc).join(',')].concat(rows.map(r => r.map(esc).join(','))).join('\r\n');
  res.set('Content-Disposition', `attachment; filename="${name}.csv"`).type('text/csv').send('﻿' + out);
}

module.exports = (router, can) => {
  router.get('/reports', can('reports.view'), async (req, res, next) => {
    try {
      const f = { type: 'payments', ...req.query };
      const years = []; for (let y = Number(currentMonth().slice(0, 4)); y >= 2023; y--) years.push(String(y));
      const branches = await db.query('SELECT * FROM branches ORDER BY name');
      const classes = await db.query('SELECT id, name, class_type FROM classes ORDER BY name');
      const bw = req.bw;
      let data = {};

      // Period: Month + Year selects win over the date range
      const period = () => {
        const y = /^\d{4}$/.test(f.year || '') ? f.year : null;
        const m = Number(f.mon) >= 1 && Number(f.mon) <= 12 ? String(Number(f.mon)).padStart(2, '0') : null;
        if (y && m) { const last = new Date(Number(y), Number(m), 0).getDate(); f.from = `${y}-${m}-01`; f.to = `${y}-${m}-${last}`; }
        else if (y) { f.from = `${y}-01-01`; f.to = `${y}-12-31`; }
        f.from = /^\d{4}-\d{2}-\d{2}$/.test(f.from || '') ? f.from : currentMonth() + '-01';
        f.to = /^\d{4}-\d{2}-\d{2}$/.test(f.to || '') ? f.to : todayLK();
        f.periodLabel = y && m ? monthLabel(`${y}-${m}`) : y ? 'Year ' + y : `${f.from} → ${f.to}`;
        return { y, m };
      };
      // Approved money in a period with the common filters
      const incomeRows = async (extra = []) => {
        const w = ["p.status='approved'", 'DATE(p.approved_at) BETWEEN ? AND ?', ...extra]; const p = [f.from, f.to];
        if (f.type === 'shareable') w.push("p.method<>'waived'"); // cleared months bring no money
        if (f.branch) { w.push('s.branch_id=?'); p.push(f.branch); }
        if (f.class) { w.push('p.class_id=?'); p.push(f.class); }
        if (f.method) { w.push('p.method=?'); p.push(f.method); }
        if (['monthly', 'course', 'admission'].includes(f.ptype)) { w.push('p.pay_type=?'); p.push(f.ptype); }
        if (/^\d{4}-\d{2}$/.test(f.fmonth || '')) { w.push('p.month=?'); p.push(f.fmonth); }
        if (f.shareable === '1') w.push('s.shareable=1');
        if (f.shareable === '0') w.push('s.shareable=0');
        return db.query(`SELECT p.*, s.student_id sid, s.name, s.shareable, c.name class_name, b.name branch_name, u.name staff FROM payments p JOIN students s ON s.id=p.student_id
          JOIN classes c ON c.id=p.class_id LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN users u ON u.id=p.approved_by WHERE ${w.join(' AND ')} ${bw} ORDER BY p.approved_at DESC`, p);
      };
      const byMonth = (rows, y) => MONTHS.map((name, i) => {
        const ym = `${y}-${String(i + 1).padStart(2, '0')}`;
        const r = rows.filter(x => String(x.approved_at).slice(0, 7) === ym);
        return { ym, name, n: r.length, total: r.reduce((a, x) => a + Number(x.amount), 0), share: r.filter(x => x.shareable).reduce((a, x) => a + Number(x.amount), 0) };
      });

      if (f.type === 'payments') {
        const { y, m } = period();
        const rows = await incomeRows();
        if (f.csv) return csv(res, `payments_${f.from}_${f.to}`, ['Receipt', 'Date', 'Student ID', 'Name', 'Shareable', 'Class', 'Branch', 'Item', 'Fee type', 'Method', 'Amount', 'Approved by'],
          rows.map(r => [r.receipt_no, r.approved_at, r.sid, r.name, r.shareable ? 'Yes' : 'No', r.class_name, r.branch_name || 'Online', payLabel(r), r.pay_type, methodLabel(r.method), r.amount, r.staff || 'System']));
        const byMethod = {}; for (const r of rows) byMethod[r.method] = (byMethod[r.method] || 0) + Number(r.amount);
        const byType = {}; for (const r of rows) byType[r.pay_type] = (byType[r.pay_type] || 0) + Number(r.amount);
        data = { rows, byMethod, byType, total: rows.reduce((a, r) => a + Number(r.amount), 0), shareTotal: rows.filter(r => r.shareable).reduce((a, r) => a + Number(r.amount), 0), months: y && !m ? byMonth(rows, y) : null };
      }

      if (f.type === 'shareable') {
        const { y, m } = period();
        f.shareable = '1';
        const rows = await incomeRows();
        const pct = f.pct !== undefined && f.pct !== '' ? Math.min(100, Math.max(0, Number(f.pct) || 0)) : null;
        f.pct = pct == null ? '' : String(pct);
        const total = rows.reduce((a, r) => a + Number(r.amount), 0);
        const group = (key, label) => { const g = {}; for (const r of rows) { const k = key(r); g[k] = g[k] || { label: label(r), n: 0, total: 0, students: new Set() }; g[k].n++; g[k].total += Number(r.amount); g[k].students.add(r.student_id); } return Object.values(g).sort((a, b) => b.total - a.total); };
        const byClass = group(r => r.class_id, r => r.class_name);
        const byStudent = group(r => r.student_id, r => `${r.sid} · ${r.name}`);
        const byTypeS = group(r => r.pay_type, r => r.pay_type === 'monthly' ? 'Monthly fees' : payLabel(r));
        const [{ n: shareStudents }] = await db.query(`SELECT COUNT(*) n FROM students s WHERE s.shareable=1 AND s.status='active' ${bw}`);
        if (f.csv) {
          const head = ['Receipt', 'Paid on', 'Student ID', 'Name', 'Class', 'Branch', 'Item', 'Method', 'Amount'];
          const out = rows.map(r => [r.receipt_no, r.approved_at, r.sid, r.name, r.class_name, r.branch_name || 'Online', payLabel(r), methodLabel(r.method), r.amount]);
          out.push([], ['', '', '', '', '', '', '', 'Total', total.toFixed(2)]);
          if (pct != null) out.push(['', '', '', '', '', '', '', `Share ${pct}%`, (total * pct / 100).toFixed(2)]);
          return csv(res, `shareable_income_${f.from}_${f.to}`, head, out);
        }
        data = { rows, total, pct, share: pct != null ? total * pct / 100 : null, byClass, byStudent: byStudent.slice(0, 15), byType: byTypeS, shareStudents, months: y && !m ? byMonth(rows, y) : null };
      }

      if (f.type === 'pending') {
        f.month = f.month || currentMonth();
        // who was in which class in that month: current class (from its start month) or an earlier class (history)
        const w = ["s.status='active'"]; const p = [];
        if (f.branch) { w.push('s.branch_id=?'); p.push(f.branch); }
        if (f.class) { w.push('e.cid=?'); p.push(f.class); }
        if (f.shareable === '1') w.push('s.shareable=1');
        if (f.shareable === '0') w.push('s.shareable=0');
        const rows = await db.query(`SELECT s.*, e.cid enroll_class, e.past, c.name class_name, IF(e.past=1, c.monthly_fee, CASE s.fee_type WHEN 'free' THEN 0 WHEN 'half' THEN ROUND(c.monthly_fee/2,2) WHEN 'custom' THEN COALESCE(s.fee_custom, c.monthly_fee) ELSE c.monthly_fee END) monthly_fee, c.due_day, b.name branch_name,
          (SELECT p.status FROM payments p WHERE p.student_id=s.id AND p.class_id=e.cid AND p.month=? AND p.pay_type='monthly' AND p.status IN ('approved','pending') AND p.method<>'online' ORDER BY p.status='approved' DESC LIMIT 1) pstatus
          FROM (SELECT x.id sid, x.class_id cid, 0 past FROM students x WHERE x.class_id IS NOT NULL AND x.class_start<=?
                UNION ALL SELECT h.student_id, h.class_id, 1 FROM student_class_history h WHERE h.start_month<=? AND h.end_month>=?) e
          JOIN students s ON s.id=e.sid JOIN classes c ON c.id=e.cid LEFT JOIN branches b ON b.id=s.branch_id
          WHERE ${w.join(' AND ')} ${bw} ORDER BY c.name, s.student_id`, [f.month, f.month, f.month, f.month, ...p]);
        const absSet = new Set((await db.query('SELECT student_id FROM absent_months WHERE month=?', [f.month])).map(a => a.student_id));
        const list = rows.filter(r => r.pstatus !== 'approved' && !(Number(r.monthly_fee) <= 0) && !(!r.past && absSet.has(r.id)));
        const cc = req.user.perms.includes('students.contact');
        if (f.csv) return csv(res, `pending_${f.month}`, ['Student ID', 'Name', 'Mobile', 'Parent mobile', 'Class', 'Branch', 'Shareable', 'Fee', 'Status'],
          list.map(r => [r.student_id, r.name, cc ? displayMobile(r.mobile) : '', cc ? displayMobile(r.parent_mobile) : '', r.class_name, r.branch_name || 'Online', r.shareable ? 'Yes' : 'No', r.monthly_fee, r.pstatus || 'unpaid']));
        data = { rows: list, paidCount: rows.length - list.length, totalCount: rows.length, due: list.reduce((a, r) => a + Number(r.monthly_fee), 0) };
      }

      if (f.type === 'attendance') {
        f.month = f.month || currentMonth();
        if (f.class) {
          const students = await db.query(`SELECT s.id, s.student_id, s.name FROM students s WHERE s.class_id=? AND s.status='active' ${bw} ORDER BY s.student_id`, [f.class]);
          const att = await db.query('SELECT student_id, att_date, mode FROM attendance WHERE class_id=? AND month=? ORDER BY att_date', [f.class, f.month]);
          const dates = [...new Set(att.map(a => String(a.att_date).slice(0, 10)))].sort();
          const map = {}; for (const a of att) map[a.student_id + '|' + String(a.att_date).slice(0, 10)] = a.mode;
          if (f.csv) return csv(res, `attendance_${f.month}`, ['Student ID', 'Name', ...dates, 'Total'], students.map(s => [s.student_id, s.name, ...dates.map(d => map[s.id + '|' + d] ? 'P' : ''), dates.filter(d => map[s.id + '|' + d]).length]));
          data = { students, dates, map };
        }
      }

      if (f.type === 'messages') {
        data.rows = await db.query('SELECT * FROM message_log ORDER BY id DESC LIMIT 300');
      }

      res.render('admin/reports', { title: 'Reports', f, branches, classes, data, years });
    } catch (e) { next(e); }
  });
};
