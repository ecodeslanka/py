// Copies browser libraries into public/vendor (runs after npm install). Safe to fail.
const fs = require('fs'), path = require('path');
const root = path.join(__dirname, '..');
const pairs = [
  ['node_modules/lucide/dist/umd/lucide.min.js', 'public/vendor/lucide.min.js'],
  ['node_modules/html5-qrcode/html5-qrcode.min.js', 'public/vendor/html5-qrcode.min.js'],
];
for (const [a, b] of pairs) {
  try { fs.mkdirSync(path.dirname(path.join(root, b)), { recursive: true }); fs.copyFileSync(path.join(root, a), path.join(root, b)); }
  catch (e) { /* already bundled */ }
}
