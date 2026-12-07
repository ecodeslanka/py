<?php
/**
 * diagnostics.php
 * A quick self-check page for setup problems (wrong SITE_URL, missing
 * mod_rewrite, DB connection issues, file permissions).
 *
 * Delete this file once your site is working correctly — it's a setup
 * helper only and isn't linked from anywhere on the public site.
 */
require_once __DIR__ . '/functions.php';

$dbOk = false;
try {
    $dbOk = db()->ping();
} catch (Throwable $e) {
    $dbOk = false;
}

$cssExists = file_exists(__DIR__ . '/assets/css/style.css');
$jsExists  = file_exists(__DIR__ . '/assets/js/main.js');
$uploadsWritable = is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR);

$vendorFiles = [
    'jQuery'            => __DIR__ . '/assets/vendor/jquery/jquery.min.js',
    'Select2 CSS'       => __DIR__ . '/assets/vendor/select2/css/select2.min.css',
    'Select2 JS'        => __DIR__ . '/assets/vendor/select2/js/select2.min.js',
    'Font Awesome CSS'  => __DIR__ . '/assets/vendor/fontawesome/css/all.min.css',
];
$vendorOk = true;
foreach ($vendorFiles as $label => $path) {
    if (!file_exists($path)) $vendorOk = false;
}

$modRewriteStatus = 'Could not detect (normal on PHP-FPM/Nginx/LiteSpeed — use the manual test below instead)';
if (function_exists('apache_get_modules')) {
    $modRewriteStatus = in_array('mod_rewrite', apache_get_modules(), true)
        ? 'Enabled'
        : 'NOT enabled — run "a2enmod rewrite" and restart Apache';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup Diagnostics - <?= sanitize(SITE_NAME) ?></title>
<style>
  body{ font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif; max-width:760px; margin:40px auto; padding:0 20px; color:#2B1416; line-height:1.5; }
  h1{ color:#4A1014; }
  table{ width:100%; border-collapse:collapse; margin:20px 0; }
  th, td{ padding:10px 12px; border-bottom:1px solid #eee; text-align:left; font-size:14px; vertical-align:top; }
  th{ width:280px; color:#6B4B4E; }
  .ok{ color:#1B7A43; font-weight:700; }
  .fail{ color:#C0392B; font-weight:700; }
  .warn-box{ background:#FDEBC8; padding:14px 18px; border-radius:10px; margin-bottom:24px; font-size:14px; }
  a{ color:#7A1F2A; }
  code{ background:#f4f0e8; padding:2px 6px; border-radius:4px; font-size:13px; }
  ol li{ margin-bottom:10px; }
</style>
</head>
<body>

<h1>🔧 Setup Diagnostics</h1>
<div class="warn-box">⚠️ This page is a one-time setup helper. Please delete <code>diagnostics.php</code> from your server once everything below looks correct.</div>

<table>
  <tr><th>Detected SITE_URL</th><td><code><?= sanitize(SITE_URL) ?></code></td></tr>
  <tr><th>PHP Version</th><td><?= sanitize(PHP_VERSION) ?></td></tr>
  <tr><th>Project folder</th><td><code><?= sanitize(__DIR__) ?></code></td></tr>
  <tr><th>Server DOCUMENT_ROOT</th><td><code><?= sanitize($_SERVER['DOCUMENT_ROOT'] ?? 'unknown') ?></code></td></tr>
  <tr><th>Database connection</th>
      <td class="<?= $dbOk ? 'ok' : 'fail' ?>"><?= $dbOk ? 'Connected' : 'FAILED — check DB_HOST / DB_USER / DB_PASS / DB_NAME in config.php, and confirm database/schema.sql was imported' ?></td></tr>
  <tr><th>mod_rewrite (clean URLs)</th><td><?= sanitize($modRewriteStatus) ?></td></tr>
  <tr><th>assets/css/style.css found</th><td class="<?= $cssExists ? 'ok' : 'fail' ?>"><?= $cssExists ? 'Yes (v' . ASSET_VERSION . ', auto-busts browser cache on every update)' : 'Missing from disk — re-upload the assets folder' ?></td></tr>
  <tr><th>assets/js/main.js found</th><td class="<?= $jsExists ? 'ok' : 'fail' ?>"><?= $jsExists ? 'Yes' : 'Missing from disk — re-upload the assets folder' ?></td></tr>
  <tr><th>Self-hosted jQuery / Select2 / Font Awesome</th>
      <td class="<?= $vendorOk ? 'ok' : 'fail' ?>">
        <?php if ($vendorOk): ?>
          All present in <code>assets/vendor/</code> (no external CDN needed — nothing to break if a CDN is slow or blocked)
        <?php else: ?>
          One or more files missing from <code>assets/vendor/</code> — re-upload that folder. Missing:
          <?php foreach ($vendorFiles as $label => $path): if (!file_exists($path)): ?>
            <br>&bull; <?= sanitize($label) ?>
          <?php endif; endforeach; ?>
        <?php endif; ?>
      </td></tr>
  <tr><th>uploads/ folder writable</th><td class="<?= $uploadsWritable ? 'ok' : 'fail' ?>"><?= $uploadsWritable ? 'Yes' : 'NOT writable — chmod 755 (or 775) the uploads folder' ?></td></tr>
</table>

<h3>Manual checks — click each link in order:</h3>
<ol>
  <li><a href="<?= SITE_URL ?>/assets/css/style.css" target="_blank" rel="noopener">Open style.css directly</a> — you should see plain CSS text, not a 404 page. If this 404s, the "Detected SITE_URL" above still doesn't match how your site is actually reached — double check your domain/folder setup.</li>
  <li><a href="<?= SITE_URL ?>/" target="_blank" rel="noopener">Open the homepage</a> — it should now be fully styled (maroon &amp; gold colours, cards, icons) with no page reload needed to see it correctly.</li>
  <li><a href="<?= SITE_URL ?>/register" target="_blank" rel="noopener">Open /register (no .php in the URL)</a> — the "On Behalf Of" dropdown should look like a rounded pill with a search box when clicked (that's Select2). If it looks like a plain browser dropdown, the vendor files above are missing or blocked — check the row above, and check your browser's console (F12) for a red 404 on any <code>assets/vendor/...</code> file.</li>
  <li><a href="<?= SITE_URL ?>/admin/login" target="_blank" rel="noopener">Open /admin/login</a></li>
</ol>

<p style="color:#6B4B4E; font-size:13px;"><strong>Seeing an unstyled or half-styled page even though the checks above pass?</strong> That's almost always your browser showing a cached copy from before you last updated the site. Do a hard refresh (Ctrl+Shift+R on Windows/Linux, Cmd+Shift+R on Mac) or open the page in a private/incognito window. As of this build, <code>style.css</code> and <code>main.js</code> are automatically versioned (<code>?v=<?= ASSET_VERSION ?></code>) so this shouldn't happen again after future updates — but a hard refresh clears out anything cached from before this version was installed.</p>

<p style="color:#6B4B4E; font-size:13px;">Other common causes: (1) the project was uploaded into a sub-folder your host doesn't map the way this page detected, (2) shared hosting with <code>mod_rewrite</code> disabled by default, or (3) <code>AllowOverride</code> set to <code>None</code> so <code>.htaccess</code> is ignored entirely.</p>

</body>
</html>
