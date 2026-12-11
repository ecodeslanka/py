<?php
declare(strict_types=1);

/**
 * Applies database/migrations/*.sql files once each, in filename order.
 * Used by the installer and by the system update installer.
 */
final class Migrator
{
    public static function ensureTable(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            name VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public static function files(): array
    {
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        sort($files, SORT_STRING);
        return $files;
    }

    public static function pending(PDO $pdo): array
    {
        self::ensureTable($pdo);
        $done = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_filter(self::files(), fn($f) => !in_array(basename($f), $done, true)));
    }

    /** @return string[] names applied */
    public static function migrate(PDO $pdo): array
    {
        $applied = [];
        foreach (self::pending($pdo) as $file) {
            $name = basename($file);
            foreach (self::statements((string)file_get_contents($file)) as $sql) {
                try {
                    $pdo->exec($sql);
                } catch (PDOException $e) {
                    throw new RuntimeException('Migration ' . $name . ' failed: ' . $e->getMessage());
                }
            }
            $stmt = $pdo->prepare('INSERT INTO schema_migrations (name, applied_at) VALUES (?, ?)');
            $stmt->execute([$name, date('Y-m-d H:i:s')]);
            $applied[] = $name;
        }
        return $applied;
    }

    /** Split a SQL file into statements (statements end with ";" at end of line). */
    public static function statements(string $sql): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $sql) as $line) {
            $t = ltrim($line);
            if ($t === '' || str_starts_with($t, '--') || str_starts_with($t, '#')) {
                continue;
            }
            $lines[] = $line;
        }
        $parts = preg_split('/;\s*(\n|$)/', implode("\n", $lines));
        return array_values(array_filter(array_map('trim', $parts), fn($s) => $s !== ''));
    }
}
