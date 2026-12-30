<?php
namespace Zayron;

/** Looks at a verified website from outside, using only ordinary page requests. */
final class SiteCheck
{
    /** id => [points lost when it fails, English title, Sinhala title, English fix, Sinhala fix] */
    public static function catalog(): array
    {
        return [
            'reachable' => [60, 'Website opens', 'වෙබ් අඩවිය විවෘත වේ', 'The site did not answer. Check hosting and DNS.', 'Site එක පිළිතුරු දුන්නේ නැත. Hosting සහ DNS බලන්න.'],
            'https' => [35, 'HTTPS with a valid certificate', 'වලංගු සහතිකයක් සහිත HTTPS', 'Install an SSL certificate (Let’s Encrypt is free).', 'SSL සහතිකයක් දාන්න (Let’s Encrypt නොමිලේ).'],
            'cert_expiry' => [10, 'Certificate is not about to expire', 'SSL සහතිකය ළඟදී කල් ඉකුත් නොවේ', 'Renew the certificate and turn on automatic renewal.', 'සහතිකය අලුත් කර ස්වයංක්‍රීය renewal සක්‍රිය කරන්න.'],
            'https_redirect' => [10, 'HTTP moves to HTTPS', 'HTTP සිට HTTPS වෙත යොමු වේ', 'Redirect every http:// address to https://.', 'සියලු http:// ලිපින https:// වෙත redirect කරන්න.'],
            'hsts' => [5, 'HSTS header', 'HSTS header', 'Add: Strict-Transport-Security: max-age=31536000', 'එකතු කරන්න: Strict-Transport-Security: max-age=31536000'],
            'csp' => [5, 'Content-Security-Policy header', 'Content-Security-Policy header', 'Add a Content-Security-Policy that lists where scripts may load from.', 'Scripts එන්න පුළුවන් තැන් දක්වන Content-Security-Policy එකක් එකතු කරන්න.'],
            'frame' => [5, 'Protected from clickjacking', 'Clickjacking වලින් ආරක්ෂිතයි', 'Add: X-Frame-Options: SAMEORIGIN', 'එකතු කරන්න: X-Frame-Options: SAMEORIGIN'],
            'nosniff' => [3, 'X-Content-Type-Options header', 'X-Content-Type-Options header', 'Add: X-Content-Type-Options: nosniff', 'එකතු කරන්න: X-Content-Type-Options: nosniff'],
            'referrer' => [2, 'Referrer-Policy header', 'Referrer-Policy header', 'Add: Referrer-Policy: strict-origin-when-cross-origin', 'එකතු කරන්න: Referrer-Policy: strict-origin-when-cross-origin'],
            'cookies' => [8, 'Cookies are protected', 'Cookies ආරක්ෂිතයි', 'Set Secure, HttpOnly and SameSite on login cookies.', 'Login cookies වලට Secure, HttpOnly සහ SameSite දාන්න.'],
            'versions' => [4, 'Software versions are hidden', 'Software versions සඟවා ඇත', 'Hide version numbers (expose_php = Off, ServerTokens Prod).', 'Version අංක සඟවන්න (expose_php = Off, ServerTokens Prod).'],
            'mixed' => [8, 'No insecure content on HTTPS pages', 'HTTPS පිටුවල අනාරක්ෂිත content නැත', 'Change http:// images and scripts to https://.', 'http:// images සහ scripts https:// ලෙස වෙනස් කරන්න.'],
            'exposed' => [45, 'No secret files are public', 'රහස් ගොනු ප්‍රසිද්ධියේ නැත', 'Delete these files from the public folder now, then change every password and key inside them.', 'මෙම ගොනු public folder එකෙන් දැන්ම මකා, ඒවායේ තිබූ සියලු මුරපද සහ keys වෙනස් කරන්න.'],
            'listing' => [10, 'Folder contents are not listed', 'Folder ලැයිස්තු පෙන්වන්නේ නැත', 'Turn off directory listing (Options -Indexes).', 'Directory listing අක්‍රිය කරන්න (Options -Indexes).'],
            'wp_users' => [6, 'WordPress user names are hidden', 'WordPress පරිශීලක නාම සඟවා ඇත', 'Block /wp-json/wp/v2/users for visitors.', 'අමුත්තන්ට /wp-json/wp/v2/users අවහිර කරන්න.'],
            'malware' => [50, 'No signs of malware in the page', 'පිටුවේ malware ලකුණු නැත', 'The site may be hacked. Restore a clean backup and scan the files.', 'Site එක hack වී තිබිය හැක. පිරිසිදු backup එකක් දමා ගොනු scan කරන්න.'],
            'spf' => [4, 'SPF record (fake email protection)', 'SPF record (ව්‍යාජ email වලින් ආරක්ෂාව)', 'Add an SPF TXT record in DNS.', 'DNS එකේ SPF TXT record එකක් එකතු කරන්න.'],
            'dmarc' => [4, 'DMARC record (fake email protection)', 'DMARC record (ව්‍යාජ email වලින් ආරක්ෂාව)', 'Add a _dmarc TXT record in DNS.', 'DNS එකේ _dmarc TXT record එකක් එකතු කරන්න.'],
        ];
    }

    /** @return array{score:int,findings:array<string,array{ok:?bool,note:string}>,page:string} ok null = could not be checked */
    public static function run(string $domain): array
    {
        @set_time_limit(180);
        $f = [];
        $set = static function (string $id, ?bool $ok, string $note = '') use (&$f) {
            $f[$id] = ['ok' => $ok, 'note' => Db::clip($note, 500)];
        };
        $https = SafeHttp::get("https://$domain/");
        $http = SafeHttp::get("http://$domain/");
        $page = $https['status'] ? $https : $http;
        if (!$page['status']) {
            $set('reachable', false, $page['error']);
            return ['score' => 0, 'findings' => $f, 'page' => ''];
        }
        $set('reachable', $page['status'] < 500, 'HTTP ' . $page['status']);
        $set('https', $https['status'] > 0, $https['error']);
        if ($https['status'] && isset($https['cert']['Expire date'])) {
            $days = intdiv((int) strtotime($https['cert']['Expire date']) - time(), 86400);
            $set('cert_expiry', $days >= 14, "$days days");
        }
        if ($http['status']) {
            $set('https_redirect', str_starts_with($http['url'], 'https://'), $http['url']);
        }

        $hd = $page['headers'];
        $first = static fn (string $k) => $hd[$k][0] ?? '';
        $csp = strtolower($first('content-security-policy'));
        $set('hsts', $https['status'] ? $first('strict-transport-security') !== '' : false);
        $set('csp', $csp !== '');
        $set('frame', $first('x-frame-options') !== '' || str_contains($csp, 'frame-ancestors'));
        $set('nosniff', strtolower($first('x-content-type-options')) === 'nosniff');
        $set('referrer', $first('referrer-policy') !== '');

        $weak = [];
        foreach ($hd['set-cookie'] ?? [] as $c) {
            $attrs = strtolower($c);
            $miss = array_filter(['Secure' => 'secure', 'HttpOnly' => 'httponly', 'SameSite' => 'samesite'], fn ($a) => !str_contains($attrs, $a));
            if ($miss && preg_match('~^[^=]*(?:sess|auth|token|login|sid)~i', $c)) {
                $weak[] = explode('=', $c)[0] . ' (' . implode(', ', array_keys($miss)) . ')';
            }
        }
        $set('cookies', !$weak, implode('; ', $weak));

        $html = $page['body'];
        $versions = array_filter([$first('server'), $first('x-powered-by')], fn ($v) => preg_match('~\d+\.\d~', $v));
        if (preg_match('~<meta[^>]+name=["\']generator["\'][^>]+content=["\']([^"\']*\d+\.\d[^"\']*)~i', $html, $m)) {
            $versions[] = $m[1];
        }
        $set('versions', !$versions, implode(', ', $versions));
        preg_match_all('~<(?:script|img|iframe|link|source|video|audio)\b[^>]*?\s(?:src|href)\s*=\s*["\'](http://[^"\']+)~i', $html, $m);
        $set('mixed', !$https['status'] || !$m[1], implode(', ', array_slice($m[1], 0, 3)));

        self::exposedFiles($page['url'], $set);

        $wp = str_contains($html, '/wp-content/');
        if ($wp) {
            $u = SafeHttp::get(self::root($page['url']) . '/wp-json/wp/v2/users', 1, 65536);
            $list = json_decode($u['body'], true);
            $set('wp_users', !($u['status'] === 200 && isset($list[0]['slug'])));
        }
        $bad = [];
        foreach ([
            'crypto miner' => '~coinhive|cryptonight|coin-hive|webminepool~i',
            'hidden script' => '~document\.write\s*\(\s*unescape\s*\(|eval\s*\(\s*(?:atob|unescape|String\.fromCharCode)\s*\(~i',
            'hidden frame' => '~<iframe[^>]+(?:width=["\']?[01]["\' >][^>]*height=["\']?[01]["\' >]|display:\s*none)[^>]*src=["\']https?://(?!www\.googletagmanager\.com)~i',
            'hidden spam links' => '~<(?:div|span)[^>]+(?:left:\s*-\d{4,}px|display:\s*none)[^>]*>(?:(?!</div>).){0,2000}?(?:viagra|cialis|casino|payday loan)~is',
        ] as $name => $re) {
            if (preg_match($re, $html)) {
                $bad[] = $name;
            }
        }
        $set('malware', !$bad, implode(', ', $bad));

        if (!str_contains($domain, ':')) {
            $txt = static fn (string $name) => array_column(@dns_get_record($name, DNS_TXT) ?: [], 'txt');
            $set('spf', (bool) preg_grep('~^v=spf1\b~i', $txt($domain)));
            $set('dmarc', (bool) preg_grep('~^v=DMARC1\b~i', $txt("_dmarc.$domain")));
        }

        $score = 100;
        foreach ($f as $id => $r) {
            $score -= $r['ok'] === false ? self::catalog()[$id][0] : 0;
        }
        return ['score' => max(0, $score), 'findings' => $f, 'page' => self::forAi($html, $domain)];
    }

    private static function root(string $url): string
    {
        $p = parse_url($url);
        return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    }

    private static function exposedFiles(string $url, callable $set): void
    {
        $root = self::root($url);
        // The content must look right too, because many sites answer 200 for every address.
        $files = [
            '/.env' => '~^\s*(?:#.*\n\s*)*[A-Z][A-Z0-9_]+\s*=~',
            '/.git/HEAD' => '~^ref: refs/~',
            '/wp-config.php.bak' => '~DB_PASSWORD~',
            '/config.php.bak' => '~<\?php~',
            '/backup.sql' => '~(?:CREATE TABLE|INSERT INTO|-- MySQL dump)~i',
            '/database.sql' => '~(?:CREATE TABLE|INSERT INTO|-- MySQL dump)~i',
            '/phpinfo.php' => '~<title>[^<]*phpinfo\(\)~i',
            '/.htpasswd' => '~^[\w.-]+:(?:\$|\{SHA\})~',
        ];
        $found = [];
        foreach ($files as $path => $looks) {
            $r = SafeHttp::get($root . $path, 0, 4096);
            if ($r['status'] === 200 && preg_match($looks, $r['body'])) {
                $found[] = $path;
            }
        }
        $set('exposed', !$found, implode(', ', $found));
        $open = [];
        foreach (['/uploads/', '/wp-content/uploads/', '/backup/', '/images/'] as $path) {
            $r = SafeHttp::get($root . $path, 0, 4096);
            if ($r['status'] === 200 && preg_match('~<title>Index of /~i', $r['body'])) {
                $open[] = $path;
            }
        }
        $set('listing', !$open, implode(', ', $open));
    }

    /** A short extract of the page for the AI: visible text, forms and where scripts come from. */
    private static function forAi(string $html, string $domain): string
    {
        preg_match_all('~<(?:script|iframe|form)\b[^>]*>~i', $html, $tags);
        preg_match_all('~<script(?![^>]*\ssrc=)[^>]*>(.*?)</script>~is', $html, $inline);
        $text = preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(script|style)\b.*?</\1>~is', ' ', $html) ?? '')));
        $scripts = array_map(fn ($s) => mb_substr(trim($s), 0, 400), array_slice($inline[1], 0, 10));
        return mb_substr(mb_scrub("DOMAIN: $domain\nTAGS:\n" . implode("\n", array_slice($tags[0], 0, 60)) . "\nINLINE SCRIPTS (start of each):\n"
            . implode("\n---\n", $scripts) . "\nVISIBLE TEXT:\n$text"), 0, 12000);
    }
}
