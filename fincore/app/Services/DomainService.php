<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Settings;

/**
 * Optional own (sub)domains for the three parts of FINCORE, set in Platform admin > Domains:
 *   site   - the product website       (e.g. www.example.lk or example.lk)
 *   system - the loan system / sign-in  (e.g. system.example.lk)
 *   app    - the FINCORE Field phone app (e.g. app.example.lk)
 * All of them point to the same public/ folder on the server; FINCORE decides what to show
 * from the address the visitor used. Left empty, everything works on one address as before
 * (website at /site/, phone app at /app/).
 */
final class DomainService
{
    public const KINDS = ['site', 'system', 'app'];

    /** Host the visitor used, without port, lower case. */
    public static function current(): string
    {
        return strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    }

    /** Configured host for a part, or ''. */
    private static array $hosts = [];

    public static function host(string $kind): string
    {
        return self::$hosts[$kind] ??= strtolower(trim((string)Settings::platform('domain_' . $kind)));
    }

    /** Which part the current address belongs to (by configured host), or null. */
    public static function kind(): ?string
    {
        $h = self::current();
        if ($h === '') {
            return null;
        }
        foreach (self::KINDS as $k) {
            $d = self::host($k);
            if ($d !== '' && ($d === $h || ($k === 'site' && 'www.' . $d === $h) || ($k === 'site' && $d === 'www.' . $h))) {
                return $k;
            }
        }
        return null;
    }

    private static function scheme(): string
    {
        return config('force_https') || ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
    }

    /**
     * Absolute base URL (ending in /) of a part when it has its own domain and the visitor is on a
     * different one, else null (use a relative link).
     */
    public static function base(string $kind): ?string
    {
        $d = self::host($kind);
        if ($d === '' || self::kind() === $kind) {
            return null;
        }
        return self::scheme() . '://' . $d . '/';
    }

    /** Link to the phone app. */
    public static function appUrl(): string
    {
        $b = self::base('app');
        if ($b !== null) {
            return $b;
        }
        return self::kind() === 'app' ? './' : 'app/';
    }

    /** Link to the sign-in page, from the website (which lives in site/). */
    public static function loginUrl(): string
    {
        return (self::base('system') ?? '../') . 'index.php?r=login';
    }

    /** Validate a host name typed in the settings form ('' = not used). */
    public static function clean(string $v): ?string
    {
        $v = strtolower(trim($v));
        $v = preg_replace('#^https?://#', '', $v);
        $v = rtrim(preg_replace('#/.*$#', '', $v), '.');
        if ($v === '') {
            return '';
        }
        return preg_match('/^(?=.{3,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $v) ? $v : null;
    }

    /**
     * Front-controller routing by address. Called before anything else for normal pages.
     * $route is the requested route ('' for the bare address).
     */
    public static function route(string $route): void
    {
        $kind = self::kind();
        if ($kind === null || $kind === 'system') {
            return;
        }
        if ($route === '') {
            header('Location: ' . ($kind === 'app' ? 'app/' : 'site/'));
            exit;
        }
        // Pages of the loan system opened on the website or app address go to the system address.
        $sys = self::host('system');
        if ($sys !== '' && $sys !== self::current()) {
            header('Location: ' . self::scheme() . '://' . $sys . ($_SERVER['REQUEST_URI'] ?? '/'), true, 302);
            exit;
        }
    }
}
