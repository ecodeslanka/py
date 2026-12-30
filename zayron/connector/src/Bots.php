<?php
namespace Zayron;

/** Tells real search engines, AI crawlers, simple tools and impostors apart. */
final class Bots
{
    // user agent => host names its real servers have (forward-confirmed reverse DNS)
    const SEARCH = [
        'googlebot' => ['.googlebot.com', '.google.com'],
        'bingbot' => ['.search.msn.com'],
        'applebot' => ['.applebot.apple.com'],
        'yandexbot' => ['.yandex.ru', '.yandex.net', '.yandex.com'],
    ];
    const AI = '~GPTBot|ChatGPT-User|OAI-SearchBot|ClaudeBot|Claude-User|Claude-SearchBot|anthropic-ai|CCBot|PerplexityBot|Perplexity-User|Bytespider|meta-externalagent|Amazonbot|cohere-ai|Diffbot|ImagesiftBot|Timpibot|YouBot~i';
    const TOOLS = '~^(?:curl|wget|python|python-requests|aiohttp|httpx|go-http-client|java|okhttp|libwww-perl|scrapy|node-fetch|axios|php|ruby|HeadlessChrome)\b|HeadlessChrome|PhantomJS|Selenium|puppeteer|playwright~i';

    public static function searchEngine(string $ua): ?string
    {
        foreach (self::SEARCH as $name => $_) {
            if (stripos($ua, $name) !== false) {
                return $name;
            }
        }
        return null;
    }

    /** true = genuine, false = impostor, null = DNS gave no answer (do not punish) */
    public static function isGenuine(string $name, string $ip): ?bool
    {
        $host = @gethostbyaddr($ip);
        if (!$host || $host === $ip) {
            return null;
        }
        foreach (self::SEARCH[$name] as $suffix) {
            if (substr(strtolower($host), -strlen($suffix)) === $suffix) {
                $v6 = strpos($ip, ':') !== false;
                foreach (@dns_get_record($host, $v6 ? DNS_AAAA : DNS_A) ?: [] as $r) {
                    if (Ip::pack($r['ip'] ?? $r['ipv6'] ?? '') === Ip::pack($ip)) {
                        return true;
                    }
                }
                return null;
            }
        }
        return false;
    }
}
