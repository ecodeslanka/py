<?php
/**
 * Build a FINCORE update package (ZIP) for upload in Admin -> System updates.
 *
 *   php tools/make_update.php --version=1.1.1 --title="Bug fixes" --notes="- Fixed X\n- Added Y" app/Controllers/LoanController.php lang/
 *   php tools/make_update.php --version=1.2.0 --title="..." --notes-file=notes.txt --since=v1.1.0     # files changed since a git ref
 *   php tools/make_update.php --version=1.2.0 --title="..." --all                                   # whole application
 *
 * Options: --min-version=1.1.0  --out=path.zip  --delete=old/file.php,another.php
 * The VERSION file is always included and set to --version.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}
$root = dirname(__DIR__);
require $root . '/app/bootstrap.php';

use App\Services\UpdateService;

$o = getopt('', ['version:', 'title:', 'notes:', 'notes-file:', 'min-version:', 'out:', 'since:', 'all', 'delete:'], $rest);
$version = (string)($o['version'] ?? '');
if (!UpdateService::isValidVersion($version) || empty($o['title'])) {
    exit("Usage: php tools/make_update.php --version=X.Y.Z --title=\"...\" [--notes=... | --notes-file=...] [--since=<git ref> | --all | paths...]\n");
}
$notes = isset($o['notes-file']) ? (string)file_get_contents($o['notes-file']) : str_replace('\n', "\n", (string)($o['notes'] ?? ''));

$paths = array_slice($argv, $rest);
if (isset($o['all'])) {
    $paths = ['app', 'public', 'lang', 'database', 'cron', 'tools', 'README.md', 'CHANGELOG.md'];
} elseif (isset($o['since'])) {
    $out = [];
    exec('cd ' . escapeshellarg($root) . ' && git diff --name-only --diff-filter=ACMR ' . escapeshellarg($o['since']) . ' -- . 2>/dev/null', $out);
    $prefix = trim((string)shell_exec('cd ' . escapeshellarg($root) . ' && git rev-parse --show-prefix 2>/dev/null'));
    $paths = array_map(fn($p) => $prefix !== '' && str_starts_with($p, $prefix) ? substr($p, strlen($prefix)) : $p, $out);
}
$files = [];
foreach ($paths as $p) {
    $p = trim(str_replace('\\', '/', $p), '/');
    $abs = $root . '/' . $p;
    if (is_dir($abs)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = substr($f->getPathname(), strlen($root) + 1);
            $files[$rel] = true;
        }
    } elseif (is_file($abs)) {
        $files[$p] = true;
    } else {
        fwrite(STDERR, "skip (not found): $p\n");
    }
}
$files = array_keys(array_filter($files, fn($v, $rel) => UpdateService::allowedPath($rel) && $rel !== 'VERSION', ARRAY_FILTER_USE_BOTH));
sort($files);
$deletes = array_filter(array_map('trim', explode(',', (string)($o['delete'] ?? ''))));
foreach ($deletes as $d) {
    if (!UpdateService::allowedPath($d)) {
        exit("Not allowed to delete: $d\n");
    }
}
$out = $o['out'] ?? $root . "/fincore-update-$version.zip";
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    exit("Cannot write $out\n");
}
$manifest = ['version' => $version, 'title' => (string)$o['title'], 'notes' => trim($notes), 'built_at' => date('c')];
if (!empty($o['min-version'])) {
    $manifest['min_version'] = (string)$o['min-version'];
}
$zip->addFromString('fincore-update.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
foreach ($files as $rel) {
    $zip->addFile($root . '/' . $rel, 'files/' . $rel);
}
$zip->addFromString('files/VERSION', $version . "\n");
if ($deletes) {
    $zip->addFromString('delete.txt', implode("\n", $deletes) . "\n");
}
$zip->close();
echo "Built $out: " . (count($files) + 1) . ' file(s)' . ($deletes ? ', ' . count($deletes) . ' deletion(s)' : '') . "\n";
