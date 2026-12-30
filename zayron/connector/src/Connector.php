<?php
namespace Zayron;

/** Protects one website. Decides locally, so the site never waits for the ZAYRON server. */
final class Connector
{
    const VERSION = '1.0.0';
    const SYNC_SECONDS = 60;
    const COOKIE = 'zy_pass';
    const POW_BITS = 16;

    /** @var array */
    public $c;
    /** @var array */
    public $o;
    /** @var Store */
    public $store;
    /** @var array state received from ZAYRON */
    private $state;

    public function __construct(array $config)
    {
        $this->c = $config + ['clamav_socket' => '', 'scan_root' => dirname(__DIR__, 2), 'scan_exclude' => ['.git', 'node_modules', 'cache']];
        $this->store = new Store(dirname(__DIR__) . '/storage');
        $this->state = $this->store->read('state');
        if (!$this->state) {
            $this->sync();
        }
        $this->load();
    }

    private function load(): void
    {
        $this->o = Options::clean($this->state['options'] ?? []) + [
            'trust_cloudflare' => true, 'secret' => $this->c['key'], 'spam_threshold' => 60,
            'blocked_extensions' => Options::BLOCKED_EXTENSIONS, 'clamav_socket' => $this->c['clamav_socket'],
        ];
    }

    /** False until the site is verified in the dashboard, or when it is paused there. */
    public function active(): bool
    {
        return !empty($this->state['active']);
    }

    /** @return array{0:string,1:int} allow | block | challenge, and the HTTP status */
    public function inspect(Request $r): array
    {
        $this->store->countRequest();
        $rule = $this->ipRule($r->ip);
        if ($rule === 'allow') {
            return ['allow', 200];
        }
        if ($rule === 'block') {
            return ['block', 403];
        }
        $o = $this->o;
        $subject = Ip::subject($r->ip);
        $hits = $this->store->hit('req', $subject, 60);
        if ($hits > $o['rate_limit']) {
            return $this->verdict($r, 'rate', 'too-many-requests', $o['rate_limit'] . '/min', 429, $hits === $o['rate_limit'] + 1);
        }
        if ($r->method === 'POST' && in_array(rtrim($r->path, '/'), $o['login_paths'], true)
            && ($hits = $this->store->hit('login', $subject, 300)) > 10) {
            return $this->verdict($r, 'login', 'too-many-logins', '10 / 5 min', 429, $hits % 10 === 1);
        }

        $genuine = false;
        $engine = Bots::searchEngine($r->userAgent);
        if ($engine) {
            $known = $this->cachedBot($engine, $r->ip);
            if ($known === false) {
                return $this->verdict($r, 'fakebot', "fake-$engine", $r->userAgent);
            }
            $genuine = $known === true;
        }
        if (preg_match(Detector::SCANNER_UA, $r->userAgent, $m)) {
            return $this->verdict($r, 'scanner', 'attack-tool', $m[0]);
        }
        if ($o['block_ai_bots'] && preg_match(Bots::AI, $r->userAgent, $m)) {
            return $this->verdict($r, 'aibot', 'ai-crawler', $m[0], 403, $this->store->hit('aibot', $subject, 3600) === 1);
        }
        if ($o['block_tools'] && !$this->excluded($r->path) && (trim($r->userAgent) === '' || preg_match(Bots::TOOLS, $r->userAgent))) {
            return $this->verdict($r, 'bot', 'simple-bot', $r->userAgent, 403, $this->store->hit('bot', $subject, 3600) === 1);
        }
        if (preg_match(Detector::PROBE_PATH, $r->path)) {
            return $this->verdict($r, 'probe', 'secret-file', $r->path);
        }
        foreach ($r->files as $f) { // checked even on excluded paths
            $bad = FileScanner::checkUpload($f['name'], $f['tmp'], $o);
            if ($bad) {
                return $this->verdict($r, 'upload', $bad['rule'], $bad['detail']);
            }
        }
        if ($this->excluded($r->path)) {
            return ['allow', 200];
        }
        $hit = Detector::inspect($r, $o['exclude_fields']);
        if ($hit) {
            return $this->verdict($r, $hit['type'], $hit['rule'], $hit['detail']);
        }
        if ($o['under_attack'] && !$genuine && !$this->passedCheck($r)) {
            return ['challenge', 503];
        }
        if ($r->method === 'POST' && $o['spam_check'] && $r->post) {
            $d = $this->checkSpam($r, false);
            if ($d[0] !== 'allow') {
                return $d;
            }
        }
        if ($o['ai_review']) {
            $this->queueForAi($r);
        }
        return ['allow', 200];
    }

    public function checkSpam(Request $r, bool $needToken): array
    {
        // inspect() already counted this message when it checks every form; do not count it twice.
        $seen = !$needToken || !$this->o['spam_check'] ? function ($hash) {
            return $this->store->hit('message', $hash, 3600);
        } : null;
        $s = Spam::score($r->post, $this->o, $needToken, $seen);
        return $s['score'] >= $this->o['spam_threshold']
            ? $this->verdict($r, 'spam', 'spam-form', $s['score'] . ': ' . implode(', ', $s['reasons']))
            : ['allow', 200];
    }

    public function verdict(Request $r, string $type, string $rule, string $detail, int $status = 403, bool $log = true): array
    {
        $block = $this->o['mode'] === 'block';
        if ($log) {
            $this->store->push('events', ['t' => time(), 'ip' => $r->ip, 'type' => $type, 'rule' => $rule,
                'action' => $block ? 'block' : 'monitor', 'method' => substr($r->method, 0, 10), 'path' => substr($r->path, 0, 255),
                'detail' => substr($detail, 0, 255), 'ua' => substr($r->userAgent, 0, 255)]);
        }
        return $block ? ['block', $status] : ['allow', 200];
    }

    private function ipRule(string $ip): string
    {
        $found = '';
        $b = Ip::pack($ip);
        foreach ($this->state['rules'] ?? [] as $r) { // [start hex, end hex, action, expires, source]
            if (($r[3] && $r[3] < time()) || ($r[4] === 'auto' && $this->o['mode'] !== 'block')) {
                continue;
            }
            if (strcmp($b, (string) hex2bin($r[0])) >= 0 && strcmp($b, (string) hex2bin($r[1])) <= 0) {
                if ($r[2] === 'allow') {
                    return 'allow';
                }
                $found = 'block';
            }
        }
        return $found;
    }

    private function excluded(string $path): bool
    {
        if (strpos($path, '..') === false) {
            foreach ($this->o['exclude_paths'] as $prefix) {
                if (strncmp($path, $prefix, strlen($prefix)) === 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private function cachedBot(string $engine, string $ip): ?bool
    {
        $cache = $this->store->read('bots');
        $k = "$engine|$ip";
        if (isset($cache[$k]) && $cache[$k][1] > time()) {
            return $cache[$k][0];
        }
        // DNS can be slow, so one address costs at most one lookup per day (per 10 minutes if unanswered).
        $ok = Bots::isGenuine($engine, $ip);
        $cache = array_slice(array_filter($cache, static function ($v) {
            return $v[1] > time();
        }), -500, null, true);
        $cache[$k] = [$ok, time() + ($ok === null ? 600 : 86400)];
        $this->store->write('bots', $cache);
        return $ok;
    }

    /* ---------- "under attack" browser check ---------- */

    private function challenge(Request $r, int $ts): string
    {
        return $ts . '.' . substr(hash_hmac('sha256', "$ts|" . Ip::subject($r->ip) . "|$r->userAgent", $this->c['key']), 0, 32);
    }

    private function passedCheck(Request $r): bool
    {
        $p = explode('.', $r->cookies[self::COOKIE] ?? '');
        return count($p) === 3 && ctype_digit($p[0]) && (int) $p[0] > time() - 7200 && (int) $p[0] <= time()
            && hash_equals($this->challenge($r, (int) $p[0]), "$p[0].$p[1]") && Pow::valid("$p[0].$p[1]", $p[2], self::POW_BITS);
    }

    public function showChallenge(Request $r): void
    {
        http_response_code(503);
        header('Cache-Control: no-store');
        header('Retry-After: 5');
        header('Content-Type: text/html; charset=utf-8');
        $data = json_encode(['c' => $this->challenge($r, time()), 'b' => self::POW_BITS, 'n' => self::COOKIE]);
        echo '<!doctype html><html lang="si"><meta charset="utf-8"><meta name="robots" content="noindex"><meta name="viewport" content="width=device-width">'
            . '<title>Security check</title><body style="font-family:system-ui,sans-serif;max-width:34rem;margin:18vh auto;padding:0 1rem;line-height:1.6;color:#0b1650">'
            . '<h1 style="font-size:1.4rem">ඔබේ browser එක පරීක්ෂා කරමින්…</h1><p>මෙයට තත්පර කිහිපයක් ගතවේ.<br><span lang="en">Checking your browser. This takes a few seconds.</span></p>'
            . '<noscript>JavaScript අවශ්‍යයි. <span lang="en">JavaScript is required.</span></noscript><p><small>Protected by ZAYRON</small></p><script>'
            . file_get_contents(__DIR__ . '/pow.js')
            . "var d=$data;zySolve(d.c,d.b,function(n){document.cookie=d.n+'='+d.c+'.'+n+';path=/;max-age=7200;SameSite=Lax'+(location.protocol==='https:'?';Secure':'');location.reload()});</script></body></html>";
        exit;
    }

    public static function refuse(int $status): void
    {
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($status === 429) {
            header('Retry-After: 60');
        }
        $en = $status === 429 ? 'Too many requests. Please wait a minute and try again.' : 'This request was blocked for security reasons.';
        if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $en]);
            exit;
        }
        $si = $status === 429 ? 'ඉල්ලීම් වැඩියි. කරුණාකර විනාඩියකින් නැවත උත්සාහ කරන්න.' : 'ආරක්ෂක හේතූන් මත මෙම ඉල්ලීම අවහිර කරන ලදී.';
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="si"><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            . "<title>$status</title><body style=\"font-family:system-ui,sans-serif;max-width:34rem;margin:15vh auto;padding:0 1rem;line-height:1.6;color:#0b1650\">"
            . "<h1>$status</h1><p>$si</p><p lang=\"en\">$en</p><p><small>Protected by ZAYRON</small></p></body></html>";
        exit;
    }

    /* ---------- unclear requests for the AI ---------- */

    private function queueForAi(Request $r): void
    {
        foreach (['query' => $r->query, 'post' => $r->post] as $source => $values) {
            foreach ($values as $name => $value) {
                if (strlen($value) < 6 || preg_match(Detector::SECRET_FIELD, (string) $name)
                    || in_array(explode('[', (string) $name)[0], $this->o['exclude_fields'], true)) {
                    continue;
                }
                $signs = preg_match_all('~[<>{}`|\\\\]|--|\$\(|\b(?:select|union|script|onerror|exec|eval|curl|wget|base64|sleep|char|concat|passwd)\b|%[0-9a-f]{2}|0x[0-9a-f]{4}~i', $value);
                if ($signs >= 2 && $this->store->hit('ai', 'all', 3600) <= 100) {
                    // Remove email addresses and long numbers: the AI does not need personal data.
                    $sample = preg_replace(['~[\w.+-]+@[\w-]+\.[\w.]+~', '~\+?\d[\d \-]{6,}\d~'], ['[email]', '[number]'], substr($value, 0, 1000));
                    $this->store->push('review', ['t' => time(), 'ip' => $r->ip, 'method' => $r->method,
                        'path' => substr($r->path, 0, 255), 'field' => substr("$source:$name", 0, 100), 'sample' => $sample]);
                    return;
                }
            }
        }
    }

    /* ---------- talking to the ZAYRON server ---------- */

    /** Runs after the page was sent. */
    public function afterRequest(): void
    {
        $age = time() - ($this->state['tried'] ?? 0);
        if ($age >= self::SYNC_SECONDS || ($age >= 5 && empty($this->state['failed']) && $this->store->hasQueued('events'))) {
            $this->sync();
        }
        if (random_int(1, 500) === 1) {
            $this->store->sweep();
        }
        if (!empty($this->state['scan_requested']) && (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'))) {
            $this->scanFiles();
        }
    }

    public function sync(): void
    {
        $this->store->exclusively('sync', function () {
            $old = $this->store->read('state');
            if (time() - ($old['tried'] ?? 0) < 5) {
                $this->state = $old;
                return;
            }
            $this->store->write('state', ['tried' => time()] + $old); // back off even if this process dies
            $events = $this->store->take('events', 200);
            $requests = $this->store->takeRequestCount();
            $review = $this->store->take('review', 20);
            $new = $this->call('sync', ['version' => self::VERSION, 'php' => PHP_VERSION, 'requests' => $requests, 'events' => $events, 'review' => $review]);
            if ($new === null) {
                foreach ($events as $e) {
                    $this->store->push('events', $e);
                }
                $this->state = ['failed' => true, 'tried' => time()] + $old;
            } else {
                $this->state = ['tried' => time()] + $new;
            }
            $this->store->write('state', $this->state);
        });
    }

    /** @return array{files:int,findings:array}|null null when another scan is running */
    public function scanFiles(): ?array
    {
        $result = null;
        $this->store->exclusively('scan', function () use (&$result) {
            $old = $this->store->read('files');
            $root = (string) realpath($this->c['scan_root']);
            $r = FileScanner::scanSite($root, (string) realpath(dirname(__DIR__)), ($old['root'] ?? '') === $root ? $old['files'] : [],
                $this->c['scan_exclude'], $this->c['clamav_socket']);
            foreach (array_chunk($r['findings'], 500) ?: [[]] as $chunk) {
                if ($this->call('files', ['files' => $r['files'], 'findings' => $chunk]) === null) {
                    throw new \RuntimeException('Could not send the scan result to ZAYRON');
                }
            }
            $this->store->write('files', ['root' => $root, 'files' => $r['baseline']]);
            unset($this->state['scan_requested']);
            $this->store->write('state', $this->state);
            $result = $r;
        });
        return $result;
    }

    /** POST JSON to the ZAYRON API; null when it did not work. */
    public function call(string $action, array $data): ?array
    {
        $ch = curl_init($this->c['api'] . '?a=' . $action);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Zayron-Key: ' . $this->c['key']],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $json = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($json)) {
            error_log("zayron: $action failed: HTTP $status " . curl_error($ch));
            return null;
        }
        return $json;
    }
}
