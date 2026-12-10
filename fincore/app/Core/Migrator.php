<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Versioned database migrations (database/migrations/NNN_name.sql|php).
 * Each file runs once; applied files are recorded in schema_migrations.
 * PHP migrations return a callable(): void. Write them idempotently.
 */
final class Migrator
{
    public static function dir(): string
    {
        return FC_ROOT . '/database/migrations';
    }

    public static function ensureTable(): void
    {
        DB::pdo()->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            migration VARCHAR(150) NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    /** @return string[] migration file names not yet applied */
    public static function pending(): array
    {
        self::ensureTable();
        $done = array_column(DB::all('SELECT migration FROM schema_migrations'), 'migration');
        $files = glob(self::dir() . '/*.{sql,php}', GLOB_BRACE) ?: [];
        sort($files, SORT_NATURAL);
        $out = [];
        foreach ($files as $f) {
            $name = basename($f);
            if (!in_array($name, $done, true)) {
                $out[] = $name;
            }
        }
        return $out;
    }

    /** Run all pending migrations. Returns a log of what ran. Throws on the first failure. */
    public static function run(?callable $out = null): array
    {
        $log = [];
        foreach (self::pending() as $name) {
            $path = self::dir() . '/' . $name;
            if (str_ends_with($name, '.php')) {
                $fn = require $path;
                if (is_callable($fn)) {
                    $fn();
                }
            } else {
                $sql = preg_replace('/^\s*--.*$/m', '', (string)file_get_contents($path));
                foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
                    if (trim($stmt) !== '') {
                        DB::pdo()->exec($stmt);
                    }
                }
            }
            DB::query('INSERT INTO schema_migrations (migration) VALUES (?)', [$name]);
            $log[] = $name;
            if ($out) {
                $out($name);
            }
        }
        return $log;
    }

    /** Mark every current migration as applied (fresh installs whose schema.sql already contains them). */
    public static function markAllApplied(): void
    {
        foreach (self::pending() as $name) {
            DB::query('INSERT IGNORE INTO schema_migrations (migration) VALUES (?)', [$name]);
        }
    }

    // ---- helpers for idempotent PHP migrations ----
    public static function hasColumn(string $table, string $column): bool
    {
        return (bool)DB::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);
    }

    public static function hasIndex(string $table, string $index): bool
    {
        return (bool)DB::value('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$table, $index]);
    }

    public static function addColumn(string $table, string $column, string $definition): void
    {
        if (!self::hasColumn($table, $column)) {
            DB::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    public static function addIndex(string $table, string $index, string $columns): void
    {
        if (!self::hasIndex($table, $index)) {
            DB::pdo()->exec("ALTER TABLE `$table` ADD INDEX `$index` ($columns)");
        }
    }

    /** Grant permissions to every existing tenant role with one of the given slugs. */
    public static function grant(array $permKeys, array $roleSlugs): void
    {
        Permissions::sync();
        foreach ($permKeys as $k) {
            $pid = DB::value('SELECT id FROM permissions WHERE pkey = ?', [$k]);
            if (!$pid) {
                continue;
            }
            $in = implode(',', array_fill(0, count($roleSlugs), '?'));
            DB::query("INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT id, ? FROM roles WHERE slug IN ($in)", array_merge([$pid], $roleSlugs));
        }
    }

    public static function currentVersion(): string
    {
        try {
            $v = Settings::platform('app_version');
        } catch (\Throwable) {
            $v = null;
        }
        return $v ?: self::codeVersion();
    }

    public static function codeVersion(): string
    {
        $f = FC_ROOT . '/VERSION';
        return is_file($f) ? trim((string)file_get_contents($f)) : '1.0.0';
    }
}
