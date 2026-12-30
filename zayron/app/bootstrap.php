<?php
namespace Zayron;

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Zayron\\')) {
        foreach ([__DIR__, dirname(__DIR__) . '/connector/src'] as $dir) {
            if (is_file($f = $dir . '/' . substr($class, 7) . '.php')) {
                require $f;
                return;
            }
        }
    }
});
if (is_file($vendor = dirname(__DIR__) . '/vendor/autoload.php')) {
    require $vendor;
}
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');

/** Everything the platform needs: configuration, database, language. */
final class App
{
    public static array $c;
    public static Db $db;
    public static string $lang = 'si';

    public static function boot(): void
    {
        $file = getenv('ZAYRON_CONFIG') ?: dirname(__DIR__) . '/config.php';
        if (!is_file($file)) {
            throw new \RuntimeException('config.php not found. Rename config.sample.php to config.php and fill it in.');
        }
        $own = require $file;
        if (!is_array($own)) {
            throw new \RuntimeException('config.php must start with <?php and return the list of settings, as in config.sample.php.');
        }
        self::$c = array_merge(require __DIR__ . '/defaults.php', $own);
        if (!preg_match('~^https?://[^/]+~', self::$c['base_url']) || str_contains(self::$c['base_url'], '//security.example.com')) {
            throw new \RuntimeException('config.php: set base_url to the address of this folder, for example https://your-domain.com/zayron');
        }
        if (strlen(self::$c['app_secret']) < 32) {
            throw new \RuntimeException('config.php: app_secret must have at least 32 characters.');
        }
        self::$c['base_url'] = rtrim(self::$c['base_url'], '/');
        self::$lang = self::$c['language'] === 'en' ? 'en' : 'si';
        $flag = __DIR__ . '/storage/maintenance';
        if (is_file($flag) && filemtime($flag) > time() - 60) { // the updater is replacing files
            http_response_code(503);
            header('Retry-After: 5');
            exit('Updating, please try again in a few seconds.');
        }
        self::$db = new Db(self::$c);
        $flag = __DIR__ . '/storage/migrate';
        if (is_file($flag)) { // first request with the new files: add new tables
            self::$db->installSchema();
            @unlink($flag);
        }
    }

    public static function ip(): string
    {
        return Ip::client($_SERVER, self::$c);
    }

    public static function sign(string $data): string
    {
        return hash_hmac('sha256', $data, self::$c['app_secret']);
    }

    public static function mail(string $to, string $subject, string $text): bool
    {
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text,
            ['From' => 'ZAYRON <' . self::$c['mail_from'] . '>', 'Content-Type' => 'text/plain; charset=utf-8']);
    }
}

/** English or Sinhala, whichever the visitor uses. */
function L(string $en, string $si): string
{
    return App::$lang === 'en' ? $en : $si;
}

function h(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
