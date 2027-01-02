const express = require('express');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const mysql = require('mysql2/promise');
const config = require('../config');
const db = require('../db');
const { DEFAULT_ROLES } = require('../helpers');

const router = express.Router();
const SCHEMA = fs.readFileSync(path.join(__dirname, '..', 'schema.sql'), 'utf8');

async function runSchema(conn) {
  for (const stmt of SCHEMA.split(/;\s*\n/).map(s => s.trim()).filter(Boolean)) await conn.query(stmt);
}

// Columns added in later versions (works on MySQL and MariaDB)
const MIGRATIONS = [
  ['notifications', 'deleted_at', 'ALTER TABLE notifications ADD COLUMN deleted_at DATETIME NULL'],
  ['students', 'consent_at', 'ALTER TABLE students ADD COLUMN consent_at DATETIME NULL'],
  ['students', 'consent_version', 'ALTER TABLE students ADD COLUMN consent_version VARCHAR(20) NULL'],
  ['students', 'consent_by', 'ALTER TABLE students ADD COLUMN consent_by VARCHAR(10) NULL'],
  ['students', 'fee_type', "ALTER TABLE students ADD COLUMN fee_type VARCHAR(10) NOT NULL DEFAULT 'full'"],
  ['students', 'fee_custom', 'ALTER TABLE students ADD COLUMN fee_custom DECIMAL(10,2) NULL'],
  ['users', 'whatsapp', 'ALTER TABLE users ADD COLUMN whatsapp VARCHAR(20) NULL AFTER mobile'],
  ['students', 'class_joined', 'ALTER TABLE students ADD COLUMN class_joined DATE NULL AFTER class_start'],
  // v6: shareable income, registration links, admission fee
  ['students', 'shareable', 'ALTER TABLE students ADD COLUMN shareable TINYINT(1) NOT NULL DEFAULT 0 AFTER status'],
  ['students', 'reg_link_id', 'ALTER TABLE students ADD COLUMN reg_link_id INT NULL AFTER shareable'],
  ['students', 'admission_exempt_class', 'ALTER TABLE students ADD COLUMN admission_exempt_class INT NULL AFTER reg_link_id'],
  ['students', 'course_exempt_class', 'ALTER TABLE students ADD COLUMN course_exempt_class INT NULL AFTER admission_exempt_class'],
  // v8: AI practice tests
  ['practice_sections', 'transcript', 'ALTER TABLE practice_sections ADD COLUMN transcript MEDIUMTEXT NULL AFTER options'],
  ['practice_sections', 'play_limit', 'ALTER TABLE practice_sections ADD COLUMN play_limit TINYINT NOT NULL DEFAULT 2 AFTER transcript'],
  ['practice_sections', 'ai_spec', 'ALTER TABLE practice_sections ADD COLUMN ai_spec TEXT NULL AFTER play_limit'],
  ['practice_sections', 'ai_status', 'ALTER TABLE practice_sections ADD COLUMN ai_status VARCHAR(20) NULL AFTER ai_spec'],
  ['practice_sections', 'ai_error', 'ALTER TABLE practice_sections ADD COLUMN ai_error VARCHAR(500) NULL AFTER ai_status'],
  // v9: pictures
  ['practice_questions', 'image', 'ALTER TABLE practice_questions ADD COLUMN image VARCHAR(500) NULL AFTER explanation'],
  ['practice_questions', 'image_prompt', 'ALTER TABLE practice_questions ADD COLUMN image_prompt TEXT NULL AFTER image'],
  ['practice_questions', 'option_images', 'ALTER TABLE practice_questions ADD COLUMN option_images TEXT NULL AFTER image_prompt'],
  ['practice_questions', 'option_prompts', 'ALTER TABLE practice_questions ADD COLUMN option_prompts TEXT NULL AFTER option_images'],
  ['practice_sections', 'image_prompt', 'ALTER TABLE practice_sections ADD COLUMN image_prompt TEXT NULL AFTER options'],
  ['practice_exams', 'ai_level', 'ALTER TABLE practice_exams ADD COLUMN ai_level VARCHAR(30) NULL AFTER published'],
  ['practice_exams', 'ai_paper', 'ALTER TABLE practice_exams ADD COLUMN ai_paper VARCHAR(60) NULL AFTER ai_level'],
  ['practice_exams', 'ai_meta', 'ALTER TABLE practice_exams ADD COLUMN ai_meta TEXT NULL AFTER ai_paper'],
  ['classes', 'admission_enabled', 'ALTER TABLE classes ADD COLUMN admission_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER course_fee'],
  ['classes', 'admission_fee', 'ALTER TABLE classes ADD COLUMN admission_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER admission_enabled'],
  ['classes', 'admission_from', 'ALTER TABLE classes ADD COLUMN admission_from DATE NULL AFTER admission_fee'],
];

async function migrate(conn) {
  // one query for all columns instead of one per migration
  const [cols] = await conn.query('SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()');
  const have = new Set(cols.map(r => r.t + '.' + r.c));
  for (const [table, col, sql] of MIGRATIONS) if (!have.has(table + '.' + col)) await conn.query(sql);
  // v6: payments.pay_type gets 'admission'
  const [pt] = await conn.query("SELECT COLUMN_TYPE t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'pay_type'");
  if (pt.length && !String(pt[0].t).includes('admission')) await conn.query("ALTER TABLE payments MODIFY pay_type ENUM('monthly','course','admission') NOT NULL DEFAULT 'monthly'");
  // v9: ai_jobs kind 'images'
  const [jk] = await conn.query("SELECT COLUMN_TYPE t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ai_jobs' AND COLUMN_NAME = 'kind'");
  if (jk.length && !String(jk[0].t).includes('images')) await conn.query("ALTER TABLE ai_jobs MODIFY kind ENUM('generate','mark','audio','images') NOT NULL DEFAULT 'generate'");
  // v8: wider ai_paper
  const [ap] = await conn.query("SELECT CHARACTER_MAXIMUM_LENGTH n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'practice_exams' AND COLUMN_NAME = 'ai_paper'");
  if (ap.length && Number(ap[0].n) < 60) await conn.query('ALTER TABLE practice_exams MODIFY ai_paper VARCHAR(60) NULL');
  // Old records: treat the 1st of the start month as the join date
  await conn.query("UPDATE students SET class_joined = CONCAT(class_start, '-01') WHERE class_joined IS NULL AND class_start IS NOT NULL");
}

// One-time permission upgrade for existing installs (v18): keep today's access, add the new permissions sensibly.
async function upgradePermissions() {
  const done = await db.one("SELECT v FROM settings WHERE k='perm_upgrade_v18'").catch(() => null);
  if (done) return;
  const roles = await db.query('SELECT id, name, permissions, is_system FROM roles');
  for (const r of roles) {
    if (r.is_system) continue;
    let p = []; try { p = JSON.parse(r.permissions); } catch {}
    const add = (x) => { if (!p.includes(x)) p.push(x); };
    if (p.includes('students.manage') || p.includes('users.manage')) add('students.contact'); // admins keep seeing contacts
    if (p.includes('content.manage')) { add('classes.zoom'); add('updates.manage'); }
    if (p.includes('classes.manage')) add('updates.view_all');
    await db.query('UPDATE roles SET permissions=? WHERE id=?', [JSON.stringify(p), r.id]);
  }
  await db.query("INSERT INTO settings (k, v) VALUES ('perm_upgrade_v18','1') ON DUPLICATE KEY UPDATE v='1'");
}

// v19: dashboard privacy + assignments permissions for existing roles
async function upgradePermissions19() {
  const done = await db.one("SELECT v FROM settings WHERE k='perm_upgrade_v19'").catch(() => null);
  if (done) return;
  const roles = await db.query('SELECT id, permissions, is_system FROM roles');
  for (const r of roles) {
    if (r.is_system) continue;
    let p = []; try { p = JSON.parse(r.permissions); } catch {}
    const add = (x) => { if (!p.includes(x)) p.push(x); };
    // managers / accountants keep their dashboard numbers; teachers and cashiers (no money or admin rights) do not
    if (['students.manage', 'payments.approve', 'reports.view', 'classes.manage', 'users.manage'].some(x => p.includes(x))) add('stats.view');
    if (p.includes('content.manage')) add('assignments.manage');
    if (p.includes('classes.manage')) add('assignments.view_all');
    await db.query('UPDATE roles SET permissions=? WHERE id=?', [JSON.stringify(p), r.id]);
  }
  await db.query("INSERT INTO settings (k, v) VALUES ('perm_upgrade_v19','1') ON DUPLICATE KEY UPDATE v='1'");
}

async function upgradePermissions25() {
  const done = await db.one("SELECT v FROM settings WHERE k='perm_upgrade_v25'").catch(() => null);
  if (done) return;
  for (const r of await db.query('SELECT id, permissions, is_system FROM roles')) {
    if (r.is_system) continue;
    let p = []; try { p = JSON.parse(r.permissions); } catch {}
    if ((p.includes('students.manage') || p.includes('payments.collect')) && !p.includes('students.fee')) { p.push('students.fee'); await db.query('UPDATE roles SET permissions=? WHERE id=?', [JSON.stringify(p), r.id]); }
  }
  await db.query("INSERT INTO settings (k, v) VALUES ('perm_upgrade_v25','1') ON DUPLICATE KEY UPDATE v='1'");
}

// v30: absent-month permission for roles that manage students or collect fees
async function upgradePermissions30() {
  const done = await db.one("SELECT v FROM settings WHERE k='perm_upgrade_v30'").catch(() => null);
  if (done) return;
  const roles = await db.query('SELECT id, permissions, is_system FROM roles');
  for (const r of roles) {
    if (r.is_system) continue;
    let p = []; try { p = JSON.parse(r.permissions); } catch {}
    if (['students.manage', 'payments.collect'].some(x => p.includes(x)) && !p.includes('students.absent')) p.push('students.absent');
    await db.query('UPDATE roles SET permissions=? WHERE id=?', [JSON.stringify(p), r.id]);
  }
  await db.query("INSERT INTO settings (k, v) VALUES ('perm_upgrade_v30','1') ON DUPLICATE KEY UPDATE v='1'");
}

async function upgradePermissionsLegal() {
  const done = await db.one("SELECT v FROM settings WHERE k='perm_upgrade_legal'").catch(() => null);
  if (done) return;
  for (const r of await db.query('SELECT id, permissions, is_system FROM roles')) {
    if (r.is_system) continue;
    let p = []; try { p = JSON.parse(r.permissions); } catch {}
    if ((p.includes('students.manage') && p.includes('reports.view')) && !p.includes('privacy.manage')) { p.push('privacy.manage'); await db.query('UPDATE roles SET permissions=? WHERE id=?', [JSON.stringify(p), r.id]); }
  }
  await db.query("INSERT INTO settings (k, v) VALUES ('perm_upgrade_legal','1') ON DUPLICATE KEY UPDATE v='1'");
}

async function ensureSchema() {
  // Running ~80 CREATE TABLE / information_schema checks on every start is slow on shared hosting.
  // Do it only when the schema or migration list changed since the last successful run.
  const sig = require('crypto').createHash('md5').update(SCHEMA + JSON.stringify(MIGRATIONS) + 'v3').digest('hex');
  const last = await db.one("SELECT v FROM settings WHERE k='schema_sig'").catch(() => null);
  if (!last || last.v !== sig) {
    const t0 = Date.now();
    const conn = await db.getPool().getConnection();
    try { await runSchema(conn); await migrate(conn); } finally { conn.release(); }
    await db.query("INSERT INTO settings (k, v) VALUES ('schema_sig', ?) ON DUPLICATE KEY UPDATE v=VALUES(v)", [sig]);
    console.log('[SOS] database updated in ' + (Date.now() - t0) + ' ms');
  }
  await upgradePermissions().catch(e => console.error('[SOS] permission upgrade:', e.message));
  await upgradePermissions30().catch(e => console.error('[SOS] permission upgrade v30:', e.message));
  await upgradePermissionsLegal().catch(e => console.error('[SOS] permission upgrade legal:', e.message));
  await upgradePermissions25().catch(e => console.error('[SOS] permission upgrade v25:', e.message));
  await upgradePermissions19().catch(e => console.error('[SOS] permission upgrade v19:', e.message));
}

async function isInstalled() {
  if (!config.installed) return false;
  try { const r = await db.one('SELECT COUNT(*) n FROM users'); return r && r.n > 0; } catch { return false; }
}

router.get('/', async (req, res) => {
  if (await isInstalled()) return res.render('install/index', { done: true, envDb: !!process.env.DB_HOST, error: null, v: {} });
  res.render('install/index', { done: false, envDb: !!process.env.DB_HOST, error: null, v: { db_host: 'localhost', db_port: 3306 } });
});

router.post('/', async (req, res) => {
  if (await isInstalled()) return res.redirect('/login');
  const v = req.body;
  const envDb = !!process.env.DB_HOST;
  try {
    if (!v.admin_user || !v.admin_pass || v.admin_pass.length < 6) throw new Error('Admin username and a password of at least 6 characters are required');
    const dbConf = envDb ? config.db : { host: v.db_host, port: Number(v.db_port || 3306), user: v.db_user, password: v.db_pass, database: v.db_name };
    const conn = await mysql.createConnection({ ...dbConf, multipleStatements: false });
    await conn.query("SET time_zone = '+05:30'");
    await runSchema(conn);
    await migrate(conn);
    // Roles
    for (const r of DEFAULT_ROLES) {
      await conn.query('INSERT IGNORE INTO roles (name, permissions, is_system) VALUES (?,?,?)', [r.name, JSON.stringify(r.permissions), r.is_system]);
    }
    const [[superRole]] = await conn.query("SELECT id FROM roles WHERE name='Super Admin'");
    const hash = await bcrypt.hash(v.admin_pass, 10);
    await conn.query('INSERT INTO users (name, username, password_hash, role_id) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role_id=VALUES(role_id)',
      [v.admin_name || 'Administrator', v.admin_user.trim(), hash, superRole.id]);
    const base = { institute_name: v.institute_name || 'SOS Global Campus', app_url: (v.app_url || `${req.protocol}://${req.get('host')}`).replace(/\/$/, '') };
    for (const [k, val] of Object.entries(base)) await conn.query('INSERT INTO settings (k, v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [k, val]);
    if (v.demo === '1') await seedDemo(conn);
    await conn.end();

    if (!envDb) {
      fs.mkdirSync(path.dirname(config.CONFIG_FILE), { recursive: true });
      fs.writeFileSync(config.CONFIG_FILE, JSON.stringify({ db: dbConf, sessionSecret: crypto.randomBytes(24).toString('hex'), appUrl: base.app_url }, null, 2));
    }
    config.reload(); db.resetPool();
    res.render('install/index', { done: true, justDone: true, envDb, error: null, v: {} });
  } catch (e) {
    res.render('install/index', { done: false, envDb, error: e.message, v });
  }
});

async function seedDemo(conn) {
  const q = (s, p) => conn.query(s, p);
  await q("INSERT IGNORE INTO branches (name, code, mobile, address) VALUES ('Kegalle','KG','0707709999','218/3, Main Street, Kegalle'),('Avissawella','AV',NULL,NULL),('Galle','GL',NULL,NULL)");
  const [br] = await q('SELECT id, code FROM branches');
  const id = (c) => (br.find(b => b.code === c) || {}).id;
  const [[{ n }]] = await q('SELECT COUNT(*) n FROM classes');
  if (!n) {
    await q(`INSERT INTO classes (name, class_type, branch_id, monthly_fee, course_fee, due_day, schedule, teacher) VALUES
      ('Cambridge Starters – Grade 3','physical',?,2500,1500,10,'Saturday 8.00 AM','Ms. Perera'),
      ('Cambridge Movers – Grade 5','physical',?,3000,1500,10,'Sunday 9.00 AM','Mr. Silva'),
      ('Spoken English – Online','online',NULL,3500,0,5,'Wednesday 7.00 PM','Ms. Fernando'),
      ('IELTS Preparation – Online','online',NULL,6000,2000,5,'Mon & Thu 8.00 PM','Mr. Jayasuriya')`, [id('KG'), id('AV')]);
  }
}

module.exports = { router, ensureSchema, isInstalled };
