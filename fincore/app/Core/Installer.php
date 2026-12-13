<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Installation logic shared by the web setup wizard (public/install.php) and the CLI (database/install.php).
 */
final class Installer
{
    public static function lockFile(): string
    {
        return config('storage_path') . '/installed.lock';
    }

    public static function localConfigFile(): string
    {
        return FC_ROOT . '/config/config.local.php';
    }

    /** True when FINCORE has a working database with a platform admin. Cached in storage/installed.lock. */
    public static function isInstalled(): bool
    {
        if (is_file(self::lockFile())) {
            return true;
        }
        try {
            $ok = (bool)DB::value('SELECT COUNT(*) FROM users WHERE is_super = 1');
        } catch (\Throwable) {
            return false;
        }
        if ($ok) {
            self::writeLock();
        }
        return $ok;
    }

    public static function writeLock(): void
    {
        @file_put_contents(self::lockFile(), 'FINCORE installed ' . date('c') . "\n");
    }

    /** Server checks: [label, value, ok, required]. */
    public static function requirements(): array
    {
        $storage = config('storage_path');
        $cfgDir = FC_ROOT . '/config';
        return [
            ['PHP 8.1 or newer', PHP_VERSION, version_compare(PHP_VERSION, '8.1', '>='), true],
            ['PDO MySQL', extension_loaded('pdo_mysql') ? 'yes' : 'missing', extension_loaded('pdo_mysql'), true],
            ['mbstring', extension_loaded('mbstring') ? 'yes' : 'missing', extension_loaded('mbstring'), true],
            ['fileinfo (uploads)', extension_loaded('fileinfo') ? 'yes' : 'missing', extension_loaded('fileinfo'), true],
            ['storage/ writable', $storage, is_dir($storage) && is_writable($storage), true],
            ['cURL (SMS)', extension_loaded('curl') ? 'yes' : 'missing', extension_loaded('curl'), false],
            ['zip (system updates)', class_exists(\ZipArchive::class) ? 'yes' : 'missing', class_exists(\ZipArchive::class), false],
            ['openssl (email)', extension_loaded('openssl') ? 'yes' : 'missing', extension_loaded('openssl'), false],
            ['config/ writable (save settings)', is_writable($cfgDir) ? 'yes' : 'no - you will copy the file by hand', is_writable($cfgDir), false],
        ];
    }

    /**
     * Connect with the given settings; optionally create the database. Returns a PDO bound to the database.
     * @throws \RuntimeException with a readable message
     */
    public static function connect(array $db, bool $create = false): PDO
    {
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8];
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db['name'])) {
            throw new \RuntimeException('Database name may contain letters, numbers and underscore only.');
        }
        try {
            if ($create) {
                $p = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], $opts);
                $p->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
            return new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], $opts);
        } catch (\PDOException $e) {
            $m = $e->getMessage();
            if (str_contains($m, '1045') || str_contains($m, '1698')) {
                $m = 'Access denied: check the database username and password.';
            } elseif (str_contains($m, '1049')) {
                $m = "Database \"{$db['name']}\" does not exist. Create it in your hosting panel (or tick \"create the database\").";
            } elseif (str_contains($m, '2002') || str_contains($m, '2003') || str_contains($m, '2005')) {
                $m = "Cannot reach the database server at {$db['host']}:{$db['port']}. On shared hosting the host is usually \"localhost\".";
            } elseif (str_contains($m, '1044')) {
                $m = 'This database user may not create databases. Create the database in your hosting panel first, then untick "create the database".';
            }
            throw new \RuntimeException($m);
        }
    }

    /** Use these database settings for the rest of this request. */
    public static function useDb(array $db): void
    {
        $GLOBALS['FC_CONFIG']['db'] = array_merge($GLOBALS['FC_CONFIG']['db'], $db);
        DB::reset();
    }

    /** PHP source of config/config.local.php. */
    public static function configSource(array $db, string $appUrl = '', bool $https = false): string
    {
        $x = fn($v) => var_export($v, true);
        return "<?php\n// FINCORE local settings (written by the setup wizard on " . date('Y-m-d H:i') . ").\n// Keep this file private. It overrides values in config.php.\nreturn [\n"
            . "    'app_url' => " . $x($appUrl) . ",\n"
            . "    'env' => 'production',\n"
            . "    'force_https' => " . ($https ? 'true' : 'false') . ",\n"
            . "    'db' => [\n"
            . "        'host' => " . $x($db['host']) . ",\n"
            . "        'port' => " . $x((string)$db['port']) . ",\n"
            . "        'name' => " . $x($db['name']) . ",\n"
            . "        'user' => " . $x($db['user']) . ",\n"
            . "        'pass' => " . $x($db['pass']) . ",\n"
            . "    ],\n];\n";
    }

    /**
     * Create tables, run migrations, seed permissions, plans and the platform admin, and optionally the demo company.
     * $log receives progress lines.
     */
    public static function run(string $superUser, string $superPass, bool $demo, ?callable $log = null): void
    {
        $log ??= fn(string $m) => null;
        @set_time_limit(300);
        $sql = preg_replace('/^\s*--.*$/m', '', (string)file_get_contents(FC_ROOT . '/database/schema.sql'));
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            if (trim($stmt) !== '') {
                DB::pdo()->exec($stmt);
            }
        }
        $log('Tables created');
        Permissions::sync();
        $log('Permissions ready (' . count(Permissions::ALL) . ')');
        foreach (Migrator::run() as $m) {
            $log("Migration $m");
        }
        Settings::setPlatform('app_version', Migrator::codeVersion());
        $log('Version ' . Migrator::codeVersion());

        if (!DB::value('SELECT COUNT(*) FROM subscription_plans')) {
            DB::insert('subscription_plans', ['name' => 'FINCORE Standard', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '1500.00', 'setup_fee' => '25000.00', 'included_branches' => 1, 'branch_setup_fee' => '10000.00', 'branch_monthly_fee' => '1500.00', 'max_users' => 0, 'max_branches' => 0, 'max_storage_mb' => 5120, 'trial_days' => 14, 'features' => 'Every feature, the FINCORE Field app, setup, training, updates and support']);
            DB::insert('subscription_plans', ['name' => 'Starter', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '7500.00', 'max_users' => 5, 'max_branches' => 1, 'max_storage_mb' => 1024, 'trial_days' => 14, 'features' => 'Core lending, SMS']);
            DB::insert('subscription_plans', ['name' => 'Growth', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '18000.00', 'max_users' => 25, 'max_branches' => 5, 'max_storage_mb' => 5120, 'trial_days' => 14, 'features' => 'Core lending, accounting, field collection, SMS']);
            DB::insert('subscription_plans', ['name' => 'Enterprise (Annual)', 'billing_cycle' => 'annual', 'cycle_months' => 12, 'price' => '480000.00', 'max_users' => 0, 'max_branches' => 0, 'max_storage_mb' => 51200, 'trial_days' => 30, 'features' => 'Unlimited users and branches']);
            $log('Subscription plans created');
        }
        if (!DB::value('SELECT id FROM users WHERE is_super = 1')) {
            DB::insert('users', ['username' => $superUser, 'password_hash' => password_hash($superPass, PASSWORD_DEFAULT), 'full_name' => 'Platform Administrator', 'is_super' => 1]);
            $log("Platform admin \"$superUser\" created");
        } else {
            $log('Platform admin already exists (kept)');
        }
        if ($demo) {
            foreach (\App\Services\DemoService::createAll() as $code) {
                $p = \App\Services\DemoService::COMPANIES[$code];
                $log("Demo company \"{$p['name']}\" created (login {$p['prefix']}.admin / " . \App\Services\DemoService::PASSWORD . ')');
            }
        }
    }
}
