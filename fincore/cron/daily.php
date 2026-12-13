<?php
/**
 * FINCORE daily maintenance job. Run once a day (e.g. 05:30 Asia/Colombo):
 *   30 5 * * * php /path/to/fincore/cron/daily.php >> /path/to/fincore/storage/logs/cron.log 2>&1
 * Safe to re-run: every step is idempotent for the same day.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;
use App\Services\LoanService;
use App\Services\SmsService;
use App\Services\TenantService;

$lock = fopen(config('storage_path') . '/cache/daily.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another run is in progress.\n");
    exit(1);
}
$t0 = microtime(true);
$log = fn(string $m) => print('[' . date('Y-m-d H:i:s') . "] $m\n");
$today = today();

// 1. Subscription states and expired support access
$log('Subscription status changes: ' . TenantService::refreshStatuses());
// Company invoices due today (automatic billing), emailed to each company
$log('Company invoices created: ' . \App\Services\BillingService::runDue($log));
DB::query("UPDATE support_access SET status = 'expired' WHERE status = 'approved' AND expires_at < NOW()");

$tenants = DB::all("SELECT id, name FROM tenants WHERE status IN ('trial','active','payment_pending','expired')");
foreach ($tenants as $t) {
    $tid = (int)$t['id'];
    $loans = DB::all("SELECT id FROM loans WHERE tenant_id = ? AND status = 'active'", [$tid]);
    // 2. Penalties and arrears
    foreach ($loans as $l) {
        try {
            LoanService::accruePenalties($tid, (int)$l['id'], $today);
            LoanService::refreshArrears((int)$l['id']);
        } catch (\Throwable $e) {
            $log("Tenant $tid loan {$l['id']}: " . $e->getMessage());
        }
    }

    // 3. Promise-to-pay outcomes (date passed)
    foreach (DB::all("SELECT * FROM recovery_actions WHERE tenant_id = ? AND ptp_status = 'pending' AND ptp_date < ?", [$tid, $today]) as $p) {
        $paid = Money::toCents(DB::value("SELECT COALESCE(SUM(amount),0) FROM loan_transactions WHERE loan_id = ? AND is_reversed = 0 AND txn_type IN ('repayment','settlement') AND txn_date BETWEEN DATE(?) AND ?", [$p['loan_id'], $p['created_at'], $p['ptp_date']]));
        $status = $paid >= Money::toCents($p['ptp_amount'] ?? '0') && $paid > 0 ? 'kept' : 'broken';
        DB::update('recovery_actions', ['ptp_status' => $status], ['id' => $p['id']]);
    }

    // 4. SMS reminders (only when the company enabled them; one per loan per day)
    if (Settings::get($tid, 'sms_enabled') === '1' && DB::value("SELECT status FROM tenants WHERE id = ?", [$tid]) !== 'expired') {
        $sentToday = fn(int $loanId, string $ev) => (bool)DB::value('SELECT id FROM sms_logs WHERE tenant_id = ? AND loan_id = ? AND event_key = ? AND DATE(created_at) = ? LIMIT 1', [$tid, $loanId, $ev, $today]);
        if (Settings::get($tid, 'sms_due_reminder') === '1') {
            $days = (int)Settings::get($tid, 'reminder_days_before');
            $due = date('Y-m-d', strtotime("+$days days"));
            $rows = DB::all("SELECT s.loan_id, s.due_date, SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived) amt
                FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 JOIN loans l ON l.id = s.loan_id
                WHERE l.tenant_id = ? AND l.status = 'active' AND s.status <> 'paid' AND s.due_date = ? GROUP BY s.loan_id, s.due_date", [$tid, $due]);
            foreach ($rows as $r) {
                if (Money::toCents($r['amt']) > 0 && !$sentToday((int)$r['loan_id'], 'due_reminder')) {
                    SmsService::event($tid, 'due_reminder', (int)$r['loan_id'], null, ['amount' => Money::format($r['amt']), 'due_date' => $r['due_date']]);
                }
            }
            $log("Tenant $tid: " . count($rows) . ' due reminder(s) for ' . $due);
        }
        if (Settings::get($tid, 'sms_overdue_notice') === '1') {
            // notices on day 1, 7, 14, 30 and every 30 days after
            $rows = DB::all("SELECT id, arrears_amount, days_overdue FROM loans WHERE tenant_id = ? AND status = 'active' AND days_overdue > 0 AND (days_overdue IN (1, 7, 14) OR MOD(days_overdue, 30) = 0)", [$tid]);
            foreach ($rows as $r) {
                if (!$sentToday((int)$r['id'], 'overdue_notice')) {
                    SmsService::event($tid, 'overdue_notice', (int)$r['id'], null, ['amount' => Money::format($r['arrears_amount']), 'days' => $r['days_overdue']]);
                }
            }
            $log("Tenant $tid: " . count($rows) . ' overdue notice(s)');
        }
    }
}

// 5. Retry failed SMS (max 3 attempts, last 2 days)
$retry = DB::all("SELECT id FROM sms_logs WHERE status = 'failed' AND attempts < 3 AND created_at > NOW() - INTERVAL 2 DAY AND provider_response NOT LIKE 'Invalid Sri Lankan%' LIMIT 500");
foreach ($retry as $r) {
    SmsService::dispatch((int)$r['id']);
}
$log('SMS retried: ' . count($retry));

// 6. Housekeeping
DB::query('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 90 DAY');
DB::query('DELETE FROM password_resets WHERE expires_at < NOW() - INTERVAL 7 DAY');

Settings::setPlatform('cron_last_run', date('Y-m-d H:i:s'));
$log(sprintf('Done: %d tenant(s) in %.1fs', count($tenants), microtime(true) - $t0));
flock($lock, LOCK_UN);
