const db = require('../db');

const DEFAULTS = {
  institute_name: 'SOS Global Campus',
  tagline: 'Beyond English. Beyond Examinations.',
  logo: '/img/logo-white.png',
  mobile: '070 770 9999',
  support_mobile: '070 770 9999',
  email: 'globalcampussos@gmail.com',
  address: '218/3, Main Street, Kegalle 71000, Sri Lanka',
  website: 'https://sosglobalcampus.com',
  currency: 'LKR',
  default_due_day: '10',
  online_prefix: 'ON',
  id_digits: '3',
  // Cashier payments: 1 = approved straight away, 0 = wait for someone with the Approve permission
  cashier_auto_approve: '1',
  // Online self-registration on the login page
  reg_enabled: '1',
  // Privacy & legal (Sri Lanka PDPA)
  legal_name: '', dpo_name: '', dpo_email: '', dpo_phone: '', retention_years: '7', breach_hours: '72', legal_effective: '2027-01-01',
  reg_closed_msg: 'Online registration is closed right now. Please contact the admin for more information about registration.',
  // SMS (Dialog e-SMS)
  sms_enabled: '0',
  sms_mode: 'api', // api | url
  sms_username: '',
  sms_password: '',
  sms_mask: '',
  sms_url_key: '',
  sms_token: '',
  sms_token_exp: '0',
  // WhatsApp
  wa_enabled: '0',
  wa_provider: 'ecodes', // ecodes | meta | custom
  wa_ecodes_key: '',
  wa_ecodes_base: 'https://ecodes.online',
  wa_gap_sec: '10',
  wa_daily_limit: '50',
  wa_phone_id: '',
  wa_token: '',
  wa_custom_url: '',
  wa_custom_method: 'GET',
  wa_custom_body: '',
  // Email
  mail_enabled: '0',
  mail_host: 'smtp.hostinger.com',
  mail_port: '465',
  mail_secure: '1',
  mail_user: '',
  mail_pass: '',
  mail_from: '',
  // Zoom
  zoom_account_id: '',
  zoom_client_id: '',
  zoom_client_secret: '',
  zoom_token: '',
  zoom_token_exp: '0',
  // PayHere
  payhere_enabled: '0',
  payhere_sandbox: '1',
  payhere_merchant_id: '',
  payhere_secret: '',
  // AI (Gemini)
  ai_enabled: '0',
  gemini_api_key: '',
  gemini_model: 'gemini-flash-latest',
  gemini_tts_model: 'gemini-3.1-flash-tts-preview',
  ai_tts_enabled: '1',
  gemini_voice_a: 'Kore',
  gemini_voice_b: 'Puck',
  gemini_voice_narrator: 'Charon',
  ai_temperature: '0.9',
  ai_mark_writing: '1',
  ai_extra: '',
  ai_images_enabled: '1',
  gemini_image_model: 'gemini-3.1-flash-image',
  ai_image_style: '',
  // Cloudflare R2 file storage (off = files stay in the local /uploads folder)
  r2_enabled: '0', r2_account_id: '', r2_access_key: '', r2_secret_key: '', r2_bucket: '', r2_public_url: '',
  // Bank details for slips
  bank_details: 'Bank: ________\nAccount name: SOS Global Campus\nAccount no: ________\nBranch: ________',
  // Event channel toggles
  ev_register_sms: '1', ev_register_wa: '1', ev_register_email: '1',
  ev_payment_sms: '1', ev_payment_wa: '1', ev_payment_email: '1',
  ev_reject_sms: '1', ev_reject_wa: '0', ev_reject_email: '1',
  ev_attendance_sms: '0',
  ev_notice_sms: '0', ev_notice_wa: '0',
  // Web push
  vapid_public: '', vapid_private: '',
  // Templates
  tpl_register: 'Welcome to {institute}! Your Student ID: {student_id}. Login PIN is the one you set. ID card: {card_url}',
  tpl_payment: 'Payment received. {student_id} - {name}. {item} LKR {amount}. Receipt {receipt_no}: {receipt_url} Thank you - {institute}',
  tpl_reject: 'Your payment for {item} was not approved. Reason: {reason}. Please contact {support}. - {institute}',
  tpl_attendance: '{name} ({student_id}) attended {class} on {date}. - {institute}',
  tpl_otp: 'Your {institute} PIN reset code is {code}. Valid for 10 minutes.',
};

let cache = null;
let cacheAt = 0;

async function all() {
  if (cache && Date.now() - cacheAt < 30000) return cache;
  const rows = await db.query('SELECT k, v FROM settings');
  const s = { ...DEFAULTS };
  for (const r of rows) s[r.k] = r.v == null ? '' : r.v;
  cache = s; cacheAt = Date.now();
  return s;
}
async function get(k) { return (await all())[k]; }
async function set(obj) {
  for (const [k, v] of Object.entries(obj)) {
    await db.query('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [k, v == null ? '' : String(v)]);
  }
  cache = null;
}
function clear() { cache = null; }

module.exports = { all, get, set, clear, DEFAULTS };
