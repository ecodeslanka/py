<?php
namespace Zayron;

/** Per-site protection settings. The dashboard edits them; the connector receives them. */
final class Options
{
    const DEFAULTS = [
        'mode' => 'block',              // block | monitor
        'under_attack' => false,        // every new visitor passes a browser check first
        'block_ai_bots' => false,       // GPTBot, CCBot, Bytespider ...
        'block_tools' => false,         // curl, python-requests, empty user agent ...
        'spam_check' => true,           // check every posted form
        'ai_review' => false,           // send unclear requests (redacted) to the AI for review
        'security_headers' => true,
        'rate_limit' => 180,            // requests per minute
        'exclude_paths' => [],
        'exclude_fields' => [],
        'login_paths' => ['/login', '/login.php', '/wp-login.php', '/admin/login', '/xmlrpc.php'],
        'trusted_proxies' => [],
        'spam_words' => ['viagra', 'cialis', 'online casino', 'casino bonus', 'payday loan', 'crypto giveaway',
            'double your bitcoin', 'buy followers', 'buy backlinks', 'seo backlinks', 'porn', 'forex signals',
            'work from home and earn', 'click here to claim'],
    ];
    const BLOCKED_EXTENSIONS = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps',
        'cgi', 'pl', 'asp', 'aspx', 'jsp', 'jspx', 'sh', 'exe', 'bat', 'cmd', 'com', 'scr', 'msi', 'vbs', 'ps1',
        'htaccess', 'user.ini'];

    /** Defaults overlaid with saved values of the right type; anything unknown is dropped. */
    public static function clean(array $in): array
    {
        $out = self::DEFAULTS;
        foreach ($out as $k => $default) {
            if (!array_key_exists($k, $in) || gettype($in[$k]) !== gettype($default)) {
                continue;
            }
            $v = $in[$k];
            if (is_array($v)) {
                $v = array_slice(array_values(array_unique(array_filter(array_map(static function ($s) {
                    return is_string($s) ? substr(trim($s), 0, 200) : '';
                }, $v), 'strlen'))), 0, 100);
            }
            $out[$k] = $v;
        }
        $out['mode'] = $out['mode'] === 'monitor' ? 'monitor' : 'block';
        $out['rate_limit'] = max(20, min(5000, $out['rate_limit']));
        return $out;
    }
}
