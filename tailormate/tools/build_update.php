<?php
declare(strict_types=1);

/**
 * Build a TailorMate update package (or a full install package).
 *
 *   php tools/build_update.php 1.1.0 --min=1.0.0 --notes="Fixed X; Added Y"
 *   php tools/build_update.php 1.1.0 --full          (full install zip for new servers)
 *   php tools/build_update.php 1.1.0 --since=v1.0.0  (only files changed since a git tag/commit)
 *
 * The version in version.json is set to the given version before packaging.
 * Output: dist/tailormate-update-1.1.0.zip  (upload in Superadmin > System Updates)
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$version = null;
$opts = ['min' => null, 'notes' => '', 'full' => false, 'since' => null, 'php' => '8.1.0'];
foreach ($args as $a) {
    if (preg_match('/^--(min|notes|since|php)=(.*)$/s', $a, $m)) {
        $opts[$m[1]] = $m[2];
    } elseif ($a === '--full') {
        $opts['full'] = true;
    } elseif (preg_match('/^\d+\.\d+\.\d+$/', $a)) {
        $version = $a;
    } else {
        fwrite(STDERR, "Unknown argument: $a\n");
        exit(1);
    }
}
if (!$version) {
    fwrite(STDERR, "Usage: php tools/build_update.php X.Y.Z [--min=X.Y.Z] [--notes=\"...\"] [--since=gitref] [--full]\n");
    exit(1);
}

// Update version.json
$vfile = $root . '/version.json';
$vdata = json_decode((string)@file_get_contents($vfile), true) ?: [];
$vdata['version'] = $version;
$vdata['released'] = date('Y-m-d');
unset($vdata['updated_at']);
file_put_contents($vfile, json_encode($vdata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

$include = ['app', 'assets', 'database', 'index.php', 'version.json', '.htaccess'];
if ($opts['full']) {
    $include = array_merge($include, ['install/index.php', 'config/.htaccess', 'config/.gitkeep', 'storage', 'tools/.htaccess', 'README.md']);
}
$skip = fn(string $rel) => (bool)preg_match('#(^|/)\.DS_Store$|^config/config\.php$|^storage/.+/(?!\.gitkeep$)[^/]+$|^storage/maintenance\.flag$|^install/installed\.lock$#', $rel);

$files = [];
$add = function (string $rel) use (&$files, $root, $skip) {
    $abs = $root . '/' . $rel;
    if (is_file($abs)) {
        if (!$skip($rel)) $files[] = $rel;
        return;
    }
    if (!is_dir($abs)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $r = substr(str_replace('\\', '/', $f->getPathname()), strlen($root) + 1);
        if (!$skip($r)) $files[] = $r;
    }
};
foreach ($include as $i) {
    $add($i);
}

$deletes = [];
if ($opts['since'] && !$opts['full']) {
    $ref = escapeshellarg($opts['since']);
    $changed = array_filter(explode("\n", (string)shell_exec("cd " . escapeshellarg($root) . " && git diff --name-only --relative $ref -- . 2>/dev/null")));
    $removed = array_filter(explode("\n", (string)shell_exec("cd " . escapeshellarg($root) . " && git diff --name-only --diff-filter=D --relative $ref -- . 2>/dev/null")));
    $files = array_values(array_intersect($files, array_merge($changed, ['version.json'])));
    $deletes = array_values(array_filter($removed, fn($r) => preg_match('#^(app|assets)/#', $r)));
}
sort($files);

$dist = $root . '/dist';
if (!is_dir($dist)) mkdir($dist, 0755, true);
$out = $dist . '/tailormate-' . ($opts['full'] ? 'full' : 'update') . '-' . $version . '.zip';
@unlink($out);
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "Cannot create $out\n");
    exit(1);
}
if ($opts['full']) {
    foreach ($files as $rel) {
        $zip->addFile($root . '/' . $rel, 'tailormate/' . $rel);
    }
} else {
    $manifest = ['app' => 'tailormate', 'version' => $version, 'released' => date('Y-m-d'), 'min_php' => $opts['php']];
    if ($opts['min']) $manifest['min_version'] = $opts['min'];
    if ($opts['notes'] !== '') $manifest['notes'] = str_replace('; ', "\n", $opts['notes']);
    $zip->addFromString('update.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    foreach ($files as $rel) {
        $zip->addFile($root . '/' . $rel, 'files/' . $rel);
    }
    if ($deletes) {
        $zip->addFromString('delete.txt', implode("\n", $deletes) . "\n");
    }
}
$zip->close();
printf("Built %s (%d files%s, %.1f KB)\n", $out, count($files), $deletes ? ', ' . count($deletes) . ' deletions' : '', filesize($out) / 1024);
