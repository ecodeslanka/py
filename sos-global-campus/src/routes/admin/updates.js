// Teachers' Pre-class and Post-class updates.
// Teachers see and edit only their own; staff with "View all teachers' class updates" see everyone's.
const db = require('../../db');
const notify = require('../../services/notify');
const { uploads, url } = require('../../middleware/upload');
const { todayLK } = require('../../helpers');

const DURATIONS = ['30 minutes', 'One hour', 'Two hours'];
const AIDS = ['PPT', 'Video', 'Worksheet'];
const FOCUS = ['Grammar', 'Vocabulary', 'Listening & Listening Comprehension'];
const TASKS = ['Speaking', 'Writing'];
const yn = (v) => (v === 'yes' ? 'yes' : v === 'no' ? 'no' : null);
const list = (v) => [].concat(v || []).map(String).join(', ').slice(0, 300) || null;
const clip = (v, n) => (String(v == null ? '' : v).trim().slice(0, n) || null);

module.exports = (router, can) => {
  const viewAll = (req) => req.user.perms.includes('updates.view_all');
  const ownerOrAll = (req, row) => viewAll(req) || row.teacher_id === req.user.id;

  async function classesFor(req) {
    const w = ['c.active=1']; const p = [];
    if (req.user.branch_id) { w.push("(c.branch_id=? OR c.class_type='online')"); p.push(req.user.branch_id); }
    { const [fr, fp] = await require('../../services/teacherClasses').limit(req.user.id); if (fr) { w.push(fr); p.push(...fp); } }
    return db.query(`SELECT c.id, c.name FROM classes c WHERE ${w.join(' AND ')} ORDER BY c.name`, p);
  }
  async function saveFiles(kind, refId, files) {
    for (const f of files || []) await db.insert('update_files', { kind, ref_id: refId, file_path: url('docs', f), name: String(f.originalname || 'file').slice(0, 200) });
  }
  async function filesOf(kind, refId) { return db.query('SELECT * FROM update_files WHERE kind=? AND ref_id=? ORDER BY id', [kind, refId]); }
  async function teachers() { return db.query('SELECT id, name FROM users WHERE active=1 ORDER BY name'); }
  async function loadPre(req, id) {
    const pre = await db.one(`SELECT u.*, c.name class_name, t.name teacher_name FROM pre_class_updates u JOIN classes c ON c.id=u.class_id JOIN users t ON t.id=u.teacher_id WHERE u.id=?`, [id]);
    if (!pre) return null;
    if (!ownerOrAll(req, pre)) return null;
    pre.files = await filesOf('pre', pre.id);
    try { pre.bookList = JSON.parse(pre.books || '[]'); } catch { pre.bookList = []; }
    return pre;
  }

  router.get('/updates', can('updates.manage', 'updates.view_all'), async (req, res, next) => {
    try {
      const f = req.query; const w = ['1=1']; const p = [];
      if (!viewAll(req)) { w.push('u.teacher_id=?'); p.push(req.user.id); }
      else if (Number(f.teacher)) { w.push('u.teacher_id=?'); p.push(Number(f.teacher)); }
      if (Number(f.class)) { w.push('u.class_id=?'); p.push(Number(f.class)); }
      if (/^\d{4}-\d{2}-\d{2}$/.test(f.from || '')) { w.push('u.update_date>=?'); p.push(f.from); }
      if (/^\d{4}-\d{2}-\d{2}$/.test(f.to || '')) { w.push('u.update_date<=?'); p.push(f.to); }
      if (f.post === 'missing') w.push('po.id IS NULL'); else if (f.post === 'done') w.push('po.id IS NOT NULL');
      if (req.user.branch_id) { w.push("(c.branch_id=? OR c.class_type='online')"); p.push(req.user.branch_id); }
      const rows = await db.query(`SELECT u.*, c.name class_name, t.name teacher_name, po.id post_id, po.on_time FROM pre_class_updates u
        JOIN classes c ON c.id=u.class_id JOIN users t ON t.id=u.teacher_id LEFT JOIN post_class_updates po ON po.pre_id=u.id
        WHERE ${w.join(' AND ')} ORDER BY u.update_date DESC, u.id DESC LIMIT 300`, p);
      res.render('admin/updates', { title: 'Class updates', active: 'updates', rows, f, classes: await classesFor(req), teachers: viewAll(req) ? await teachers() : [] });
    } catch (e) { next(e); }
  });

  router.get('/updates/pre/new', can('updates.manage'), async (req, res, next) => {
    try { res.render('admin/update-pre-form', { title: 'Pre-class update', active: 'updates', u: { update_date: todayLK(), bookList: [] }, classes: await classesFor(req), teachers: viewAll(req) ? await teachers() : [], DURATIONS }); } catch (e) { next(e); }
  });
  router.get('/updates/pre/:id/edit', can('updates.manage'), async (req, res, next) => {
    try {
      const u = await loadPre(req, req.params.id); if (!u) return res.redirect('/admin/updates');
      res.render('admin/update-pre-form', { title: 'Edit pre-class update', active: 'updates', u, classes: await classesFor(req), teachers: viewAll(req) ? await teachers() : [], DURATIONS });
    } catch (e) { next(e); }
  });

  router.post('/updates/pre/save', can('updates.manage'), uploads.doc.array('files', 10), async (req, res) => {
    const b = req.body; const id = Number(b.id) || 0;
    try {
      if (!/^\d{4}-\d{2}-\d{2}$/.test(b.update_date || '')) throw new Error('Choose the class date');
      const cls = await db.one('SELECT id FROM classes WHERE id=?', [Number(b.class_id)]);
      if (!cls) throw new Error('Choose a class');
      const books = [1, 2, 3].map(i => ({ name: clip(b['book' + i + '_name'], 100), time: clip(b['book' + i + '_time'], 40), from: clip(b['book' + i + '_from'], 20), to: clip(b['book' + i + '_to'], 20) })).filter(x => x.name || x.time || x.from || x.to);
      const data = {
        class_id: cls.id, update_date: b.update_date, duration: DURATIONS.includes(b.duration) ? b.duration : null,
        warmer_time: clip(b.warmer_time, 40), warmer_desc: clip(b.warmer_desc, 500), books: JSON.stringify(books),
        production_time: clip(b.production_time, 40), production_skill: clip(b.production_skill, 80), production_activity: clip(b.production_activity, 500),
        hook_time: clip(b.hook_time, 40), hook_desc: clip(b.hook_desc, 500),
        lesson_plan: ['Own lesson plan', 'Refer to Lesson Plan'].includes(b.lesson_plan) ? b.lesson_plan : null, lesson_plan_code: b.lesson_plan === 'Refer to Lesson Plan' ? clip(b.lesson_plan_code, 20) : null,
      };
      if (id) {
        const old = await db.one('SELECT * FROM pre_class_updates WHERE id=?', [id]);
        if (!old || !ownerOrAll(req, old)) throw new Error('Update not found');
        if (viewAll(req) && Number(b.teacher_id)) data.teacher_id = Number(b.teacher_id);
        await db.update('pre_class_updates', data, 'id=?', [id]);
        await saveFiles('pre', id, req.files);
        req.flash('success', 'Pre-class update saved');
        return res.redirect('/admin/updates/' + id);
      }
      data.teacher_id = viewAll(req) && Number(b.teacher_id) ? Number(b.teacher_id) : req.user.id;
      const nid = await db.insert('pre_class_updates', data);
      await saveFiles('pre', nid, req.files);
      req.flash('success', 'Pre-class update submitted. Add the post-class update after the class.');
      res.redirect('/admin/updates/' + nid);
    } catch (e) { req.flash('error', e.message); res.redirect(id ? `/admin/updates/pre/${id}/edit` : '/admin/updates/pre/new'); }
  });

  router.get('/updates/:id', can('updates.manage', 'updates.view_all'), async (req, res, next) => {
    try {
      const u = await loadPre(req, req.params.id); if (!u) return res.redirect('/admin/updates');
      const post = await db.one('SELECT * FROM post_class_updates WHERE pre_id=?', [u.id]);
      if (post) post.files = await filesOf('post', post.id);
      res.render('admin/update-view', { title: 'Class update', active: 'updates', u, post, canEdit: req.user.perms.includes('updates.manage') && ownerOrAll(req, u) });
    } catch (e) { next(e); }
  });

  router.get('/updates/:id/post', can('updates.manage'), async (req, res, next) => {
    try {
      const u = await loadPre(req, req.params.id); if (!u) return res.redirect('/admin/updates');
      const post = await db.one('SELECT * FROM post_class_updates WHERE pre_id=?', [u.id]);
      if (post) post.files = await filesOf('post', post.id);
      const sel = (v) => String(v || '').split(', ').filter(Boolean);
      res.render('admin/update-post-form', { title: 'Post-class update', active: 'updates', u, post: post || {}, aids: sel(post && post.teaching_aids), focus: sel(post && post.focus_areas), tasks: sel(post && post.production_tasks), AIDS, FOCUS, TASKS });
    } catch (e) { next(e); }
  });

  router.post('/updates/:id/post', can('updates.manage'), uploads.doc.array('files', 10), async (req, res) => {
    const id = Number(req.params.id); const b = req.body;
    try {
      const u = await loadPre(req, id); if (!u) throw new Error('Update not found');
      const data = {
        pre_id: id, class_id: u.class_id, teacher_id: u.teacher_id, update_date: u.update_date,
        on_time: yn(b.on_time), reason: yn(b.on_time) === 'no' ? clip(b.reason, 500) : null,
        students_present: ['1-10', '10-20', '20-30', '30+'].includes(b.students_present) ? b.students_present : null,
        teaching_aids: list(b.teaching_aids), warmer: yn(b.warmer), content_covered: yn(b.content_covered), focus_areas: list(b.focus_areas),
        production_tasks: list(b.production_tasks), class_hook: yn(b.class_hook), assessment: yn(b.assessment), notes: clip(b.notes, 3000),
      };
      if (data.on_time === 'no' && !data.reason) throw new Error('Please give the reason the class did not start or finish on time');
      const old = await db.one('SELECT id FROM post_class_updates WHERE pre_id=?', [id]);
      const postId = old ? old.id : null;
      let pid = postId;
      if (old) await db.update('post_class_updates', data, 'id=?', [old.id]); else pid = await db.insert('post_class_updates', data);
      await saveFiles('post', pid, req.files);
      if (!old) notify.staffAlert('updates.view_all', { title: 'Post-class update submitted', body: `${u.teacher_name} · ${u.class_name}`, url: '/admin/updates/' + id }).catch(() => {});
      req.flash('success', 'Post-class update saved');
      res.redirect('/admin/updates/' + id);
    } catch (e) { req.flash('error', e.message); res.redirect(`/admin/updates/${id}/post`); }
  });

  router.post('/updates/:id/file/:fid/delete', can('updates.manage'), async (req, res) => {
    try {
      const u = await loadPre(req, req.params.id);
      const f = u && await db.one('SELECT * FROM update_files WHERE id=?', [Number(req.params.fid)]);
      if (f) {
        const ok = f.kind === 'pre' ? f.ref_id === u.id : !!(await db.one('SELECT id FROM post_class_updates WHERE id=? AND pre_id=?', [f.ref_id, u.id]));
        if (ok) { await db.query('DELETE FROM update_files WHERE id=?', [f.id]); req.flash('success', 'File removed'); }
      }
    } catch (e) { req.flash('error', e.message); }
    res.redirect(req.query.back === 'post' ? `/admin/updates/${req.params.id}/post` : `/admin/updates/pre/${req.params.id}/edit`);
  });

  router.post('/updates/:id/delete', can('updates.manage'), async (req, res) => {
    try {
      const u = await loadPre(req, req.params.id);
      if (u) { await db.query("DELETE FROM update_files WHERE (kind='pre' AND ref_id=?) OR (kind='post' AND ref_id IN (SELECT id FROM post_class_updates WHERE pre_id=?))", [u.id, u.id]); await db.query('DELETE FROM post_class_updates WHERE pre_id=?', [u.id]); await db.query('DELETE FROM pre_class_updates WHERE id=?', [u.id]); req.flash('success', 'Update deleted'); }
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/updates');
  });
};
