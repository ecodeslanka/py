const settings = require('../../services/settings');
const sms = require('../../services/sms');
const wa = require('../../services/whatsapp');
const email = require('../../services/email');
const zoom = require('../../services/zoom');
const storage = require('../../services/storage');
const { uploads, url } = require('../../middleware/upload');

const SECRET_KEYS = ['gemini_api_key', 'sms_password', 'sms_url_key', 'wa_token', 'wa_ecodes_key', 'mail_pass', 'zoom_client_secret', 'payhere_secret', 'r2_secret_key'];
const CHECKBOXES = ['sms_enabled', 'wa_enabled', 'mail_enabled', 'mail_secure', 'payhere_enabled', 'payhere_sandbox',
  'ev_register_sms', 'ev_register_wa', 'ev_register_email', 'ev_payment_sms', 'ev_payment_wa', 'ev_payment_email',
  'ev_reject_sms', 'ev_reject_wa', 'ev_reject_email', 'ev_attendance_sms', 'ai_enabled', 'ai_tts_enabled', 'ai_mark_writing', 'ai_images_enabled', 'r2_enabled', 'reg_enabled', 'cashier_auto_approve'];
const TAB_FIELDS = {
  general: ['institute_name', 'tagline', 'mobile', 'support_mobile', 'email', 'address', 'website', 'app_url', 'reg_enabled', 'reg_closed_msg'],
  fees: ['default_due_day', 'online_prefix', 'id_digits', 'cashier_auto_approve', 'bank_details', 'payhere_enabled', 'payhere_sandbox', 'payhere_merchant_id', 'payhere_secret'],
  sms: ['sms_enabled', 'sms_mode', 'sms_username', 'sms_password', 'sms_mask', 'sms_url_key'],
  whatsapp: ['wa_enabled', 'wa_provider', 'wa_ecodes_key', 'wa_ecodes_base', 'wa_gap_sec', 'wa_daily_limit', 'wa_phone_id', 'wa_token', 'wa_custom_url', 'wa_custom_method', 'wa_custom_body'],
  email: ['mail_enabled', 'mail_host', 'mail_port', 'mail_secure', 'mail_user', 'mail_pass', 'mail_from'],
  zoom: ['zoom_account_id', 'zoom_client_id', 'zoom_client_secret'],
  ai: ['ai_enabled', 'gemini_api_key', 'gemini_model', 'gemini_tts_model', 'ai_tts_enabled', 'gemini_voice_a', 'gemini_voice_b', 'gemini_voice_narrator', 'ai_temperature', 'ai_mark_writing', 'ai_extra', 'ai_images_enabled', 'gemini_image_model', 'ai_image_style'],
  legal: ['legal_name', 'dpo_name', 'dpo_email', 'dpo_phone', 'retention_years', 'breach_hours', 'legal_effective'],
  storage: ['r2_enabled', 'r2_account_id', 'r2_access_key', 'r2_secret_key', 'r2_bucket', 'r2_public_url'],
  alerts: ['ev_register_sms', 'ev_register_wa', 'ev_register_email', 'ev_payment_sms', 'ev_payment_wa', 'ev_payment_email', 'ev_reject_sms', 'ev_reject_wa', 'ev_reject_email', 'ev_attendance_sms', 'tpl_register', 'tpl_payment', 'tpl_reject', 'tpl_attendance', 'tpl_otp'],
};

module.exports = (router, can) => {
  router.get('/settings', can('settings.manage'), async (req, res) => {
    const tab = TAB_FIELDS[req.query.tab] ? req.query.tab : 'general';
    const waq = tab === 'whatsapp' ? await wa.queueStats().catch(() => null) : null;
    res.render('admin/settings', { title: 'Settings', tab, SECRET_KEYS, waq, VOICES: require('../../services/gemini').VOICES });
  });

  router.post('/settings', can('settings.manage'), uploads.brand.single('logo_file'), async (req, res) => {
    const tab = TAB_FIELDS[req.body.tab] ? req.body.tab : 'general';
    const out = {};
    for (const k of TAB_FIELDS[tab]) {
      if (CHECKBOXES.includes(k)) { out[k] = req.body[k] === '1' ? '1' : '0'; continue; }
      if (req.body[k] === undefined) continue;
      if (SECRET_KEYS.includes(k) && req.body[k] === '••••••••') continue; // unchanged
      out[k] = String(req.body[k]).trim();
    }
    if (tab === 'general' && req.file) out.logo = url('brand', req.file);
    if (tab === 'general' && req.body.reset_logo === '1') out.logo = '/img/logo-white.png';
    if (tab === 'sms') { out.sms_token = ''; out.sms_token_exp = '0'; }
    if (tab === 'zoom') { out.zoom_token = ''; out.zoom_token_exp = '0'; }
    if (tab === 'ai' && out.ai_temperature !== undefined) out.ai_temperature = String(Math.min(1.5, Math.max(0, Number(out.ai_temperature) || 0.9)));
    if (tab === 'storage') {
      if (out.r2_public_url) out.r2_public_url = out.r2_public_url.replace(/\/+$/, '');
      if (out.r2_account_id) out.r2_account_id = out.r2_account_id.replace(/^https?:\/\//, '').replace(/\.r2\.cloudflarestorage\.com.*$/, '');
    }
    if (tab === 'fees') out.online_prefix = (out.online_prefix || 'ON').toUpperCase().replace(/[^A-Z0-9]/g, '') || 'ON';
    await settings.set(out);
    if (tab === 'storage' && out.r2_enabled === '1' && !(await storage.active())) req.flash('error', 'Cloudflare storage is ON but some fields are empty, so files are still saved on this server. Fill in every field.');
    else req.flash('success', 'Settings saved');
    res.redirect('/admin/settings?tab=' + tab);
  });

  router.post('/settings/test/:what', can('settings.manage'), async (req, res) => {
    let r = { ok: false, message: 'Unknown test' };
    const to = req.body.to;
    try {
      if (req.params.what === 'sms') r = await sms.send(to, `Test SMS from ${res.locals.S.institute_name} ✔`, { force: true });
      if (req.params.what === 'whatsapp') r = await wa.send(to, `Hi, this is a test message from ${res.locals.S.institute_name}. WhatsApp is connected ✔`, { force: true, now: true });
      if (req.params.what === 'wa_status') { const x = await wa.ecodesStatus(); r = { ok: true, message: `Status: ${x.status} · Usage: ${x.usage}` }; }
      if (req.params.what === 'email') r = await email.send(to, 'Test email', '<p>Your email settings are working ✔</p>', { force: true });
      if (req.params.what === 'storage') r = { ok: true, message: await storage.test() };
      if (req.params.what === 'zoom') { const m = await zoom.createMeeting({ topic: 'SOS Campus API test' }); r = { ok: true, message: 'Zoom connected. Test meeting: ' + m.join_url }; }
    } catch (e) { r = { ok: false, message: e.message }; }
    req.flash(r.ok ? 'success' : 'error', `${req.params.what.toUpperCase()} test: ${r.message}`);
    res.redirect('/admin/settings?tab=' + (['whatsapp', 'wa_status'].includes(req.params.what) ? 'whatsapp' : req.params.what));
  });
};
