<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Nic;
use App\Core\Settings;
use App\Core\Totp;
use App\Services\FieldSyncService;
use App\Services\LoanService;
use App\Services\SavingsService;

/**
 * JSON API of the FINCORE Field mobile app (public/app). It does not use the browser session:
 * the app signs in once and gets a device token (sent in the X-FC-Token header), so it keeps
 * working after long offline periods and on its own subdomain. A token stops working when it
 * expires (30 days without use), is revoked, the user is deactivated or the password changes.
 */
final class AppApiController
{
    private const TOKEN_DAYS = 30;

    public function dispatch(string $action): void
    {
        header('Cache-Control: no-store');
        if (\App\Services\UpdateService::inMaintenance()) {
            $this->out(['ok' => false, 'error' => 'FINCORE is being updated. Try again in a few minutes.', 'code' => 'maintenance'], 503);
        }
        try {
            match ($action) {
                'login' => $this->login(),
                'logout' => $this->logout(),
                'ping' => $this->ping(),
                'data' => $this->data(),
                'sync' => $this->sync(),
                'nic' => $this->nic(),
                default => $this->out(['ok' => false, 'error' => 'Not found'], 404),
            };
        } catch (\Throwable $e) {
            error_log('[mapi/' . $action . '] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $this->out(['ok' => false, 'error' => config('env') === 'development' ? $e->getMessage() : 'Server error'], 500);
        }
    }

    private function out(array $data, int $code = 200): never
    {
        json_response($data, $code);
    }

    private function body(): array
    {
        $b = json_decode(file_get_contents('php://input') ?: '', true);
        return is_array($b) ? $b : [];
    }

    // ------------------------------------------------------------------ sign-in

    private function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->out(['ok' => false, 'error' => 'POST required'], 405);
        }
        $b = $this->body();
        $res = Auth::attempt(mb_substr(trim((string)($b['username'] ?? '')), 0, 60), (string)($b['password'] ?? ''));
        if (!$res['ok']) {
            $this->out(['ok' => false, 'error' => $res['error']], 401);
        }
        $uid = $res['user_id'];
        $u = DB::row('SELECT * FROM users WHERE id = ?', [$uid]);
        if ($u['is_super']) {
            $this->out(['ok' => false, 'error' => 'Platform admin accounts cannot use the field app.'], 403);
        }
        if ($res['needs_totp']) {
            $code = preg_replace('/\D/', '', (string)($b['totp'] ?? ''));
            if ($code === '') {
                $this->out(['ok' => false, 'needs_totp' => true, 'error' => 'Enter the 6-digit code from your authenticator app.'], 401);
            }
            if (!$u['totp_secret'] || !Totp::verify($u['totp_secret'], $code)) {
                DB::insert('login_attempts', ['username' => substr($u['username'], 0, 60), 'ip' => client_ip(), 'success' => 0]);
                $this->out(['ok' => false, 'needs_totp' => true, 'error' => 'Invalid authenticator code.'], 401);
            }
        }
        if ($u['must_change_password']) {
            $this->out(['ok' => false, 'error' => 'Please sign in to the FINCORE website once and set a new password, then use the app.'], 403);
        }
        Auth::actAs($uid);
        if (Auth::tenantAccess() === 'blocked') {
            $this->out(['ok' => false, 'error' => 'Your company account is suspended. Please contact your administrator.'], 403);
        }
        if (!Auth::can('collections.field') && !Auth::can('customers.create')) {
            $this->out(['ok' => false, 'error' => 'Your role does not include field collection or customer registration.'], 403);
        }
        $token = bin2hex(random_bytes(32));
        DB::insert('app_tokens', [
            'tenant_id' => $u['tenant_id'], 'user_id' => $uid, 'token_hash' => hash('sha256', $token), 'pw_sig' => self::pwSig($u['password_hash']),
            'device_id' => mb_substr(preg_replace('/[^\w-]/', '', (string)($b['device_id'] ?? '')), 0, 64) ?: null,
            'device_name' => mb_substr(strip_tags((string)($b['device_name'] ?? '')), 0, 120) ?: null, 'ip' => client_ip(),
            'last_used_at' => date('Y-m-d H:i:s'), 'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400),
        ]);
        // The phone's previous sign-in is no longer needed.
        $old = (string)($b['old_token'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $old)) {
            DB::query('UPDATE app_tokens SET revoked_at = NOW() WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL', [hash('sha256', $old), $uid]);
        }
        DB::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => date('Y-m-d H:i:s')], ['id' => $uid]);
        DB::insert('login_attempts', ['username' => substr($u['username'], 0, 60), 'ip' => client_ip(), 'success' => 1]);
        Audit::log('app_login', 'user', $uid, null, ['ip' => client_ip(), 'device' => $b['device_name'] ?? null]);
        $this->out(['ok' => true, 'token' => $token, 'user' => $this->profile()]);
    }

    private static function pwSig(string $hash): string
    {
        return substr(hash('sha256', 'fc-app|' . $hash), 0, 16);
    }

    /** Validate the device token and act as its user for this request. */
    private function auth(): array
    {
        $tok = (string)($_SERVER['HTTP_X_FC_TOKEN'] ?? '');
        if ($tok === '' && preg_match('/^Bearer\s+(\S+)$/', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $m)) {
            $tok = $m[1];
        }
        $row = preg_match('/^[a-f0-9]{64}$/', $tok) ? DB::row('SELECT t.*, u.password_hash, u.status u_status FROM app_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ?', [hash('sha256', $tok)]) : null;
        $why = !$row ? 'Signed out. Please sign in again.'
            : ($row['revoked_at'] ? 'This device was signed out by an administrator.'
            : (strtotime($row['expires_at']) < time() ? 'Your sign-in expired. Please sign in again.'
            : ($row['u_status'] !== 'active' ? 'This user account is not active.'
            : (!hash_equals($row['pw_sig'], self::pwSig($row['password_hash'])) ? 'Your password was changed. Please sign in again.' : null))));
        if ($why) {
            $this->out(['ok' => false, 'error' => $why, 'code' => 'auth'], 401);
        }
        Auth::actAs((int)$row['user_id']);
        if (!Auth::check()) {
            $this->out(['ok' => false, 'error' => 'Signed out. Please sign in again.', 'code' => 'auth'], 401);
        }
        if (Auth::tenantAccess() === 'blocked') {
            $this->out(['ok' => false, 'error' => 'Your company account is suspended.', 'code' => 'blocked'], 403);
        }
        if (!$row['last_used_at'] || strtotime($row['last_used_at']) < time() - 300) {
            DB::update('app_tokens', ['last_used_at' => date('Y-m-d H:i:s'), 'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400), 'ip' => client_ip()], ['id' => $row['id']]);
        }
        return $row;
    }

    private function logout(): void
    {
        $row = $this->auth();
        DB::update('app_tokens', ['revoked_at' => date('Y-m-d H:i:s')], ['id' => $row['id']]);
        Audit::log('app_logout', 'user', (int)$row['user_id']);
        $this->out(['ok' => true]);
    }

    private function ping(): void
    {
        $this->auth();
        $this->out(['ok' => true, 'time' => date('c'), 'version' => \App\Core\Migrator::codeVersion(), 'user' => $this->profile()]);
    }

    private function profile(): array
    {
        $u = Auth::user();
        $t = $u['tenant'] ?? [];
        return [
            'id' => (int)$u['id'], 'name' => $u['full_name'], 'username' => $u['username'], 'role' => $u['role_name'], 'language' => $u['language'] ?? 'en',
            'company' => $t['name'] ?? '', 'readonly' => Auth::tenantAccess() === 'readonly',
            'can' => [
                'collect' => Auth::can('collections.field'), 'pay' => Auth::can('payments.create'), 'register' => Auth::can('customers.create'),
                'locate' => Auth::can('customers.edit') || Auth::can('collections.field') || Auth::can('customers.create'),
                'photos' => Auth::can('customers.documents') || Auth::can('customers.create'),
                'save' => Auth::can('savings.deposit') && SavingsService::enabled(Auth::tenantIdOrNull()),
            ],
        ];
    }

    // ------------------------------------------------------------------ data

    /** Everything the phone keeps for offline work: customers, active loans, centers, groups and branches in the user's branches. */
    private function data(): void
    {
        $this->auth();
        $tid = Auth::tenantId();
        $uid = (int)Auth::id();
        [$wb, $pb] = Auth::branchScope('id');
        $branches = DB::all("SELECT id, name FROM branches WHERE tenant_id = ? AND $wb ORDER BY name", array_merge([$tid], $pb));
        [$wc, $pc] = Auth::branchScope('ce.branch_id');
        $centers = DB::all("SELECT ce.id, ce.code, ce.name, ce.branch_id, ce.meeting_day, ce.meeting_time, ce.officer_id FROM centers ce WHERE ce.tenant_id = ? AND ce.status = 'active' AND $wc ORDER BY ce.name", array_merge([$tid], $pc));
        $cids = array_map('intval', array_column($centers, 'id'));
        $groups = $cids ? DB::all("SELECT id, center_id, code, name FROM customer_groups WHERE tenant_id = ? AND status = 'active' AND center_id IN " . DB::in($cids) . ' ORDER BY code', array_merge([$tid], $cids)) : [];

        [$w, $p] = Auth::branchScope('c.branch_id');
        $routeCust = "SELECT rc.customer_id FROM route_customers rc JOIN collection_routes r ON r.id = rc.route_id WHERE r.officer_id = $uid AND r.tenant_id = $tid";
        $myCenters = "SELECT id FROM centers WHERE officer_id = $uid AND tenant_id = $tid";
        $customers = DB::all("SELECT c.id, c.customer_no, c.full_name, c.nic, c.mobile, c.curr_address, c.district, c.branch_id, c.center_id, c.group_id, c.officer_id,
                c.geo_lat, c.geo_lng, c.status, (c.photo_doc_id IS NOT NULL) has_photo,
                (c.officer_id = $uid OR c.id IN ($routeCust) OR c.center_id IN ($myCenters) OR c.id IN (SELECT customer_id FROM loans WHERE officer_id = $uid AND tenant_id = $tid AND status = 'active')) mine,
                (SELECT MIN(rc.sequence) FROM route_customers rc WHERE rc.customer_id = c.id) seq
            FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND c.status <> 'inactive' AND $w ORDER BY mine DESC, c.full_name LIMIT 6000", array_merge([$tid], $p));
        $cust = [];
        foreach ($customers as $c) {
            $cust[] = ['id' => (int)$c['id'], 'no' => $c['customer_no'], 'name' => $c['full_name'], 'nic' => $c['nic'], 'mobile' => $c['mobile'], 'address' => $c['curr_address'],
                'district' => $c['district'], 'branch_id' => (int)$c['branch_id'], 'center_id' => $c['center_id'] ? (int)$c['center_id'] : null, 'group_id' => $c['group_id'] ? (int)$c['group_id'] : null,
                'lat' => $c['geo_lat'] !== null ? (float)$c['geo_lat'] : null, 'lng' => $c['geo_lng'] !== null ? (float)$c['geo_lng'] : null,
                'photo' => (bool)$c['has_photo'], 'mine' => (bool)$c['mine'], 'seq' => $c['seq'] !== null ? (int)$c['seq'] : null, 'blacklisted' => $c['status'] === 'blacklisted'];
        }

        $loans = [];
        if (Auth::can('collections.field')) {
            [$wl, $pl] = Auth::branchScope('l.branch_id');
            $rows = DB::all("SELECT l.id, l.loan_no, l.customer_id, l.days_overdue, l.officer_id FROM loans l JOIN customers c ON c.id = l.customer_id
                WHERE l.tenant_id = ? AND l.status = 'active' AND $wl ORDER BY l.id LIMIT 4000", array_merge([$tid], $pl));
            foreach ($rows as $l) {
                $pos = LoanService::position((int)$l['id']);
                $loans[] = ['id' => (int)$l['id'], 'loan_no' => $l['loan_no'], 'customer_id' => (int)$l['customer_id'], 'days_overdue' => (int)$l['days_overdue'],
                    'due_now' => Money::fromCents($pos['due_now']), 'arrears' => Money::fromCents($pos['arrears']), 'outstanding' => Money::fromCents($pos['total']),
                    'next_due' => $pos['next_due'], 'next_due_amount' => Money::fromCents($pos['next_due_amount']), 'officer_id' => $l['officer_id'] ? (int)$l['officer_id'] : null];
            }
        }
        $savings = [];
        if (SavingsService::enabled($tid) && (Auth::can('savings.view') || Auth::can('savings.deposit'))) {
            [$ws, $ps] = Auth::branchScope('s.branch_id');
            foreach (DB::all("SELECT s.id, s.account_no, s.customer_id, s.balance FROM savings_accounts s WHERE s.tenant_id = ? AND s.status = 'active' AND $ws ORDER BY s.id LIMIT 8000", array_merge([$tid], $ps)) as $sa) {
                $savings[] = ['id' => (int)$sa['id'], 'no' => $sa['account_no'], 'customer_id' => (int)$sa['customer_id'], 'balance' => $sa['balance']];
            }
        }
        $collected = DB::value("SELECT COALESCE(SUM(amount),0) FROM loan_transactions WHERE tenant_id = ? AND received_by = ? AND txn_date = ? AND txn_type IN ('repayment','settlement','recovery') AND is_reversed = 0", [$tid, $uid, today()]);
        $mineIds = array_column(array_filter($cust, fn($c) => $c['mine']), 'id');
        $this->out([
            'ok' => true, 'generated_at' => date('c'), 'date' => today(), 'user' => $this->profile(), 'collected_today' => $collected,
            'settings' => ['nic_validation' => Settings::get($tid, 'nic_validation') ?: 'warn', 'currency' => 'Rs.', 'auto_print' => Settings::get($tid, 'app_auto_print') === '1', 'savings' => SavingsService::enabled($tid),
                'receipt' => $this->receiptHead($tid)],
            'branches' => array_map(fn($b) => ['id' => (int)$b['id'], 'name' => $b['name']], $branches),
            'centers' => array_map(fn($c) => ['id' => (int)$c['id'], 'code' => $c['code'], 'name' => $c['name'], 'branch_id' => (int)$c['branch_id'],
                'meeting_day' => $c['meeting_day'] ? (int)$c['meeting_day'] : null, 'meeting_time' => $c['meeting_time'] ? substr($c['meeting_time'], 0, 5) : null,
                'mine' => (int)$c['officer_id'] === $uid], $centers),
            'groups' => array_map(fn($g) => ['id' => (int)$g['id'], 'center_id' => (int)$g['center_id'], 'code' => $g['code'], 'name' => $g['name']], $groups),
            'customers' => $cust, 'loans' => $loans, 'savings' => $savings, 'mine' => count($mineIds),
            'districts' => CustomerController::DISTRICTS,
        ]);
    }

    /** Company name, address, phone and footer printed on receipts from the phone. */
    private function receiptHead(int $tid): array
    {
        $t = DB::row('SELECT name, address, phone FROM tenants WHERE id = ?', [$tid]) ?: [];
        return ['company' => $t['name'] ?? '', 'address' => $t['address'] ?? '', 'phone' => $t['phone'] ?? '', 'footer' => Settings::get($tid, 'receipt_footer') ?: ''];
    }

    // ------------------------------------------------------------------ sync

    private function sync(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->out(['ok' => false, 'error' => 'POST required'], 405);
        }
        $row = $this->auth();
        if (Auth::tenantAccess() === 'readonly') {
            $this->out(['ok' => false, 'error' => 'Your company account is read-only (subscription). Entries stay on this phone.', 'code' => 'readonly'], 403);
        }
        $b = $this->body();
        $items = is_array($b['items'] ?? null) ? array_slice($b['items'], 0, 100) : [];
        $device = mb_substr(preg_replace('/[^\w-]/', '', (string)($b['device_id'] ?? $row['device_id'] ?? '')), 0, 64) ?: null;
        $results = FieldSyncService::apply(Auth::tenantId(), (int)Auth::id(), $device, $items);
        $this->out(['ok' => true, 'results' => $results]);
    }

    /** NIC check used while registering when the phone is online (the app also checks the format offline). */
    private function nic(): void
    {
        $this->auth();
        $nic = Nic::normalize((string)($_GET['nic'] ?? ''));
        $dup = $nic !== '' ? DB::row('SELECT customer_no, full_name FROM customers WHERE tenant_id = ? AND nic = ? AND deleted_at IS NULL LIMIT 1', [Auth::tenantId(), $nic]) : null;
        $this->out(['ok' => true, 'parsed' => $nic !== '' ? Nic::parse($nic) : null, 'duplicate' => $dup]);
    }
}
