<?php
declare(strict_types=1);

/** Plain-PHP MySQL dump (no shell access needed on shared hosting). */
final class Backup
{
    public static function databaseTo(string $file): void
    {
        $pdo = DB::pdo();
        $fh = fopen($file, 'wb');
        if (!$fh) {
            throw new RuntimeException('Cannot write backup file.');
        }
        fwrite($fh, "-- TailorMate database backup\n-- Version " . APP_VERSION . ' at ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
        foreach ($tables as [$table]) {
            $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n" . $create . ";\n\n");
            $stmt = $pdo->query('SELECT * FROM `' . $table . '`', PDO::FETCH_NUM);
            $batch = [];
            while ($row = $stmt->fetch()) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row);
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 200) {
                    fwrite($fh, 'INSERT INTO `' . $table . '` VALUES ' . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, 'INSERT INTO `' . $table . '` VALUES ' . implode(",\n", $batch) . ";\n");
            }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }

    public static function dir(): string
    {
        $dir = STORAGE_PATH . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function list(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/*.{zip,sql,gz}', GLOB_BRACE) ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    public static function safeName(string $name): ?string
    {
        return preg_match('/^[A-Za-z0-9_.-]+\.(zip|sql|gz)$/', $name) && is_file(self::dir() . '/' . $name) ? $name : null;
    }
}
