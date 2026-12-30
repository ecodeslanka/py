<?php
namespace SecurityAgent;

final class Request
{
    public $ip = '0.0.0.0';
    public $method = 'GET';
    public $uri = '/';
    public $path = '/';
    public $userAgent = '';
    /** @var array<string,string> flattened "name" => value */
    public $query = [];
    public $post = [];
    public $cookies = [];
    /** @var array<int,array{name:string,tmp:string}> */
    public $files = [];

    public static function fromGlobals(array $c): self
    {
        $r = new self();
        $r->ip = Ip::client($_SERVER, $c);
        $r->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $r->setUri($_SERVER['REQUEST_URI'] ?? '/');
        $r->userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $r->query = self::flatten($_GET);
        $r->post = self::flatten($_POST);
        $r->cookies = self::flatten($_COOKIE);
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'json') !== false) {
            $raw = (string) file_get_contents('php://input', false, null, 0, 2097152);
            $json = json_decode($raw, true);
            $r->post += is_array($json) ? self::flatten($json) : ['json' => $raw];
        }
        foreach ($_FILES as $f) {
            $names = self::flatten(['f' => $f['name']]);
            $tmps = self::flatten(['f' => $f['tmp_name']]);
            foreach ($names as $k => $name) {
                if ($name !== '') {
                    $r->files[] = ['name' => $name, 'tmp' => $tmps[$k] ?? ''];
                }
            }
        }
        return $r;
    }

    /** Built from the JSON that a non-PHP site posts to api.php. */
    public static function fromArray(array $d): self
    {
        $r = new self();
        $str = static function ($k, $default) use ($d) {
            return isset($d[$k]) && is_string($d[$k]) ? $d[$k] : $default;
        };
        if (Ip::pack($str('ip', '')) === null) {
            throw new \InvalidArgumentException('A valid "ip" is required');
        }
        $r->ip = Ip::text(Ip::pack($d['ip']));
        $r->method = strtoupper($str('method', 'GET'));
        $r->setUri($str('uri', '/'));
        $r->userAgent = $str('user_agent', '');
        parse_str((string) parse_url($r->uri, PHP_URL_QUERY), $q);
        $r->query = self::flatten($q);
        $r->post = self::flatten(isset($d['fields']) && is_array($d['fields']) ? $d['fields'] : []);
        return $r;
    }

    private function setUri(string $uri): void
    {
        $this->uri = $uri;
        $this->path = '/' . ltrim(rawurldecode(explode('?', $uri, 2)[0]), '/');
    }

    private static function flatten(array $a, string $prefix = '', int $depth = 0): array
    {
        $out = [];
        foreach ($a as $k => $v) {
            $name = $prefix === '' ? (string) $k : "{$prefix}[$k]";
            if (is_array($v)) {
                // Past this depth keep the content as text, so nesting cannot hide it.
                $out += $depth < 10 ? self::flatten($v, $name, $depth + 1)
                    : [$name => (string) json_encode($v, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_SLASHES)];
            } elseif (is_scalar($v)) {
                $out[$name] = (string) $v;
            }
        }
        return $out;
    }
}
