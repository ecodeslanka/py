<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Migrator;
use App\Core\Settings;

/**
 * System updates from a ZIP package (super admin only).
 *
 * Package layout:
 *   fincore-update.json   {"version":"1.1.1","title":"...","notes":"...","min_version":"1.1.0"}
 *   files/...             files to install, relative to the FINCORE root (app/, public/, lang/, database/, cron/, ...)
 *   delete.txt            optional: one relative path per line to remove
 *
 * Applying: validate -> back up every file that will be overwritten -> maintenance mode -> copy ->
 * (next request, so the new code is loaded) run database migrations -> record version -> users see "What's new".
 */
final class UpdateService
{
    public const MAX_BYTES = 64 * 1024 * 1024;
    private const ALLOWED_DIRS = ['app', 'public', 'lang', 'database', 'cron', 'config', 'tools', 'docs'];
    private const ALLOWED_ROOT_FILES = ['VERSION', 'README.md', 'CHANGELOG.md'];
    private const PROTECTED = ['config/config.local.php', 'public/uploads'];

    public static function root(): string
    {
        return FC_ROOT;
    }

    public static function dir(string $sub = ''): string
    {
        $d = config('storage_path') . '/updates' . ($sub !== '' ? '/' . $sub : '');
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }

    public static function maintenanceFile(): string
    {
        return config('storage_path') . '/cache/maintenance.flag';
    }

    /** Maintenance mode is active (auto-expires after 30 minutes so a failed update can never lock everyone out). */
    public static function inMaintenance(): bool
    {
        $f = self::maintenanceFile();
        return is_file($f) && filemtime($f) > time() - 1800;
    }

    public static function setMaintenance(bool $on): void
    {
        $f = self::maintenanceFile();
        if ($on) {
            @mkdir(dirname($f), 0750, true);
            file_put_contents($f, (string)time());
        } elseif (is_file($f)) {
            @unlink($f);
        }
    }

    public static function isValidVersion(string $v): bool
    {
        return (bool)preg_match('/^\d+\.\d+\.\d+([.-][0-9A-Za-z.-]+)?$/', $v);
    }

    /** Is a package-relative path one the updater may write? */
    public static function allowedPath(string $rel): bool
    {
        if ($rel === '' || str_contains($rel, "\0") || str_contains($rel, '\\') || str_starts_with($rel, '/') || preg_match('~(^|/)\.\.?(/|$)~', $rel) || preg_match('/^[a-zA-Z]:/', $rel)) {
            return false;
        }
        foreach (self::PROTECTED as $p) {
            if ($rel === $p || str_starts_with($rel, $p . '/')) {
                return false;
            }
        }
        $first = explode('/', $rel, 2)[0];
        if (!str_contains($rel, '/')) {
            return in_array($rel, self::ALLOWED_ROOT_FILES, true);
        }
        return in_array($first, self::ALLOWED_DIRS, true);
    }

    /**
     * Validate an uploaded package. Returns [manifest, files(rel => zip index), deletes[]].
     * @throws \RuntimeException
     */
    public static function inspect(string $zipPath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('The PHP zip extension is not installed on this server.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('The file is not a valid ZIP archive.');
        }
        try {
            $raw = $zip->getFromName('fincore-update.json');
            if ($raw === false) {
                throw new \RuntimeException('fincore-update.json was not found at the top of the ZIP.');
            }
            $m = json_decode($raw, true);
            if (!is_array($m) || !self::isValidVersion((string)($m['version'] ?? ''))) {
                throw new \RuntimeException('fincore-update.json is invalid or has no valid "version" (e.g. 1.2.0).');
            }
            $m['title'] = mb_substr(trim((string)($m['title'] ?? 'FINCORE ' . $m['version'])), 0, 200);
            $m['notes'] = mb_substr((string)($m['notes'] ?? ''), 0, 20000);
            $current = Migrator::currentVersion();
            if (version_compare($m['version'], $current, '<=')) {
                throw new \RuntimeException("Package version {$m['version']} is not newer than the installed version $current.");
            }
            if (!empty($m['min_version']) && version_compare($current, (string)$m['min_version'], '<')) {
                throw new \RuntimeException("This update needs version {$m['min_version']} or later installed first (installed: $current).");
            }
            if (!empty($m['requires_php']) && version_compare(PHP_VERSION, (string)$m['requires_php'], '<')) {
                throw new \RuntimeException("This update needs PHP {$m['requires_php']} or later (server: " . PHP_VERSION . ').');
            }
            $files = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $name = $st['name'];
                if (str_ends_with($name, '/')) {
                    continue; // directory entry
                }
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === \ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    throw new \RuntimeException("Symbolic links are not allowed in update packages ($name).");
                }
                if (in_array($name, ['fincore-update.json', 'delete.txt'], true)) {
                    continue;
                }
                if (!str_starts_with($name, 'files/')) {
                    throw new \RuntimeException("Unexpected entry \"$name\": package files must be inside files/.");
                }
                $rel = substr($name, 6);
                if (!self::allowedPath($rel)) {
                    throw new \RuntimeException("The package may not write \"$rel\".");
                }
                $total += (int)$st['size'];
                $files[$rel] = $i;
            }
            if ($total > 256 * 1024 * 1024) {
                throw new \RuntimeException('Package content is too large.');
            }
            $deletes = [];
            if (($d = $zip->getFromName('delete.txt')) !== false) {
                foreach (preg_split('/\R/', $d) as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    if (!self::allowedPath($line)) {
                        throw new \RuntimeException("delete.txt may not remove \"$line\".");
                    }
                    $deletes[] = $line;
                }
            }
            if (!$files && !$deletes) {
                throw new \RuntimeException('The package contains no files.');
            }
            return [$m, $files, $deletes];
        } finally {
            $zip->close();
        }
    }

    /** Store an uploaded package and register it (status uploaded). Returns the update id. */
    public static function upload(array $file): int
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed (error code ' . ($file['error'] ?? '?') . '). Check upload_max_filesize / post_max_size.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('Package is larger than 64 MB.');
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new \RuntimeException('Invalid upload.');
        }
        return self::register($file['tmp_name'], basename((string)$file['name']), true);
    }

    /** ZIP files copied to storage/updates/inbox by FTP or File Manager (for packages above the upload limit). */
    public static function inbox(): array
    {
        $out = [];
        foreach (glob(self::dir('inbox') . '/*.zip') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'time' => (int)filemtime($f)];
        }
        return $out;
    }

    /** Check and register a package from the inbox; the inbox copy is removed once registered. */
    public static function fromInbox(string $name): int
    {
        $name = basename($name);
        $path = self::dir('inbox') . '/' . $name;
        if (!preg_match('/^[\w.\-]+\.zip$/', $name) || !is_file($path) || is_link($path)) {
            throw new \RuntimeException('Package not found in storage/updates/inbox.');
        }
        if (filesize($path) > self::MAX_BYTES) {
            throw new \RuntimeException('Package is larger than 64 MB.');
        }
        $id = self::register($path, $name);
        @unlink($path);
        return $id;
    }

    public static function register(string $path, string $name, bool $move = false): int
    {
        [$m, $files, $deletes] = self::inspect($path);
        $sha = hash_file('sha256', $path);
        $id = DB::insert('system_updates', [
            'version' => $m['version'], 'from_version' => Migrator::currentVersion(), 'title' => $m['title'], 'notes' => $m['notes'],
            'file_name' => mb_substr(preg_replace('/[^\w.\-]/', '_', $name), 0, 200), 'sha256' => $sha, 'files_count' => count($files),
            'status' => 'uploaded', 'uploaded_by' => Auth::id(), 'log' => count($files) . ' file(s), ' . count($deletes) . ' deletion(s)',
        ]);
        $dest = self::dir() . "/package-$id.zip";
        if ($move && is_uploaded_file($path)) {
            move_uploaded_file($path, $dest);
        } else {
            copy($path, $dest);
        }
        Audit::log('update_uploaded', 'system_update', $id, null, ['version' => $m['version'], 'sha256' => $sha, 'files' => count($files)]);
        return $id;
    }

    /** Paths in the package that the web server cannot write. */
    public static function unwritable(array $rels): array
    {
        $bad = [];
        foreach ($rels as $rel) {
            $target = self::root() . '/' . $rel;
            $probe = $target;
            while (!file_exists($probe) && $probe !== self::root()) {
                $probe = dirname($probe);
            }
            if (!is_writable($probe) || (is_file($target) && !is_writable($target))) {
                $bad[] = $rel;
            }
        }
        return $bad;
    }

    /**
     * Step 1: back up and copy files (maintenance mode on). The database step runs in the next
     * request (finish()) so the newly installed code is the code that runs the migrations.
     */
    public static function applyFiles(int $id): void
    {
        $u = DB::row('SELECT * FROM system_updates WHERE id = ?', [$id]);
        // Only a package whose files were never installed (or were restored after a failed copy) may be applied.
        if (!$u || !in_array($u['status'], ['uploaded', 'failed'], true) || $u['backup_path']) {
            throw new \RuntimeException('This update cannot be applied (already installed or in progress).');
        }
        $pkg = self::dir() . "/package-$id.zip";
        if (!is_file($pkg) || hash_file('sha256', $pkg) !== $u['sha256']) {
            throw new \RuntimeException('The stored package is missing or was modified. Upload it again.');
        }
        [$m, $files, $deletes] = self::inspect($pkg);
        $bad = self::unwritable(array_merge(array_keys($files), $deletes));
        if ($bad) {
            throw new \RuntimeException('The web server cannot write: ' . implode(', ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' …' : '') . '. Fix file permissions and try again.');
        }
        $log = [];
        // Backup of everything that will change + list of files that are new (removed on rollback).
        $backup = self::dir() . "/backup-$id-" . date('Ymd_His') . '.zip';
        $bz = new \ZipArchive();
        if ($bz->open($backup, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the backup archive in storage/updates.');
        }
        $new = [];
        foreach (array_merge(array_keys($files), $deletes) as $rel) {
            $t = self::root() . '/' . $rel;
            if (is_file($t)) {
                $bz->addFile($t, $rel);
            } elseif (isset($files[$rel])) {
                $new[] = $rel;
            }
        }
        $bz->addFromString('.fincore-new-files.txt', implode("\n", $new));
        $bz->addFromString('.fincore-version.txt', Migrator::currentVersion());
        $bz->close();
        $log[] = 'Backup: ' . basename($backup) . ' (' . (count($files) + count($deletes) - count($new)) . ' existing file(s))';
        DB::update('system_updates', ['backup_path' => basename($backup), 'from_version' => Migrator::currentVersion()], ['id' => $id]);

        self::setMaintenance(true);
        $zip = new \ZipArchive();
        $zip->open($pkg);
        $written = 0;
        try {
            foreach ($files as $rel => $idx) {
                $t = self::root() . '/' . $rel;
                if (!is_dir(dirname($t)) && !@mkdir(dirname($t), 0755, true)) {
                    throw new \RuntimeException("Cannot create folder for $rel");
                }
                $data = $zip->getFromIndex($idx);
                if ($data === false) {
                    throw new \RuntimeException("Cannot read $rel from the package");
                }
                $tmp = $t . '.fcupd-' . bin2hex(random_bytes(4));
                if (file_put_contents($tmp, $data) === false || !@rename($tmp, $t)) {
                    @unlink($tmp);
                    throw new \RuntimeException("Cannot write $rel");
                }
                $written++;
            }
            foreach ($deletes as $rel) {
                $t = self::root() . '/' . $rel;
                if (is_file($t)) {
                    @unlink($t);
                }
            }
        } catch (\Throwable $e) {
            $zip->close();
            $log[] = "Copy failed after $written file(s): " . $e->getMessage() . ' — restoring backup';
            self::restore($backup);
            self::setMaintenance(false);
            DB::update('system_updates', ['status' => 'failed', 'backup_path' => null, 'log' => implode("\n", $log)], ['id' => $id]);
            throw new \RuntimeException('Update failed and the previous files were restored: ' . $e->getMessage());
        }
        $zip->close();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        $log[] = "Installed $written file(s), removed " . count($deletes);
        DB::update('system_updates', ['log' => implode("\n", $log)], ['id' => $id]);
        Audit::log('update_files_applied', 'system_update', $id, null, ['version' => $m['version'], 'files' => $written]);
    }

    /** Step 2: run migrations with the new code, record the version, leave maintenance mode. */
    public static function finish(int $id): array
    {
        $u = DB::row('SELECT * FROM system_updates WHERE id = ?', [$id]);
        if (!$u || $u['status'] !== 'uploaded' || !$u['backup_path']) {
            throw new \RuntimeException('This update is not waiting to be finished.');
        }
        $log = $u['log'] ? [$u['log']] : [];
        try {
            \App\Core\Permissions::sync();
            $ran = Migrator::run();
            $log[] = $ran ? 'Migrations: ' . implode(', ', $ran) : 'No database changes';
        } catch (\Throwable $e) {
            $log[] = 'Migration failed: ' . $e->getMessage();
            self::setMaintenance(false);
            DB::update('system_updates', ['status' => 'failed', 'log' => implode("\n", $log)], ['id' => $id]);
            Audit::log('update_failed', 'system_update', $id, null, ['error' => $e->getMessage()]);
            throw new \RuntimeException('Files were installed but a database migration failed: ' . $e->getMessage() . ' — you can roll back the files or fix and re-run migrations (php database/migrate.php).');
        }
        Settings::setPlatform('app_version', $u['version']);
        self::setMaintenance(false);
        DB::update('system_updates', ['status' => 'applied', 'applied_by' => Auth::id(), 'applied_at' => date('Y-m-d H:i:s'), 'log' => implode("\n", $log)], ['id' => $id]);
        Audit::log('update_applied', 'system_update', $id, null, ['version' => $u['version'], 'from' => $u['from_version']]);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return $ran;
    }

    /** Put the backed-up files back (database changes are not undone). */
    public static function rollback(int $id): void
    {
        $u = DB::row('SELECT * FROM system_updates WHERE id = ?', [$id]);
        if (!$u || !in_array($u['status'], ['applied', 'failed', 'uploaded'], true) || !$u['backup_path']) {
            throw new \RuntimeException('There is no backup to roll back for this update.');
        }
        $newer = DB::value("SELECT version FROM system_updates WHERE status = 'applied' AND id > ? ORDER BY id DESC LIMIT 1", [$id]);
        if ($newer) {
            throw new \RuntimeException("Roll back the newer update $newer first.");
        }
        $backup = self::dir() . '/' . basename($u['backup_path']);
        if (!is_file($backup)) {
            throw new \RuntimeException('The backup archive is missing.');
        }
        self::setMaintenance(true);
        self::restore($backup);
        self::setMaintenance(false);
        if ($u['from_version']) {
            Settings::setPlatform('app_version', $u['from_version']);
        }
        DB::update('system_updates', ['status' => 'rolled_back', 'log' => trim($u['log'] . "\nRolled back by " . (Auth::user()['username'] ?? 'cli') . ' at ' . date('Y-m-d H:i'))], ['id' => $id]);
        Audit::log('update_rolled_back', 'system_update', $id, null, ['version' => $u['version']]);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private static function restore(string $backup): void
    {
        $z = new \ZipArchive();
        if ($z->open($backup) !== true) {
            throw new \RuntimeException('Cannot open the backup archive.');
        }
        for ($i = 0; $i < $z->numFiles; $i++) {
            $name = $z->getNameIndex($i);
            if (str_starts_with($name, '.fincore-') || !self::allowedPath($name)) {
                continue;
            }
            $t = self::root() . '/' . $name;
            @mkdir(dirname($t), 0755, true);
            file_put_contents($t, $z->getFromIndex($i));
        }
        $new = $z->getFromName('.fincore-new-files.txt');
        foreach (array_filter(explode("\n", (string)$new)) as $rel) {
            if (self::allowedPath($rel) && is_file(self::root() . '/' . $rel)) {
                @unlink(self::root() . '/' . $rel);
            }
        }
        $z->close();
    }

    /** Release notes users have not seen yet (newest first). */
    public static function unseenFor(?string $lastSeen): array
    {
        try {
            $rows = DB::all("SELECT id, version, title, notes, applied_at FROM system_updates WHERE status IN ('applied','release_note') ORDER BY applied_at DESC, id DESC LIMIT 20");
        } catch (\Throwable) {
            return []; // migrations not run yet
        }
        if ($lastSeen === null || $lastSeen === '') {
            return array_slice($rows, 0, 1);
        }
        return array_values(array_filter($rows, fn($r) => version_compare($r['version'], $lastSeen, '>')));
    }

    /** Email the release note to every active company admin (and platform admins) with an email address. */
    public static function notifyAdmins(array $u): int
    {
        $n = 0;
        $rows = DB::all("SELECT u.email, u.full_name, u.tenant_id FROM users u LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.status = 'active' AND u.email IS NOT NULL AND u.email <> '' AND (u.is_super = 1 OR r.slug = 'company_admin')");
        $base = config('app_url') ?: ((($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/'));
        foreach ($rows as $r) {
            [$ok] = MailService::send($r['tenant_id'] ? (int)$r['tenant_id'] : null, $r['email'], "FINCORE updated to {$u['version']}: {$u['title']}",
                "Hello {$r['full_name']},\n\nFINCORE has been updated to version {$u['version']}.\n\n{$u['title']}\n\n{$u['notes']}\n\nSee what's new: $base/index.php?r=whats-new\n", 'system_update');
            $n += $ok ? 1 : 0;
        }
        return $n;
    }
}
