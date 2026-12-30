<?php
namespace Zayron;

/** Customer websites: adding, proving ownership, keys, protection state. */
final class Sites
{
    /** "https://www.Example.com/page" => "example.com"; null when it is not a public domain name. */
    public static function domain(string $input): ?string
    {
        $s = strtolower(trim($input));
        $s = preg_replace('~^https?://~', '', $s);
        $s = preg_replace('~[/?#].*$~s', '', $s);
        if (App::$c['allow_private_targets'] && preg_match('~^127\.0\.0\.1:\d+$~', $s)) {
            return $s;
        }
        $s = preg_replace('~^www\.~', '', rtrim($s, '.'));
        if (preg_match('/[^\x20-\x7E]/', $s)) {
            $s = function_exists('idn_to_ascii') ? (string) idn_to_ascii($s, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) : '';
        }
        return strlen($s) <= 190 && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/', $s) ? $s : null;
    }

    public static function add(int $userId, string $domain): int
    {
        App::$db->run(
            'INSERT INTO {sites} (user_id, domain, public_id, verify_token, options, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $domain, bin2hex(random_bytes(8)), bin2hex(random_bytes(16)), '{}', time()]
        );
        return App::$db->lastId();
    }

    public static function options(array $site): array
    {
        return Options::clean(json_decode($site['options'], true) ?: []);
    }

    /** The secret key is derived, not stored, so a leaked database does not reveal it. */
    public static function key(array $site): string
    {
        return $site['public_id'] . '.' . App::sign("site|{$site['id']}|{$site['key_version']}");
    }

    public static function byKey(string $key): ?array
    {
        $id = explode('.', $key)[0];
        $site = App::$db->one('SELECT s.*, u.suspended FROM {sites} s JOIN {users} u ON u.id = s.user_id WHERE public_id = ?', [$id]);
        return $site && hash_equals(self::key($site), $key) ? $site : null;
    }

    public static function byPublicId(string $id): ?array
    {
        return App::$db->one('SELECT s.* FROM {sites} s JOIN {users} u ON u.id = s.user_id
            WHERE public_id = ? AND verified_at IS NOT NULL AND u.suspended = 0', [$id]);
    }

    /** active = the connector reported within the last day and is blocking. */
    public static function state(array $site): string
    {
        if (!$site['verified_at']) {
            return 'unverified';
        }
        if ((int) $site['last_seen'] < time() - 86400) {
            return 'offline';
        }
        return self::options($site)['mode'] === 'block' ? 'active' : 'monitor';
    }

    public static function verifyText(array $site): string
    {
        return 'zayron-verify=' . $site['verify_token'];
    }

    public static function proves(array $site, string $method): bool
    {
        $text = self::verifyText($site);
        if ($method === 'dns') {
            foreach (@dns_get_record($site['domain'], DNS_TXT) ?: [] as $r) {
                if (trim($r['txt'] ?? '') === $text) {
                    return true;
                }
            }
            return false;
        }
        $path = $method === 'file' ? '/zayron-' . $site['verify_token'] . '.txt' : '/';
        foreach (['https://', 'http://'] as $scheme) {
            $r = SafeHttp::get($scheme . $site['domain'] . $path);
            if ($r['status'] !== 200 || !self::sameSite($r['url'], $site['domain'])) {
                continue;
            }
            if ($method === 'file' && trim($r['body']) === $text) {
                return true;
            }
            if ($method === 'meta' && preg_match_all('~<meta\s[^>]*>~i', preg_replace('~<!--.*?-->~s', '', explode('<body', $r['body'])[0]), $m)) {
                foreach ($m[0] as $tag) {
                    if (preg_match('~name\s*=\s*["\']zayron-verify["\']~i', $tag) && str_contains($tag, '"' . $site['verify_token'] . '"')) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    public static function verify(array $site, string $method): bool
    {
        if (!in_array($method, ['meta', 'file', 'dns'], true) || !self::proves($site, $method)) {
            return false;
        }
        // Newest proof wins: a domain that changed owner leaves the old account.
        App::$db->run('UPDATE {sites} SET verified_at = NULL WHERE domain = ? AND id <> ?', [$site['domain'], $site['id']]);
        App::$db->run('UPDATE {sites} SET verified_at = COALESCE(verified_at, ?), verify_method = ?, verify_checked = ?, verify_fails = 0 WHERE id = ?',
            [time(), $method, time(), $site['id']]);
        return true;
    }

    /**
     * Admin only: accept a site without proof of ownership. Marked as 'admin', so public pages never say the owner proved it.
     * Returns false when another account has already proved that it owns the domain.
     */
    public static function approve(array $site): bool
    {
        if (App::$db->value('SELECT 1 FROM {sites} WHERE domain = ? AND id <> ? AND verified_at IS NOT NULL', [$site['domain'], $site['id']])) {
            return false;
        }
        App::$db->run("UPDATE {sites} SET verified_at = ?, verify_method = 'admin', verify_checked = ?, verify_fails = 0 WHERE id = ? AND verified_at IS NULL", [time(), time(), $site['id']]);
        return true;
    }

    /** Undo approve(). A site whose owner gave real proof is not changed. */
    public static function unapprove(int $id): void
    {
        App::$db->run("UPDATE {sites} SET verified_at = NULL, verify_method = NULL WHERE id = ? AND verify_method = 'admin'", [$id]);
    }

    public static function sameSite(string $url, string $domain): bool
    {
        $p = parse_url($url);
        $host = strtolower($p['host'] ?? '') . (isset($p['port']) && str_contains($domain, ':') ? ':' . $p['port'] : '');
        return $host === $domain || str_ends_with($host, '.' . $domain);
    }

    public static function delete(int $id): void
    {
        foreach (['ip_rules', 'events', 'daily', 'checks', 'ai_reports', 'review', 'files'] as $t) {
            App::$db->run("DELETE FROM {{$t}} WHERE site_id = ?", [$id]);
        }
        App::$db->run('DELETE FROM {sites} WHERE id = ?', [$id]);
    }

    /** The ready-to-upload connector for one site, as a zip file path. */
    public static function connectorZip(array $site): string
    {
        $dir = dirname(__DIR__) . '/connector';
        $file = tempnam(sys_get_temp_dir(), 'zyr');
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::OVERWRITE);
        foreach (['agent.php', 'scan.php', 'storage/.htaccess', 'src/.htaccess'] as $f) {
            $zip->addFile("$dir/$f", "zayron/$f");
        }
        foreach (glob("$dir/src/*") as $f) {
            $zip->addFile($f, 'zayron/src/' . basename($f));
        }
        $zip->addFromString('zayron/config.php', "<?php\n// Keep this file secret.\nreturn " . var_export([
            'api' => App::$c['base_url'] . '/api.php',
            'site' => $site['public_id'],
            'key' => self::key($site),
            'clamav_socket' => '',
        ], true) . ";\n");
        $zip->close();
        return $file;
    }
}
