<?php
/**
 * Super Admin → System Update
 *   Upload a new version as a .zip (the same zip you download from us) and install it in one click.
 *   - config.php, uploads/ and backups/ are never touched
 *   - before installing, the current files (and optionally the whole database) are backed up to backups/
 *   - after installing, every shop's database is upgraded straight away
 * Included from pages/super.php (super admin only).
 */
const UPD_SKIP = ['config.php', 'uploads/', 'backups/', '.git/'];
const UPD_EXT = ['php', 'js', 'css', 'html', 'htm', 'json', 'webmanifest', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'md', 'txt', 'sql', 'pdf', 'htaccess', 'xml'];

$bdir = APP_ROOT . '/backups';
function upd_backup_dir(string $d): void
{
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\n");
    if (!is_file("$d/index.html")) @file_put_contents("$d/index.html", '');
}
function upd_skip(string $rel): bool
{
    foreach (UPD_SKIP as $s) if ($rel === rtrim($s, '/') || str_starts_with($rel, $s)) return true;
    return false;
}
/** safe relative path inside the app, or null */
function upd_clean(string $rel): ?string
{
    $rel = str_replace('\\', '/', $rel);
    if ($rel === '' || str_contains($rel, "\0") || $rel[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $rel) || preg_match('/^[a-z]:/i', $rel)) return null;
    return $rel;
}
function upd_zip_dir(ZipArchive $z, string $dir, string $base): int
{
    $n = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
        if (upd_skip($rel)) continue;
        $z->addFile($f->getPathname(), 'ac-shop/' . $rel); $n++;
    }
    return $n;
}
/** plain SQL dump of every table (platform + all shops) */
function upd_db_dump(string $file): void
{
    $pdo = db();
    $h = fopen($file, 'w');
    if (!$h) throw new RuntimeException('Cannot write the database backup file.');
    fwrite($h, "-- AC Shop database backup " . date('Y-m-d H:i:s') . " (v" . APP_VERSION . ")\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    $pdo->raw = true;
    try {
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as [$t]) {
            $c = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
            fwrite($h, "DROP TABLE IF EXISTS `$t`;\n" . $c[1] . ";\n");
            $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
            while ($row = $st->fetch()) fwrite($h, "INSERT INTO `$t` VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ");\n");
            fwrite($h, "\n");
        }
    } finally { $pdo->raw = false; }
    fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($h);
}

/* ------------------------------ download a backup */
if ($action === 'backup') {
    $f = basename((string)get('f'));
    $path = "$bdir/$f";
    if (!preg_match('/^[\w.-]+\.(zip|sql)$/', $f) || !is_file($path)) { flash('error', 'Backup not found.'); redirect('super/update'); }
    if (is_post() && post('do') === 'delete') { check_csrf(); @unlink($path); flash('success', "Deleted $f."); redirect('super/update'); }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $f . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

$hasZip = class_exists('ZipArchive');
$writable = is_writable(APP_ROOT) && is_writable(APP_ROOT . '/app') && is_writable(APP_ROOT . '/pages') && is_writable(APP_ROOT . '/assets');
$maxUp = min(array_map(function ($v) { $n = (float)$v; return match (strtolower(substr(trim((string)$v), -1))) { 'g' => $n * 1024, 'm' => $n, 'k' => $n / 1024, default => $n / 1048576 }; }, [ini_get('upload_max_filesize'), ini_get('post_max_size')]));

/* ------------------------------ upload bigger than post_max_size: PHP drops the whole POST */
if (is_post() && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('error', 'Update not installed: the file is larger than this server allows (' . round($maxUp) . ' MB). Ask your host to raise upload_max_filesize and post_max_size, or use the smaller "update" zip.');
    redirect('super/update');
}

/* ------------------------------ step: current backup only */
if (is_post() && post('do') === 'backup-now') {
    check_csrf();
    upd_backup_dir($bdir);
    $stamp = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
    try {
        if ($hasZip) {
            $z = new ZipArchive(); $z->open("$bdir/files-v" . APP_VERSION . "-$stamp.zip", ZipArchive::CREATE);
            upd_zip_dir($z, APP_ROOT, APP_ROOT); $z->close();
        }
        if (post('db')) upd_db_dump("$bdir/database-$stamp.sql");
        flash('success', 'Backup created.');
    } catch (Throwable $e) { flash('error', 'Backup failed: ' . $e->getMessage()); }
    redirect('super/update');
}

/* ------------------------------ install an update */
if (is_post() && post('do') === 'install') {
    check_csrf();
    @set_time_limit(300);
    $log = [];
    try {
        if (!$hasZip) throw new RuntimeException('The PHP "zip" extension is not enabled on this server.');
        if (!$writable) throw new RuntimeException('The web server cannot write to the system folders. Fix the folder permissions, or upload the files by FTP / cPanel File Manager.');
        $up = $_FILES['package'] ?? null;
        if (!$up || $up['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed' . ($up && in_array($up['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? ': the file is larger than the server allows (' . round($maxUp) . ' MB).' : '. Choose the .zip file again.'));
        if (strtolower(pathinfo($up['name'], PATHINFO_EXTENSION)) !== 'zip') throw new RuntimeException('Please upload a .zip file.');
        $zip = new ZipArchive();
        if ($zip->open($up['tmp_name']) !== true) throw new RuntimeException('That file is not a valid zip.');

        // find the folder in the zip that holds index.php + app/bootstrap.php (zip may contain "ac-shop/…" or the files directly)
        $root = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = str_replace('\\', '/', $zip->getNameIndex($i));
            if (preg_match('#^(.*?)app/bootstrap\.php$#', $n, $m) && $zip->locateName($m[1] . 'index.php') !== false) { if ($root === null || strlen($m[1]) < strlen($root)) $root = $m[1]; }
        }
        if ($root === null) throw new RuntimeException('This zip is not an AC Shop package (index.php and app/bootstrap.php were not found).');
        $newBoot = (string)$zip->getFromName($root . 'app/bootstrap.php');
        if (!str_contains($newBoot, "define('APP_ROOT'")) throw new RuntimeException('This zip is not an AC Shop package.');
        $newVer = preg_match("/define\('APP_VERSION',\s*'([^']+)'\)/", $newBoot, $m) ? $m[1] : 'unknown';
        if ($newVer !== 'unknown' && version_compare($newVer, APP_VERSION, '<') && !post('allow_older')) throw new RuntimeException("The zip is version $newVer, older than the installed " . APP_VERSION . '. Tick "Allow installing an older version" to roll back.');

        // list + check every file first (nothing is written if anything is wrong)
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = str_replace('\\', '/', $zip->getNameIndex($i));
            if (!str_starts_with($n, $root) || str_ends_with($n, '/')) continue;
            $rel = upd_clean(substr($n, strlen($root)));
            if ($rel === null) throw new RuntimeException("Unsafe path in zip: $n");
            if (upd_skip($rel) || str_contains($rel, '__MACOSX/') || basename($rel) === '.DS_Store') continue;
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION) ?: ltrim(basename($rel), '.'));
            if (!in_array($ext, UPD_EXT, true)) { $log[] = "skipped $rel (file type not allowed)"; continue; }
            $files[$i] = $rel;
        }
        if (count($files) < 10) throw new RuntimeException('The zip has too few files to be a full system package.');

        // backup the current files (+ database when ticked)
        upd_backup_dir($bdir);
        $stamp = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $bk = new ZipArchive(); $bk->open("$bdir/files-v" . APP_VERSION . "-$stamp.zip", ZipArchive::CREATE);
        $nb = upd_zip_dir($bk, APP_ROOT, APP_ROOT); $bk->close();
        $log[] = "backup: files-v" . APP_VERSION . "-$stamp.zip ($nb files)";
        if (post('db')) { upd_db_dump("$bdir/database-$stamp.sql"); $log[] = "backup: database-$stamp.sql"; }

        // write the new files (write to a temp name, then rename = no half-written files)
        $written = 0;
        foreach ($files as $i => $rel) {
            $dest = APP_ROOT . '/' . $rel;
            $dir = dirname($dest);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) throw new RuntimeException("Cannot create folder $rel");
            $data = $zip->getFromIndex($i);
            if ($data === false) throw new RuntimeException("Cannot read $rel from the zip");
            $tmp = $dest . '.upd-tmp';
            if (@file_put_contents($tmp, $data) === false || !@rename($tmp, $dest)) { @unlink($tmp); throw new RuntimeException("Cannot write $rel (after $written files — restore from the backup if the site misbehaves)"); }
            $written++;
        }
        $zip->close();
        if (function_exists('opcache_reset')) @opcache_reset();
        save_platform_setting('last_update', date('Y-m-d H:i') . " · v$newVer · $written files");
        file_put_contents("$bdir/update.log", date('Y-m-d H:i:s') . " v" . APP_VERSION . " -> v$newVer, $written files by " . (user()['username'] ?? '?') . "\n", FILE_APPEND);
        $_SESSION['upd_log'] = array_merge(["Installed version $newVer — $written files updated."], $log);
        flash('success', "Update installed: version $newVer ($written files).");
        redirect('super/update?migrate=1');
    } catch (Throwable $e) {
        flash('error', 'Update not installed: ' . $e->getMessage());
        redirect('super/update');
    }
}

/* ------------------------------ after install: upgrade every shop's tables (runs on the NEW code) */
if (get('migrate')) {
    $ok = 0; $bad = [];
    foreach (rows("SELECT id, name FROM tenants ORDER BY id") as $t) {
        try { set_tenant((int)$t['id']); $ok++; } catch (Throwable $e) { $bad[] = $t['name'] . ': ' . $e->getMessage(); }
    }
    set_tenant(0);
    $_SESSION['upd_log'] = array_merge($_SESSION['upd_log'] ?? [], ["Database upgraded for $ok shop(s)."], $bad);
    redirect('super/update');
}

$backups = [];
if (is_dir($bdir)) foreach (glob("$bdir/*.{zip,sql}", GLOB_BRACE) ?: [] as $f) $backups[] = ['f' => basename($f), 'size' => filesize($f), 't' => filemtime($f)];
usort($backups, fn($a, $b) => $b['t'] <=> $a['t']);
$updLog = $_SESSION['upd_log'] ?? []; unset($_SESSION['upd_log']);
layout_start('System Update', 'super-update');
?>
<div class="stats">
  <div class="stat blue"><div class="k"><?= icon('check', 16) ?> Installed version</div><div class="v">v<?= e(APP_VERSION) ?></div><div class="s"><?= e(platform_setting('last_update') ?: 'no update installed yet') ?></div></div>
  <div class="stat <?= $hasZip ? 'green' : 'red' ?>"><div class="k">PHP zip extension</div><div class="v"><?= $hasZip ? 'OK' : 'Missing' ?></div><div class="s">PHP <?= PHP_VERSION ?></div></div>
  <div class="stat <?= $writable ? 'green' : 'red' ?>"><div class="k">Folder permissions</div><div class="v"><?= $writable ? 'Writable' : 'Read-only' ?></div><div class="s">max upload <?= round($maxUp) ?> MB</div></div>
</div>
<?php if ($updLog): ?><div class="card"><div class="card-h"><h2>Last update</h2></div><div class="card-b"><ul class="mb0"><?php foreach ($updLog as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
<div class="grid split">
  <div>
    <form class="card" method="post" enctype="multipart/form-data" data-confirm="Install this update now? The current files are backed up first."><?= csrf_field() ?><input type="hidden" name="do" value="install">
      <div class="card-h"><h2>Install an update</h2></div>
      <div class="card-b">
        <ol class="upd-steps">
          <li>Download the new version <b>.zip</b> (e.g. <i>ac-shop-saas.zip</i>).</li>
          <li>Choose it below and press <b>Install update</b>.</li>
          <li>The current files are backed up, the new files are copied, and every shop's database is upgraded. <b>config.php</b>, <b>uploads</b> and <b>backups</b> are never changed.</li>
        </ol>
        <label class="drop" id="drop"><input type="file" name="package" accept=".zip,application/zip" required id="pkg"><?= icon('download', 28) ?><b id="pkg-name">Tap to choose the update .zip</b><small>or drag &amp; drop it here · up to <?= round($maxUp) ?> MB</small></label>
        <label class="check" style="margin-top:12px"><input type="checkbox" name="db" value="1" checked> Also back up the whole database first (recommended)</label>
        <label class="check"><input type="checkbox" name="allow_older" value="1"> Allow installing an older version (roll back)</label>
      </div>
      <div class="card-b" style="border-top:1px solid var(--line-2)"><button class="btn primary block lg" <?= $hasZip && $writable ? '' : 'disabled' ?>><?= icon('check', 18) ?> Install update</button></div>
    </form>
  </div>
  <div>
    <div class="card"><div class="card-h"><h2>Backups (<?= count($backups) ?>)</h2>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="backup-now"><input type="hidden" name="db" value="1"><button class="btn sm"><?= icon('plus', 15) ?> Back up now</button></form></div>
      <ul class="list"><?php foreach ($backups as $b): ?>
        <li><span class="dot-ic <?= str_ends_with($b['f'], '.sql') ? 'amber' : 'blue' ?>"><?= icon(str_ends_with($b['f'], '.sql') ? 'layers' : 'box', 18) ?></span>
          <div class="grow"><b><?= e($b['f']) ?></b><small><?= date('d M Y H:i', $b['t']) ?> · <?= number_format($b['size'] / 1048576, 1) ?> MB</small></div>
          <a class="btn sm" href="<?= e(url('super/backup?f=' . urlencode($b['f']))) ?>"><?= icon('download', 15) ?></a>
          <form method="post" class="inline" action="<?= e(url('super/backup?f=' . urlencode($b['f']))) ?>" data-confirm="Delete <?= e($b['f']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn sm ghost danger"><?= icon('trash', 15) ?></button></form></li>
      <?php endforeach; ?></ul>
      <?= $backups ? '<div class="card-b muted" style="font-size:13px">To roll back, install a <i>files-…zip</i> backup with “Allow installing an older version”. Import a <i>database-…sql</i> with phpMyAdmin.</div>' : '<div class="empty">No backups yet.</div>' ?>
    </div>
  </div>
</div>
<script>
  (function () {
    const inp = document.getElementById('pkg'), drop = document.getElementById('drop'), nm = document.getElementById('pkg-name');
    const maxMb = <?= json_encode(round($maxUp, 1)) ?>, btn = inp.form.querySelector('button.primary');
    inp.addEventListener('change', () => { const f = inp.files[0]; if (!f) return; const mb = f.size / 1048576, big = mb > maxMb;
      nm.textContent = f.name + ' · ' + mb.toFixed(1) + ' MB' + (big ? ' — too big, the server accepts up to ' + maxMb + ' MB' : '');
      drop.classList.add('has'); drop.classList.toggle('bad', big); if (btn) btn.disabled = big; });
    ['dragover', 'dragenter'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, () => drop.classList.toggle('over', false)));
    drop.addEventListener('drop', e => { e.preventDefault(); if (e.dataTransfer.files[0]) { inp.files = e.dataTransfer.files; inp.dispatchEvent(new Event('change')); } });
  })();
</script>
<?php layout_end('super-update');
