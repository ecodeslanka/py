<?php
namespace Zayron;

/**
 * Fetches pages from customer-supplied addresses without letting them reach our own network (SSRF):
 * every hop is resolved first, private addresses are refused, and the connection is pinned to that address.
 */
final class SafeHttp
{
    /** @return array{status:int,url:string,headers:array<string,string[]>,body:string,cert:?array,error:string,chain:string[]} */
    public static function get(string $url, int $redirects = 4, int $maxBytes = 1048576): array
    {
        $chain = [];
        for ($i = 0; ; $i++) {
            $chain[] = $url;
            $r = self::once($url, $maxBytes);
            $next = $r['headers']['location'][0] ?? '';
            if ($r['status'] < 300 || $r['status'] > 399 || $next === '' || $i >= $redirects) {
                return $r + ['chain' => $chain];
            }
            $url = self::absolute($url, $next);
        }
    }

    private static function absolute(string $base, string $to): string
    {
        if (preg_match('~^https?://~i', $to)) {
            return $to;
        }
        $p = parse_url($base);
        if (str_starts_with($to, '//')) {
            return $p['scheme'] . ':' . $to;
        }
        $root = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        return $root . (str_starts_with($to, '/') ? $to : rtrim(dirname(($p['path'] ?? '/') . 'x'), '/') . '/' . $to);
    }

    private static function once(string $url, int $maxBytes): array
    {
        $fail = static fn (string $why) => ['status' => 0, 'url' => $url, 'headers' => [], 'body' => '', 'cert' => null, 'error' => $why];
        $p = parse_url($url);
        $scheme = strtolower($p['scheme'] ?? '');
        $host = trim($p['host'] ?? '', '[]');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($p['user'])) {
            return $fail('bad-address');
        }
        $private = App::$c['allow_private_targets'];
        $port = $p['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!$private && !in_array($port, [80, 443], true)) {
            return $fail('bad-port');
        }
        $ips = self::resolve($host);
        if (!$ips) {
            return $fail('dns');
        }
        foreach ($ips as $ip) {
            if (!$private && !self::isPublic($ip)) {
                return $fail('private-address');
            }
        }
        $headers = [];
        $body = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE => ["$host:$port:" . implode(',', array_map(fn ($ip) => str_contains($ip, ':') ? "[$ip]" : $ip, $ips))],
            CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_CERTINFO => true, CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'ZayronSiteCheck/1.0 (+' . App::$c['base_url'] . ')',
            CURLOPT_HEADERFUNCTION => function ($_, string $line) use (&$headers): int {
                if (count($kv = explode(':', $line, 2)) === 2 && count($headers) < 200) {
                    $headers[strtolower(trim($kv[0]))][] = trim($kv[1]);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($_, string $chunk) use (&$body, $maxBytes): int {
                $body .= substr($chunk, 0, $maxBytes - strlen($body));
                return strlen($body) >= $maxBytes ? 0 : strlen($chunk); // 0 stops the download
            },
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = $errno && $errno !== CURLE_WRITE_ERROR ? curl_error($ch) : '';
        $tls = in_array($errno, [CURLE_SSL_CACERT, CURLE_SSL_PEER_CERTIFICATE, 51, 60, 35], true);
        return ['status' => $error ? 0 : $status, 'url' => $url, 'headers' => $headers, 'body' => $body,
            'cert' => curl_getinfo($ch, CURLINFO_CERTINFO)[0] ?? null, 'error' => $tls ? "tls: $error" : $error];
    }

    /** @return string[] */
    public static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        $ips = gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
            $ips[] = $r['ipv6'];
        }
        return array_values(array_unique($ips));
    }

    public static function isPublic(string $ip): bool
    {
        $ip = Ip::text((string) Ip::pack($ip));
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !Ip::inAny($ip, ['100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/4', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16', '2001::/32', 'fc00::/7', 'fe80::/10', 'ff00::/8']);
    }
}
