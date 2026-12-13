<?php
declare(strict_types=1);

/** Runs versioned .sql files from database/migrations in name order, once each. */
final class Migrator
{
    public static function ensureTable(): void
    {
        DB::run('CREATE TABLE IF NOT EXISTS schema_migrations (
            migration VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function pending(): array
    {
        self::ensureTable();
        $done = array_flip(DB::col('SELECT migration FROM schema_migrations'));
        $files = glob(BASE_PATH . '/database/migrations/*.{sql,php}', GLOB_BRACE) ?: [];
        sort($files, SORT_STRING);
        return array_values(array_filter($files, fn($f) => !isset($done[basename($f)])));
    }

    /** @return string[] names of migrations that ran */
    public static function run(): array
    {
        $ran = [];
        foreach (self::pending() as $file) {
            $name = basename($file);
            if (str_ends_with($file, '.php')) {
                $fn = require $file;
                if (is_callable($fn)) {
                    $fn(DB::pdo());
                }
            } else {
                foreach (self::splitSql((string)file_get_contents($file)) as $stmt) {
                    DB::pdo()->exec($stmt);
                }
            }
            DB::run('INSERT INTO schema_migrations (migration, applied_at) VALUES (?, NOW())', [$name]);
            $ran[] = $name;
        }
        return $ran;
    }

    /** Splits a SQL file into statements (ignores ; inside quotes and -- comments). */
    public static function splitSql(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $q = null;
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($q === null && $ch === '-' && ($sql[$i + 1] ?? '') === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                $buf .= "\n";
                continue;
            }
            if ($q !== null) {
                $buf .= $ch;
                if ($ch === '\\') {
                    $buf .= $sql[++$i] ?? '';
                    continue;
                }
                if ($ch === $q) {
                    $q = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $q = $ch;
                $buf .= $ch;
                continue;
            }
            if ($ch === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }
}
