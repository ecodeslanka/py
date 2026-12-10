<?php
/**
 * Demo companies (CLI).
 *   php database/demo.php                    create any demo company that is missing
 *   php database/demo.php --list             show the demo companies and their logins
 *   php database/demo.php --reset            remove and re-create all demo companies (fresh dates)
 *   php database/demo.php --remove           delete all demo companies
 *   php database/demo.php --reset --company=RUHUNU   only one company (DEMO, RUHUNU or LANKA)
 * Only the demo companies listed in App\Services\DemoService are ever touched.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use App\Services\DemoService;

$o = getopt('', ['list', 'reset', 'remove', 'company:']);
$codes = array_keys(DemoService::COMPANIES);
if (isset($o['company'])) {
    $c = strtoupper((string)$o['company']);
    if (!in_array($c, $codes, true)) {
        fwrite(STDERR, "Unknown demo company '$c'. Choose one of: " . implode(', ', $codes) . "\n");
        exit(1);
    }
    $codes = [$c];
}
$log = fn($m) => print("  - $m\n");
try {
    if (isset($o['list'])) {
        foreach (DemoService::status() as $code => $s) {
            if (!in_array($code, $codes, true)) {
                continue;
            }
            $p = $s['profile'];
            $users = array_merge(['admin'], array_column($p['staff'], 0));
            printf("%-7s %-36s %s\n", $code, $p['name'], $s['tenant_id'] ? "{$s['customers']} customers, {$s['centers']} centers, {$s['loans']} loans" : 'not created');
            echo '        logins: ' . implode(', ', array_map(fn($u) => "{$p['prefix']}.$u", $users)) . '  (password ' . DemoService::PASSWORD . ")\n";
        }
        exit(0);
    }
    foreach ($codes as $code) {
        if (isset($o['remove'])) {
            DemoService::remove($code);
            echo "  - $code removed\n";
        } elseif (isset($o['reset'])) {
            DemoService::reset($code, $log);
        } elseif (!\App\Core\DB::value('SELECT id FROM tenants WHERE code = ?', [$code])) {
            DemoService::create($code, $log);
        } else {
            echo "  - $code already exists (use --reset to refresh it)\n";
        }
    }
} catch (\Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
echo "Done.\n";
