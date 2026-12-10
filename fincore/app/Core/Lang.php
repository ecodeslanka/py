<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    private static array $strings = [];
    private static ?string $current = null;
    private static array $fallback = [];

    public static function set(string $lang): void
    {
        $lang = in_array($lang, ['en', 'si', 'ta'], true) ? $lang : 'en';
        self::$current = $lang;
        self::$fallback = require FC_ROOT . '/lang/en.php';
        self::$strings = $lang === 'en' ? self::$fallback : require FC_ROOT . '/lang/' . $lang . '.php';
    }

    public static function current(): string
    {
        if (self::$current === null) {
            self::set('en');
        }
        return self::$current;
    }

    /** A string in a given language (used by the user manual, which can be read in any language). */
    public static function in(string $lang, string $key): string
    {
        static $files = [];
        $lang = in_array($lang, ['en', 'si', 'ta'], true) ? $lang : 'en';
        $files[$lang] ??= require FC_ROOT . '/lang/' . $lang . '.php';
        $files['en'] ??= require FC_ROOT . '/lang/en.php';
        return $files[$lang][$key] ?? $files['en'][$key] ?? $key;
    }

    public static function get(string $key, array $vars = []): string
    {
        if (self::$current === null) {
            self::set('en');
        }
        $s = self::$strings[$key] ?? self::$fallback[$key] ?? $key;
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string)$v, $s);
        }
        return $s;
    }
}
