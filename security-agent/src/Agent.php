<?php
namespace SecurityAgent;

/** Decides what happens to a request, records events and blocks repeat attackers. */
final class Agent
{
    const SCORES = ['sqli' => 40, 'xss' => 40, 'traversal' => 40, 'command' => 40, 'code' => 40,
        'upload' => 50, 'scanner' => 30, 'probe' => 30, 'login' => 30, 'spam' => 20, 'rate' => 10];
    const MAX_BAN = 2592000;

    /** @var array */
    public $c;
    /** @var Db */
    public $db;

    public function __construct(array $c, Db $db)
    {
        $this->c = $c;
        $this->db = $db;
    }

    /** @return array{action:string,status:int,type:string,rule:string} action is allow or block */
    public function inspect(Request $r): array
    {
        $rule = $this->ipRule($r->ip);
        if ($rule && $rule['action'] === 'allow') {
            return $this->decision('allow', 200, 'allowlist', '');
        }
        if ($rule && ($rule['source'] === 'manual' || $this->c['mode'] === 'block')) {
            $this->db->run('UPDATE {ip_rules} SET hits = hits + 1 WHERE id = ?', [$rule['id']]);
            return $this->decision('block', 403, 'ip', 'blocked-ip');
        }

        $subject = Ip::subject($r->ip);
        list($max, $window) = $this->c['rate_limit'];
        $hits = $this->db->hit('req', $subject, $window);
        if ($hits > $max) {
            return $this->verdict($r, 'rate', 'too-many-requests', "$max / {$window}s", 429, $hits === $max + 1);
        }
        if ($r->method === 'POST' && in_array(rtrim($r->path, '/'), $this->c['login_paths'], true)) {
            list($max, $window) = $this->c['login_limit'];
            $hits = $this->db->hit('login', $subject, $window);
            if ($hits > $max) {
                return $this->verdict($r, 'login', 'too-many-logins', "$max / {$window}s", 429, ($hits - $max) % 10 === 1);
            }
        }

        if (preg_match(Detector::SCANNER_UA, $r->userAgent, $m)) {
            return $this->verdict($r, 'scanner', 'attack-tool', $m[0]);
        }
        if (preg_match(Detector::PROBE_PATH, $r->path)) {
            return $this->verdict($r, 'probe', 'secret-file', $r->path);
        }
        // Uploads are checked even on excluded paths.
        foreach ($r->files as $f) {
            $bad = Scanner::checkUpload($f['name'], $f['tmp'], $this->c);
            if ($bad) {
                return $this->verdict($r, 'upload', $bad['rule'], $bad['detail']);
            }
        }
        if ($this->isExcluded($r->path)) {
            return $this->decision('allow', 200, '', '');
        }
        $hit = Detector::inspect($r, $this->c['exclude_fields']);
        if ($hit) {
            return $this->verdict($r, $hit['type'], $hit['rule'], $hit['detail']);
        }
        if ($r->method === 'POST' && $this->c['spam_check_all_posts'] && $r->post) {
            return $this->checkSpam($r, false);
        }
        return $this->decision('allow', 200, '', '');
    }

    public function checkSpam(Request $r, bool $needToken): array
    {
        // inspect() already counted this message when it checks every POST; do not count it twice.
        $count = !$needToken || !$this->c['spam_check_all_posts'];
        $s = Spam::score($r->post, $this->c, $needToken, $count ? $this->db : null);
        if ($s['score'] >= $this->c['spam_threshold']) {
            return $this->verdict($r, 'spam', 'spam-form', $s['score'] . ': ' . implode(', ', $s['reasons']));
        }
        return $this->decision('allow', 200, '', '');
    }

    /** Record an event and turn it into a block, or into an allow when only monitoring. */
    public function verdict(Request $r, string $type, string $rule, string $detail, int $status = 403, bool $log = true): array
    {
        $block = $this->c['mode'] === 'block';
        if ($log) {
            $subject = Ip::subject($r->ip);
            $this->db->run(
                'INSERT INTO {events} (created_at, ip, subject, type, rule, score, action, method, path, detail, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [time(), $r->ip, $subject, $type, $rule, self::SCORES[$type], $block ? 'block' : 'monitor',
                    Db::clip($r->method, 10), Db::clip($r->path), Db::clip($detail), Db::clip($r->userAgent)]
            );
            if ($block) {
                $this->banIfNeeded($r->ip, $subject, $type);
            }
        }
        return $this->decision($block ? 'block' : 'allow', $block ? $status : 200, $type, $rule);
    }

    private function banIfNeeded(string $ip, string $subject, string $type): void
    {
        $old = $this->db->one('SELECT * FROM {ip_rules} WHERE cidr = ?', [$subject]);
        if ($old && ($old['source'] === 'manual' && ($old['expires_at'] === null || $old['expires_at'] > time()))) {
            return;
        }
        // Strikes that already led to a ban are not counted again after it ends.
        $since = max(time() - $this->c['strike_window'], $old ? (int) $old['created_at'] : 0);
        $score = (int) $this->db->value(
            "SELECT COALESCE(SUM(score), 0) FROM {events} WHERE subject = ? AND created_at >= ? AND action = 'block'",
            [$subject, $since]
        );
        if ($score < $this->c['strike_limit'] || Ip::isShared($ip)) {
            return;
        }
        $bans = $old ? (int) $old['bans'] + 1 : 1;
        $seconds = (int) min(self::MAX_BAN, $this->c['ban_seconds'] * pow(2, min($bans - 1, 20)));
        $this->saveRule(Ip::range($subject), 'block', 'auto', "$type ($score)", time() + $seconds, $bans);
    }

    /** Add a rule by hand. Returns an error code, or null when saved. */
    public function addRule(string $cidr, string $action, string $reason, ?int $expires, string $ownIp): ?string
    {
        $range = Ip::range($cidr);
        if (!$range || !in_array($action, ['allow', 'block'], true)) {
            return 'bad_ip';
        }
        if ($range['bits'] < ($range['v4'] ? 8 : 16)) {
            return 'too_wide';
        }
        if ($action === 'block' && $ownIp !== '' && Ip::inAny($ownIp, [$range['cidr']])) {
            return 'own_ip';
        }
        $this->saveRule($range, $action, 'manual', $reason, $expires, 1);
        return null;
    }

    private function saveRule(array $range, string $action, string $source, string $reason, ?int $expires, int $bans): void
    {
        $this->db->run(
            'INSERT INTO {ip_rules} (cidr, ip_start, ip_end, action, source, reason, bans, created_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE action = VALUES(action), source = VALUES(source), reason = VALUES(reason),
                bans = VALUES(bans), created_at = VALUES(created_at), expires_at = VALUES(expires_at)',
            [$range['cidr'], $range['start'], $range['end'], $action, $source, Db::clip($reason), $bans, time(), $expires]
        );
    }

    /** The rule that applies to an address. Allow wins over block. */
    private function ipRule(string $ip): ?array
    {
        $b = Ip::pack($ip);
        return $this->db->one(
            "SELECT id, action, source FROM {ip_rules}
             WHERE ip_start <= ? AND ip_end >= ? AND (expires_at IS NULL OR expires_at > ?)
             ORDER BY action = 'allow' DESC, source = 'manual' DESC LIMIT 1",
            [$b, $b, time()]
        );
    }

    private function isExcluded(string $path): bool
    {
        if (strpos($path, '..') !== false) {
            return false;
        }
        foreach ($this->c['exclude_paths'] as $prefix) {
            if ($prefix !== '' && strncmp($path, $prefix, strlen($prefix)) === 0) {
                return true;
            }
        }
        return false;
    }

    /** Remove old data. Expired bans stay 30 days so repeat offenders get longer ones. */
    public function cleanup(): void
    {
        $now = time();
        $this->db->run('DELETE FROM {counters} WHERE expires_at < ?', [$now - 86400]);
        $this->db->run('DELETE FROM {events} WHERE created_at < ?', [$now - 86400 * $this->c['keep_events_days']]);
        $this->db->run('DELETE FROM {ip_rules} WHERE expires_at IS NOT NULL AND expires_at < ?', [$now - 2592000]);
    }

    private function decision(string $action, int $status, string $type, string $rule): array
    {
        return ['action' => $action, 'status' => $status, 'type' => $type, 'rule' => $rule];
    }

    /** Send the refusal and stop. The page does not say which rule matched. */
    public static function refuse(int $status): void
    {
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($status === 429) {
            header('Retry-After: 60');
        }
        $en = $status === 429 ? 'Too many requests. Please wait a minute and try again.'
            : 'This request was blocked for security reasons.';
        if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $en]);
            exit;
        }
        $si = $status === 429 ? 'ඉල්ලීම් වැඩියි. කරුණාකර විනාඩියකින් නැවත උත්සාහ කරන්න.'
            : 'ආරක්ෂක හේතූන් මත මෙම ඉල්ලීම අවහිර කරන ලදී.';
        header('Content-Type: text/html; charset=utf-8');
        echo "<!doctype html><html lang=\"si\"><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width\">"
            . "<title>$status</title><body style=\"font-family:system-ui,sans-serif;max-width:34rem;margin:15vh auto;padding:0 1rem;line-height:1.6\">"
            . "<h1>$status</h1><p>$si</p><p lang=\"en\">$en</p></body></html>";
        exit;
    }
}
