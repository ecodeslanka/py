<?php
namespace Zayron;

use RuntimeException;
use ZipArchive;

/**
 * Replaces the program files with those from a ZAYRON zip.
 * Everything is checked and unpacked first; then files are swapped one by one, and put back if anything fails.
 */
final class Updater
{
    private const MAX_FILES = 20000;
    private const MAX_BYTES = 200 * 1024 * 1024;
    private const KEEP_BACKUPS = 3;

    private string $store;

    public function __construct(private string $root)
    {
        $this->store = $root . '/app/storage';
    }

    /** @return array{version: string, php: string} */
    public static function parseVersion(string $code): array
    {
        if (!preg_match("/'version' => '(\d+\.\d+\.\d+)', 'php' => '(\d+\.\d+\.\d+)'/", $code, $m)) {
            throw new RuntimeException(L('This is not a ZAYRON update file.', 'මෙය ZAYRON update ගොනුවක් නොවේ.'));
        }
        return ['version' => $m[1], 'php' => $m[2]];
    }

    public function version(): string
    {
        return self::parseVersion((string) file_get_contents($this->root . '/app/version.php'))['version'];
    }

    /** Installs the zip and returns the new version. */
    public function apply(string $zipFile): string
    {
        return $this->locked(function () use ($zipFile): string {
            $zip = new ZipArchive();
            if ($zip->open($zipFile, ZipArchive::RDONLY) !== true) {
                throw new RuntimeException(L('The file is not a valid zip.', 'මෙය වලංගු zip ගොනුවක් නොවේ.'));
            }
            $stage = $this->store . '/new-' . bin2hex(random_bytes(8));
            try {
                [$files, $new] = $this->inspect($zip);
                $this->unpack($zip, $files, $stage);
                $changed = array_values(array_filter(array_keys($files), fn ($f) => !is_file("$this->root/$f") || hash_file('sha256', "$this->root/$f") !== hash_file('sha256', "$stage/$f")));
                $this->swap($changed, $stage, $new['version']);
                return $new['version'];
            } finally {
                $zip->close();
                self::remove($stage);
            }
        });
    }

    /** Newest backup, or null. @return array{dir: string, from: string, time: int, new: string[], old: string[]}|null */
    public function backup(): ?array
    {
        $dirs = $this->backups();
        $info = $dirs ? json_decode((string) @file_get_contents(end($dirs) . '/backup.json'), true) : null;
        return is_array($info) ? ['dir' => end($dirs)] + $info : null;
    }

    /** Puts the files of the newest backup back and returns their version. */
    public function rollback(): string
    {
        return $this->locked(function (): string {
            $b = $this->backup() ?? throw new RuntimeException(L('There is no backup.', 'Backup එකක් නැත.'));
            foreach ([...$b['old'], ...$b['new']] as $f) {
                $this->mustWrite($f);
            }
            $this->flag('maintenance');
            try {
                $this->restore($b['dir'], $b['old'], $b['new']);
            } finally {
                @unlink($this->store . '/maintenance');
            }
            self::remove($b['dir']);
            return $b['from'];
        });
    }

    /** @return array{0: array<string, int>, 1: array{version: string, php: string}} relative path => zip index */
    private function inspect(ZipArchive $zip): array
    {
        $bad = new RuntimeException(L('This zip is not safe to install.', 'මෙම zip එක install කිරීම ආරක්ෂිත නැත.'));
        if ($zip->numFiles > self::MAX_FILES) {
            throw $bad;
        }
        $names = [];
        $bytes = 0;
        $prefix = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $s = $zip->statIndex($i);
            $name = $s['name'];
            $link = $zip->getExternalAttributesIndex($i, $os, $attr) && $os === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000;
            if ($link || ($s['encryption_method'] ?? 0) || $name === '' || preg_match('~[\x00-\x1f\\\\:]|^/|(^|/)\.{1,2}(/|$)|//~', $name) || ($bytes += $s['size']) > self::MAX_BYTES) {
                throw $bad;
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            $names[$name] = $i;
            if (preg_match('~^(.*/)?app/version\.php$~', $name, $m) && ($prefix === null || strlen($m[1] ?? '') < strlen($prefix))) {
                $prefix = $m[1] ?? '';
            }
        }
        $files = [];
        foreach ($names as $name => $i) {
            $name = (string) $name;
            if ($prefix !== null && str_starts_with($name, $prefix)) {
                $f = substr($name, strlen($prefix));
                // Your settings, stored data and the installer are never touched.
                if (!preg_match('~^(config\.php|install\.php|\.gitignore|\.user\.ini|tests/.*|app/storage/.*)$~i', $f)) {
                    $files[$f] = $i;
                }
            }
        }
        foreach (['app/version.php', 'app/bootstrap.php', 'app/Updater.php', 'index.php', 'api.php', 'schema.sql', 'vendor/autoload.php'] as $need) {
            if (!isset($files[$need])) {
                throw new RuntimeException(L("This is not a complete ZAYRON zip. Missing: $need", "මෙය සම්පූර්ණ ZAYRON zip එකක් නොවේ. නැති ගොනුව: $need"));
            }
        }
        $new = self::parseVersion((string) $zip->getFromIndex($files['app/version.php']));
        if (version_compare($new['version'], $this->version(), '<')) {
            throw new RuntimeException(L("The zip has an older version ({$new['version']}).", "Zip එකේ ඇත්තේ පැරණි version එකක් ({$new['version']})."));
        }
        if (version_compare(PHP_VERSION, $new['php'], '<')) {
            throw new RuntimeException(L("This version needs PHP {$new['php']} or newer.", "මෙම version එකට PHP {$new['php']} හෝ ඊට අලුත් එකක් අවශ්‍යයි."));
        }
        return [$files, $new];
    }

    private function unpack(ZipArchive $zip, array $files, string $stage): void
    {
        foreach ($files as $f => $i) {
            $s = $zip->statIndex($i);
            $data = $zip->getFromIndex($i);
            if ($data === false || strlen($data) !== $s['size'] || crc32($data) !== $s['crc']) {
                throw new RuntimeException(L("The zip is damaged: $f", "Zip එකේ දෝෂයක් ඇත: $f"));
            }
            if (str_ends_with($f, '.php') && !str_starts_with($f, 'vendor/')) {
                try {
                    token_get_all($data, TOKEN_PARSE);
                } catch (\ParseError) {
                    throw new RuntimeException(L("The zip has a broken file: $f", "Zip එකේ දෝෂ සහිත ගොනුවක් ඇත: $f"));
                }
            }
            self::folder(dirname("$stage/$f"));
            if (file_put_contents("$stage/$f", $data) !== strlen($data)) {
                throw new RuntimeException(L('Could not save the files. Is the disk full?', 'ගොනු සුරැකිය නොහැක. Disk එක පිරී ඇත්ද?'));
            }
        }
    }

    private function swap(array $changed, string $stage, string $version): void
    {
        foreach ($changed as $f) {
            $this->mustWrite($f);
        }
        $old = array_values(array_filter($changed, fn ($f) => is_file("$this->root/$f")));
        $new = array_values(array_diff($changed, $old));
        $dir = $this->store . '/backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6));
        self::folder($dir);
        foreach ($old as $f) {
            self::folder(dirname("$dir/files/$f"));
            if (!copy("$this->root/$f", "$dir/files/$f")) {
                self::remove($dir);
                throw new RuntimeException(L('Could not make the backup. Nothing was changed.', 'Backup එක සෑදිය නොහැකි විය. කිසිවක් වෙනස් කළේ නැත.'));
            }
        }
        file_put_contents("$dir/backup.json", json_encode(['from' => $this->version(), 'to' => $version, 'time' => time(), 'old' => $old, 'new' => $new]));
        $this->flag('maintenance');
        try {
            foreach ($changed as $f) {
                self::folder(dirname("$this->root/$f"));
                if (!@rename("$stage/$f", "$this->root/$f")) {
                    throw new RuntimeException("rename $f");
                }
                self::fresh("$this->root/$f");
            }
            $this->flag('migrate');
        } catch (\Throwable $e) {
            error_log('zayron update: ' . $e->getMessage());
            $this->restore($dir, $old, $new);
            self::remove($dir);
            throw new RuntimeException(L('The update failed and the old version was put back.', 'Update එක අසාර්ථකයි. පැරණි version එක නැවත තැබුවා.'));
        } finally {
            @unlink($this->store . '/maintenance');
        }
        foreach (array_slice($this->backups(), 0, -self::KEEP_BACKUPS) as $d) {
            self::remove($d);
        }
    }

    private function restore(string $dir, array $old, array $new): void
    {
        $failed = [];
        foreach ($old as $f) {
            // Copy next to the target first, so a file is never half written.
            if (!@copy("$dir/files/$f", "$this->root/$f.tmp") || !@rename("$this->root/$f.tmp", "$this->root/$f")) {
                $failed[] = $f;
            }
            self::fresh("$this->root/$f");
        }
        foreach ($new as $f) {
            if (is_file("$this->root/$f")) {
                @unlink("$this->root/$f");
                self::fresh("$this->root/$f");
            }
        }
        if ($failed) {
            throw new RuntimeException(L('Some files could not be put back. Copy them by hand from ', 'සමහර ගොනු නැවත තැබිය නොහැකි විය. මෙතැනින් අතින් copy කරන්න: ') . basename($dir));
        }
    }

    private function mustWrite(string $f): void
    {
        for ($d = dirname("$this->root/$f"); !file_exists($d); $d = dirname($d));
        if (!is_dir($d) || !is_writable($d) || is_dir("$this->root/$f")) {
            throw new RuntimeException(L("PHP may not change this file: $f. Nothing was changed.", "PHP ට මෙම ගොනුව වෙනස් කළ නොහැක: $f. කිසිවක් වෙනස් කළේ නැත."));
        }
    }

    private function locked(callable $fn): string
    {
        self::folder($this->store);
        if (!is_file($this->store . '/.htaccess')) {
            copy($this->root . '/app/.htaccess', $this->store . '/.htaccess');
        }
        $lock = fopen($this->store . '/update.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException(L('Another update is running.', 'වෙනත් update එකක් ක්‍රියාත්මක වේ.'));
        }
        return $fn();
    }

    private function flag(string $name): void
    {
        file_put_contents("$this->store/$name", (string) time());
    }

    /** @return string[] oldest first */
    private function backups(): array
    {
        return glob($this->store . '/backup-*', GLOB_ONLYDIR) ?: [];
    }

    private static function folder(string $dir): void
    {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException(L('PHP may not create folders here.', 'PHP ට මෙහි folders සෑදිය නොහැක.'));
        }
    }

    private static function fresh(string $file): void
    {
        clearstatcache(true, $file);
        if (function_exists('opcache_invalidate') && str_ends_with($file, '.php')) {
            @opcache_invalidate($file, true);
        }
    }

    /** Only for the new-* and backup-* folders made by this class. */
    private static function remove(string $dir): void
    {
        if (!is_dir($dir) || !preg_match('~/app/storage/(new|backup)-[\w-]+$~', $dir)) {
            return;
        }
        $all = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($all as $x) {
            $x->isDir() && !$x->isLink() ? @rmdir($x->getPathname()) : @unlink($x->getPathname());
        }
        @rmdir($dir);
    }
}
