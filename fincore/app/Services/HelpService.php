<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\ReportController;
use App\Core\Auth;
use App\Core\Lang;

/** The user manual (Help): chapters, text in English / Sinhala / Tamil, screenshots and page links. */
final class HelpService
{
    public const LANGS = ['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'];

    /** Pages that can be opened straight from the manual (no record needs to be chosen first). */
    private const OPENABLE = [
        'dashboard', 'account', 'whats-new', 'customers/new', 'customers', 'centers', 'centers/meetings', 'centers/collect',
        'products', 'products/new', 'applications/new', 'calculator', 'applications', 'loans', 'payments', 'reversals',
        'collections', 'collections/field', 'collections/routes', 'collections/reconcile', 'collections/sync_log', 'recovery',
        'accounting', 'accounting/journals', 'accounting/expenses', 'accounting/transfer', 'accounting/ledger', 'accounting/pl',
        'accounting/bank_recon', 'accounting/periods', 'reports', 'sms/settings', 'sms/templates', 'sms', 'branches', 'users',
        'roles', 'settings', 'settings/email', 'audit', 'billing', 'support', 'admin', 'admin/tenants', 'admin/plans',
        'admin/support', 'admin/website', 'admin/updates', 'admin/email', 'admin/settings', 'admin/health', 'admin/cdn',
    ];

    private static array $text = [];

    /** All chapters with their sections (reports are added from the report list). */
    public static function structure(): array
    {
        static $s = null;
        if ($s === null) {
            $s = require FC_ROOT . '/app/Help/chapters.php';
            foreach (array_keys(ReportController::REPORTS) as $k) {
                $s['reports']['sections'][$k] = ['rep-' . $k, []];
            }
        }
        return $s;
    }

    /** Chapters this user may read. Platform admins read everything (they support the companies). */
    public static function chapters(): array
    {
        $super = Auth::isSuper();
        $out = [];
        foreach (self::structure() as $id => $c) {
            if ($c['for'] === 'platform' && !$super) {
                continue;
            }
            if (!$super && $c['perm'] !== null && !can($c['perm'])) {
                continue;
            }
            $out[$id] = $c;
        }
        return $out;
    }

    /** Text of the manual in a language; anything not translated yet comes from English. */
    public static function text(string $lang): array
    {
        if (!isset(self::$text[$lang])) {
            $en = require FC_ROOT . '/app/Help/en.php';
            self::$text[$lang] = $lang === 'en' ? $en : self::merge($en, require FC_ROOT . '/app/Help/' . $lang . '.php');
        }
        return self::$text[$lang];
    }

    /** Translation over English: named keys merge, lists (steps, tips) are replaced whole. */
    private static function merge(array $base, array $over): array
    {
        foreach ($over as $k => $v) {
            $base[$k] = is_array($v) && !array_is_list($v) && is_array($base[$k] ?? null) ? self::merge($base[$k], $v) : $v;
        }
        return $base;
    }

    public static function lang(?string $want): string
    {
        return isset(self::LANGS[(string)$want]) ? (string)$want : Lang::current();
    }

    /** Screenshot address for a language, the English one when missing, or null. */
    public static function shot(string $lang, string $name): ?string
    {
        if ($name === '') {
            return null;
        }
        foreach ([$lang, 'en'] as $l) {
            if (is_file(FC_ROOT . '/public/assets/help/' . $l . '/' . $name . '.webp')) {
                return asset('help/' . $l . '/' . $name . '.webp') . '?v=' . rawurlencode(\App\Core\Migrator::codeVersion());
            }
        }
        return null;
    }

    /** The chapter and section that explain a page, for the ? button. */
    public static function forRoute(string $route, array $query = []): ?array
    {
        if ($route === 'reports/view' && isset($query['type'], ReportController::REPORTS[$query['type']])) {
            return ['reports', (string)$query['type']];
        }
        if ($route === 'admin/website') {
            return ['website', ($query['tab'] ?? 'requests') === 'requests' ? 'requests' : 'content'];
        }
        if ($route === 'applications' && ($query['status'] ?? '') === '') {
            return ['applications', 'new'];
        }
        foreach (self::chapters() as $cid => $c) {
            foreach ($c['sections'] as $sid => [, $routes]) {
                if (in_array($route, $routes, true)) {
                    return [$cid, $sid];
                }
            }
        }
        return null;
    }

    public static function openRoute(array $routes): ?string
    {
        return isset($routes[0]) && in_array($routes[0], self::OPENABLE, true) ? $routes[0] : null;
    }

    /**
     * Escapes text and turns markers into HTML:
     * {menu.key} -> the menu name in the manual's language (bold), **text** -> bold, `text` -> a button/field name.
     */
    public static function format(string $s, string $lang): string
    {
        $h = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $h = preg_replace_callback('/\{((?:menu|app|common)\.[a-z_]+)\}/', fn($m) => '<b class="hm">' . htmlspecialchars(Lang::in($lang, $m[1]), ENT_QUOTES, 'UTF-8') . '</b>', $h);
        $h = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $h);
        return preg_replace('/`(.+?)`/u', '<span class="hb">$1</span>', $h);
    }
}
