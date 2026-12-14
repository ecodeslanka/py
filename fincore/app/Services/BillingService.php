<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;

/**
 * Company billing for the FINCORE platform.
 *
 * Each plan has a one-time setup fee, a fee per billing cycle (monthly), the number of branches
 * included, and for every branch above that a one-time branch fee plus a monthly branch fee.
 *   - A new company gets a setup invoice (it covers the first month) emailed with its login details.
 *   - From one month after setup, an invoice for each cycle is created and emailed automatically
 *     (cron/daily.php) for companies with automatic billing on.
 *   - Adding a branch beyond the plan creates a one-time branch invoice; the monthly invoice then
 *     includes the branch's monthly fee.
 * Amounts are handled in cents (Money).
 */
final class BillingService
{
    private static function n(int $cents): string
    {
        return number_format($cents / 100, 2);
    }

    public const KINDS = ['setup' => 'Setup', 'subscription' => 'Monthly', 'branch' => 'New branch', 'other' => 'Other'];

    public static function plan(?int $planId): ?array
    {
        return $planId ? (DB::row('SELECT * FROM subscription_plans WHERE id = ?', [$planId]) ?: null) : null;
    }

    public static function activeBranches(int $tid): int
    {
        return (int)DB::value("SELECT COUNT(*) FROM branches WHERE tenant_id = ? AND status = 'active'", [$tid]);
    }

    /** Lines of one billing cycle for $branches active branches: [[text, cents], ...]. */
    public static function cycleLines(array $plan, int $branches): array
    {
        $m = max(1, (int)$plan['cycle_months']);
        $per = $m === 1 ? 'monthly fee' : "fee for $m months";
        $lines = [[$plan['name'] . ' - ' . $per . self::inclText($plan), Money::toCents((string)$plan['price'])]];
        $extra = max(0, $branches - max(1, (int)$plan['included_branches']));
        $bm = Money::toCents((string)$plan['branch_monthly_fee']);
        if ($extra > 0 && $bm > 0) {
            $lines[] = ["Additional branches - $extra x " . self::n($bm) . ($m === 1 ? ' a month' : ' a month x ' . $m), $extra * $bm * $m];
        }
        return $lines;
    }

    private static function inclText(array $plan): string
    {
        $n = max(1, (int)$plan['included_branches']);
        return ' (includes ' . $n . ' branch' . ($n > 1 ? 'es' : '') . ')';
    }

    public static function cycleCents(array $plan, int $branches): int
    {
        return array_sum(array_column(self::cycleLines($plan, $branches), 1));
    }

    public static function dueDays(): int
    {
        return max(0, min(60, (int)(Settings::platform('billing_due_days') ?? '7')));
    }

    private static function nextNo(): string
    {
        $n = (int)DB::value('SELECT COALESCE(MAX(id),0)+1 FROM subscription_invoices');
        do {
            $no = 'INV-' . date('Ym') . '-' . str_pad((string)$n++, 5, '0', STR_PAD_LEFT);
        } while (DB::value('SELECT id FROM subscription_invoices WHERE invoice_no = ?', [$no]));
        return $no;
    }

    /** Create an invoice from lines [[text, cents], ...]. Returns its id. */
    public static function create(int $tid, string $kind, string $start, string $end, array $lines, ?string $due = null, ?string $description = null): int
    {
        $t = DB::row('SELECT plan_id FROM tenants WHERE id = ?', [$tid]);
        $lines = array_values(array_filter($lines, fn($l) => trim((string)$l[0]) !== ''));
        $total = array_sum(array_map(fn($l) => (int)$l[1], $lines));
        $no = self::nextNo();
        $id = DB::insert('subscription_invoices', [
            'tenant_id' => $tid, 'invoice_no' => $no, 'plan_id' => $t['plan_id'] ?? null, 'period_start' => $start, 'period_end' => $end,
            'amount' => Money::fromCents($total), 'kind' => array_key_exists($kind, self::KINDS) ? $kind : 'other',
            'description' => $description ? mb_substr($description, 0, 255) : null,
            'line_items' => json_encode(array_map(fn($l) => ['text' => (string)$l[0], 'amount' => Money::fromCents((int)$l[1])], $lines), JSON_UNESCAPED_UNICODE),
            'due_date' => $due ?? date('Y-m-d', strtotime($start . ' +' . self::dueDays() . ' days')),
        ]);
        Audit::log('invoice_create', 'subscription_invoice', $id, null, ['no' => $no, 'kind' => $kind, 'amount' => $total], $tid);
        return $id;
    }

    /** The setup invoice of a new company: setup fee; it also covers the first billing cycle. */
    public static function setupInvoice(int $tid): ?int
    {
        $t = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
        $plan = self::plan($t['plan_id'] ? (int)$t['plan_id'] : null);
        if (!$plan) {
            return null;
        }
        $start = today();
        $m = max(1, (int)$plan['cycle_months']);
        $end = date('Y-m-d', strtotime("$start +$m months -1 day"));
        $branches = max(1, self::activeBranches($tid));
        $inc = max(1, (int)$plan['included_branches']);
        $lines = [['FINCORE setup fee - one-time: account, setup and training, ' . $inc . ' branch' . ($inc > 1 ? 'es' : '') . ' included', Money::toCents((string)$plan['setup_fee'])]];
        $extra = max(0, $branches - max(1, (int)$plan['included_branches']));
        if ($extra > 0 && Money::toCents((string)$plan['branch_setup_fee']) > 0) {
            $lines[] = ["Additional branches (one-time) - $extra x " . self::n(Money::toCents((string)$plan['branch_setup_fee'])), $extra * Money::toCents((string)$plan['branch_setup_fee'])];
        }
        $lines[] = ["First " . ($m === 1 ? 'month' : "$m months") . " of the subscription ($start to $end) - included", 0];
        $id = self::create($tid, 'setup', $start, $end, $lines, null, 'Setup');
        DB::update('tenants', ['billed_branches' => max($branches, (int)$t['billed_branches']), 'next_invoice_date' => date('Y-m-d', strtotime("$start +$m months"))], ['id' => $tid]);
        return $id;
    }

    /** Invoice for the cycle starting $start (no duplicate for the same start). */
    public static function cycleInvoice(int $tid, string $start): ?int
    {
        $t = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
        $plan = self::plan($t['plan_id'] ? (int)$t['plan_id'] : null);
        if (!$plan) {
            return null;
        }
        if ($id = DB::value("SELECT id FROM subscription_invoices WHERE tenant_id = ? AND kind = 'subscription' AND period_start = ? AND status <> 'void'", [$tid, $start])) {
            return (int)$id;
        }
        $m = max(1, (int)$plan['cycle_months']);
        $end = date('Y-m-d', strtotime("$start +$m months -1 day"));
        return self::create($tid, 'subscription', $start, $end, self::cycleLines($plan, max(1, self::activeBranches($tid))), null, 'Subscription ' . $start . ' to ' . $end);
    }

    /**
     * After a company adds a branch: charge the one-time branch fee for each branch above the plan's
     * included branches that has not been charged before. Returns the invoice id, if one was made.
     */
    public static function branchAdded(int $tid, string $branchName = ''): ?int
    {
        $t = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
        $plan = self::plan($t['plan_id'] ? (int)$t['plan_id'] : null);
        if (!$plan) {
            return null;
        }
        $active = self::activeBranches($tid);
        $charged = max((int)$t['billed_branches'], max(1, (int)$plan['included_branches']));
        if ($active <= $charged) {
            return null;
        }
        $n = $active - $charged;
        DB::update('tenants', ['billed_branches' => $active], ['id' => $tid]);
        $fee = Money::toCents((string)$plan['branch_setup_fee']);
        if ($fee <= 0) {
            return null;
        }
        $bm = Money::toCents((string)$plan['branch_monthly_fee']);
        $lines = [['New branch' . ($branchName !== '' && $n === 1 ? ' "' . $branchName . '"' : ($n > 1 ? "es ($n)" : '')) . ' - one-time branch fee' . ($n > 1 ? " $n x " . self::n($fee) : ''), $n * $fee]];
        $id = self::create($tid, 'branch', today(), today(), $lines, null, 'New branch' . ($bm > 0 ? ' (from the next invoice the monthly fee rises by LKR ' . self::n($n * $bm) . ')' : ''));
        self::email($id);
        return $id;
    }

    /** Daily: create and email the invoices that are due. Returns the number created. */
    public static function runDue(?callable $log = null): int
    {
        $made = 0;
        $rows = DB::all("SELECT id, name, next_invoice_date FROM tenants WHERE auto_billing = 1 AND plan_id IS NOT NULL AND status <> 'closed' AND next_invoice_date IS NOT NULL AND next_invoice_date <= ?", [today()]);
        foreach ($rows as $r) {
            try {
                $tid = (int)$r['id'];
                $plan = self::plan((int)DB::value('SELECT plan_id FROM tenants WHERE id = ?', [$tid]));
                $m = max(1, (int)($plan['cycle_months'] ?? 1));
                $next = $r['next_invoice_date'];
                for ($i = 0; $i < 3 && $next <= today(); $i++) { // catch up at most 3 cycles
                    $before = (int)DB::value('SELECT COUNT(*) FROM subscription_invoices WHERE tenant_id = ?', [$tid]);
                    $id = self::cycleInvoice($tid, $next);
                    if ($id && (int)DB::value('SELECT COUNT(*) FROM subscription_invoices WHERE tenant_id = ?', [$tid]) > $before) {
                        $made++;
                        [$ok, $err] = self::email($id);
                        if ($log) {
                            $log("Invoice for {$r['name']} from $next" . ($ok ? ', emailed' : ', not emailed: ' . $err));
                        }
                    }
                    $next = date('Y-m-d', strtotime("$next +$m months"));
                }
                DB::update('tenants', ['next_invoice_date' => $next], ['id' => $tid]);
            } catch (\Throwable $e) {
                if ($log) {
                    $log("Billing {$r['name']}: " . $e->getMessage());
                }
            }
        }
        return $made;
    }

    // ------------------------------------------------------------------ links + email

    /** Address of the system (ending in /), for links in emails. */
    /** The platform owner's details (from Platform settings › Billing). */
    public static function seller(): array
    {
        return ['name' => Settings::platform('billing_company') ?: 'ECODES IT SOLUTIONS', 'address' => (string)Settings::platform('billing_address'),
            'phone' => (string)(Settings::platform('billing_phone') ?: Settings::platform('support_phone')), 'email' => (string)(Settings::platform('billing_email') ?: Settings::platform('support_email')),
            'web' => (string)Settings::platform('billing_website')];
    }

    public static function systemUrl(): string
    {
        if ($u = trim((string)Settings::platform('billing_system_url'))) {
            return rtrim($u, '/') . '/';
        }
        if (($h = DomainService::host('system')) !== '') {
            return 'https://' . $h . '/';
        }
        if ($u = (string)config('app_url')) {
            return rtrim($u, '/') . '/';
        }
        if (!empty($_SERVER['HTTP_HOST'])) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
            return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir . '/';
        }
        return '';
    }

    public static function appLink(): string
    {
        $h = DomainService::host('app');
        return $h !== '' ? 'https://' . $h . '/' : self::systemUrl() . 'app/';
    }

    public static function bank(): array
    {
        $b = [];
        foreach (['bank_name' => 'Bank', 'bank_branch' => 'Branch', 'bank_account_name' => 'Account name', 'bank_account_no' => 'Account number', 'bank_swift' => 'SWIFT code'] as $k => $l) {
            $v = trim((string)Settings::platform($k));
            if ($v !== '') {
                $b[$l] = $v;
            }
        }
        return $b;
    }

    /** Invoice with tenant, lines and the platform's details, ready for the invoice page or email. */
    public static function doc(int $invoiceId): ?array
    {
        $i = DB::row('SELECT i.*, t.name company, t.code, t.address, t.phone, t.email, t.legal_name, p.name plan_name FROM subscription_invoices i JOIN tenants t ON t.id = i.tenant_id LEFT JOIN subscription_plans p ON p.id = i.plan_id WHERE i.id = ?', [$invoiceId]);
        if (!$i) {
            return null;
        }
        $lines = json_decode((string)$i['line_items'], true);
        if (!is_array($lines) || !$lines) {
            $lines = [['text' => $i['description'] ?: (($i['plan_name'] ?: 'FINCORE subscription') . ' ' . $i['period_start'] . ' to ' . $i['period_end']), 'amount' => $i['amount']]];
        }
        $i['lines'] = $lines;
        $i['bank'] = self::bank();
        $i['seller'] = self::seller();
        $i['note'] = (string)Settings::platform('billing_note');
        return $i;
    }

    /**
     * Email an invoice to the company (company email and its admins). With $login
     * ['username' => .., 'password' => ..] the email also carries the first sign-in details.
     * Returns [ok, error].
     */
    public static function email(int $invoiceId, ?array $login = null): array
    {
        $i = self::doc($invoiceId);
        if (!$i) {
            return [false, 'Invoice not found'];
        }
        $to = [];
        if (filter_var($i['email'], FILTER_VALIDATE_EMAIL)) {
            $to[] = strtolower($i['email']);
        }
        foreach (DB::all("SELECT u.email FROM users u JOIN roles r ON r.id = u.role_id WHERE u.tenant_id = ? AND r.slug = 'company_admin' AND u.status = 'active' AND u.email IS NOT NULL", [$i['tenant_id']]) as $u) {
            if (filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
                $to[] = strtolower($u['email']);
            }
        }
        $to = array_values(array_unique($to));
        if (!$to) {
            return [false, 'The company has no email address'];
        }
        $subject = ($login ? 'Welcome to FINCORE - ' : '') . 'Invoice ' . $i['invoice_no'] . ' - ' . $i['company'];
        [$text, $html] = self::render($i, $login);
        $ok = false;
        $err = null;
        foreach ($to as $addr) {
            [$sent, $e] = MailService::send(null, $addr, $subject, $text, 'billing_invoice', $html);
            $ok = $ok || $sent;
            $err = $err ?? $e;
        }
        if ($ok) {
            DB::update('subscription_invoices', ['emailed_at' => date('Y-m-d H:i:s')], ['id' => $invoiceId]);
        }
        return [$ok, $ok ? null : $err];
    }

    /** [plain text, html] of the invoice email. */
    public static function render(array $i, ?array $login): array
    {
        $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $m = fn($v) => 'LKR ' . number_format((float)$v, 2);
        $kind = self::KINDS[$i['kind']] ?? 'Invoice';
        $login_url = self::systemUrl() . 'index.php?r=login';
        $t = [];
        $t[] = "Dear {$i['company']},";
        $t[] = '';
        $t[] = $login ? "Welcome to FINCORE. Your company account is ready. Please find your first invoice below." : "Please find your FINCORE invoice below.";
        $t[] = '';
        $t[] = "Invoice: {$i['invoice_no']} ($kind)";
        $t[] = "Date: " . substr((string)$i['created_at'], 0, 10) . "   Due: {$i['due_date']}";
        if ($i['kind'] !== 'branch') {
            $t[] = "Period: {$i['period_start']} to {$i['period_end']}";
        }
        foreach ($i['lines'] as $l) {
            $t[] = '- ' . $l['text'] . ': ' . $m($l['amount']);
        }
        $t[] = 'TOTAL: ' . $m($i['amount']);
        if ($i['description'] && $i['kind'] === 'branch') {
            $t[] = $i['description'];
        }
        if ($i['bank']) {
            $t[] = '';
            $t[] = 'Pay by bank transfer:';
            foreach ($i['bank'] as $k => $v) {
                $t[] = "$k: $v";
            }
            $t[] = "Reference: {$i['invoice_no']}";
        }
        if ($login) {
            $t[] = '';
            $t[] = 'Your sign-in details:';
            $t[] = "Address: $login_url";
            $t[] = 'Username: ' . $login['username'];
            $t[] = 'Temporary password: ' . $login['password'] . ' (you will be asked to change it when you first sign in)';
            $t[] = 'Phone app for field officers: ' . self::appLink();
        }
        if ($i['note'] !== '') {
            $t[] = '';
            $t[] = $i['note'];
        }
        $t[] = '';
        $t[] = 'Thank you,';
        $t[] = $i['seller']['name'] . ($i['seller']['phone'] ? ' · ' . $i['seller']['phone'] : '') . ($i['seller']['web'] ? ' · ' . $i['seller']['web'] : '');

        $rows = '';
        foreach ($i['lines'] as $l) {
            $rows .= '<tr><td style="padding:8px 10px;border-bottom:1px solid #e5ebf3">' . $e($l['text']) . '</td><td style="padding:8px 10px;border-bottom:1px solid #e5ebf3;text-align:right;white-space:nowrap">' . $e($m($l['amount'])) . '</td></tr>';
        }
        $bank = '';
        if ($i['bank']) {
            $bank = '<div style="margin-top:18px;padding:14px 16px;border-radius:10px;background:#fff7ed;border:1px solid #fed7aa"><div style="font-weight:700;color:#9a3412;margin-bottom:6px">Pay by bank transfer</div><table style="font-size:14px">';
            foreach ($i['bank'] as $k => $v) {
                $bank .= '<tr><td style="color:#64748b;padding:2px 14px 2px 0">' . $e($k) . '</td><td style="font-weight:600">' . $e($v) . '</td></tr>';
            }
            $bank .= '<tr><td style="color:#64748b;padding:2px 14px 2px 0">Reference</td><td style="font-weight:700">' . $e($i['invoice_no']) . '</td></tr></table><div style="font-size:12px;color:#64748b;margin-top:6px">Please use the invoice number as the payment reference and send us the transfer slip.</div></div>';
        }
        $loginBox = '';
        if ($login) {
            $loginBox = '<div style="margin-top:18px;padding:14px 16px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe"><div style="font-weight:700;color:#1e3a8a;margin-bottom:6px">Your sign-in details</div><table style="font-size:14px">'
                . '<tr><td style="color:#64748b;padding:2px 14px 2px 0">Address</td><td><a href="' . $e($login_url) . '">' . $e($login_url) . '</a></td></tr>'
                . '<tr><td style="color:#64748b;padding:2px 14px 2px 0">Username</td><td style="font-weight:700;font-family:monospace">' . $e($login['username']) . '</td></tr>'
                . '<tr><td style="color:#64748b;padding:2px 14px 2px 0">Temporary password</td><td style="font-weight:700;font-family:monospace">' . $e($login['password']) . '</td></tr>'
                . '<tr><td style="color:#64748b;padding:2px 14px 2px 0">Phone app</td><td><a href="' . $e(self::appLink()) . '">' . $e(self::appLink()) . '</a></td></tr></table>'
                . '<div style="font-size:12px;color:#64748b;margin-top:6px">You will be asked to choose your own password when you first sign in. Then add your branches, staff and loan products, or let our team help you.</div></div>';
        }
        $seller = $i['seller'];
        $html = '<!doctype html><html><body style="margin:0;background:#f1f5f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#0f172a">'
            . '<div style="max-width:640px;margin:0 auto;padding:24px 14px"><div style="background:#10264B;color:#fff;border-radius:14px 14px 0 0;padding:18px 22px">'
            . '<div style="font-size:20px;font-weight:800;letter-spacing:.02em">FINCORE</div><div style="font-size:13px;color:#cbd5e1">' . $e($seller['name']) . '</div></div>'
            . '<div style="background:#fff;border-radius:0 0 14px 14px;padding:22px">'
            . '<p style="margin:0 0 12px">Dear ' . $e($i['company']) . ',</p><p style="margin:0 0 16px">' . ($login ? 'Welcome to FINCORE. Your company account is ready. Please find your first invoice below.' : 'Please find your FINCORE invoice below.') . '</p>'
            . '<table style="width:100%;font-size:14px;margin-bottom:12px"><tr><td><div style="color:#64748b;font-size:12px">INVOICE</div><div style="font-size:18px;font-weight:800">' . $e($i['invoice_no']) . '</div><div style="color:#64748b;font-size:12px">' . $e($kind) . '</div></td>'
            . '<td style="text-align:right;font-size:13px;color:#334155">Date: ' . $e(substr((string)$i['created_at'], 0, 10)) . '<br>Due: <b>' . $e($i['due_date']) . '</b>' . ($i['kind'] !== 'branch' ? '<br>Period: ' . $e($i['period_start']) . ' to ' . $e($i['period_end']) : '') . '</td></tr></table>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px"><tr style="background:#f8fafc"><th style="text-align:left;padding:8px 10px">Description</th><th style="text-align:right;padding:8px 10px">Amount</th></tr>' . $rows
            . '<tr><td style="padding:10px;font-weight:800;text-align:right">Total</td><td style="padding:10px;font-weight:800;text-align:right;white-space:nowrap;font-size:16px">' . $e($m($i['amount'])) . '</td></tr></table>'
            . ($i['description'] && $i['kind'] === 'branch' ? '<div style="font-size:13px;color:#475569">' . $e($i['description']) . '</div>' : '')
            . $bank . $loginBox
            . ($i['note'] !== '' ? '<p style="font-size:13px;color:#475569;margin-top:16px">' . nl2br($e($i['note'])) . '</p>' : '')
            . '<p style="margin-top:18px">Thank you,<br><b>' . $e($seller['name']) . '</b>' . ($seller['phone'] ? '<br>' . $e($seller['phone']) : '') . ($seller['email'] ? '<br>' . $e($seller['email']) : '') . ($seller['web'] ? '<br>' . $e($seller['web']) : '') . '</p>'
            . '</div></div></body></html>';
        return [implode("\n", $t), $html];
    }
}
