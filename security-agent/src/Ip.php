<?php
namespace SecurityAgent;

/** IPv4/IPv6 helpers. Every address is handled as 16 bytes (IPv4 as ::ffff:a.b.c.d). */
final class Ip
{
    const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function pack(string $ip): ?string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        $b = inet_pton($ip);
        return strlen($b) === 4 ? str_repeat("\0", 10) . "\xff\xff" . $b : $b;
    }

    /** Printable form, with ::ffff:1.2.3.4 written as 1.2.3.4. */
    public static function text(string $packed): string
    {
        if (strncmp($packed, str_repeat("\0", 10) . "\xff\xff", 12) === 0) {
            $packed = substr($packed, 12);
        }
        return inet_ntop($packed);
    }

    /** @return array{cidr:string,start:string,end:string,bits:int,v4:bool}|null */
    public static function range(string $cidr): ?array
    {
        $parts = explode('/', trim($cidr), 2);
        $ip = self::pack($parts[0]);
        if ($ip === null) {
            return null;
        }
        $v4 = strpos($parts[0], ':') === false;
        $max = $v4 ? 32 : 128;
        $bits = $max;
        if (isset($parts[1])) {
            if (!ctype_digit($parts[1]) || (int) $parts[1] > $max) {
                return null;
            }
            $bits = (int) $parts[1];
        }
        $full = $v4 ? $bits + 96 : $bits;
        $mask = '';
        for ($i = 0; $i < 16; $i++) {
            $n = max(0, min(8, $full - $i * 8));
            $mask .= chr((0xFF << (8 - $n)) & 0xFF);
        }
        $start = $ip & $mask;
        $name = $v4 ? inet_ntop(substr($start, 12)) : self::text($start);
        return [
            'cidr' => $name . ($bits === $max ? '' : "/$bits"),
            'start' => $start,
            'end' => $ip | ~$mask,
            'bits' => $bits,
            'v4' => $v4,
        ];
    }

    public static function inAny(string $ip, array $cidrs): bool
    {
        $b = self::pack($ip);
        foreach ($cidrs as $cidr) {
            $r = self::range($cidr);
            if ($b !== null && $r && strcmp($b, $r['start']) >= 0 && strcmp($b, $r['end']) <= 0) {
                return true;
            }
        }
        return false;
    }

    /** What limits and bans apply to: one IPv4 address, or a whole IPv6 /64 (one customer). */
    public static function subject(string $ip): string
    {
        $text = self::text(self::pack($ip));
        return strpos($text, ':') === false ? $text : self::range("$text/64")['cidr'];
    }

    /** Never auto-ban these: doing so could take the whole site offline. */
    public static function isShared(string $ip): bool
    {
        $text = self::text(self::pack($ip));
        return !filter_var($text, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            || self::inAny($text, self::CLOUDFLARE);
    }

    /** The visitor's address. Forwarding headers count only when a trusted proxy sent them. */
    public static function client(array $server, array $c): string
    {
        $remote = $server['REMOTE_ADDR'] ?? '';
        if (self::pack($remote) === null) {
            return '0.0.0.0';
        }
        $remote = self::text(self::pack($remote));
        if ($c['trust_cloudflare'] && self::inAny($remote, self::CLOUDFLARE)) {
            $cf = self::pack($server['HTTP_CF_CONNECTING_IP'] ?? '');
            return $cf === null ? $remote : self::text($cf);
        }
        $trusted = $c['trusted_proxies'];
        if (!$trusted || !self::inAny($remote, $trusted)) {
            return $remote;
        }
        if ($c['trust_cloudflare']) {
            $trusted = array_merge($trusted, self::CLOUDFLARE);
        }
        // Walk from the nearest hop outward; the first untrusted address is the visitor.
        foreach (array_reverse(explode(',', $server['HTTP_X_FORWARDED_FOR'] ?? '')) as $hop) {
            $b = self::pack(trim($hop));
            if ($b === null) {
                break;
            }
            $remote = self::text($b);
            if (!self::inAny($remote, $trusted)) {
                break;
            }
        }
        return $remote;
    }
}
