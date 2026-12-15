/*
 * Takes the screenshots of the user manual (public/assets/help/<lang>/<name>.webp) from a running
 * FINCORE with demo data, in English, Sinhala and Tamil. Platform admin pages are taken in English only.
 *
 *   node tools/capture_help.js [base-url]           (default http://127.0.0.1:8080/)
 *   env: HELP_USER / HELP_PASS (company admin, default demo.admin / Demo@1234)
 *        HELP_FIELD / HELP_FIELD_PASS (field officer for the phone pictures, default demo.officer)
 *        HELP_SUPER / HELP_SUPER_PASS (platform admin, default superadmin / Super@12345)
 *        HELP_ONLY=name1,name2 (take only these) HELP_LANGS=en,si,ta
 *
 * Needs Node with Playwright and PHP with GD (to save WEBP). Run from the fincore folder.
 */
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const os = require('os');

const BASE = (process.argv[2] || 'http://127.0.0.1:8080/').replace(/\/?$/, '/');
const U = (r) => BASE + 'index.php?r=' + r;
const ROOT = path.resolve(__dirname, '..');
const OUT = path.join(ROOT, 'public/assets/help');
const ONLY = process.env.HELP_ONLY ? process.env.HELP_ONLY.split(',') : null;
const LANGS = (process.env.HELP_LANGS || 'en,si,ta').split(',');
const USER = process.env.HELP_USER || 'demo.admin', PASS = process.env.HELP_PASS || 'Demo@1234';
const FIELD = process.env.HELP_FIELD || 'demo.officer', FIELD_PASS = process.env.HELP_FIELD_PASS || PASS;
const SUPER = process.env.HELP_SUPER || 'superadmin', SUPER_PASS = process.env.HELP_SUPER_PASS || 'Super@12345';
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'fchelp-'));

const ids = JSON.parse(execFileSync('php', [path.join(__dirname, 'help_shot_ids.php'), USER], { env: process.env }).toString());

// name: [route, highlight selector, prepare(page)]
const COMPANY = {
  dashboard: ['dashboard', '.fc-content .row'],
  topbar: ['dashboard', '.fc-topbar'],
  account: ['account', '.fc-content form'],
  'customer-new': ['customers/new', '.fc-content form'],
  customers: ['customers', '.filter-bar, form[method=get]'],
  'customer-view': ['customers/view&id=' + ids.customer, '.nav-tabs'],
  'customer-score': ['customers/view&id=' + ids.customer, '#creditScore', async (p) => {
    await p.locator('#creditScore a[data-bs-toggle=collapse]').click().catch(() => {});
    await p.waitForTimeout(600);
  }],
  'customer-docs': ['customers/view&id=' + ids.customer + '&tab=docs', '.fc-content form[enctype]'],
  'center-edit': ['centers/edit', '.fc-content form'],
  'center-view': ['centers/view&id=' + ids.center, null],
  'center-meetings': ['centers/meetings', null],
  'center-collect': ['centers/collect&id=' + ids.center, null],
  products: ['products', 'table'],
  'product-form': ['products/new', null],
  'app-new': ['applications/new&customer_id=' + ids.customer, null, async (p) => {
    const sel = p.locator('select[name=product_id]');
    const val = await sel.locator('option').evaluateAll((o) => (o.find((x) => x.value && x.value !== 'custom') || {}).value);
    if (val) await sel.selectOption(val);
    await p.fill('[name=requested_amount]', '100000').catch(() => {});
    await p.fill('[name=requested_term]', '12').catch(() => {});
    await p.locator('[name=requested_term]').press('Tab').catch(() => {});
    await p.waitForTimeout(1200);
  }],
  'app-custom': ['applications/new&customer_id=' + ids.customer, null, async (p) => {
    await p.locator('select[name=product_id]').selectOption('custom').catch(() => {});
    await p.waitForTimeout(600);
    const box = p.locator('text=Reason for custom terms').first();
    if (await box.count()) await box.scrollIntoViewIfNeeded();
  }],
  calculator: ['calculator', null, async (p) => {
    const sel = p.locator('select').first();
    const val = await sel.locator('option').evaluateAll((o) => (o.find((x) => x.value && x.value !== 'custom') || {}).value);
    if (val) await sel.selectOption(val).catch(() => {});
    const amt = p.locator('input[name=amount]'); if (await amt.count()) await amt.fill('100000');
    const go = p.locator('#cgo'); if (await go.count()) await go.click();
    await p.waitForTimeout(1200);
  }],
  'app-view': ['applications/view&id=' + (ids.app_submitted || ids.app_draft), '.nav-tabs'],
  approvals: ['applications&status=pending', 'table'],
  disburse: [ids.app_approved ? 'applications/view&id=' + ids.app_approved : null, 'form:has(button:has-text("Confirm disbursement"))', async (p) => {
    const b = p.locator('button:has-text("Confirm disbursement")'); if (await b.count()) await b.scrollIntoViewIfNeeded();
  }],
  loans: ['loans', 'table'],
  'loan-view': ['loans/view&id=' + ids.loan, '.nav-tabs'],
  'loan-statement': ['loans/statement&id=' + ids.loan, null],
  'loan-topup': ['applications/new&topup=' + ids.topup_loan, '#topupBox', async (p) => {
    await p.waitForTimeout(1500);
  }],
  'loan-settle': ['loans/settle&id=' + ids.loan, '.fc-content form'],
  pay: ['loans/pay&id=' + ids.loan, '.fc-content form'],
  receipt: ['loans/receipt&id=' + ids.receipt, null],
  reversals: ['loans/view&id=' + ids.loan + '&tab=txns', 'table'],
  'due-today': ['collections', null],
  routes: ['collections/route&id=' + ids.route, null],
  reconcile: ['collections/reconcile', null],
  'sync-log': ['collections/sync_log', null],
  recovery: ['recovery', 'table'],
  'recovery-case': ['recovery/case&id=' + ids.case, '.fc-content form'],
  coa: ['accounting', null],
  'journal-new': ['accounting/journal_new', '.fc-content form'],
  expenses: ['accounting/expenses', '.fc-content form'],
  transfer: ['accounting/transfer', '.fc-content form'],
  'trial-balance': ['accounting/trial_balance', null],
  pl: ['accounting/pl', null],
  'bank-recon': ['accounting/bank_recon', '.fc-content form'],
  periods: ['accounting/periods', null],
  reports: ['reports', null],
  'sms-settings': ['sms/settings', '.fc-content form'],
  'sms-templates': ['sms/templates', null],
  'sms-log': ['sms', null],
  branches: ['branches', null],
  'user-edit': ['users/edit&id=' + ids.user, '.fc-content form'],
  'role-edit': ['roles/edit&id=' + ids.role, null],
  settings: ['settings', '.fc-content form'],
  'company-email': ['settings/email', '.fc-content form'],
  audit: ['audit', null],
  'sav-settings': ['settings', '#savingsSettings'],
  'sav-list': ['savings', null],
  'sav-view': [ids.savings_acc ? 'savings/view&id=' + ids.savings_acc : null, '#depForm'],
  'sav-receipt': [ids.savings_txn ? 'savings/receipt&id=' + ids.savings_txn : null, null],
  'sav-product': [ids.product ? 'products/edit&id=' + ids.product : null, '#savingsBox', async (p) => { await p.locator('#savingsBox').scrollIntoViewIfNeeded().catch(() => {}); }],
  'sav-loan': [ids.savings_loan ? 'loans/view&id=' + ids.savings_loan + '&tab=terms' : null, 'dl'],
  billing: ['billing', null],
  support: ['support', null],
};
for (const k of ['customers', 'pipeline', 'disbursements', 'outstanding', 'portfolio', 'collections', 'daily', 'expected', 'arrears', 'recovery', 'reversals', 'income', 'centers', 'center_batches', 'officers', 'credit_score', 'credit_risk', 'risk_watch', 'topups', 'savings_balances', 'savings_txns']) {
  COMPANY['rep-' + k] = ['reports/view&type=' + k + '&from=2024-01-01', '.filter-bar'];
}
// Phone app screenshots (field chapter): tools/capture_app.js
const PHONE = {};
const PLATFORM = {
  'p-dashboard': ['admin', null],
  'p-tenant-new': ['admin/tenant_new', '.fc-content form'],
  'p-plans': ['admin/plans', null],
  'p-support': ['admin/support', null],
  'p-web-requests': ['admin/website&tab=requests', null],
  'p-web-shots': ['admin/website&tab=shots', null],
  'p-updates': ['admin/updates', null],
  'p-email': ['admin/email', null],
  'p-settings': ['admin/settings', null],
  'p-health': ['admin/health', null],
  'p-modules': ['admin/tenant&id=' + ids.tenant, 'form:has(#tsav)'],
  'p-cdn': ['admin/cdn', '.col-xl-6:first-child .card'],
  'p-cdn-files': ['admin/cdn', '.col-xl-6:last-child .card:nth-child(1)'],
  'p-cdn-move': ['admin/cdn', '.col-xl-6:last-child .card:nth-child(2)'],
};

const CSS = `.fc-release, .alert-dismissible { display: none !important; }
  .help-mark { outline: 3px solid #FF8013 !important; outline-offset: 3px; border-radius: 6px; }
  .fc-topbar.help-mark { outline-offset: -4px; }`;

async function login(ctx, user, pass, lang) {
  const p = await ctx.newPage();
  if (lang) await p.goto(U('lang&l=' + lang));
  await p.goto(U('login'));
  await p.fill('[name=username]', user); await p.fill('[name=password]', pass);
  await Promise.all([p.waitForNavigation(), p.press('[name=password]', 'Enter')]);
  if (p.url().includes('r=account')) throw new Error(user + ' must change the password first');
  if (lang) await p.goto(U('lang&l=' + lang)); // signing in applies the user's own language: switch again
  return p;
}

function saveWebp(png, name, lang, width) {
  const dir = path.join(OUT, lang);
  fs.mkdirSync(dir, { recursive: true });
  const out = path.join(dir, name + '.webp');
  execFileSync('php', ['-r', `
    $i = imagecreatefrompng($argv[1]); $w = imagesx($i); $h = imagesy($i); $nw = (int)$argv[3];
    if ($w > $nw) { $n = imagecreatetruecolor($nw, (int)round($h * $nw / $w)); imagecopyresampled($n, $i, 0, 0, 0, 0, $nw, imagesy($n), $w, $h); $i = $n; }
    imagewebp($i, $argv[2], 72);`, png, out, String(width)]);
  return out;
}

async function shoot(p, name, [route, mark, prep], lang, width) {
  if (ONLY && !ONLY.includes(name)) return;
  if (!route) { console.log('  skip', name, '(no record to show)'); return; }
  await p.goto(U(route), { waitUntil: 'networkidle' });
  await p.addStyleTag({ content: CSS });
  if (prep) await prep(p);
  if (mark) await p.locator(mark).first().evaluate((el) => el.classList.add('help-mark')).catch(() => {});
  await p.evaluate(() => document.fonts.ready);
  const png = path.join(TMP, name + '.png');
  await p.screenshot({ path: png });
  const f = saveWebp(png, name, lang, width);
  console.log('  ', lang, name, Math.round(fs.statSync(f).size / 1024) + ' KB');
}

(async () => {
  const b = await chromium.launch();
  for (const lang of LANGS) {
    console.log('Language', lang);
    // sign-in page (signed out)
    if (!ONLY || ONLY.includes('login')) {
      const c0 = await b.newContext({ viewport: { width: 1280, height: 800 } });
      const p0 = await c0.newPage();
      await p0.goto(U('lang&l=' + lang)); await p0.goto(U('login'), { waitUntil: 'networkidle' });
      await p0.screenshot({ path: path.join(TMP, 'login.png') }); saveWebp(path.join(TMP, 'login.png'), 'login', lang, 1100);
      await c0.close();
    }
    const ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
    const p = await login(ctx, USER, PASS, lang);
    for (const [name, def] of Object.entries(COMPANY)) await shoot(p, name, def, lang, 1100);
    await ctx.close();
    const phone = await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
    const pp = await login(phone, FIELD, FIELD_PASS, lang);
    for (const [name, def] of Object.entries(PHONE)) await shoot(pp, name, def, lang, 560);
    await phone.close();
  }
  if (LANGS.includes('en')) {
    console.log('Platform admin (English)');
    const ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
    const p = await login(ctx, SUPER, SUPER_PASS, 'en');
    for (const [name, def] of Object.entries(PLATFORM)) await shoot(p, name, def, 'en', 1100);
    await ctx.close();
  }
  await b.close();
  fs.rmSync(TMP, { recursive: true, force: true });
})().catch((e) => { console.error(e); process.exit(1); });
