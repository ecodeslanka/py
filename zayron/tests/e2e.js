// Full test in a real browser: platform + customer site + stand-in for the Claude API.
// DB_NAME=<empty test db> DB_USER=.. DB_PASS=.. node tests/e2e.js      (needs PHP, unzip and Playwright)
const { chromium } = require('playwright'), fs = require('fs'), os = require('os'), path = require('path'), http = require('http');
const { spawn, execFile, execFileSync } = require('child_process'), { promisify } = require('util');
// SRC and BASE test a copy inside a subfolder, for example SRC=/x/zayron BASE=/zayron
const BASE = process.env.BASE || '', src = process.env.SRC || path.dirname(__dirname), W = fs.mkdtempSync(os.tmpdir() + '/zy'), shop = W + '/shop', P = 'http://127.0.0.1:8098' + BASE, S = 'http://127.0.0.1:8097';
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36';
let n = 0, bad = 0;
const ok = (name, cond, got) => { n++; if (!cond) { bad++; console.log('FAIL', name, got === undefined ? '' : String(got).slice(0, 300)); } };
const sleep = ms => new Promise(r => setTimeout(r, ms));
fs.writeFileSync(W + '/config.php', `<?php return ['base_url'=>'${P}','db_host'=>'127.0.0.1','db_name'=>'${process.env.DB_NAME}','db_user'=>'${process.env.DB_USER}','db_pass'=>'${process.env.DB_PASS}',
'setup_key'=>'setup-key-for-tests','app_secret'=>'${'s'.repeat(40)}','ai_api_key'=>'test-key','ai_base_url'=>'http://127.0.0.1:8096','language'=>'en','trusted_proxies'=>['127.0.0.1'],'allow_private_targets'=>true];`);
const env = { ...process.env, ZAYRON_CONFIG: W + '/config.php', PHP_CLI_SERVER_WORKERS: '6' };
const log = fs.openSync(W + '/log', 'a');
const php = (port, dir) => spawn('php', ['-d', 'opcache.enable=0', '-d', 'upload_max_filesize=64M', '-d', 'post_max_size=64M', '-d', 'sendmail_path=cat >> ' + W + '/mail', '-S', '127.0.0.1:' + port, '-t', dir], { env, stdio: ['ignore', log, log], detached: true });
const rows = (q, ...a) => JSON.parse(execFileSync('php', ['-r', `require '${src}/app/bootstrap.php'; Zayron\\App::boot(); echo json_encode(Zayron\\App::$db->all($argv[1], array_slice($argv, 2)));`, '--', q, ...a], { env }).toString());

// Stand-in for the Claude API: answers in the shape the request's schema asks for.
const asked = []; let aiMode = 'ok';
const ai = http.createServer((q, r) => { let b = ''; q.on('data', d => b += d).on('end', () => {
  const j = JSON.parse(b); asked.push({ url: q.url, headers: q.headers, body: j });
  const props = Object.keys(j.output_config.format.schema.properties), data = j.messages[0].content;
  const out = props.includes('items') ? { items: JSON.parse(data.split('<data>\n')[1].split('\n</data>')[0]).map(x => ({ id: x.id, verdict: x.value.includes('EVIL') ? 'attack' : 'normal', reason: 'test' })) }
    : props.includes('patterns') ? { summary: 'AI-ATTACK-SUMMARY <b>', risk: 'high', patterns: [{ title: 'Campaign', explanation: 'x' }], blocks: [{ ip: '8.2.2.2', reason: 'hostile' }, { ip: '1.2.3.4', reason: 'invented' }], false_positives: [], advice: ['Keep going'] }
    : { summary: 'AI-SITE-SUMMARY', risk: 'medium', actions: [{ title: 'Add HTTPS', why: 'w', steps: 's', priority: 'now' }], page_threats: [] };
  r.setHeader('content-type', 'application/json');
  r.end(JSON.stringify({ id: 'msg_1', type: 'message', role: 'assistant', model: j.model, content: aiMode === 'refuse' ? [] : [{ type: 'text', text: JSON.stringify(out) }],
    stop_reason: aiMode === 'refuse' ? 'refusal' : 'end_turn', stop_sequence: null, usage: { input_tokens: 1, output_tokens: 1 } }));
}); }).listen(8096);

fs.mkdirSync(shop + '/uploads', { recursive: true });
const home = (head, tail = '') => fs.writeFileSync(shop + '/index.php', `<?php if (is_file(__DIR__.'/zayron/agent.php')) require_once __DIR__ . '/zayron/agent.php';
if (isset($_POST['contact'])) { exit(!zayron_robot_ok() ? 'ROBOT' : (zayron_is_spam() ? 'SPAM' : 'SENT')); } ?>
<!doctype html><html lang="en"><head><title>Shop</title>${head}</head><body><h1>SHOP OK</h1><form method="post"><input name="contact" value="hello"><?php if (function_exists('zayron') && zayron()) echo zayron_robot_widget(), zayron_form_fields(); ?><button id="send">Send</button></form>${tail}</body></html>`);
home('');
const servers = [php(8098, BASE ? path.dirname(src) : src), php(8097, shop)];
const hit = async (ip, url, o = {}) => { const r = await fetch(S + url, { redirect: 'manual', ...o, headers: { 'X-Forwarded-For': ip, 'User-Agent': 'Mozilla/5.0 Test', ...o.headers } }); return { s: r.status, t: await r.text() }; };

// Make the connector sync now instead of after its normal minute.
const syncNow = async () => { const f = shop + '/zayron/storage/state.php'; fs.writeFileSync(f, fs.readFileSync(f, 'utf8').replace(/"tried":\d+/, '"tried":0')); await hit('8.1.1.1', '/'); await sleep(500); };

setTimeout(() => { console.log('STOPPED: took too long'); servers.forEach(x => process.kill(-x.pid)); process.exit(1); }, 100000).unref();

(async () => {
  await sleep(800);
  const browser = await chromium.launch(), ctx = await browser.newContext({ viewport: { width: 1280, height: 860 }, userAgent: UA, deviceScaleFactor: +process.env.SCALE || 1 }), page = await ctx.newPage();
  ctx.setDefaultTimeout(15000);
  const errors = [];
  page.on('pageerror', e => errors.push(e.message)); page.on('console', m => m.type() === 'error' && !/40[34]|503/.test(m.text()) && errors.push(m.text()));
  const shot = async name => { if (process.env.SHOTS) await page.screenshot({ path: `${process.env.SHOTS}/${name}.png` }); };
  const has = async t => (await page.content()).includes(t);
  const human = p => p.evaluate(() => Object.defineProperty(Navigator.prototype, 'webdriver', { get: () => false, configurable: true }));
  try {
    await page.goto(P + '/install.php');
    await page.fill('[name=key]', 'setup-key-for-tests'); await page.fill('[name=name]', 'Owner'); await page.fill('[name=email]', 'owner@example.com'); await page.fill('[name=pass]', 'owner-password-1'); await page.click('button');
    ok('install', await has('Done. Now delete'));
    // register with robot check
    await page.goto(P + '/index.php'); await shot('home');
    await page.goto(P + '/index.php?p=register');
    const reg = async () => { await page.fill('[name=name]', 'Nimal'); await page.fill('[name=email]', 'nimal@example.com'); await page.fill('[name=pass]', 'nimal-password-1'); };
    await reg(); await page.click('button.wide'); ok('robot check is required', await has('Please tick the robot check'));
    await human(page); await reg(); await page.waitForTimeout(400); await page.mouse.move(200, 200); await page.mouse.move(400, 300);
    await page.click('.zayron-robot button'); await page.waitForSelector('.zayron-robot button.ok'); await shot('register');
    await page.click('button.wide'); ok('registered', await has('Welcome!'));
    // add + verify
    await page.fill('[name=domain]', 'localhost'); await page.click('main form button'); ok('bad domain refused', await has('Enter a domain name'));
    await page.fill('[name=domain]', S); await page.click('main form button'); ok('site added', await has('Prove that this website is yours')); await shot('verify');
    const id = new URL(page.url()).searchParams.get('id'), go = t => page.goto(`${P}/index.php?p=site&id=${id}&t=${t}`);
    const verify = async i => { await page.click(`.three section:nth-child(${i}) form button`); await page.waitForSelector('.notice'); };
    await verify(1); ok('not verified without code', await has('could not find the code'));
    const token = (await page.textContent('.three pre')).match(/content="(\w+)"/)[1], pub = rows('SELECT public_id FROM {sites}')[0].public_id;
    ok('badge hidden before verification', (await fetch(`${P}/api.php?a=badge&site=${pub}`)).status === 404);
    ok('public page before verification', (await fetch(`${P}/site.php?id=${pub}`)).status === 404);
    home(`<!-- <meta name="zayron-verify" content="${token}"> -->`);
    await go('connect'); await verify(1); ok('commented-out tag refused', await has('could not find the code'));
    fs.writeFileSync(`${shop}/zayron-${token}.txt`, 'zayron-verify=' + token);
    await go('connect'); await verify(2); ok('verified by file', await has('Website verified!'), await page.textContent('main'));
    home(`<meta name="zayron-verify" content="${token}">`, `<script src="${P}/badge.js" data-site="${pub}" data-position="right" async></script>`);
    // connector
    const [dl] = await Promise.all([page.waitForEvent('download'), page.click('.steps.list form button')]);
    await dl.saveAs(W + '/c.zip'); execFileSync('unzip', ['-q', W + '/c.zip', '-d', shop]);
    await go('connect'); await page.click('details summary'); await page.fill('[name=trusted_proxies]', '127.0.0.1'); await page.fill('[name=exclude_paths]', '/index.php/editor/'); await page.check('[name=ai_review]');
    await page.click('form:has([name=trusted_proxies]) button'); ok('settings saved', await has('Saved.'));
    ok('site works with connector', (await hit('8.1.1.1', '/')).t.includes('SHOP OK'));
    // attacks
    const st = async (name, want, ip, url, o) => { const r = await hit(ip, url, o); ok(name, r.s === want, r.s + ' ' + r.t); };
    const form = b => ({ method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: b });
    await st('sql injection', 403, '8.1.1.2', "/?id=1%27%20OR%20%271%27=%271");
    await st('xss in JSON', 403, '8.1.1.3', '/', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{"a":{"b":"<script>x</script>"}}' });
    await st('attack tool', 403, '8.1.1.4', '/', { headers: { 'User-Agent': 'sqlmap/1.8' } });
    await st('secret file probe', 403, '8.1.1.5', '/index.php/.env');
    await st('excluded path', 200, '8.1.1.6', '/index.php/editor/', form('c=<script>x</script>'));
    const fd = new FormData(); fd.append('f', new Blob(['MZ']), 'shell.php.jpg'); await st('bad upload', 403, '8.1.1.7', '/', { method: 'POST', body: fd });
    await st('spam', 403, '8.1.1.8', '/', form('m=online casino, casino bonus http://x.y'));
    ok('form without robot check', (await hit('8.1.1.9', '/', form('contact=1'))).t === 'ROBOT');
    await st('normal post', 200, '8.1.1.1', '/', form("m=O'Brien says hello"));
    await st('unclear request passes', 200, '8.1.1.10', '/?q=' + encodeURIComponent('EVIL {x} | concat nimal@example.com 0771234567'));
    for (let i = 0; i < 3; i++) await hit('8.2.2.2', '/?q=%3Cscript%3E');
    await syncNow();
    await st('attacker is banned', 403, '8.2.2.2', '/'); await st('others are not', 200, '8.2.2.3', '/');
    const ev = rows('SELECT type, COUNT(*) n FROM {events} GROUP BY type').map(r => r.type); ok('events arrived', ['sqli', 'xss', 'scanner', 'probe', 'upload', 'spam'].every(t => ev.includes(t)), ev);
    const rv = rows('SELECT sample FROM {review}'); ok('unclear request queued without personal data', rv.length === 1 && /\[email\].*\[number\]/.test(rv[0].sample), JSON.stringify(rv));
    // wrong keys
    const sync = k => fetch(P + '/api.php?a=sync', { method: 'POST', body: '{}', headers: k ? { 'X-Zayron-Key': k } : {} });
    ok('api needs key', (await sync()).status === 401); ok('api refuses wrong key', (await sync(pub + '.' + 'a'.repeat(64))).status === 401);
    ok('robot check refuses other websites', (await fetch(`${P}/api.php?a=challenge&site=${pub}`, { headers: { Origin: 'https://evil.com' } })).status === 403);
    ok('connector state is not readable', (await hit('8.1.1.1', '/zayron/storage/state.php')).t === '');
    // dashboard
    await go('overview'); ok('status protected', await has('>Protected<')); ok('chart', await page.locator('path.s-attack').count() > 0);
    await page.hover('.hit >> nth=13'); ok('tooltip', (await page.textContent('.tip')).includes('Attacks')); await shot('overview');
    const analyse = async () => { await go('attacks'); await page.click('.ai button.slow'); await page.waitForSelector('.notice'); };
    await analyse(); ok('ai attack report', await has('AI-ATTACK-SUMMARY &lt;b&gt;'), await page.textContent('main')); ok('invented IP is dropped', !(await has('1.2.3.4'))); await shot('attacks');
    const a0 = asked[0]; ok('ai request', a0 && a0.body.model === 'claude-opus-5-6' && a0.body.fallbacks === 'default' && a0.body.output_config.effort === 'medium' && /fallback/.test(a0.headers['anthropic-beta']), a0 && JSON.stringify(a0.body).slice(0, 300));
    await page.click('.ai .danger'); ok('ai block applied', await has('Saved.')); ok('ai rule', rows("SELECT id FROM {ip_rules} WHERE source='ai' AND cidr='8.2.2.2'").length === 1);
    aiMode = 'refuse'; await analyse(); ok('ai refusal handled', await has('gave no usable answer')); aiMode = 'ok';
    const cron = (await promisify(execFile)('php', [src + '/cron.php'], { env, timeout: 30000 })).stdout; // async: the AI stand-in runs in this process ok('cron ai review', /1 attack/.test(cron), cron); ok('ai event', rows("SELECT id FROM {events} WHERE type='ai' AND ip='8.1.1.10'").length === 1);
    fs.writeFileSync(shop + '/.env', 'APP_KEY=abc\nDB_PASSWORD=x');
    await go('check'); await page.click('button.slow'); await page.waitForSelector('.notice'); ok('site check + ai report', await has('AI-SITE-SUMMARY') && await has('/.env'), await page.textContent('main')); await shot('check');
    await go('ips'); await page.fill('[name=ip]', '9.9.9.0/24'); await page.fill('[name=reason]', '<b>x'); await page.click('form:has([name=reason]) >> text=Save'); ok('manual rule, escaped', await has('9.9.9.0/24') && await has('&lt;b&gt;x'));
    await page.fill('[name=ip]', '127.0.0.1'); await page.click('form:has([name=reason]) >> text=Save'); ok('own IP protected', await has('your own IP'));
    // file scan
    const scan = () => execFileSync('php', [shop + '/zayron/scan.php'], { env }).toString();
    const s1 = scan(); ok('first scan clean', /findings: 0/.test(s1), s1); fs.writeFileSync(shop + '/uploads/a.php', '<?php eval($_POST["x"]);'); scan();
    await go('files'); ok('web shell found', await has('uploads/a.php') && await has('runs-visitor-input')); await shot('files');
    ok('email about web shell', fs.existsSync(W + '/mail') && fs.readFileSync(W + '/mail', 'utf8').includes('nimal@example.com'));
    // robots + under attack
    await go('robots'); await shot('robots'); await page.check('[name=under_attack]'); await page.check('[name=block_ai_bots]'); await page.click('form:has([name=under_attack]) button');
    await syncNow();
    await st('under attack: no JavaScript', 503, '8.4.4.4', '/'); await st('ai crawler', 403, '8.4.4.5', '/', { headers: { 'User-Agent': 'Mozilla/5.0 GPTBot/1.2' } });
    const v = await ctx.newPage(); v.on('pageerror', e => errors.push(e.message)); await v.goto(S + '/'); await v.waitForSelector('text=SHOP OK'); ok('under attack: browser passes', true);
    // badge + robot check on the customer's site
    await v.waitForFunction(() => [...document.body.children].some(e => e.shadowRoot && e.shadowRoot.querySelector('a[target]')));
    const badge = await v.evaluate(() => { const a = [...document.body.children].map(e => e.shadowRoot && e.shadowRoot.querySelector('a[target]')).find(Boolean); return { t: a.textContent, h: a.href }; });
    ok('badge', badge.t === 'Secured by' && badge.h === `${P}/site.php?id=${pub}`, JSON.stringify(badge));
    await v.waitForTimeout(500); await v.mouse.move(100, 100); await v.mouse.move(150, 120); await v.click('.zayron-robot button'); await v.waitForSelector('.zayron-robot button.bad'); ok('automated browser fails robot check', true);
    await human(v); await v.click('.zayron-robot button'); await v.waitForSelector('.zayron-robot button.ok'); if (process.env.SHOTS) await v.screenshot({ path: process.env.SHOTS + '/shop.png' });
    const tok = await v.inputValue('[name=zayron-robot]'); await sleep(2200); await v.click('#send'); ok('form accepted', (await v.textContent('body')).trim() === 'SENT', await v.textContent('body'));
    const key = fs.readFileSync(shop + '/zayron/config.php', 'utf8').match(/'key' => '([^']+)/)[1];
    ok('pass works only once', (await (await fetch(P + '/api.php?a=siteverify', { method: 'POST', headers: { 'X-Zayron-Key': key }, body: JSON.stringify({ token: tok }) })).json()).success === false);
    // public page
    await page.goto(`${P}/site.php?id=${pub}&lang=si`); ok('public page', await has('ZAYRON මගින් ආරක්ෂිතයි')); ok('public page hides weaknesses', !(await has('.env')) && !(await has('a.php'))); await shot('public');
    await go('badge'); await shot('badge');
    // other accounts
    const p2 = await (await browser.newContext()).newPage(), login = async (p, e, w) => { await p.goto(P + '/index.php?p=login'); await p.fill('[name=email]', e); await p.fill('[name=pass]', w); await p.click('button.wide'); };
    await login(p2, 'owner@example.com', 'wrong-password'); ok('wrong password', (await p2.content()).includes('Wrong email'));
    await login(p2, 'owner@example.com', 'owner-password-1'); await p2.goto(`${P}/index.php?p=site&id=${id}&t=ips`); ok('no access to other accounts', p2.url().endsWith('p=sites'), p2.url());
    await p2.goto(P + '/index.php?p=admin'); ok('admin list', (await p2.content()).includes('nimal@example.com')); await page.goto(P + '/index.php?p=admin'); ok('admin is admin-only', page.url().endsWith('p=sites'));
    ok('update page is admin-only', (await page.goto(P + '/index.php?p=update'), page.url().endsWith('p=sites')));
    if (process.env.SRC && process.env.UPDATE_ZIP) { // replaces files, so only on a copy
      const up = async (zip, w) => { await p2.goto(P + '/index.php?p=update'); await p2.setInputFiles('[name=zip]', zip); await p2.fill('form:has([value=update]) [name=old]', w); await p2.click('form:has([value=update]) button'); await p2.waitForSelector('.notice[role=status]'); return p2.textContent('.notice[role=status]'); };
      let r = await up(process.env.UPDATE_ZIP, 'wrong-password'); ok('update needs password', /wrong/.test(r), r);
      r = await up(W + '/c.zip', 'owner-password-1'); ok('other zip refused', /not a complete/.test(r), r);
      r = await up(process.env.UPDATE_ZIP, 'owner-password-1'); ok('updated by zip', /Updated to version 9\.9\.9/.test(r), r); ok('new version shown', (await p2.content()).includes('<b>9.9.9</b>')); if (process.env.SHOTS) await p2.screenshot({ path: process.env.SHOTS + '/update.png', fullPage: true });
      ok('config kept, migrated', fs.readFileSync(src + '/config.php', 'utf8').includes('KEEP-ME') && !fs.existsSync(src + '/app/storage/migrate') && fs.existsSync(src + '/app/New.php'));
      await p2.fill('form:has([value=rollback]) [name=old]', 'owner-password-1'); await p2.click('form:has([value=rollback]) button'); await p2.waitForSelector('.notice[role=status]'); ok('went back', !(await p2.content()).includes('9.9.9') && !fs.existsSync(src + '/app/New.php'), await p2.textContent('main'));
    }
    // CSRF, new key, reset, delete
    await page.request.post(`${P}/index.php?p=site&id=${id}&t=ips`, { form: { do: 'rule', ip: '7.7.7.7', action: 'block', csrf: 'x' } }); ok('csrf', rows("SELECT id FROM {ip_rules} WHERE cidr='7.7.7.7'").length === 0);
    ok('key works', (await sync(key)).status === 200); await go('connect'); await page.click('form:has([value=newkey]) button'); await page.waitForSelector('.notice'); ok('old key stops', (await sync(key)).status === 401);
    await page.goto(P + '/index.php?p=sites&lang=si'); await shot('sites');
    const p3 = await (await browser.newContext()).newPage(); await p3.goto(P + '/index.php?p=forgot'); await p3.fill('[name=email]', 'nimal@example.com'); await p3.click('button.wide');
    await sleep(300); const m = fs.readFileSync(W + '/mail', 'utf8').match(/index\.php\?p=reset&u=\d+&k=\w+/); await p3.goto(P + '/' + m[0]); await p3.fill('[name=pass]', 'new-password-22'); await p3.click('button.wide'); ok('password reset', (await p3.content()).includes('Password changed'));
    await page.goto(P + '/index.php?p=sites'); ok('reset ends old sessions', page.url().includes('p=login'));
    await login(page, 'nimal@example.com', 'new-password-22'); await page.setViewportSize({ width: 390, height: 800 }); await go('overview'); await shot('phone');
    ok('no sideways scroll on phones', await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), await page.evaluate(() => document.documentElement.scrollWidth));
    await go('connect'); await page.fill('[name=confirm]', '127.0.0.1:8097'); await page.click('form:has([name=confirm]) button'); ok('site deleted', rows('SELECT id FROM {sites}').length === 0 && rows('SELECT id FROM {events}').length === 0);
    // special: without verification, admin only
    await page.goto(P + '/index.php?p=sites'); ok('customers do not see the special option', await page.locator('[name=skip]').count() === 0);
    await page.evaluate(() => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'skip'; i.value = '1'; document.querySelector('main form').append(i); });
    await page.fill('[name=domain]', 'pending.example'); await page.click('main form button');
    const site = d => rows('SELECT * FROM {sites} WHERE domain = ?', d)[0]; ok('customer cannot skip verification', site('pending.example').verified_at === null);
    const csrf = await page.locator('[name=csrf]').first().inputValue(), pid = site('pending.example').id;
    await page.request.post(P + '/index.php?p=admin', { form: { do: 'approve', site: pid, csrf } }); ok('customer cannot approve', site('pending.example').verified_at === null);
    await p2.goto(P + '/index.php?p=sites'); await p2.fill('[name=domain]', 'special.example'); await p2.check('[name=skip]'); await p2.click('main form button');
    ok('admin adds without verification', (await p2.content()).includes('Added without verification') && site('special.example').verify_method === 'admin', await p2.textContent('main'));
    await p2.goto(P + '/index.php?p=admin'); await p2.click('text=Approve without verification'); ok('admin approves customer site', site('pending.example').verify_method === 'admin'); if (process.env.SHOTS) await p2.screenshot({ path: process.env.SHOTS + '/admin.png', fullPage: true });
    const pp = await (await fetch(`${P}/site.php?id=${site('pending.example').public_id}&lang=en`)).text(); ok('public page is honest', pp.includes('Approved by the ZAYRON team') && !pp.includes('owner verified') && !pp.includes('Verified'));
    rows('UPDATE {sites} SET verify_checked = 1, verify_fails = 2, last_check = ?', String(Math.floor(Date.now() / 1000))); await promisify(execFile)('php', [src + '/cron.php'], { env, timeout: 30000 }); ok('approval survives daily check', site('pending.example').verified_at !== null);
    await p2.goto(P + '/index.php?p=sites'); await p2.fill('[name=domain]', 'pending.example'); await p2.check('[name=skip]'); await p2.click('main form button'); ok('domain of another account needs proof', rows("SELECT id FROM {sites} WHERE domain = 'pending.example' AND verified_at IS NOT NULL").length === 1 && (await p2.content()).includes('Another account'));
    await p2.goto(P + '/index.php?p=admin'); await p2.click('tr:has-text("nimal@example.com") >> text=Cancel approval'); ok('approval cancelled', rows('SELECT verified_at FROM {sites} WHERE id = ?', String(pid))[0].verified_at === null);
    ok('shop still works without ZAYRON', (await hit('8.1.1.1', '/', { headers: { Cookie: 'x=1' } })).s < 504);
  } catch (e) { bad++; console.log('STOPPED', e.message.slice(0, 600), page.url()); await shot('stopped'); }
  ok('no script errors', errors.length === 0, errors.join(' | '));
  const L = fs.readFileSync(W + '/log', 'utf8').split('\n').filter(l => /PHP (Warning|Fatal|Notice|Deprecated)|not checked|NOT PROTECTING|zayron api:/.test(l)); ok('no PHP errors', L.length === 0, L.slice(0, 4).join('\n'));
  await browser.close(); ai.close(); servers.forEach(s => process.kill(-s.pid));
  console.log(`${n - bad} of ${n} passed. Files: ${W}`); process.exit(bad ? 1 : 0);
})();
