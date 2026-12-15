<?php
declare(strict_types=1);

/**
 * Reads a .sql file one statement at a time, from a byte offset, without loading the whole file.
 * Used to load big exports and backups in small steps (each web request does a few seconds of work).
 * Skips -- , # and slash-star comments; understands quotes and backslash escapes.
 */
final class SqlReader
{
    private $fh;
    private string $buf = '';
    private int $bufStart;
    private int $i = 0;
    private bool $eof = false;

    public function __construct(string $path, int $offset = 0)
    {
        $this->fh = @fopen($path, 'rb');
        if (!$this->fh) {
            throw new UserError('Cannot open the file ' . basename($path) . '.');
        }
        fseek($this->fh, $offset);
        $this->bufStart = $offset;
    }

    public function __destruct()
    {
        if ($this->fh) fclose($this->fh);
    }

    /** Byte offset just after the last statement returned. */
    public function pos(): int
    {
        return $this->bufStart + $this->i;
    }

    /** Makes sure at least $n bytes from the read position are in the buffer (if the file has them). */
    private function need(int $n): bool
    {
        while (strlen($this->buf) - $this->i < $n && !$this->eof) {
            if ($this->i > 0) {
                $this->buf = substr($this->buf, $this->i);
                $this->bufStart += $this->i;
                $this->i = 0;
            }
            $chunk = fread($this->fh, 1 << 20);
            if ($chunk === false || $chunk === '') {
                $this->eof = true;
            } else {
                $this->buf .= $chunk;
            }
        }
        return strlen($this->buf) - $this->i >= $n;
    }

    /** Next statement (without the ;), or null at the end of the file. */
    public function next(): ?string
    {
        $st = '';
        $q = null;
        while (true) {
            if (!$this->need(1)) {
                $st = trim($st);
                return $st === '' ? null : $st;
            }
            if ($q === null) {
                $n = strcspn($this->buf, "'\"`;-#/", $this->i);
                if ($n > 0) {
                    $st .= substr($this->buf, $this->i, $n);
                    $this->i += $n;
                    continue;
                }
                $ch = $this->buf[$this->i];
                if ($ch === ';') {
                    $this->i++;
                    if (trim($st) !== '') return trim($st);
                    $st = '';
                    continue;
                }
                if ($ch === '#' || ($ch === '-' && $this->need(2) && $this->buf[$this->i + 1] === '-')) {
                    $this->skipTo("\n", 1);
                    $st .= "\n";
                    continue;
                }
                if ($ch === '/' && $this->need(2) && $this->buf[$this->i + 1] === '*') {
                    $this->i += 2;
                    $this->skipTo('*/', 2);
                    $st .= ' ';
                    continue;
                }
                if ($ch === "'" || $ch === '"' || $ch === '`') {
                    $q = $ch;
                }
                $st .= $ch;
                $this->i++;
                continue;
            }
            $n = strcspn($this->buf, $q . '\\', $this->i);
            if ($n > 0) {
                $st .= substr($this->buf, $this->i, $n);
                $this->i += $n;
                continue;
            }
            if ($this->buf[$this->i] === '\\') {
                $this->need(2);
                $st .= substr($this->buf, $this->i, 2);
                $this->i += 2;
                continue;
            }
            $st .= $q;
            $this->i++;
            $q = null;
        }
    }

    /** Moves past the next $end (or to the end of the file). */
    private function skipTo(string $end, int $len): void
    {
        while (true) {
            $p = strpos($this->buf, $end, $this->i);
            if ($p !== false) {
                $this->i = $p + $len;
                return;
            }
            $this->i = max($this->i, strlen($this->buf) - ($len - 1));
            if (!$this->need($len)) {
                $this->i = strlen($this->buf);
                return;
            }
        }
    }
}
