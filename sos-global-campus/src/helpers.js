const crypto = require('crypto');

const PERMISSIONS = {
  'dashboard.view': 'View dashboard',
  'students.view': 'View students',
  'students.manage': 'Add / edit / delete students',
  'branches.manage': 'Manage branches',
  'classes.manage': 'Manage classes & assign students',
  'content.manage': 'Manage class content (Zoom, documents, recordings)',
  'students.fee': 'Set a student\'s fee: full / half card / free card / custom amount',
  'students.absent': 'Mark a student absent for a month (fee skipped, pay the next month)',
  'notifications.approve': 'Approve & send staff notifications, delete sent messages (logged)',
  'audit.view': 'View the activity / deletion log',
  'privacy.manage': 'Privacy & data: handle data requests, breach register, consent records',
  'stats.view': 'See student counts, fee totals & charts (dashboard and class lists)',
  'assignments.manage': 'Create assignments & review / mark submissions',
  'assignments.view_all': 'See every teacher\'s assignments',
  'students.contact': 'See student phone numbers, WhatsApp, parent contact & email (privacy)',
  'updates.manage': 'Write Pre-class and Post-class updates',
  'updates.view_all': 'View all teachers\' class updates',
  'classes.zoom': 'Update a class Zoom link only (no other class edits)',
  'speaking.test': 'AI Speaking test trial (admin testing)',
  'payments.view': 'View payments',
  'payments.approve': 'Approve / reject payments & clear months',
  'payments.collect': 'Collect cash payments (cashier)',
  'payments.delete': 'Delete payments (including approved receipts)',
  'attendance.mark': 'Mark attendance (QR scan)',
  'attendance.manage': 'Edit attendance records',
  'notifications.send': 'Send notifications & banners',
  'reports.view': 'View reports',
  'exams.manage': 'Create exams & enter marks',
  'users.manage': 'Manage staff users & roles',
  'settings.manage': 'System settings & API keys',
};

const DEFAULT_ROLES = [
  { name: 'Super Admin', is_system: 1, permissions: Object.keys(PERMISSIONS) },
  { name: 'Branch Manager', is_system: 0, permissions: ['dashboard.view', 'students.view', 'students.manage', 'students.contact', 'students.fee', 'students.absent', 'privacy.manage', 'stats.view', 'assignments.manage', 'assignments.view_all', 'classes.manage', 'content.manage', 'classes.zoom', 'updates.manage', 'updates.view_all', 'payments.view', 'payments.approve', 'payments.collect', 'attendance.mark', 'attendance.manage', 'notifications.send', 'reports.view', 'exams.manage'] },
  { name: 'Cashier', is_system: 0, permissions: ['dashboard.view', 'students.view', 'payments.view', 'payments.collect', 'attendance.mark'] },
  { name: 'Accountant', is_system: 0, permissions: ['dashboard.view', 'stats.view', 'students.view', 'payments.view', 'payments.approve', 'reports.view'] },
  { name: 'Teacher', is_system: 0, permissions: ['dashboard.view', 'students.view', 'content.manage', 'classes.zoom', 'updates.manage', 'assignments.manage', 'attendance.mark', 'notifications.send', 'exams.manage'] },
];

// Sri Lanka time helpers
function lkParts(date = new Date()) {
  const f = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Colombo', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false });
  const p = Object.fromEntries(f.formatToParts(date).map(x => [x.type, x.value]));
  return p;
}
function todayLK() { const p = lkParts(); return `${p.year}-${p.month}-${p.day}`; }
function currentMonth() { const p = lkParts(); return `${p.year}-${p.month}`; }
function addMonths(ym, n) {
  let [y, m] = ym.split('-').map(Number);
  m += n; while (m > 12) { m -= 12; y++; } while (m < 1) { m += 12; y--; }
  return `${y}-${String(m).padStart(2, '0')}`;
}
function monthRange(from, to) {
  const out = []; let c = from;
  while (c <= to && out.length < 240) { out.push(c); c = addMonths(c, 1); }
  return out;
}
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
function monthLabel(ym, short) {
  if (!ym) return '';
  const [y, m] = ym.split('-').map(Number);
  const n = MONTHS[m - 1] || '';
  return `${short ? n.slice(0, 3) : n} ${y}`;
}

// Sri Lankan mobile normalisation -> 9 digits (7XXXXXXXX)
function normalizeMobile(v) {
  if (!v) return '';
  let d = String(v).replace(/\D/g, '');
  if (d.startsWith('94') && d.length === 11) d = d.slice(2);
  if (d.startsWith('0') && d.length === 10) d = d.slice(1);
  return d;
}
function isValidLKMobile(v) { return /^7\d{8}$/.test(normalizeMobile(v)); }
function displayMobile(v) { const d = normalizeMobile(v); return d ? '0' + d : ''; }

function money(n) {
  return Number(n || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function token(n = 16) { return crypto.randomBytes(n).toString('hex'); }
function fmtDate(d) {
  if (!d) return '';
  const s = String(d);
  const dt = new Date(s.length <= 10 ? s + 'T00:00:00' : s.replace(' ', 'T'));
  if (isNaN(dt)) return s;
  return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
function fmtDateTime(d) {
  if (!d) return '';
  const dt = new Date(String(d).replace(' ', 'T'));
  if (isNaN(dt)) return String(d);
  return dt.toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
}
function timeAgo(d) {
  const dt = new Date(String(d).replace(' ', 'T'));
  const lkNow = new Date(`${todayLK()}T${lkParts().hour}:${lkParts().minute}:00`);
  const s = Math.max(0, (lkNow - dt) / 1000);
  if (s < 60) return 'just now';
  if (s < 3600) return Math.floor(s / 60) + 'm ago';
  if (s < 86400) return Math.floor(s / 3600) + 'h ago';
  if (s < 604800) return Math.floor(s / 86400) + 'd ago';
  return fmtDate(d);
}
function fill(tpl, vars) {
  return String(tpl || '').replace(/\{(\w+)\}/g, (m, k) => (vars[k] !== undefined && vars[k] !== null ? vars[k] : ''));
}
function youtubeId(url) {
  const m = String(url || '').match(/(?:youtu\.be\/|v=|embed\/|shorts\/|live\/)([\w-]{11})/);
  return m ? m[1] : null;
}
// Safe formatted text for passages / instructions: **bold**, _italic_, blank line = paragraph,
// and gap numbers like (1) or [1] shown as a highlighted marker.
function richText(t, offset = 0) {
  const esc = String(t || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  return esc.split(/\n{2,}/).map(p => '<p>' + p
    .replace(/\[\[(\d{1,3})\]\]/g, (m, n) => `<span class="gapno">${Number(n) + Number(offset || 0)}</span>`)
    .replace(/[\[(](\d{1,3})[\])]\s*_{2,}|_{3,}\s*[\[(](\d{1,3})[\])]|[\[(](\d{1,3})[\])](?=\s|$|[.,;:])/g, (m, a, b, c) => `<span class="gapno">${a || b || c}</span>`)
    .replace(/_{3,}/g, '<span class="gapno">&nbsp;&nbsp;&nbsp;</span>')
    .replace(/\*\*(.+?)\*\*/g, '<b>$1</b>')
    .replace(/(^|\s)_([^_\s][^_]*?)_(?=\s|[.,;:!?]|$)/g, '$1<i>$2</i>')
    .replace(/\n/g, '<br>') + '</p>').join('');
}
// Labels for a payment row / ledger item
function payLabel(p) {
  const t = p.pay_type || p.type;
  if (t === 'admission') return 'Admission fee';
  if (t === 'course') return 'Course fee';
  return monthLabel(p.month);
}
// Payment source label: cash = collected at a branch/cashier, slip = uploaded bank slip, online = PayHere
const METHOD_LABELS = { cash: 'Branch collection', online: 'Online payment', slip: 'Offline upload', waived: 'Cleared (no payment)' };
const methodLabel = (m) => METHOD_LABELS[m] || m || '';
// Absolute URL for a stored file (Cloudflare links are already absolute)
const absUrl = (u, base) => (!u ? '' : /^https?:\/\//i.test(u) ? u : String(base || '').replace(/\/$/, '') + u);
// Sri Lankan style grade from a percentage
function grade(pct) {
  if (pct == null || isNaN(pct)) return '';
  if (pct >= 75) return 'A';
  if (pct >= 65) return 'B';
  if (pct >= 55) return 'C';
  if (pct >= 35) return 'S';
  return 'F';
}
function initials(name) {
  return String(name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
}

module.exports = {
  PERMISSIONS, DEFAULT_ROLES, todayLK, currentMonth, addMonths, monthRange, monthLabel,
  normalizeMobile, isValidLKMobile, displayMobile, money, token, fmtDate, fmtDateTime, timeAgo, fill, youtubeId, initials, MONTHS, payLabel, methodLabel, METHOD_LABELS, absUrl, grade, richText,
};
