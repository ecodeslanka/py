<?php
namespace Zayron;

/**
 * Robot check without puzzles or tracking: the browser does a small calculation (proof of work) and
 * reports simple signs of automation. Each challenge and each pass works once.
 */
final class Robot
{
    /** Used by the platform's own sign-up and login forms. */
    const SELF = 'platform';

    private static function pack(array $d): string
    {
        $b = rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        return $b . '.' . App::sign("robot|$b");
    }

    private static function unpack(string $s): ?array
    {
        $p = explode('.', $s);
        if (count($p) !== 2 || !hash_equals(App::sign("robot|$p[0]"), $p[1])) {
            return null;
        }
        $d = json_decode((string) base64_decode(strtr($p[0], '-_', '+/')), true);
        return is_array($d) && $d['x'] >= time() ? $d : null;
    }

    private static function useOnce(string $s, int $expires): bool
    {
        return App::$db->run('INSERT IGNORE INTO {used_tokens} (id, expires_at) VALUES (?, ?)', [hash('sha256', $s), $expires])->rowCount() === 1;
    }

    public static function challenge(string $siteId): array
    {
        $ip = Ip::subject(App::ip());
        // The more one address asks, the harder the work becomes.
        $n = App::$db->hit('robot', $ip, 600);
        $bits = $n > 60 ? 20 : ($n > 20 ? 18 : 15);
        return ['challenge' => self::pack(['k' => 'c', 's' => $siteId, 'x' => time() + 300, 'b' => $bits, 'i' => sha1($ip), 't' => (int) (microtime(true) * 1000), 'r' => bin2hex(random_bytes(8))]), 'bits' => $bits];
    }

    /** @return array{token:string}|array{error:string} */
    public static function solve(string $siteId, string $challenge, string $n, array $signs, string $ua): array
    {
        $d = self::unpack($challenge);
        if (!$d || $d['k'] !== 'c' || $d['s'] !== $siteId || $d['i'] !== sha1(Ip::subject(App::ip()))) {
            return ['error' => 'expired'];
        }
        if (!Pow::valid($challenge, $n, $d['b']) || !self::useOnce($challenge, $d['x'])) {
            return ['error' => 'expired'];
        }
        $risk = 0;
        $risk += !empty($signs['webdriver']) ? 100 : 0;                                 // browser says it is automated
        $risk += empty($signs['trusted']) ? 100 : 0;                                    // click made by a script
        $risk += (int) ($signs['wait'] ?? 0) < 300 ? 40 : 0;                            // clicked before a person could
        $risk += empty($signs['moves']) && empty($signs['keys']) && empty($signs['touch']) ? 40 : 0;
        $risk += (int) (microtime(true) * 1000) - $d['t'] < 50 ? 40 : 0;                 // solved faster than a browser can
        $risk += trim($ua) === '' || preg_match(Bots::TOOLS, $ua) ? 100 : 0;
        return $risk >= 80 ? ['error' => 'robot']
            : ['token' => self::pack(['k' => 'p', 's' => $siteId, 'x' => time() + 600, 'r' => bin2hex(random_bytes(8))])];
    }

    public static function check(string $siteId, string $token): bool
    {
        $d = self::unpack($token);
        return $d && $d['k'] === 'p' && $d['s'] === $siteId && self::useOnce($token, $d['x']);
    }
}
