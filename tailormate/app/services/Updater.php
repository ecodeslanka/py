<?php
declare(strict_types=1);

/**
 * Zip-based system updater.
 *
 * Package layout:
 *   update.json   {"app":"tailormate","version":"1.1.0","min_version":"1.0.0","released":"YYYY-MM-DD","notes":"..."}
 *   files/...     files to copy over the application root (app/, assets/, database/migrations/, version.json ...)
 *   delete.txt    optional: one relative path per line to remove
 *
 * Install flow: validate -> stage -> backup (files + database) -> maintenance on -> copy -> migrate
 * -> maintenance off. If copying or migrating fails, changed files are restored from the backup.
 */
final class Updater
{
    private const PROTECTED = ['config/', 'storage/', '.git/', 'install/installed.lock'];
    private const ALLOWED_EXT = ['php', 'css', 'js', 'json', 'sql', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico', 'txt', 'md', 'html', 'htaccess', 'woff', 'woff2', 'ttf', 'map', 'xml'];

    public static function workDir(): string
    {
        $dir = STORAGE_PATH . '/updates';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function safePath(string $rel): bool
    {
        if ($rel === '' || str_contains($rel, '..') || str_contains($rel, '\\') || str_contains($rel, ':') || str_contains($rel, "\0")
            || str_starts_with($rel, '/') || !preg_match('#^[A-Za-z0-9_./ -]+$#', $rel)) {
            return false;
        }
        foreach (self::PROTECTED as $p) {
            if (str_starts_with($rel, $p) || $rel === rtrim($p, '/')) {
                return false;
            }
        }
        $base = basename($rel);
        $ext = strtolower($base === '.htaccess' ? 'htaccess' : pathinfo($base, PATHINFO_EXTENSION));
        return in_array($ext, self::ALLOWED_EXT, true);
    }

    /** Validate a package and return its manifest + file list. Throws DomainException on problems. */
    public static function inspect(string $zipPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new DomainException('The uploaded file is not a valid zip archive.');
        }
        $manifestRaw = $zip->getFromName('update.json');
        if ($manifestRaw === false) {
            $zip->close();
            throw new DomainException('update.json was not found in the package root.');
        }
        $m = json_decode($manifestRaw, true);
        if (!is_array($m) || ($m['app'] ?? '') !== 'tailormate' || !preg_match('/^\d+\.\d+\.\d+$/', (string)($m['version'] ?? ''))) {
            $zip->close();
            throw new DomainException('update.json is invalid or is not a TailorMate package.');
        }
        $files = [];
        $rejected = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if (!str_starts_with($name, 'files/') || str_ends_with($name, '/')) {
                continue;
            }
            $rel = substr($name, 6);
            if (self::safePath($rel)) {
                $files[] = $rel;
            } else {
                $rejected[] = $rel;
            }
        }
        $deletes = [];
        $del = $zip->getFromName('delete.txt');
        if ($del !== false) {
            foreach (preg_split('/\R/', $del) as $line) {
                $line = trim($line);
                if ($line !== '' && !str_starts_with($line, '#')) {
                    if (!self::safePath($line)) {
                        $rejected[] = $line . ' (delete)';
                    } else {
                        $deletes[] = $line;
                    }
                }
            }
        }
        $zip->close();
        if ($rejected) {
            throw new DomainException('Package contains files that are not allowed: ' . implode(', ', array_slice($rejected, 0, 5)));
        }
        if (!$files && !$deletes) {
            throw new DomainException('The package has no files to install.');
        }
        $current = self::currentVersion();
        $errors = [];
        if (version_compare($m['version'], $current, '<=')) {
            $errors[] = 'Package version ' . $m['version'] . ' is not newer than the installed version ' . $current . '.';
        }
        if (!empty($m['min_version']) && version_compare($current, (string)$m['min_version'], '<')) {
            $errors[] = 'This update requires version ' . $m['min_version'] . ' or newer (installed: ' . $current . ').';
        }
        if (!empty($m['min_php']) && version_compare(PHP_VERSION, (string)$m['min_php'], '<')) {
            $errors[] = 'This update requires PHP ' . $m['min_php'] . ' (server: ' . PHP_VERSION . ').';
        }
        $migrations = array_values(array_filter($files, fn($f) => str_starts_with($f, 'database/migrations/')));
        return ['manifest' => $m, 'files' => $files, 'deletes' => $deletes, 'migrations' => $migrations, 'errors' => $errors, 'current' => $current];
    }

    public static function currentVersion(): string
    {
        $v = json_decode((string)@file_get_contents(BASE_PATH . '/version.json'), true);
        return (string)($v['version'] ?? APP_VERSION);
    }

    public static function install(string $zipPath, string $packageName, bool $backupDb = true): array
    {
        @set_time_limit(600);
        $info = self::inspect($zipPath);
        if ($info['errors']) {
            throw new DomainException(implode(' ', $info['errors']));
        }
        $m = $info['manifest'];
        $from = $info['current'];
        $log = [];
        $stamp = date('Ymd-His');
        $stage = self::workDir() . '/stage-' . bin2hex(random_bytes(6));
        mkdir($stage, 0755, true);

        // 1. Stage files safely (no zip-slip: we only write the validated relative paths).
        $zip = new ZipArchive();
        $zip->open($zipPath);
        foreach ($info['files'] as $rel) {
            $data = $zip->getFromName('files/' . $rel);
            if ($data === false) {
                $zip->close();
                self::rrmdir($stage);
                throw new DomainException('Could not read ' . $rel . ' from the package.');
            }
            $dest = $stage . '/' . $rel;
            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }
            file_put_contents($dest, $data);
        }
        $zip->close();
        $log[] = 'Staged ' . count($info['files']) . ' file(s).';

        // 2. Check that we can write every target.
        foreach (array_merge($info['files'], $info['deletes']) as $rel) {
            $target = BASE_PATH . '/' . $rel;
            $probe = is_file($target) ? $target : self::nearestExistingDir(dirname($target));
            if (!is_writable($probe)) {
                self::rrmdir($stage);
                throw new DomainException('No write permission for ' . $rel . '. Fix file permissions and try again.');
            }
        }

        // 3. Backups.
        $backupName = 'files-' . $from . '-to-' . $m['version'] . '-' . $stamp . '.zip';
        $backupPath = Backup::dir() . '/' . $backupName;
        $bz = new ZipArchive();
        $bz->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $created = [];
        foreach (array_merge($info['files'], $info['deletes']) as $rel) {
            $target = BASE_PATH . '/' . $rel;
            if (is_file($target)) {
                $bz->addFile($target, 'files/' . $rel);
            } else {
                $created[] = $rel;
            }
        }
        $bz->addFromString('created.txt', implode("\n", $created));
        $bz->addFromString('backup.json', json_encode(['from' => $from, 'to' => $m['version'], 'created_at' => date('c')]));
        $bz->close();
        $log[] = 'File backup saved: ' . $backupName;
        if ($backupDb) {
            $dbName = 'db-before-' . $m['version'] . '-' . $stamp . '.sql';
            Backup::databaseTo(Backup::dir() . '/' . $dbName);
            $log[] = 'Database backup saved: ' . $dbName;
        }

        // 4. Apply.
        $flag = STORAGE_PATH . '/maintenance.flag';
        file_put_contents($flag, 'Updating to ' . $m['version']);
        try {
            foreach ($info['files'] as $rel) {
                $dest = BASE_PATH . '/' . $rel;
                if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0755, true)) {
                    throw new RuntimeException('Cannot create folder for ' . $rel);
                }
                if (!copy($stage . '/' . $rel, $dest)) {
                    throw new RuntimeException('Cannot write ' . $rel);
                }
            }
            $log[] = 'Copied ' . count($info['files']) . ' file(s).';
            foreach ($info['deletes'] as $rel) {
                if (is_file(BASE_PATH . '/' . $rel)) {
                    unlink(BASE_PATH . '/' . $rel);
                }
            }
            if ($info['deletes']) {
                $log[] = 'Removed ' . count($info['deletes']) . ' obsolete file(s).';
            }
            self::writeVersion($m['version']);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $applied = Migrator::migrate(DB::pdo());
            $log[] = $applied ? 'Database migrations applied: ' . implode(', ', $applied) : 'No database migrations required.';
        } catch (Throwable $e) {
            $log[] = 'ERROR: ' . $e->getMessage();
            self::restoreFiles($backupPath);
            $log[] = 'Files restored from backup. If a migration partly ran, restore the database backup.';
            @unlink($flag);
            self::rrmdir($stage);
            self::record($from, $m['version'], $packageName, $backupName, 'failed', $log);
            throw new DomainException('Update failed and was rolled back: ' . $e->getMessage());
        }
        @unlink($flag);
        self::rrmdir($stage);
        $log[] = 'Update to ' . $m['version'] . ' completed.';
        self::record($from, $m['version'], $packageName, $backupName, 'installed', $log);
        Audit::log('system.update', 'system', null, ['from' => $from, 'to' => $m['version']], null);
        return $log;
    }

    /** Restore application files from a files-*.zip backup (files only, not the database). */
    public static function restoreFiles(string $backupPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($backupPath) !== true) {
            throw new DomainException('Backup archive cannot be opened.');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if (!str_starts_with($name, 'files/') || str_ends_with($name, '/')) {
                continue;
            }
            $rel = substr($name, 6);
            if (!self::safePath($rel)) {
                continue;
            }
            $dest = BASE_PATH . '/' . $rel;
            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }
            file_put_contents($dest, $zip->getFromIndex($i));
        }
        $created = $zip->getFromName('created.txt');
        foreach ($created ? preg_split('/\R/', $created) : [] as $rel) {
            $rel = trim($rel);
            if ($rel !== '' && self::safePath($rel) && is_file(BASE_PATH . '/' . $rel) && !str_starts_with($rel, 'database/migrations/')) {
                @unlink(BASE_PATH . '/' . $rel);
            }
        }
        $meta = json_decode((string)$zip->getFromName('backup.json'), true);
        $zip->close();
        if (!empty($meta['from'])) {
            self::writeVersion($meta['from']);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    public static function rollback(int $updateId): void
    {
        $u = DB::one('SELECT * FROM system_updates WHERE id = ?', [$updateId]);
        if (!$u || $u['status'] !== 'installed' || !$u['backup_file'] || !Backup::safeName($u['backup_file'])) {
            throw new DomainException('This update cannot be rolled back (backup missing).');
        }
        $latest = (int)DB::value('SELECT MAX(id) FROM system_updates WHERE status = "installed"');
        if ($latest !== (int)$u['id']) {
            throw new DomainException('Only the most recent installed update can be rolled back.');
        }
        self::restoreFiles(Backup::dir() . '/' . $u['backup_file']);
        DB::update('system_updates', ['status' => 'rolled_back'], 'id = ?', [$updateId]);
        Audit::log('system.rollback', 'system', null, ['to' => $u['version_from']], null);
    }

    private static function writeVersion(string $version): void
    {
        $file = BASE_PATH . '/version.json';
        $data = json_decode((string)@file_get_contents($file), true) ?: [];
        $data['version'] = $version;
        $data['updated_at'] = date('c');
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    private static function record(string $from, string $to, string $pkg, string $backup, string $status, array $log): void
    {
        DB::insert('system_updates', [
            'version_from' => $from, 'version_to' => $to, 'package_name' => mb_substr($pkg, 0, 190), 'backup_file' => $backup,
            'status' => $status, 'log' => implode("\n", $log), 'applied_by' => $_SESSION['user_id'] ?? null, 'created_at' => now(),
        ]);
    }

    private static function nearestExistingDir(string $dir): string
    {
        while (!is_dir($dir) && $dir !== dirname($dir)) {
            $dir = dirname($dir);
        }
        return $dir;
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($dir);
    }
}
