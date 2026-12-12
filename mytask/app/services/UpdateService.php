<?php
/**
 * Self-updater (Super Admin → System update).
 *
 * Package: a .zip of the MyTask code – either the files at the root of the zip or inside one folder (e.g. "mytask/").
 * The root is the folder that contains app/bootstrap.php. An optional update.json at that root can declare
 *   {"version": "2.1.0", "min_version": "2.0.0", "notes": "...", "delete": ["app/old/file.php"]}
 * otherwise the version is read from version.json in the package.
 *
 * Safety:
 *  - only files under app/, public/, database/, cron/ and a few root files are installed; config.php, storage/, .env,
 *    .git and uploads are never touched; "..", absolute paths and symlinks are rejected; size and file-count limits.
 *  - the package is extracted to a staging folder and checked before anything is replaced.
 *  - a code backup (zip) and a database backup (gzipped SQL) are written to storage/backups first.
 *  - the site shows a maintenance page while files are copied; new SQL migrations in database/migrations run in order
 *    and are tracked in schema_migrations; every update is logged in system_updates and the audit log; one-click rollback.
 */
class UpdateService
{
    public const MAX_ZIP_MB = 100;
    public const MAX_FILES = 5000;
    public const ALLOWED_DIRS = ['app/', 'public/', 'database/', 'cron/'];
    public const ALLOWED_ROOT_FILES = ['README.md', 'config.example.php', 'version.json', 'update.json', 'LICENSE', '.htaccess', 'CHANGELOG.md'];
    public const PROTECTED = ['config.php', 'storage/', '.env', '.git/', 'public/uploads/', 'public/install.php.lock'];
    public const REQUIRED = ['app/bootstrap.php', 'app/routes.php', 'public/index.php', 'version.json'];

    private array $log = [];

    public static function ensureTables(): void
    {
        q('CREATE TABLE IF NOT EXISTS schema_migrations (migration VARCHAR(190) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        q('CREATE TABLE IF NOT EXISTS system_updates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, version_from VARCHAR(30) NULL, version_to VARCHAR(30) NULL,
            status ENUM("running","applied","failed","rolled_back") NOT NULL DEFAULT "running", file_name VARCHAR(190) NULL, sha256 CHAR(64) NULL,
            backup_code VARCHAR(190) NULL, backup_db VARCHAR(190) NULL, notes TEXT NULL, log MEDIUMTEXT NULL, user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, finished_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function currentVersion(): string { return APP_VERSION; }

    public static function maintenanceFile(): string { return BASE_PATH . '/storage/maintenance.flag'; }
    public static function backupDir(): string { $d = BASE_PATH . '/storage/backups'; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }

    /** Requirements check shown on the page. */
    public static function checks(): array
    {
        $writable = true;
        foreach (array_merge(self::ALLOWED_DIRS, ['']) as $d) if (!is_writable(BASE_PATH . '/' . $d)) { $writable = false; break; }
        return [
            'ZipArchive extension' => class_exists('ZipArchive'),
            'Code folders writable (app, public, database, cron)' => $writable,
            'storage/backups writable' => is_writable(self::backupDir()),
            'Upload limit ≥ 20 MB (upload_max_filesize ' . ini_get('upload_max_filesize') . ', post_max_size ' . ini_get('post_max_size') . ')' => self::iniBytes(ini_get('upload_max_filesize')) >= 20 * 1048576 && self::iniBytes(ini_get('post_max_size')) >= 20 * 1048576,
        ];
    }

    private static function iniBytes(string|false $v): int
    {
        $v = trim((string) $v); if ($v === '') return 0;
        $n = (int) $v; $u = strtolower(substr($v, -1));
        return $u === 'g' ? $n << 30 : ($u === 'm' ? $n << 20 : ($u === 'k' ? $n << 10 : $n));
    }

    private function log(string $m): void { $this->log[] = '[' . gmdate('H:i:s') . '] ' . $m; }

    /** Normalise a zip entry name to a path relative to the package root; null = skip; throws on unsafe entries. */
    public static function relPath(string $name, string $root): ?string
    {
        $name = str_replace('\\', '/', $name);
        if ($name === '' || str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || preg_match('/^[a-zA-Z]:/', $name) || str_contains($name, "\0"))
            throw new DomainException('Unsafe path in package: ' . mb_substr($name, 0, 120));
        if ($root !== '' && !str_starts_with($name, $root)) return null;
        $rel = substr($name, strlen($root));
        if ($rel === '' || str_ends_with($rel, '/')) return null; // directory entry
        if (str_starts_with($rel, '__MACOSX/') || basename($rel) === '.DS_Store') return null;
        foreach (self::PROTECTED as $p) if ($rel === rtrim($p, '/') || str_starts_with($rel, $p)) return null; // never overwritten
        if (in_array($rel, self::ALLOWED_ROOT_FILES, true)) return $rel;
        foreach (self::ALLOWED_DIRS as $d) if (str_starts_with($rel, $d)) return $rel;
        return null; // outside the installable folders: ignored
    }

    /** Inspect a package without installing it. */
    public static function inspect(string $zipPath): array
    {
        if (!class_exists('ZipArchive')) throw new DomainException('The PHP zip extension (ZipArchive) is not installed on this server.');
        if (filesize($zipPath) > self::MAX_ZIP_MB * 1048576) throw new DomainException('Package is larger than ' . self::MAX_ZIP_MB . ' MB.');
        $z = new ZipArchive();
        if ($z->open($zipPath) !== true) throw new DomainException('Not a valid ZIP file.');
        if ($z->numFiles > self::MAX_FILES) { $z->close(); throw new DomainException('Package contains too many files.'); }
        // locate root (folder holding app/bootstrap.php)
        $root = null; $total = 0;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $st = $z->statIndex($i); $n = str_replace('\\', '/', $st['name']);
            $total += $st['size'];
            if (preg_match('#^(.*?)app/bootstrap\.php$#', $n, $m) && ($root === null || strlen($m[1]) < strlen($root))) $root = $m[1];
        }
        if ($root === null) { $z->close(); throw new DomainException('This ZIP is not a MyTask package (app/bootstrap.php not found).'); }
        if (substr_count($root, '/') > 3) { $z->close(); throw new DomainException('Package folder structure is too deep.'); }
        if ($total > 400 * 1048576) { $z->close(); throw new DomainException('Package expands to more than 400 MB.'); }
        $files = []; $skipped = 0;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $n = $z->getNameIndex($i);
            // reject symlinks (unix mode in external attributes)
            if ($z->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000)
                { $z->close(); throw new DomainException('Symbolic links are not allowed in update packages.'); }
            $rel = self::relPath($n, $root);
            if ($rel === null) { if (!str_ends_with($n, '/')) $skipped++; continue; }
            $files[$rel] = $i;
        }
        foreach (self::REQUIRED as $req) if (!isset($files[$req])) { $z->close(); throw new DomainException("Package is missing $req."); }
        $manifest = isset($files['update.json']) ? (json_decode((string) $z->getFromIndex($files['update.json']), true) ?: []) : [];
        $ver = json_decode((string) $z->getFromIndex($files['version.json']), true)['version'] ?? null;
        $version = (string) ($manifest['version'] ?? $ver ?? '');
        $z->close();
        if (!preg_match('/^\d+\.\d+\.\d+([.-][0-9A-Za-z.-]+)?$/', $version)) throw new DomainException('Package version is missing or invalid (version.json).');
        $migrations = array_values(array_filter(array_keys($files), fn($f) => preg_match('#^database/migrations/[^/]+\.sql$#', $f)));
        sort($migrations);
        $pending = [];
        try { $done = array_column(rows('SELECT migration FROM schema_migrations'), 'migration'); } catch (Throwable $e) { $done = []; }
        foreach ($migrations as $m) if (!in_array(basename($m), $done, true)) $pending[] = basename($m);
        return ['root' => $root, 'files' => $files, 'count' => count($files), 'skipped' => $skipped, 'version' => $version,
            'min_version' => (string) ($manifest['min_version'] ?? ''), 'notes' => (string) ($manifest['notes'] ?? ''),
            'delete' => array_values(array_filter((array) ($manifest['delete'] ?? []), 'is_string')), 'pending_migrations' => $pending,
            'sha256' => hash_file('sha256', $zipPath)];
    }

    /** Apply a package. Returns the system_updates id. */
    public function apply(string $zipPath, string $origName, bool $allowDowngrade = false): int
    {
        self::ensureTables();
        @set_time_limit(600);
        $info = self::inspect($zipPath);
        $from = self::currentVersion();
        if (!$allowDowngrade && version_compare($info['version'], $from, '<')) throw new DomainException("Package version {$info['version']} is older than the installed version $from. Tick \"allow downgrade\" to install it anyway.");
        if ($info['min_version'] && version_compare($from, $info['min_version'], '<')) throw new DomainException("This update needs version {$info['min_version']} or later first (installed: $from).");
        $uid = current_user()['id'] ?? null;
        $id = insert('system_updates', ['version_from' => $from, 'version_to' => $info['version'], 'status' => 'running', 'file_name' => mb_substr($origName, 0, 190),
            'sha256' => $info['sha256'], 'notes' => $info['notes'], 'user_id' => $uid]);
        $stamp = gmdate('Ymd-His') . '-' . $id;
        $staging = BASE_PATH . '/storage/updates/staging-' . $stamp;
        try {
            $this->log("Package {$origName} – version {$info['version']} ({$info['count']} files, {$info['skipped']} ignored). Installed: $from");
            // 1) extract to staging
            @mkdir($staging, 0750, true);
            $z = new ZipArchive(); $z->open($zipPath);
            foreach ($info['files'] as $rel => $idx) {
                $dest = $staging . '/' . $rel;
                if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
                $in = $z->getStream($z->getNameIndex($idx));
                if (!$in) throw new RuntimeException("Cannot read $rel from the package");
                $out = fopen($dest, 'wb'); stream_copy_to_stream($in, $out); fclose($out); fclose($in);
            }
            $z->close();
            $this->log('Extracted to staging.');
            // 2) sanity check the staged PHP (syntax) where a CLI php binary is available
            $this->lint($staging);
            // 3) backups
            $codeBk = $this->backupCode($stamp);
            $dbBk = $this->backupDatabase($stamp);
            update('system_updates', ['backup_code' => basename($codeBk), 'backup_db' => basename($dbBk)], 'id=?', [$id]);
            // 4) maintenance + copy
            file_put_contents(self::maintenanceFile(), (string) $id);
            $this->log('Maintenance mode on.');
            $n = 0;
            foreach (array_keys($info['files']) as $rel) {
                $dest = BASE_PATH . '/' . $rel;
                if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0755, true)) throw new RuntimeException('Cannot create folder for ' . $rel);
                if (!copy($staging . '/' . $rel, $dest)) throw new RuntimeException('Cannot write ' . $rel . ' – check file permissions.');
                $n++;
            }
            $this->log("Copied $n files.");
            foreach ($info['delete'] as $rel) {
                try { $safe = self::relPath($rel, ''); } catch (DomainException $e) { $safe = null; }
                if ($safe && is_file(BASE_PATH . '/' . $safe)) { @unlink(BASE_PATH . '/' . $safe); $this->log("Deleted $safe"); }
            }
            if (function_exists('opcache_reset')) @opcache_reset();
            // 5) migrations
            $this->runMigrations();
            @unlink(self::maintenanceFile());
            $this->log('Maintenance mode off. Update complete.');
            update('system_updates', ['status' => 'applied', 'log' => implode("\n", $this->log), 'finished_at' => now_utc()], 'id=?', [$id]);
            audit('system.updated', 'system', $id, ['from' => $from, 'to' => $info['version'], 'sha256' => $info['sha256']]);
        } catch (Throwable $e) {
            $this->log('ERROR: ' . $e->getMessage());
            $row = row('SELECT * FROM system_updates WHERE id=?', [$id]);
            if (!empty($row['backup_code']) && is_file(self::maintenanceFile())) { // files may be half-copied: restore code
                try { $this->restoreCode(self::backupDir() . '/' . $row['backup_code']); $this->log('Code restored from backup.'); }
                catch (Throwable $x) { $this->log('Restore failed: ' . $x->getMessage()); }
            }
            @unlink(self::maintenanceFile());
            update('system_updates', ['status' => 'failed', 'log' => implode("\n", $this->log), 'finished_at' => now_utc()], 'id=?', [$id]);
            audit('system.update_failed', 'system', $id, ['error' => $e->getMessage()]);
            self::rrmdir($staging);
            throw new DomainException('Update failed: ' . $e->getMessage());
        }
        self::rrmdir($staging);
        return $id;
    }

    private function lint(string $dir): void
    {
        $php = PHP_BINARY;
        if (!$php || !is_executable($php) || str_contains(basename($php), 'fpm') || !function_exists('proc_open')) { $this->log('Syntax check skipped (no CLI php binary).'); return; }
        $bad = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php') continue;
            $p = proc_open([$php, '-l', $f->getPathname()], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($p)) { $this->log('Syntax check skipped.'); return; }
            $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            if (proc_close($p) !== 0) $bad[] = substr($f->getPathname(), strlen($dir) + 1) . ': ' . trim(strtok($out, "\n"));
            if (count($bad) >= 5) break;
        }
        if ($bad) throw new RuntimeException("PHP syntax errors in package:\n" . implode("\n", $bad));
        $this->log('PHP syntax check passed.');
    }

    private function backupCode(string $stamp): string
    {
        $file = self::backupDir() . "/code-$stamp.zip";
        $z = new ZipArchive();
        if ($z->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot create code backup');
        $n = 0;
        foreach (self::ALLOWED_DIRS as $d) {
            if (!is_dir(BASE_PATH . '/' . $d)) continue;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/' . $d, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isLink() || !$f->isFile()) continue;
                $rel = substr(str_replace('\\', '/', $f->getPathname()), strlen(BASE_PATH) + 1);
                try { if (self::relPath($rel, '') === null) continue; } catch (DomainException $e) { continue; }
                $z->addFile($f->getPathname(), $rel); $n++;
            }
        }
        foreach (self::ALLOWED_ROOT_FILES as $rf) if (is_file(BASE_PATH . '/' . $rf)) { $z->addFile(BASE_PATH . '/' . $rf, $rf); $n++; }
        $z->close();
        $this->log("Code backup: " . basename($file) . " ($n files).");
        return $file;
    }

    /** Streaming SQL dump (structure + data) of the application database, gzipped. */
    private function backupDatabase(string $stamp): string
    {
        $file = self::backupDir() . "/db-$stamp.sql.gz";
        $gz = gzopen($file, 'wb6');
        if (!$gz) throw new RuntimeException('Cannot create database backup');
        $pdo = db();
        gzwrite($gz, "-- MyTask database backup " . gmdate('c') . " (version " . self::currentVersion() . ")\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type="BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
        $rows = 0;
        foreach ($tables as [$t]) {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
            gzwrite($gz, "\nDROP TABLE IF EXISTS `$t`;\n$create;\n");
            $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
            $batch = [];
            while ($r = $st->fetch()) {
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ')';
                $rows++;
                if (count($batch) >= 200) { gzwrite($gz, "INSERT INTO `$t` VALUES " . implode(",\n", $batch) . ";\n"); $batch = []; }
            }
            if ($batch) gzwrite($gz, "INSERT INTO `$t` VALUES " . implode(",\n", $batch) . ";\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        $this->log('Database backup: ' . basename($file) . ' (' . count($tables) . " tables, $rows rows).");
        return $file;
    }

    /** Run pending database/migrations/*.sql in name order. */
    public function runMigrations(): array
    {
        self::ensureTables();
        $done = array_column(rows('SELECT migration FROM schema_migrations'), 'migration');
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        sort($files);
        $ran = [];
        foreach ($files as $f) {
            $name = basename($f);
            if (in_array($name, $done, true)) continue;
            $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($f));
            foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '') continue;
                try { db()->exec($stmt); }
                catch (PDOException $e) {
                    // idempotency: tolerate "already exists" / "duplicate column/key" so re-running a migration is safe
                    if (!preg_match('/already exists|Duplicate (column|key)|1060|1061|1050/i', $e->getMessage())) throw new RuntimeException("Migration $name failed: " . $e->getMessage());
                }
            }
            q('INSERT INTO schema_migrations (migration) VALUES (?)', [$name]);
            $ran[] = $name;
            $this->log("Migration applied: $name");
        }
        if (!$ran) $this->log('No pending migrations.');
        return $ran;
    }

    /** Mark all shipped migrations as applied (fresh installs already have the full schema). */
    public static function markAllApplied(): void
    {
        self::ensureTables();
        foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $f) q('INSERT IGNORE INTO schema_migrations (migration) VALUES (?)', [basename($f)]);
    }

    private function restoreCode(string $zipFile): int
    {
        $z = new ZipArchive();
        if ($z->open($zipFile) !== true) throw new RuntimeException('Cannot open code backup');
        $n = 0;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $rel = self::relPath($z->getNameIndex($i), '');
            if ($rel === null) continue;
            $dest = BASE_PATH . '/' . $rel;
            if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
            file_put_contents($dest, $z->getFromIndex($i));
            $n++;
        }
        $z->close();
        if (function_exists('opcache_reset')) @opcache_reset();
        return $n;
    }

    private function restoreDatabase(string $gzFile): void
    {
        $gz = gzopen($gzFile, 'rb');
        if (!$gz) throw new RuntimeException('Cannot open database backup');
        $buf = ''; $pdo = db(); $tables = [];
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            while (!gzeof($gz)) {
                $line = gzgets($gz, 1 << 20);
                if ($line === false) break;
                if ($buf === '' && (str_starts_with(ltrim($line), '--') || trim($line) === '')) continue; // comment / blank line between statements
                if ($buf === '' && preg_match('/^DROP TABLE IF EXISTS `([^`]+)`;/', $line, $m)) $tables[] = $m[1];
                $buf .= $line;
                if (str_ends_with(rtrim($buf, "\r\n"), ';') && !self::inString($buf)) { $pdo->exec(trim($buf)); $buf = ''; }
            }
            if (trim($buf) !== '') $pdo->exec($buf);
            // tables created after the backup (e.g. by a migration) are removed so the schema matches the backup
            if ($tables) foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type="BASE TABLE"')->fetchAll(PDO::FETCH_COLUMN) as $t)
                if (!in_array($t, $tables, true)) $pdo->exec('DROP TABLE `' . str_replace('`', '', $t) . '`');
        } finally { gzclose($gz); $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
    }

    /** True when the SQL text ends inside an open single-quoted string. */
    private static function inString(string $sql): bool
    {
        $in = false; $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($c === '\\' && $in) { $i++; continue; }
            if ($c === "'") $in = !$in;
        }
        return $in;
    }

    /** Roll back an applied update: restore its code backup and optionally the database backup taken before it. */
    public function rollback(int $id, bool $withDatabase): void
    {
        self::ensureTables();
        $u = row('SELECT * FROM system_updates WHERE id=?', [$id]);
        if (!$u || $u['status'] !== 'applied' || !$u['backup_code']) throw new DomainException('This update cannot be rolled back.');
        $code = self::backupDir() . '/' . basename($u['backup_code']);
        $dbf = $u['backup_db'] ? self::backupDir() . '/' . basename($u['backup_db']) : null;
        if (!is_file($code)) throw new DomainException('The code backup file is missing.');
        if ($withDatabase && (!$dbf || !is_file($dbf))) throw new DomainException('The database backup file is missing.');
        @set_time_limit(600);
        file_put_contents(self::maintenanceFile(), 'rollback');
        try {
            $n = $this->restoreCode($code);
            $this->log("Restored $n files from " . basename($code));
            if ($withDatabase) { $this->restoreDatabase($dbf); self::ensureTables(); $this->log('Database restored from ' . basename($dbf)); }
        } finally { @unlink(self::maintenanceFile()); }
        // the restored database may predate this row – re-record the rollback
        if (row('SELECT id FROM system_updates WHERE id=?', [$id])) update('system_updates', ['status' => 'rolled_back', 'log' => trim(($u['log'] ?? '') . "\n" . implode("\n", $this->log))], 'id=?', [$id]);
        else insert('system_updates', ['version_from' => $u['version_to'], 'version_to' => $u['version_from'], 'status' => 'rolled_back', 'file_name' => 'rollback of #' . $id, 'log' => implode("\n", $this->log), 'user_id' => current_user()['id'] ?? null, 'finished_at' => now_utc()]);
        audit('system.rolled_back', 'system', $id, ['database' => $withDatabase]);
    }

    public static function backups(): array
    {
        $out = [];
        foreach (glob(self::backupDir() . '/{code,db}-*.{zip,gz}', GLOB_BRACE) ?: [] as $f) $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        @rmdir($dir);
    }

    public function getLog(): array { return $this->log; }
}
