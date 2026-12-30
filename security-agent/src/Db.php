<?php
namespace SecurityAgent;

use PDO;

/** Thin PDO wrapper. Write table names as {name}; the prefix is added here. */
final class Db
{
    /** @var PDO */
    private $pdo;
    /** @var string */
    private $prefix;

    public function __construct(array $c)
    {
        if (!preg_match('/^[a-z0-9_]*$/i', $c['db_prefix'])) {
            throw new \InvalidArgumentException('Invalid db_prefix');
        }
        $this->prefix = $c['db_prefix'];
        $this->pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['db_host'], $c['db_port'], $c['db_name']),
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
            ]
        );
    }

    public function run(string $sql, array $args = []): \PDOStatement
    {
        $st = $this->pdo->prepare(preg_replace('/\{(\w+)\}/', $this->prefix . '$1', $sql));
        $st->execute($args);
        return $st;
    }

    public function all(string $sql, array $args = []): array
    {
        return $this->run($sql, $args)->fetchAll();
    }

    public function one(string $sql, array $args = []): ?array
    {
        return $this->run($sql, $args)->fetch() ?: null;
    }

    /** @return mixed */
    public function value(string $sql, array $args = [])
    {
        $v = $this->run($sql, $args)->fetchColumn();
        return $v === false ? null : $v;
    }

    public function installSchema(): void
    {
        $sql = str_replace('{prefix}', $this->prefix, file_get_contents(dirname(__DIR__) . '/schema.sql'));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $this->pdo->exec($statement);
        }
    }

    public function getMeta(string $k): ?string
    {
        return $this->value('SELECT v FROM {meta} WHERE k = ?', [$k]);
    }

    public function setMeta(string $k, string $v): void
    {
        $this->run('INSERT INTO {meta} (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
    }

    /** Count a hit in a fixed time window and return the total so far. */
    public function hit(string $bucket, string $key, int $window): int
    {
        $slot = intdiv(time(), $window);
        $id = sha1("$bucket|$key|$slot");
        $this->run(
            'INSERT INTO {counters} (id, bucket, hits, expires_at) VALUES (?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = hits + 1',
            [$id, $bucket, ($slot + 1) * $window]
        );
        return (int) $this->value('SELECT hits FROM {counters} WHERE id = ?', [$id]);
    }

    /** Make text safe to store in a short utf8mb4 column. */
    public static function clip(string $s, int $max = 255): string
    {
        $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s);
        if (!preg_match('//u', $s)) {
            $s = preg_replace('/[^\x20-\x7E]/', '?', $s);
        }
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : '';
    }
}
