<?php
/**
 * Builds an update ZIP for System → Updates (Super Admin).
 *
 *   php tools/make_update.php --version=2.0.1 --notes="Fixes unloading print"
 *   php tools/make_update.php --version=2.0.1 --since=v2.0.0      (only files changed since a git tag/commit,
 *                                                                  including uncommitted and new files)
 *
 * Output: storage/exports/yelo-mms-update-<version>.zip containing
 *   update.json  {version, min_version, notes, delete[]}
 *   files/...    the files to copy over the installation (config/ and storage/ are never included)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$opt = getopt('', ['version:', 'since::', 'notes::', 'min::', 'out::']);
$version = (string)($opt['version'] ?? '');
if (!preg_match('/^\d+\.\d+\.\d+([.-][A-Za-z0-9.]+)?$/', $version)) {
    fwrite(STDERR, "Usage: php tools/make_update.php --version=2.0.1 [--since=<git ref>] [--notes=\"...\"] [--min=2.0.0] [--out=dir]\n");
    exit(1);
}
$skip = fn(string $rel): bool => $rel === '' || preg_match('#^(config/config\.php|install/installed\.lock|storage/|uploads/(?!\.htaccess$)|\.git/|\.env)#', $rel) === 1
    || preg_match('#(^|/)\.(DS_Store|idea|vscode|gitignore|gitattributes)#', $rel) === 1 || $rel === 'VERSION';

$files = [];
$deletes = [];
if (!empty($opt['since'])) {
    $ref = escapeshellarg((string)$opt['since']);
    $prefix = trim((string)shell_exec('cd ' . escapeshellarg($root) . ' && git rev-parse --show-prefix'));
    $out = (string)shell_exec('cd ' . escapeshellarg($root) . " && git diff --name-status $ref -- . && git ls-files --others --exclude-standard --full-name -- . | sed 's/^/A\t/'");
    foreach (preg_split('/\R/', trim($out)) as $line) {
        if ($line === '') continue;
        $parts = preg_split('/\t/', $line);
        $status = $parts[0][0];
        $path = substr(end($parts), strlen($prefix));
        if ($status === 'R') $deletes[] = substr($parts[1], strlen($prefix));
        if ($status === 'D') { if (!$skip($path)) $deletes[] = $path; continue; }
        if (!$skip($path) && is_file("$root/$path")) $files[] = $path;
    }
} else {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        if (!$skip($rel)) $files[] = $rel;
    }
}
sort($files);
$outDir = (string)($opt['out'] ?? "$root/storage/exports");
@mkdir($outDir, 0775, true);
$zipPath = rtrim($outDir, '/') . "/yelo-mms-update-$version.zip";
@unlink($zipPath);
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "Cannot create $zipPath\n");
    exit(1);
}
$manifest = ['version' => $version, 'min_version' => (string)($opt['min'] ?? ''), 'notes' => (string)($opt['notes'] ?? ''), 'delete' => array_values(array_unique($deletes)), 'built_at' => date('c')];
if ($manifest['min_version'] === '') unset($manifest['min_version']);
$zip->addFromString('update.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
foreach ($files as $rel) $zip->addFile("$root/$rel", "files/$rel");
$zip->addFromString('files/VERSION', $version . "\n");
$zip->close();
printf("Built %s\n  %d file(s), %d delete(s), %.1f KB\n", $zipPath, count($files) + 1, count($deletes), filesize($zipPath) / 1024);
