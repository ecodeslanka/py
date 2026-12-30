<?php
namespace Zayron;

/** Small files in storage/. Each starts with a PHP exit line, so a web server never shows its content. */
final class Store
{
    const GUARD = "<?php exit; ?>\n";
    /** @var string */
    private $dir;

    public function __construct(string $dir)
    {
        $this->dir = $dir;
        if (!is_dir("$dir/c")) {
            @mkdir("$dir/c", 0700, true);
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException("$dir is not writable");
        }
    }

    public function read(string $name): array
    {
        $raw = @file_get_contents("$this->dir/$name.php");
        $data = $raw === false ? null : json_decode(substr($raw, strlen(self::GUARD)), true);
        return is_array($data) ? $data : [];
    }

    public function write(string $name, array $data): void
    {
        $tmp = "$this->dir/$name." . bin2hex(random_bytes(6)) . '.php';
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if (file_put_contents($tmp, self::GUARD . $json) !== false) {
            rename($tmp, "$this->dir/$name.php"); // atomic: readers never see half a file
        }
    }

    /** Add one line to a queue, up to 1 MB. */
    public function push(string $name, array $row): void
    {
        $f = "$this->dir/$name.php";
        if ((int) @filesize($f) < 1048576) {
            $line = json_encode($row, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
            file_put_contents($f, (is_file($f) ? '' : self::GUARD) . $line, FILE_APPEND | LOCK_EX);
        }
    }

    /** Take up to $max queued rows; the rest stay. */
    public function take(string $name, int $max): array
    {
        $f = @fopen("$this->dir/$name.php", 'c+');
        if (!$f || !flock($f, LOCK_EX)) {
            return [];
        }
        $lines = array_slice(explode("\n", trim((string) stream_get_contents($f))), 1);
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, self::GUARD . implode("\n", array_slice($lines, $max)) . (count($lines) > $max ? "\n" : ''));
        fclose($f);
        return array_values(array_filter(array_map(static function ($l) {
            return json_decode($l, true);
        }, array_slice($lines, 0, $max)), 'is_array'));
    }

    public function hasQueued(string $name): bool
    {
        clearstatcache();
        return (int) @filesize("$this->dir/$name.php") > strlen(self::GUARD);
    }

    /** Count a hit in a fixed time window. */
    public function hit(string $bucket, string $key, int $window): int
    {
        $f = @fopen("$this->dir/c/" . sha1("$bucket|$key|" . intdiv(time(), $window)), 'c+');
        if (!$f) {
            return 0;
        }
        flock($f, LOCK_EX);
        $n = (int) stream_get_contents($f) + 1;
        rewind($f);
        fwrite($f, (string) $n);
        fclose($f);
        return $n;
    }

    public function countRequest(): void
    {
        @file_put_contents("$this->dir/requests", '.', FILE_APPEND);
    }

    public function takeRequestCount(): int
    {
        $tmp = "$this->dir/requests." . getmypid();
        if (!@rename("$this->dir/requests", $tmp)) {
            return 0;
        }
        $n = (int) filesize($tmp);
        unlink($tmp);
        return $n;
    }

    public function sweep(): void
    {
        foreach (glob("$this->dir/c/*") ?: [] as $f) {
            if (@filemtime($f) < time() - 90000) {
                @unlink($f);
            }
        }
    }

    /** Run $fn unless another process is already doing it. */
    public function exclusively(string $name, callable $fn): bool
    {
        $f = fopen("$this->dir/$name.lock", 'c');
        if (!$f || !flock($f, LOCK_EX | LOCK_NB)) {
            return false;
        }
        try {
            $fn();
        } finally {
            flock($f, LOCK_UN);
            fclose($f);
        }
        return true;
    }
}
