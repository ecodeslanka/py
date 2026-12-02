/**
 * SOS Global Campus — entry file for Hostinger (Node.js Web App → Entry file: app.js)
 * Starts the real server (src/server.js). If anything fails while starting, it shows the
 * real error in the browser instead of a blank "503 Service Unavailable".
 */
const http = require('http');
const PORT = process.env.PORT || 3000;
const startErrors = [];

function log(...a) { console.error('[SOS]', ...a); }
process.on('unhandledRejection', (e) => { log('Unhandled rejection:', e && e.stack || e); });
process.on('uncaughtException', (e) => { log('Uncaught exception:', e && e.stack || e); startErrors.push(e); });

const major = Number(process.versions.node.split('.')[0]);
if (major < 18) {
  startErrors.push(new Error(`Node.js ${process.versions.node} is too old. In hPanel choose Node.js 20 or 22, then redeploy.`));
} else {
  try {
    require('./src/server');
  } catch (e) {
    log('Startup failed:', e.stack || e);
    startErrors.push(e);
  }
}

if (startErrors.length) {
  // Fallback server: explains what went wrong
  const esc = (s) => String(s).replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
  http.createServer((req, res) => {
    res.writeHead(500, { 'Content-Type': 'text/html; charset=utf-8' });
    res.end(`<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Startup error</title>
      <body style="font-family:system-ui;background:#FCFBF7;color:#1E2B2E;padding:24px;max-width:860px;margin:auto">
      <h2 style="color:#2B464B">SOS Global Campus could not start</h2>
      <p>Node.js ${process.versions.node} · port ${esc(PORT)}</p>
      ${startErrors.map(e => `<pre style="white-space:pre-wrap;background:#fff;border:1px solid #E4DFD3;border-radius:12px;padding:14px">${esc(e && (e.stack || e.message) || e)}</pre>`).join('')}
      <p>Common fixes: choose Node.js 20+, make sure <b>npm install</b> ran during the build, check the DB_* environment variables, then redeploy.</p></body>`);
  }).listen(PORT, () => log('Fallback error page on port', PORT));
}
