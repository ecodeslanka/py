const db = require('../../db');
const zoom = require('../../services/zoom');
const notify = require('../../services/notify');
const { uploads, url } = require('../../middleware/upload');
const { currentMonth, addMonths, monthLabel, youtubeId } = require('../../helpers');

module.exports = (router, can) => {
  const back = (req, res, id, ym, tab) => res.redirect(`/admin/classes/${id}/content?month=${ym}${tab ? '#' + tab : ''}`);

  router.get('/classes/:id/content', can('content.manage'), async (req, res, next) => {
    try {
      const c = await db.one('SELECT c.*, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.id=?', [req.params.id]);
      if (!c) return res.redirect('/admin/classes');
      const ym = /^\d{4}-\d{2}$/.test(req.query.month || '') ? req.query.month : currentMonth();
      const cm = await db.one('SELECT * FROM class_months WHERE class_id=? AND month=?', [c.id, ym]);
      const sessions = await db.query('SELECT s.*, (SELECT COUNT(*) FROM attendance a WHERE a.session_id=s.id) joined FROM class_sessions s WHERE class_id=? AND month=? ORDER BY session_at IS NULL, session_at', [c.id, ym]);
      const mats = await db.query('SELECT * FROM class_materials WHERE class_id=? AND month=? ORDER BY id DESC', [c.id, ym]);
      const months = []; for (let i = -6; i <= 3; i++) months.push(addMonths(currentMonth(), i));
      if (!months.includes(ym)) months.push(ym);
      const zoomReady = !!(res.locals.S.zoom_account_id && res.locals.S.zoom_client_id);
      res.render('admin/content', { title: 'Class content', c, ym, cm, sessions, docs: mats.filter(m => m.kind === 'document'), recs: mats.filter(m => m.kind === 'recording'), months: months.sort(), zoomReady, youtubeId });
    } catch (e) { next(e); }
  });

  async function announce(classId, ym, title, body, link) {
    return notify.broadcast({ title, body, audience: 'class', target_id: classId, category: 'class', link: link || `/portal/class/${ym}` }).catch(() => {});
  }

  // One common Zoom link for the whole month
  router.post('/classes/:id/content/month', can('content.manage'), async (req, res) => {
    const ym = req.body.month; const id = Number(req.params.id);
    try {
      const c = await db.one('SELECT * FROM classes WHERE id=?', [id]);
      let link = (req.body.zoom_link || '').trim(), mid = null, pass = req.body.zoom_passcode || null;
      if (req.body.create_zoom === '1') {
        const m = await zoom.createMeeting({ topic: `${c.name} — ${monthLabel(ym)}` });
        link = m.join_url; mid = m.id; pass = m.password;
      }
      await db.query(`INSERT INTO class_months (class_id, month, zoom_link, zoom_meeting_id, zoom_passcode, notes) VALUES (?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE zoom_link=VALUES(zoom_link), zoom_meeting_id=COALESCE(VALUES(zoom_meeting_id), zoom_meeting_id), zoom_passcode=VALUES(zoom_passcode), notes=VALUES(notes)`,
        [id, ym, link || null, mid, pass, req.body.notes || null]);
      if (link && req.body.notify === '1') await announce(id, ym, `Zoom link ready — ${monthLabel(ym)}`, `${c.name}: the class link for ${monthLabel(ym)} is now available.`);
      req.flash('success', 'Monthly class link saved');
    } catch (e) { req.flash('error', e.message); }
    back(req, res, id, ym, 't-month');
  });

  router.post('/classes/:id/content/session', can('content.manage'), async (req, res) => {
    const ym = req.body.month; const id = Number(req.params.id);
    try {
      const c = await db.one('SELECT * FROM classes WHERE id=?', [id]);
      if (!req.body.title) throw new Error('Session name is required');
      const data = { class_id: id, month: ym, title: req.body.title, description: req.body.description || null, session_at: req.body.session_at ? req.body.session_at.replace('T', ' ') : null, duration_min: Number(req.body.duration_min) || 60, zoom_link: (req.body.zoom_link || '').trim() || null, zoom_passcode: req.body.zoom_passcode || null };
      if (req.body.create_zoom === '1') {
        const m = await zoom.createMeeting({ topic: `${c.name} — ${req.body.title}`, startTime: req.body.session_at, duration: data.duration_min, agenda: req.body.description || '' });
        data.zoom_link = m.join_url; data.zoom_meeting_id = m.id; data.zoom_passcode = m.password;
      }
      if (req.body.sid) { delete data.class_id; await db.update('class_sessions', data, 'id=? AND class_id=?', [req.body.sid, id]); }
      else await db.insert('class_sessions', data);
      if (req.body.notify === '1') await announce(id, ym, `New session: ${req.body.title}`, `${c.name}${data.session_at ? ' · ' + data.session_at.slice(0, 16) : ''}. Join from your portal.`);
      req.flash('success', 'Session saved');
    } catch (e) { req.flash('error', e.message); }
    back(req, res, id, ym, 't-sessions');
  });

  router.post('/classes/:id/content/session/:sid/delete', can('content.manage'), async (req, res) => {
    await db.query('DELETE FROM class_sessions WHERE id=? AND class_id=?', [req.params.sid, req.params.id]);
    req.flash('success', 'Session deleted');
    back(req, res, req.params.id, req.body.month, 't-sessions');
  });

  router.post('/classes/:id/content/material', can('content.manage'), uploads.doc.single('file'), async (req, res) => {
    const ym = req.body.month; const id = Number(req.params.id);
    try {
      const kind = req.body.kind === 'recording' ? 'recording' : 'document';
      if (!req.body.title) throw new Error('Title is required');
      let source = req.body.source || 'file', file = null, link = (req.body.url || '').trim() || null;
      if (kind === 'document' && req.file) { file = url('docs', req.file); source = 'file'; }
      else if (kind === 'document' && !link) throw new Error('Upload a file or add a link');
      if (kind === 'recording') {
        if (!link) throw new Error('Recording link is required');
        source = youtubeId(link) ? 'youtube' : (/zoom\.us/.test(link) ? 'zoom' : (req.body.source || 'link'));
      }
      if (link && !file && kind === 'document') source = 'link';
      await db.insert('class_materials', { class_id: id, month: ym, kind, title: req.body.title, source, file_path: file, url: link });
      if (req.body.notify === '1') {
        const c = await db.one('SELECT name FROM classes WHERE id=?', [id]);
        await announce(id, ym, kind === 'recording' ? `New recording: ${req.body.title}` : `New document: ${req.body.title}`, `${c.name} — ${monthLabel(ym)}`);
      }
      req.flash('success', (kind === 'recording' ? 'Recording' : 'Document') + ' added');
    } catch (e) { req.flash('error', e.message); }
    back(req, res, id, ym, req.body.kind === 'recording' ? 't-recs' : 't-docs');
  });

  router.post('/classes/:id/content/material/:mid/delete', can('content.manage'), async (req, res) => {
    await db.query('DELETE FROM class_materials WHERE id=? AND class_id=?', [req.params.mid, req.params.id]);
    req.flash('success', 'Removed');
    back(req, res, req.params.id, req.body.month, req.body.tab || 't-docs');
  });
};
