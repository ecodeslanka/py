<?php
namespace Zayron;

/** Receives reports from connectors, scores attackers and keeps the block lists. */
final class Protect
{
    const SCORES = ['sqli' => 40, 'xss' => 40, 'traversal' => 40, 'command' => 40, 'code' => 40, 'upload' => 50, 'scanner' => 30,
        'probe' => 30, 'fakebot' => 30, 'login' => 30, 'ai' => 40, 'spam' => 20, 'rate' => 10, 'aibot' => 0, 'bot' => 0];
    /** Chart groups */
    const GROUPS = [
        'attack' => ['sqli', 'xss', 'traversal', 'command', 'code', 'upload', 'scanner', 'probe', 'login', 'ai'],
        'spam' => ['spam'],
        'bot' => ['rate', 'bot', 'aibot', 'fakebot'],
    ];

    public static function typeName(string $t): string
    {
        return match ($t) {
            'sqli' => 'SQL injection', 'xss' => L('Script injection (XSS)', 'Script ප්‍රහාරය (XSS)'),
            'traversal' => L('File access', 'ගොනු වෙත අනවසර ප්‍රවේශය'), 'command' => L('Command injection', 'විධාන ප්‍රහාරය'),
            'code' => L('Code injection', 'කේත ප්‍රහාරය'), 'upload' => L('Dangerous upload', 'භයානක ගොනුවක්'),
            'scanner' => L('Attack tool', 'ප්‍රහාරක මෙවලමක්'), 'probe' => L('Secret file probe', 'රහස් ගොනු සෙවීම'),
            'login' => L('Password guessing', 'මුරපද අනුමාන කිරීම'), 'ai' => L('Found by AI', 'AI මගින් හඳුනාගත්'),
            'spam' => L('Spam', 'ස්පෑම්'), 'rate' => L('Too many requests', 'ඉල්ලීම් වැඩියි'),
            'aibot' => L('AI crawler', 'AI crawler'), 'bot' => L('Simple bot', 'සරල robot'), 'fakebot' => L('Fake search engine', 'ව්‍යාජ search engine'),
            default => $t,
        };
    }

    /** Store one event. Values come from the customer's server, so each is checked. */
    public static function event(int $siteId, array $e): void
    {
        $s = static fn (string $k, int $max) => Db::clip(is_string($e[$k] ?? null) ? $e[$k] : '', $max);
        $type = $s('type', 20);
        $ip = $s('ip', 45);
        if (!isset(self::SCORES[$type]) || Ip::pack($ip) === null) {
            return;
        }
        $action = ($e['action'] ?? '') === 'monitor' ? 'monitor' : 'block';
        $t = is_int($e['t'] ?? null) && $e['t'] > time() - 86400 && $e['t'] <= time() ? $e['t'] : time();
        $subject = Ip::subject($ip);
        App::$db->run(
            'INSERT INTO {events} (site_id, created_at, ip, subject, type, rule, score, action, method, path, detail, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$siteId, $t, $ip, $subject, $type, $s('rule', 60), self::SCORES[$type], $action, $s('method', 10), $s('path', 255), $s('detail', 255), $s('ua', 255)]
        );
        if ($action === 'block' && self::SCORES[$type]) {
            self::banIfNeeded($siteId, $ip, $subject, $type);
        }
    }

    private static function banIfNeeded(int $siteId, string $ip, string $subject, string $type): void
    {
        $old = App::$db->one('SELECT * FROM {ip_rules} WHERE site_id = ? AND cidr = ?', [$siteId, $subject]);
        if ($old && $old['source'] !== 'auto' && ($old['expires_at'] === null || $old['expires_at'] > time())) {
            return;
        }
        // Strikes that already led to a ban are not counted again after it ends.
        $since = max(time() - App::$c['strike_window'], $old ? $old['created_at'] : 0);
        $score = (int) App::$db->value(
            "SELECT COALESCE(SUM(score), 0) FROM {events} WHERE site_id = ? AND subject = ? AND created_at >= ? AND action = 'block'",
            [$siteId, $subject, $since]
        );
        if ($score < App::$c['strike_limit'] || Ip::isShared($ip)) {
            return;
        }
        $bans = $old ? $old['bans'] + 1 : 1;
        $seconds = (int) min(2592000, App::$c['ban_seconds'] * 2 ** min($bans - 1, 20));
        self::saveRule($siteId, Ip::range($subject), 'block', 'auto', "$type ($score)", time() + $seconds, $bans);
    }

    /** Returns an error text, or null when saved. */
    public static function addRule(int $siteId, string $cidr, string $action, string $reason, ?int $expires, string $source = 'manual'): ?string
    {
        $r = Ip::range($cidr);
        if (!$r || !in_array($action, ['allow', 'block'], true)) {
            return L('That is not a valid IP address.', 'IP ලිපිනය වැරදියි.');
        }
        if ($r['bits'] < ($r['v4'] ? 8 : 16)) {
            return L('That range is too wide.', 'පරාසය විශාල වැඩියි.');
        }
        if ($action === 'block' && Ip::inAny(App::ip(), [$r['cidr']])) {
            return L('That is your own IP. It was not blocked.', 'එය ඔබේම IP එකයි. අවහිර කළේ නැත.');
        }
        self::saveRule($siteId, $r, $action, $source, $reason, $expires, 1);
        return null;
    }

    private static function saveRule(int $siteId, array $r, string $action, string $source, string $reason, ?int $expires, int $bans): void
    {
        App::$db->run(
            'INSERT INTO {ip_rules} (site_id, cidr, ip_start, ip_end, action, source, reason, bans, created_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE action = VALUES(action), source = VALUES(source), reason = VALUES(reason),
                bans = VALUES(bans), created_at = VALUES(created_at), expires_at = VALUES(expires_at)',
            [$siteId, $r['cidr'], $r['start'], $r['end'], $action, $source, Db::clip($reason), $bans, time(), $expires]
        );
    }

    /** What a connector needs to work on its own until the next sync. */
    public static function state(array $site): array
    {
        $rules = [];
        foreach (App::$db->all('SELECT * FROM {ip_rules} WHERE site_id = ? AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC LIMIT 5000',
            [$site['id'], time()]) as $r) {
            $rules[] = [bin2hex($r['ip_start']), bin2hex($r['ip_end']), $r['action'], $r['expires_at'] ?? 0, $r['source']];
        }
        return ['active' => $site['verified_at'] !== null && !$site['suspended'], 'options' => Sites::options($site), 'rules' => $rules,
            'scan_requested' => (bool) $site['scan_requested']];
    }

    public static function daily(int $siteId, string $column, int $n): void
    {
        if ($n > 0) {
            App::$db->run("INSERT INTO {daily} (site_id, day, $column) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE $column = $column + VALUES($column)",
                [$siteId, gmdate('Y-m-d'), min($n, 10000000)]);
        }
    }

    public static function fileFindings(array $site, array $findings): int
    {
        $new = 0;
        foreach (array_slice($findings, 0, 500) as $f) {
            $s = static fn (string $k, int $max) => Db::clip(is_string($f[$k] ?? null) ? $f[$k] : '', $max);
            $severity = in_array($f['severity'] ?? '', ['high', 'medium', 'info'], true) ? $f['severity'] : 'medium';
            $sha = $s('sha256', 64);
            $path = $s('path', 1000);
            // A change is news every time; content you accepted before stays accepted.
            $n = App::$db->run(
                'INSERT INTO {files} (site_id, dedupe, created_at, path, rule, severity, sha256) VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ' . ($severity === 'info' ? "status = 'open', created_at = VALUES(created_at)" : 'id = id'),
                [$site['id'], sha1("$path|{$s('rule', 60)}|$sha"), time(), $path, $s('rule', 60), $severity, $sha]
            )->rowCount();
            $new += $n === 1 && $severity === 'high' ? 1 : 0;
        }
        return $new;
    }

    public static function cleanup(): void
    {
        $now = time();
        App::$db->run('DELETE FROM {counters} WHERE expires_at < ?', [$now]);
        App::$db->run('DELETE FROM {used_tokens} WHERE expires_at < ?', [$now]);
        App::$db->run('DELETE FROM {events} WHERE created_at < ?', [$now - 86400 * App::$c['keep_events_days']]);
        App::$db->run('DELETE FROM {review} WHERE created_at < ?', [$now - 86400]);
        App::$db->run('DELETE FROM {ip_rules} WHERE expires_at IS NOT NULL AND expires_at < ?', [$now - 2592000]);
        App::$db->run('DELETE FROM {checks} WHERE created_at < ?', [$now - 86400 * 180]);
    }
}
