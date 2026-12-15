<?php
declare(strict_types=1);

/**
 * System updates from a ZIP package, for the Super Admin only.
 *
 * Package layout:
 *   update.json   {"version":"2.0.1","min_version":"2.0.0","notes":"...","delete":["old/file.php"]}
 *   files/...     the files to add or replace, with paths from the system root
 *                 (for example files/app/controllers/ItemsController.php,
 *                  files/database/migrations/2027_01_10_000001_add_column.sql)
 *
 * Flow: upload -> inspect (preview, nothing changes) -> apply (maintenance mode, file
 * backup + database backup, copy files, run new migrations, set VERSION) -> roll back if needed.
 */
final class Updater
{
    public const MAX_BYTES = 50 * 1024 * 1024;
    private const ALLOWED_EXT = ['php', 'sql', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'ttf', 'woff', 'woff2', 'json', 'md', 'txt', 'html', 'htaccess', 'csv', 'xlsx'];
    private const PROTECTED = ['config/', 'storage/', 'install/installed.lock', '.env', '.git/'];

    public static function updatesDir(): string
    {
        $d = STORAGE_PATH . '/updates';
        if (!is_dir($d)) {
            mkdir($d, 0775, true);
        }
        return $d;
    }

    public static function backupsDir(): string
    {
        $d = STORAGE_PATH . '/backups';
        if (!is_dir($d)) {
            mkdir($d, 0775, true);
        }
        return $d;
    }

    public static function maintenanceOn(string $msg = 'System update in progress'): void
    {
        file_put_contents(STORAGE_PATH . '/maintenance.flag', $msg);
    }

    public static function maintenanceOff(): void
    {
        @unlink(STORAGE_PATH . '/maintenance.flag');
    }

    public static function inMaintenance(): bool
    {
        return is_file(STORAGE_PATH . '/maintenance.flag');
    }

    /** Saves an uploaded zip into storage/updates and returns its file name. */
    public static function storeUpload(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new UserError('Upload failed (code ' . ($file['error'] ?? '?') . '). Check upload_max_filesize on the server.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new UserError('The update file is larger than 50 MB.');
        }
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'zip') {
            throw new UserError('Please upload a .zip update package.');
        }
        $name = date('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', basename($file['name']));
        if (!move_uploaded_file($file['tmp_name'], self::updatesDir() . '/' . $name)) {
            throw new UserError('Could not save the uploaded file. Check that storage/updates is writable.');
        }
        return $name;
    }

    public static function path(string $name): string
    {
        $name = basename($name);
        $p = self::updatesDir() . '/' . $name;
        if (!is_file($p)) {
            throw new UserError('Update package not found.');
        }
        return $p;
    }

    private static function cleanPath(string $p): ?string
    {
        $p = str_replace('\\', '/', $p);
        if ($p === '' || str_contains($p, "\0") || str_starts_with($p, '/') || preg_match('#(^|/)\.\.(/|$)#', $p) || preg_match('/^[A-Za-z]:/', $p)) {
            return null;
        }
        while (str_starts_with($p, './')) {
            $p = substr($p, 2);
        }
        return $p === '' ? null : $p;
    }

    private static function isProtected(string $rel): bool
    {
        foreach (self::PROTECTED as $pp) {
            if ($rel === rtrim($pp, '/') || str_starts_with($rel, $pp)) {
                return true;
            }
        }
        return false;
    }

    /** Reads the package and returns a preview. Throws UserError when the package is not valid. */
    public static function inspect(string $name): array
    {
        $zipPath = self::path($name);
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new UserError('This is not a valid zip file.');
        }
        // Find the manifest. Accepted: update.json at the root, update.json inside one folder
        // (a package that was extracted and zipped again), or a full install zip (VERSION + app/).
        $root = '';
        $full = false;
        $manifestRaw = $zip->getFromName('update.json');
        if ($manifestRaw === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = (string)$zip->getNameIndex($i);
                if (str_starts_with($n, '__MACOSX/')) {
                    continue;
                }
                if (preg_match('#^([^/]+/)update\.json$#', $n, $mm)) {
                    $root = $mm[1];
                    $manifestRaw = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        if ($manifestRaw === false) {
            foreach (['', null] as $try) {
                $prefix = $try;
                if ($prefix === null) {
                    $prefix = '';
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        if (preg_match('#^([^/]+/)VERSION$#', (string)$zip->getNameIndex($i), $mm)) {
                            $prefix = $mm[1];
                            break;
                        }
                    }
                    if ($prefix === '') {
                        break;
                    }
                }
                $ver = $zip->getFromName($prefix . 'VERSION');
                if ($ver !== false && $zip->locateName($prefix . 'app/core/Updater.php') !== false) {
                    $root = $prefix;
                    $full = true;
                    $manifestRaw = json_encode(['version' => trim((string)$ver), 'notes' => 'Full system package (all program files). Your settings, uploads and data are kept.']);
                    break;
                }
            }
        }
        if ($manifestRaw === false) {
            $zip->close();
            throw new UserError('update.json is missing from the package root. Upload the "yelo-mms-update-x.x.x.zip" file, or a full system zip.');
        }
        $m = json_decode($manifestRaw, true);
        if (!is_array($m) || empty($m['version']) || !preg_match('/^\d+\.\d+\.\d+([.-][A-Za-z0-9.]+)?$/', (string)$m['version'])) {
            $zip->close();
            throw new UserError('update.json must contain a "version" like 2.0.1.');
        }
        $hasFilesDir = false;
        if (!$full) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                if (str_starts_with((string)$zip->getNameIndex($i), $root . 'files/')) {
                    $hasFilesDir = true;
                    break;
                }
            }
        }
        $files = [];
        $errors = [];
        $migrations = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            $entry = (string)$st['name'];
            if (str_ends_with($entry, '/') || $entry === $root . 'update.json' || !str_starts_with($entry, $root) || str_starts_with($entry, '__MACOSX/')) {
                continue;
            }
            $rel = substr($entry, strlen($root));
            if ($hasFilesDir) {
                if (!str_starts_with($rel, 'files/')) {
                    continue; // extra docs in the package root are ignored
                }
                $rel = substr($rel, 6);
            }
            if ($full) {
                // A full package also holds config/storage placeholders and dot files: skip them quietly.
                $c = self::cleanPath($rel);
                $ext = strtolower(pathinfo((string)$c, PATHINFO_EXTENSION));
                if ($c === null || self::isProtected($c) || ($c !== 'VERSION' && basename($c) !== '.htaccess' && !in_array($ext, self::ALLOWED_EXT, true))) {
                    continue;
                }
            }
            $clean = self::cleanPath($rel);
            if ($clean === null) {
                $errors[] = "Unsafe path rejected: $entry";
                continue;
            }
            if (self::isProtected($clean)) {
                $errors[] = "Protected path cannot be updated: $clean";
                continue;
            }
            $base = basename($clean);
            $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
            if ($base !== 'VERSION' && $base !== '.htaccess' && !in_array($ext, self::ALLOWED_EXT, true)) {
                $errors[] = "File type not allowed: $clean";
                continue;
            }
            $total += (int)$st['size'];
            $target = BASE_PATH . '/' . $clean;
            $state = 'new';
            if (is_file($target)) {
                $state = (hash_file('sha256', $target) === hash('sha256', (string)$zip->getFromIndex($i))) ? 'same' : 'changed';
            }
            $files[] = ['entry' => $entry, 'path' => $clean, 'size' => (int)$st['size'], 'state' => $state];
            if (str_starts_with($clean, 'database/migrations/')) {
                $migrations[] = basename($clean);
            }
        }
        $zip->close();
        if ($total > 200 * 1024 * 1024) {
            $errors[] = 'Package expands to more than 200 MB.';
        }
        $deletes = [];
        foreach ((array)($m['delete'] ?? []) as $d) {
            $c = self::cleanPath((string)$d);
            if ($c === null || self::isProtected($c)) {
                $errors[] = 'Unsafe delete path rejected: ' . $d;
                continue;
            }
            if (is_file(BASE_PATH . '/' . $c)) {
                $deletes[] = $c;
            }
        }
        $current = app_version();
        if (!empty($m['min_version']) && version_compare($current, (string)$m['min_version'], '<')) {
            $errors[] = "This update needs version {$m['min_version']} or newer. Installed: $current.";
        }
        Migrator::ensureTable();
        $done = array_flip(DB::col('SELECT migration FROM schema_migrations'));
        $newMigrations = array_values(array_filter($migrations, fn($x) => !isset($done[$x])));
        return [
            'name' => basename($zipPath),
            'version' => (string)$m['version'],
            'current' => $current,
            'is_downgrade' => version_compare((string)$m['version'], $current, '<'),
            'notes' => (string)($m['notes'] ?? ''),
            'files' => $files,
            'deletes' => $deletes,
            'migrations' => $newMigrations,
            'errors' => $errors,
            'counts' => [
                'new' => count(array_filter($files, fn($f) => $f['state'] === 'new')),
                'changed' => count(array_filter($files, fn($f) => $f['state'] === 'changed')),
                'same' => count(array_filter($files, fn($f) => $f['state'] === 'same')),
            ],
        ];
    }

    /** Applies a package. Returns the update_history id. */
    public static function apply(string $name, bool $dbBackup = true): int
    {
        @set_time_limit(600);
        $info = self::inspect($name);
        if ($info['errors']) {
            throw new UserError('The package has problems: ' . implode('; ', $info['errors']));
        }
        $zipPath = self::path($name);
        $stamp = date('Ymd_His');
        $backupName = 'files_before_' . $info['version'] . '_' . $stamp . '.zip';
        $backupPath = self::backupsDir() . '/' . $backupName;
        $dbName = null;
        $copied = [];
        self::maintenanceOn('Updating to version ' . $info['version']);
        try {
            if ($dbBackup) {
                $dbName = self::databaseBackup('db_before_' . $info['version'] . '_' . $stamp . '.sql');
            }
            // 1. Back up every file that will be replaced or deleted, and list new files for rollback.
            $bk = new ZipArchive();
            if ($bk->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new UserError('Cannot write the backup. Check that storage/backups is writable.');
            }
            $newFiles = [];
            foreach ($info['files'] as $f) {
                $target = BASE_PATH . '/' . $f['path'];
                if ($f['state'] === 'new') {
                    $newFiles[] = $f['path'];
                } elseif ($f['state'] === 'changed') {
                    $bk->addFile($target, 'files/' . $f['path']);
                }
            }
            foreach ($info['deletes'] as $d) {
                $bk->addFile(BASE_PATH . '/' . $d, 'files/' . $d);
            }
            if (is_file(BASE_PATH . '/VERSION')) {
                $bk->addFile(BASE_PATH . '/VERSION', 'files/VERSION');
            }
            $bk->addFromString('rollback.json', json_encode([
                'from' => $info['current'], 'to' => $info['version'], 'new_files' => $newFiles, 'created' => now(), 'db_backup' => $dbName,
            ], JSON_PRETTY_PRINT));
            $bk->close();

            // 2. Copy files in (write to a temp file next to the target, then rename).
            $zip = new ZipArchive();
            $zip->open($zipPath);
            foreach ($info['files'] as $f) {
                if ($f['state'] === 'same') {
                    continue;
                }
                $target = BASE_PATH . '/' . $f['path'];
                $dir = dirname($target);
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new RuntimeException("Cannot create folder $dir");
                }
                $data = $zip->getFromName($f['entry']);
                if ($data === false) {
                    throw new RuntimeException('Cannot read ' . $f['entry'] . ' from the package');
                }
                $tmp = $target . '.upd' . bin2hex(random_bytes(3));
                if (file_put_contents($tmp, $data, LOCK_EX) === false || !rename($tmp, $target)) {
                    @unlink($tmp);
                    throw new RuntimeException('Cannot write ' . $f['path'] . ' (check file permissions)');
                }
                $copied[] = $f['path'];
            }
            $zip->close();
            foreach ($info['deletes'] as $d) {
                @unlink(BASE_PATH . '/' . $d);
            }
            file_put_contents(BASE_PATH . '/VERSION', $info['version']);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
        } catch (Throwable $e) {
            if ($copied && is_file($backupPath)) {
                self::restoreFiles($backupPath);
            }
            self::maintenanceOff();
            $id = self::history($info, 'failed', 'File copy failed, files restored: ' . $e->getMessage(), $backupName, []);
            app_log('error', 'Update failed: ' . $e->getMessage());
            throw new UserError('Update failed and the old files were put back: ' . $e->getMessage());
        }

        // 3. Database migrations (new migration files shipped in the package).
        try {
            $ran = Migrator::run();
        } catch (Throwable $e) {
            self::maintenanceOff();
            $id = self::history($info, 'failed', 'Files updated but a database migration failed: ' . $e->getMessage() . ($dbName ? " Database backup: $dbName" : ''), $backupName, []);
            app_log('error', 'Update migration failed: ' . $e->getMessage());
            throw new UserError('Files were updated, but a database change failed: ' . $e->getMessage() . '. Use Roll back to restore the files' . ($dbName ? " and restore the database from backup $dbName." : '.'));
        }
        self::maintenanceOff();
        $id = self::history($info, 'success', $info['notes'], $backupName, $ran);
        audit('System updated ' . $info['current'] . ' → ' . $info['version'], 'update_history', $id, ['files' => count($copied), 'migrations' => $ran], 'system');
        return $id;
    }

    private static function history(array $info, string $status, string $msg, ?string $backup, array $ran): int
    {
        return DB::insert('update_history', [
            'version_from' => $info['current'], 'version_to' => $info['version'], 'file_name' => $info['name'],
            'files_count' => $info['counts']['new'] + $info['counts']['changed'], 'migrations_run' => $ran ? implode(', ', $ran) : null,
            'backup_file' => $backup, 'status' => $status, 'message' => $msg, 'applied_by' => Auth::id(), 'applied_at' => now(),
        ]);
    }

    /** Puts back files from a pre-update backup zip and removes files that the update added. */
    public static function restoreFiles(string $backupPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($backupPath) !== true) {
            throw new UserError('Backup file cannot be opened.');
        }
        $meta = json_decode((string)$zip->getFromName('rollback.json'), true) ?: [];
        $restored = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string)$zip->getNameIndex($i);
            if (!str_starts_with($entry, 'files/') || str_ends_with($entry, '/')) {
                continue;
            }
            $rel = self::cleanPath(substr($entry, 6));
            if ($rel === null || self::isProtected($rel)) {
                continue;
            }
            $target = BASE_PATH . '/' . $rel;
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            file_put_contents($target, $zip->getFromIndex($i), LOCK_EX);
            $restored++;
        }
        $zip->close();
        foreach ((array)($meta['new_files'] ?? []) as $nf) {
            $rel = self::cleanPath((string)$nf);
            if ($rel && !self::isProtected($rel) && !str_starts_with($rel, 'database/migrations/')) {
                @unlink(BASE_PATH . '/' . $rel);
            }
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return ['restored' => $restored, 'meta' => $meta];
    }

    public static function rollback(int $historyId): void
    {
        $h = DB::row('SELECT * FROM update_history WHERE id=?', [$historyId]);
        if (!$h || !$h['backup_file']) {
            throw new UserError('No backup is linked to this update.');
        }
        $p = self::backupsDir() . '/' . basename($h['backup_file']);
        if (!is_file($p)) {
            throw new UserError('Backup file is missing: ' . $h['backup_file']);
        }
        self::maintenanceOn('Rolling back an update');
        try {
            $r = self::restoreFiles($p);
        } finally {
            self::maintenanceOff();
        }
        DB::run("UPDATE update_history SET status='rolled back' WHERE id=?", [$historyId]);
        audit('Update rolled back to ' . ($r['meta']['from'] ?? '?'), 'update_history', $historyId, ['files' => $r['restored']], 'system');
    }

    /** Plain SQL dump of the whole database (structure + data). Returns the file name. */
    public static function databaseBackup(?string $name = null): string
    {
        @set_time_limit(600);
        $name = $name ?: 'db_' . date('Ymd_His') . '.sql';
        $path = self::backupsDir() . '/' . basename($name);
        $fh = fopen($path, 'w');
        if (!$fh) {
            throw new UserError('Cannot write the database backup.');
        }
        $pdo = DB::pdo();
        fwrite($fh, "-- Yelo MMS database backup\n-- Version " . app_version() . ' at ' . now() . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n");
        foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as [$table]) {
            if (str_starts_with((string)$table, 'zz_old_')) {
                continue; // staging copy of an old-system export: not part of this system's data
            }
            $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $table) . '`')->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n$create;\n\n");
            $st = $pdo->query('SELECT * FROM `' . str_replace('`', '', $table) . '`', PDO::FETCH_ASSOC);
            $batch = [];
            foreach ($st as $row) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 200) {
                    fwrite($fh, "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
        return basename($path);
    }

    public static function backups(): array
    {
        $out = [];
        foreach (glob(self::backupsDir() . '/*.{sql,zip}', GLOB_BRACE) ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }
}
