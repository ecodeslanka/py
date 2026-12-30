<?php
namespace Zayron;

/** Virus / web-shell checks for uploads, plus a full site scan with change detection. */
final class FileScanner
{
    // rule => [severity, regex, extensions it applies to (null = any)]
    const CODE_EXT = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht', 'inc'];
    const WATCH_EXT = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht', 'inc', 'js', 'html',
        'htm', 'htaccess', 'ini', 'py', 'pl', 'cgi', 'sh', 'asp', 'aspx', 'jsp'];
    const MEDIA_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'bmp', 'svg', 'pdf', 'txt', 'css'];
    const MAX_READ = 5242880;

    /** @return array{rule:string,detail:string}|null a reason to refuse the upload */
    public static function checkUpload(string $name, string $tmp, array $c): ?array
    {
        $base = strtolower(rtrim(basename(str_replace(['\\', "\0"], ['/', ''], $name)), ". \t"));
        foreach ($c['blocked_extensions'] as $ext) {
            // Also catches double extensions such as shell.php.jpg
            if (preg_match('~\.' . preg_quote($ext, '~') . '(?:\.|$)~', $base)) {
                return ['rule' => 'blocked-extension', 'detail' => $name];
            }
        }
        if ($tmp === '' || !is_file($tmp)) {
            return null;
        }
        $data = (string) file_get_contents($tmp, false, null, 0, self::MAX_READ);
        $ext = pathinfo($base, PATHINFO_EXTENSION);
        $found = self::signature($data, $ext, true);
        if ($found) {
            return ['rule' => $found[0], 'detail' => $name];
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && @getimagesize($tmp) === false) {
            return ['rule' => 'not-an-image', 'detail' => $name];
        }
        if ($ext === 'svg' && preg_match('~<script|\son\w+\s*=|javascript:|<!ENTITY~i', $data)) {
            return ['rule' => 'svg-script', 'detail' => $name];
        }
        $virus = self::clamav($tmp, $c['clamav_socket']);
        return $virus === null ? null : ['rule' => 'virus', 'detail' => "$virus in $name"];
    }

    /** @return array{0:string,1:string}|null rule, severity */
    public static function signature(string $data, string $ext, bool $isUpload = false): ?array
    {
        if (strpos($data, 'EICAR-STANDARD-' . 'ANTIVIRUS-TEST-FILE') !== false) {
            return ['eicar-test-virus', 'high'];
        }
        $isCode = in_array($ext, self::CODE_EXT, true);
        if ($isUpload || in_array($ext, self::MEDIA_EXT, true)) {
            if (!$isCode && preg_match('~<\?php\s|<\?=\s*(?:\$_(?:GET|POST|REQUEST|COOKIE)|`|(?:eval|system|exec|passthru|shell_exec)\b)~i', $data)) {
                return ['php-hidden-in-file', 'high'];
            }
        }
        if ($isCode) {
            $input = '\$_(?:GET|POST|REQUEST|COOKIE|SERVER)';
            $rules = [
                ['runs-visitor-input', 'high', '~\b(?:eval|assert|system|exec|shell_exec|passthru|popen|proc_open|create_function)\s*\(\s*@?(?:\w+\s*\(\s*)*' . $input . '~i'],
                ['calls-visitor-input', 'high', '~\$_(?:GET|POST|REQUEST|COOKIE)\s*\[[^\]]+\]\s*\(~i'],
                ['backtick-visitor-input', 'high', '~`[^`\n]*' . $input . '~i'],
                ['hidden-code', 'high', '~\b(?:eval|assert)\s*\(\s*@?(?:base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|strrev|hex2bin|convert_uudecode)\s*\(~i'],
                ['known-web-shell', 'high', '~\b(?:c99shell|r57shell|b374k|FilesMan|weevely|wso_?shell)\b~i'],
                ['big-encoded-block', 'medium', '~\beval\s*\(.*[A-Za-z0-9+/=]{2000,}|[A-Za-z0-9+/=]{2000,}.*\beval\s*\(~s'],
                ['includes-media-file', 'medium', '~\b(?:include|require)(?:_once)?\b[^;\n]*\.(?:ico|jpe?g|png|gif)[\'"]~i'],
            ];
            foreach ($rules as $r) {
                if (preg_match($r[2], $data) === 1) {
                    return [$r[0], $r[1]];
                }
            }
        }
        if (in_array($ext, ['js', 'html', 'htm', 'php'], true)
            && preg_match('~coinhive|cryptonight|document\.write\s*\(\s*unescape\s*\(~i', $data)) {
            return ['malicious-script', 'medium'];
        }
        if ($ext === 'htaccess' && preg_match('~(?:AddHandler|AddType|SetHandler)[^\n]*php[^\n]*\.(?:jpe?g|png|gif|ico|txt)~i', $data)) {
            return ['media-run-as-php', 'high'];
        }
        return null;
    }

    /** Ask a running clamd. Returns the virus name, or null when clean or not available. */
    public static function clamav(string $file, string $socket): ?string
    {
        if ($socket === '') {
            return null;
        }
        $s = @stream_socket_client($socket, $no, $err, 3);
        $f = $s ? @fopen($file, 'rb') : false;
        if (!$f) {
            error_log("zayron: ClamAV not checked: $err");
            return null;
        }
        stream_set_timeout($s, 30);
        fwrite($s, "zINSTREAM\0");
        while (!feof($f)) {
            $chunk = fread($f, 65536);
            if ($chunk === false || $chunk === '') {
                break;
            }
            if (@fwrite($s, pack('N', strlen($chunk)) . $chunk) === false) {
                break;
            }
        }
        @fwrite($s, pack('N', 0));
        $reply = trim((string) stream_get_contents($s), "\0\r\n ");
        fclose($f);
        fclose($s);
        if (preg_match('/^stream: (.+) FOUND$/', $reply, $m)) {
            return $m[1];
        }
        if ($reply !== 'stream: OK') {
            error_log("zayron: ClamAV reply: $reply");
        }
        return null;
    }

    /**
     * Scan the whole site. $baseline is path => sha256 from the last scan ([] the first time).
     * @return array{files:int,findings:array,baseline:array}
     */
    public static function scanSite(string $root, string $ownDir, array $baseline, array $skip, string $clamav): array
    {
        @set_time_limit(0);
        $root = realpath($root);
        if ($root === false || !is_dir($root)) {
            throw new \RuntimeException('scan_root does not exist');
        }
        $first = !$baseline;
        $now = $findings = [];
        $files = 0;
        $add = static function (string $path, string $rule, string $severity, string $sha) use (&$findings, $root) {
            $findings[] = ['path' => substr($path, strlen($root) + 1), 'rule' => $rule, 'severity' => $severity, 'sha256' => $sha];
        };
        $storage = $ownDir . DIRECTORY_SEPARATOR . 'storage';
        $it = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                static function ($f) use ($skip, $storage) {
                    return !$f->isLink() && !($f->isDir()
                        && (in_array($f->getFilename(), $skip, true) || $f->getPathname() === $storage));
                }
            ),
            \RecursiveIteratorIterator::LEAVES_ONLY,
            \RecursiveIteratorIterator::CATCH_GET_CHILD
        );
        foreach ($it as $f) {
            $path = $f->getPathname();
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $watch = in_array($ext, self::WATCH_EXT, true);
            if (!$f->isFile() || !$f->isReadable() || (!$watch && !in_array($ext, self::MEDIA_EXT, true))) {
                continue;
            }
            $sha = hash_file('sha256', $path);
            if ($sha === false) {
                continue;
            }
            $files++;
            // The connector's own rules would match themselves; its files are still change-checked.
            if (strpos($path, $ownDir . DIRECTORY_SEPARATOR) !== 0) {
                $data = (string) @file_get_contents($path, false, null, 0, self::MAX_READ);
                $hit = self::signature($data, $ext);
                if (!$hit && in_array($ext, self::CODE_EXT, true) && preg_match('~[\\\\/]uploads?[\\\\/]~i', $path)
                    && !preg_match('~^\s*(?:<\?php)?\s*(?://[^\n]*)?\s*$~', $data)) {
                    $hit = ['code-in-uploads', 'medium'];
                }
                if (!$hit && ($virus = self::clamav($path, $clamav)) !== null) {
                    $hit = ["virus:$virus", 'high'];
                }
                if ($hit) {
                    $add($path, $hit[0], $hit[1], $sha);
                }
            }
            if ($watch) {
                $now[$path] = $sha;
                if (!$first && ($baseline[$path] ?? '') !== $sha) {
                    $add($path, isset($baseline[$path]) ? 'file-changed' : 'file-new', 'info', $sha);
                }
            }
        }
        foreach (array_diff_key($baseline, $now) as $path => $sha) {
            $add($path, 'file-deleted', 'info', $sha);
        }
        return ['files' => $files, 'findings' => $findings, 'baseline' => $now];
    }
}
