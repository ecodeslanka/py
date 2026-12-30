<?php
namespace SecurityAgent;

/** Finds attack patterns in request data. Patterns run on normalised, lower-case text. */
final class Detector
{
    const RULES = [
        'sqli' => [
            'union-select' => '~\bunion[\s(]+(?:all\s+|distinct\s+)?\(?\s*select\b.*?(?:\bfrom\b|\bnull\b|[\d,@(])~s',
            'quote-logic' => '~[\'"]\s*\)*\s*(?:or|and|\|\||&&)\s*[\'"(]*\s*\w+[\'"]?\s*(?:=|<|>|\blike\b)\s*[\'"(]?\w~',
            'tautology' => '~\b(?:or|and)\s+[\'"(]*(\d+)[\'"]?\s*=\s*[\'"]?\1\b~',
            'comment-end' => '~[\'"]\s*\)*\s*;?\s*(?:--|#)\s*$~',
            'stacked' => '~;\s*(?:(?:drop|truncate|alter)\s+(?:table|database)|insert\s+into|delete\s+from|update\s+\w+\s+set)\b~',
            'time-delay' => '~\bsleep\s*\(\s*\d|\bbenchmark\s*\(\s*\d+\s*,|\bwaitfor\s+delay\s*[\'"]~',
            'db-functions' => '~\binformation_schema\s*\.|\bload_file\s*\(|\binto\s+(?:out|dump)file\s*[\'"]|\b(?:extractvalue|updatexml)\s*\(~',
        ],
        'xss' => [
            'script-tag' => '~<\s*/?\s*script[\s/>]~',
            'event-handler' => '~<[a-z][^>]*[\s/"\']on[a-z]{3,24}\s*=~',
            'script-url' => '~(?:\b(?:href|src|action|formaction|data)\s*=\s*["\']?\s*(?:javascript:|vbscript:|data:text/html))|^\s*javascript:\S~',
            'embed-tag' => '~<(?:iframe|object|embed|base)[\s/>]~',
        ],
        'traversal' => [
            'dot-dot' => '~(?:\.\.[\\\\/]+){2,}~',
            'system-file' => '~/etc/(?:passwd|shadow)\b|/proc/self/|\bboot\.ini\b|\bwin\.ini\b~',
            'php-wrapper' => '~\b(?:php://(?:filter|input)|phar://|expect://)~',
            'null-byte' => '~\x00~',
        ],
        'command' => [
            'shell' => '~(?:[;|`]|&&|\$\()\s*(?:/(?:usr/)?bin/\w+|cat\s+[/.\~]|(?:wget|curl)\s+(?:-|[\'"]?https?:)|(?:ba|z)?sh\s+-|nc\s+-|rm\s+-|powershell\b|whoami\b|uname\b|chmod\s+[+0-7])~',
            'subshell-id' => '~(?:`|\$\()\s*id\s*(?:`|\))~',
        ],
        'code' => [
            'php-tag' => '~<\?(?:php\b|=)~',
            'php-call' => '~\b(?:eval|assert|system|passthru|shell_exec|proc_open|popen)\s*\(\s*(?:\$_|base64_decode|gzinflate)~',
            'jndi' => '~\$\{\s*(?:jndi:|(?:lower|upper|env|::-)[^}]*\})~',
            'template' => '~\{[{%].*?(?:__class__|__globals__|__subclasses__|\.constructor)~s',
            'php-object' => '~(?:^|[;{])[oc]:\d+:"[\w\\\\]+":\d+:\{~',
        ],
    ];

    const SCANNER_UA = '~sqlmap|nikto|\bnmap\b|masscan|acunetix|nessus|openvas|wpscan|dirbuster|gobuster|feroxbuster|nuclei|havij|zgrab|w3af|jorgee~i';
    const PROBE_PATH = '~/(?:\.env|\.git/|\.svn/|\.aws/|\.ssh/|wp-config\.php[.\~_-]|phpunit/.*eval-stdin|(?:shell|c99|r57|wso|alfa)\.php$|[^/]*\.(?:sql|bak)(?:\.gz|\.zip)?$)~i';
    const SECRET_FIELD = '~pass|pwd|token|secret|card|cvv|pin\b|auth|session~i';
    const MAX = 262144;

    /** @return array{type:string,rule:string,detail:string}|null */
    public static function inspect(Request $r, array $excludeFields): ?array
    {
        $sources = ['path' => ['path' => $r->path], 'query' => $r->query, 'post' => $r->post, 'cookie' => $r->cookies];
        foreach ($sources as $source => $values) {
            foreach ($values as $name => $value) {
                $name = (string) $name;
                if ($source === 'post' && in_array(explode('[', $name)[0], $excludeFields, true)) {
                    continue;
                }
                foreach ([$name, $value] as $text) {
                    $hit = self::match($text);
                    if ($hit) {
                        $shown = preg_match(self::SECRET_FIELD, $name) || $source === 'cookie' ? '[hidden]' : $hit[2];
                        return ['type' => $hit[0], 'rule' => $hit[1], 'detail' => "$source:$name = $shown"];
                    }
                }
            }
        }
        return null;
    }

    /** @return array{0:string,1:string,2:string}|null type, rule, matched text */
    public static function match(string $text): ?array
    {
        if (strlen($text) < 3) {
            return null;
        }
        if (strlen($text) > self::MAX) {
            $text = substr($text, 0, self::MAX / 2) . "\n" . substr($text, -self::MAX / 2);
        }
        $text = self::normalise($text);
        foreach (self::RULES as $type => $rules) {
            foreach ($rules as $rule => $regex) {
                if (preg_match($regex, $text, $m) === 1) {
                    return [$type, $rule, substr($m[0], 0, 120)];
                }
            }
        }
        return null;
    }

    private static function normalise(string $s): string
    {
        for ($i = 0; $i < 3 && strpos($s, '%') !== false; $i++) {
            $next = rawurldecode($s);
            if ($next === $s) {
                break;
            }
            $s = $next;
        }
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
        // MySQL runs the inside of /*!50000 ... */ and treats /* ... */ as a space.
        $s = preg_replace(['~/\*!\d*~', '~/\*.*?\*/~s', '~\*/~'], ' ', $s) ?? $s;
        return trim(strtolower(preg_replace('/\s+/', ' ', $s) ?? $s), " \t\n\r");
    }
}
