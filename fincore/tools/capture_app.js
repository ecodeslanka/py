/* Re-takes the FINCORE Field app screenshots used in the user manual (field chapter), in
   English, Sinhala and Tamil. Nothing is saved in the app: sheets are opened and closed.
   Run with the dev server on 127.0.0.1:8080 and the demo data loaded:
     node tools/capture_app.js            (all languages)   node tools/capture_app.js si
   Map tiles are left blank when the internet cannot be reached. */
const { chromium } = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');

const BASE = process.env.FC_BASE || 'http://127.0.0.1:8080/';
const USER = process.env.FC_FIELD || 'demo.officer';
const PASS = process.env.FC_FIELD_PASS || 'Demo@1234';
const LANGS = process.argv[2] ? [process.argv[2]] : ['en', 'si', 'ta'];
const OUT = path.join(__dirname, '..', 'public', 'assets', 'help');
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'fcapp-'));

function save(png, name, lang) {
  fs.mkdirSync(path.join(OUT, lang), { recursive: true });
  const out = path.join(OUT, lang, name + '.webp');
  execFileSync('php', ['-r', `
    $i = imagecreatefrompng($argv[1]); $w = imagesx($i); $h = imagesy($i); $nw = 560;
    $n = imagecreatetruecolor($nw, (int)round($h * $nw / $w)); imagecopyresampled($n, $i, 0, 0, 0, 0, $nw, imagesy($n), $w, $h);
    imagewebp($n, $argv[2], 72);`, png, out]);
  console.log('  ', lang, name, Math.round(fs.statSync(out).size / 1024) + ' KB');
}

(async () => {
  const b = await chromium.launch();
  for (const lang of LANGS) {
    const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true,
      geolocation: { latitude: 7.4863, longitude: 80.3623, accuracy: 9 }, permissions: ['geolocation'] });
    // a stand-in for Web Bluetooth so the printer settings look as they do on an Android phone
    await ctx.addInitScript(() => { if (!navigator.bluetooth) Object.defineProperty(navigator, 'bluetooth', { value: { requestDevice: () => Promise.reject(new Error('none')) } }); });
    const p = await ctx.newPage();
    p.on('dialog', (d) => d.dismiss());
    const shot = async (name) => { await p.addStyleTag({ content: '#toast{display:none!important}' }).catch(() => {}); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(400); const f = path.join(TMP, name + '.png'); await p.screenshot({ path: f }); save(f, name, lang); };
    const close = async () => { await p.goBack().catch(() => {}); await p.waitForTimeout(500); };
    await p.goto(BASE + 'app/'); await p.waitForSelector('#lf');
    await p.click(`.langs button[data-l=${lang}]`); await p.waitForTimeout(300);
    await p.fill('[name=u]', USER); await p.fill('[name=p]', PASS);
    await p.click('#lbtn'); await p.waitForSelector('.hero'); await p.waitForTimeout(1500);
    await p.addStyleTag({ content: '#toast{display:none!important}' });
    await shot('field');
    await p.goto(BASE + 'app/#collect'); await p.waitForSelector('[data-act=collect]');
    await p.click('[data-act=collect] >> nth=0'); await p.waitForSelector('.sheet'); await shot('field-collect'); await close();
    await p.goto(BASE + 'app/#centers'); await p.waitForSelector('[data-act=center]');
    await p.click('[data-act=center] >> nth=0'); await p.waitForSelector('#csave'); await p.click('[data-c=fill]'); await shot('field-center'); await close();
    await p.goto(BASE + 'app/#customers'); await p.waitForSelector('#view .item');
    await p.click('#view a.item >> nth=0'); await p.waitForSelector('.acts'); await shot('field-customer');
    await p.goto(BASE + 'app/#home'); await p.waitForSelector('.hero');
    await p.click('[data-act=register] >> nth=0'); await p.waitForSelector('.sheet'); await p.waitForTimeout(1500); await shot('field-register'); await close();
    await p.goto(BASE + 'app/#sync'); await p.waitForTimeout(600); await shot('field-sync');
    await p.evaluate(() => { const c = document.querySelector('#pauto').closest('.card'); c.previousElementSibling.scrollIntoView(); (document.scrollingElement || document.documentElement).scrollTop -= 130; });
    await shot('field-print');
    await ctx.close();
  }
  await b.close();
  fs.rmSync(TMP, { recursive: true, force: true });
})();
