<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;
use App\Services\SmsService;

final class SmsController extends Controller
{
    public function index(): void
    {
        Auth::require('sms.manage');
        $tid = $this->tid();
        $where = 's.tenant_id = ?';
        $params = [$tid];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('from')) ? get('from') : date('Y-m-d', strtotime('-7 days'));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('to')) ? get('to') : today();
        $where .= ' AND s.created_at BETWEEN ? AND ?';
        array_push($params, $from . ' 00:00:00', $to . ' 23:59:59');
        if ($st = get('status')) {
            $where .= ' AND s.status = ?';
            $params[] = $st;
        }
        if ($ev = get('event')) {
            $where .= ' AND s.event_key = ?';
            $params[] = $ev;
        }
        if ($m = SmsService::normalizeMobile((string)get('mobile'))) {
            $where .= ' AND s.mobile = ?';
            $params[] = $m;
        }
        $rows = DB::all("SELECT s.*, c.full_name, l.loan_no FROM sms_logs s LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN loans l ON l.id = s.loan_id WHERE $where ORDER BY s.id DESC LIMIT 300", $params);
        $stats = DB::all("SELECT status, COUNT(*) n FROM sms_logs s WHERE $where GROUP BY status", $params);
        $cred = SmsService::credentials($tid);
        $this->render('sms/index', ['title' => t('menu.sms'), 'rows' => $rows, 'stats' => array_column($stats, 'n', 'status'), 'from' => $from, 'to' => $to,
            'enabled' => Settings::get($tid, 'sms_enabled') === '1', 'configured' => $cred['enabled'] && $cred['username'] !== '', 'scope' => $cred['scope'],
            'balance' => $cred['scope'] === 'tenant' ? Settings::get($tid, 'sms_wallet_balance') : null]);
    }

    public function retry(): void
    {
        Auth::require('sms.manage');
        $this->requirePost();
        $log = DB::row("SELECT * FROM sms_logs WHERE id = ? AND tenant_id = ? AND status IN ('failed','skipped','queued')", [(int)post('id'), $this->tid()]);
        if ($log) {
            $ok = SmsService::dispatch((int)$log['id']);
            flash($ok ? 'success' : 'danger', $ok ? 'Message sent.' : 'Sending failed: ' . mb_substr((string)DB::value('SELECT provider_response FROM sms_logs WHERE id = ?', [$log['id']]), 0, 200));
        }
        redirect('sms');
    }

    public function status(): void
    {
        Auth::require('sms.manage');
        $this->requirePost();
        $log = DB::row("SELECT * FROM sms_logs WHERE id = ? AND tenant_id = ? AND status = 'sent'", [(int)post('id'), $this->tid()]);
        if ($log) {
            try {
                $s = SmsService::checkStatus((int)$log['id']);
                flash('info', 'Campaign status: ' . ($s ?? 'unknown'));
            } catch (\Throwable $e) {
                flash('danger', 'Status check failed: ' . $e->getMessage());
            }
        }
        redirect('sms');
    }

    public function templates(): void
    {
        Auth::require('sms.manage');
        $tid = $this->tid();
        SmsService::seedTemplates($tid);
        if (is_post()) {
            foreach ((array)post('body', []) as $id => $body) {
                $id = (int)$id;
                $body = trim((string)$body);
                if ($body === '') {
                    continue;
                }
                $old = DB::row('SELECT * FROM sms_templates WHERE id = ? AND tenant_id = ?', [$id, $tid]);
                if (!$old) {
                    continue;
                }
                $active = isset(((array)post('active', []))[$id]) ? 1 : 0;
                if ($old['body'] !== $body || (int)$old['active'] !== $active) {
                    DB::update('sms_templates', ['body' => mb_substr($body, 0, 1000), 'active' => $active], ['id' => $id]);
                    Audit::log('sms_template_update', 'sms_template', $id, ['body' => $old['body'], 'active' => $old['active']], ['body' => $body, 'active' => $active]);
                }
            }
            flash('success', 'Templates saved.');
            redirect('sms/templates');
        }
        $rows = DB::all('SELECT * FROM sms_templates WHERE tenant_id = ? ORDER BY event_key, FIELD(language, "en", "si", "ta")', [$tid]);
        $byEvent = [];
        foreach ($rows as $r) {
            $byEvent[$r['event_key']][$r['language']] = $r;
        }
        $this->render('sms/templates', ['title' => 'SMS templates', 'byEvent' => $byEvent, 'settings' => Settings::all($tid) + Settings::DEFAULTS]);
    }

    /** Manual / bulk messages to customers (respects SMS opt-out). */
    public function send(): void
    {
        Auth::require('sms.manage');
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('c.branch_id');
        $audiences = ['single' => 'One mobile number', 'overdue' => 'Customers with overdue loans', 'active' => 'All customers with active loans', 'due_tomorrow' => 'Instalment due tomorrow'];
        $audience = array_key_exists(post('audience', get('audience')), $audiences) ? post('audience', get('audience')) : 'single';
        $branch = (int)post('branch', get_int('branch'));
        $bw = $branch && Auth::canAccessBranch($branch) ? ' AND c.branch_id = ' . $branch : '';
        $recipients = [];
        if ($audience !== 'single') {
            $base = "SELECT DISTINCT c.id, c.full_name, c.preferred_name, c.mobile, l.id loan_id, l.loan_no, l.arrears_amount, l.days_overdue FROM customers c JOIN loans l ON l.customer_id = c.id AND l.status = 'active'
                WHERE c.tenant_id = ? AND c.sms_opt_in = 1 AND c.deleted_at IS NULL AND $w $bw";
            $sql = match ($audience) {
                'overdue' => $base . ' AND l.days_overdue > 0',
                'due_tomorrow' => $base . " AND EXISTS (SELECT 1 FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 WHERE s.loan_id = l.id AND s.status <> 'paid' AND s.due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY))",
                default => $base,
            };
            $recipients = DB::all($sql . ' ORDER BY c.full_name LIMIT 1000', array_merge([$tid], $p));
        }
        if (is_post() && post('do') === 'send') {
            $msg = trim((string)post('message'));
            if ($msg === '' || mb_strlen($msg) > 640) {
                flash('danger', 'Enter a message (max 640 characters).');
                redirect('sms/send', ['audience' => $audience]);
            }
            $company = DB::value('SELECT name FROM tenants WHERE id = ?', [$tid]);
            $sent = $failed = 0;
            if ($audience === 'single') {
                $mobile = (string)post('mobile');
                if (!SmsService::normalizeMobile($mobile)) {
                    flash('danger', 'Enter a valid Sri Lankan mobile number (07XXXXXXXX).');
                    redirect('sms/send');
                }
                $cust = DB::row('SELECT id FROM customers WHERE tenant_id = ? AND mobile = ? LIMIT 1', [$tid, $mobile]);
                $id = SmsService::send($tid, $mobile, SmsService::render($msg, ['company' => $company]), 'custom', $cust['id'] ?? null);
                DB::value('SELECT status FROM sms_logs WHERE id = ?', [$id]) === 'sent' ? $sent++ : $failed++;
            } else {
                foreach ($recipients as $r) {
                    $body = SmsService::render($msg, ['customer_name' => $r['preferred_name'] ?: $r['full_name'], 'loan_no' => $r['loan_no'], 'company' => $company,
                        'amount' => Money::format($r['arrears_amount']), 'days' => $r['days_overdue']]);
                    $id = SmsService::send($tid, $r['mobile'], $body, 'custom', (int)$r['id'], (int)$r['loan_id']);
                    DB::value('SELECT status FROM sms_logs WHERE id = ?', [$id]) === 'sent' ? $sent++ : $failed++;
                }
            }
            Audit::log('sms_bulk_send', 'sms', null, null, ['audience' => $audience, 'sent' => $sent, 'failed' => $failed]);
            flash($failed ? 'warning' : 'success', "Messages processed: $sent sent, $failed not sent (see log for reasons).");
            redirect('sms');
        }
        $this->render('sms/send', ['title' => 'Send SMS', 'audiences' => $audiences, 'audience' => $audience, 'recipients' => $recipients, 'branches' => $this->branchOptions(), 'branch' => $branch]);
    }

    public function settings(): void
    {
        Auth::require('sms.manage');
        $tid = $this->tid();
        if (is_post()) {
            if (post('do') === 'test') {
                $m = (string)post('test_mobile');
                if (!SmsService::normalizeMobile($m)) {
                    flash('danger', 'Enter a valid mobile number.');
                } else {
                    $id = SmsService::send($tid, $m, 'FINCORE test message from ' . DB::value('SELECT name FROM tenants WHERE id = ?', [$tid]), 'custom');
                    $log = DB::row('SELECT status, provider_response FROM sms_logs WHERE id = ?', [$id]);
                    flash($log['status'] === 'sent' ? 'success' : 'danger', $log['status'] === 'sent' ? 'Test message sent.' : 'Test failed: ' . mb_substr((string)$log['provider_response'], 0, 300));
                }
                redirect('sms/settings');
            }
            foreach (['sms_enabled', 'sms_on_payment', 'sms_on_disbursement', 'sms_on_approval', 'sms_due_reminder', 'sms_overdue_notice'] as $k) {
                Settings::set($tid, $k, post($k) ? '1' : '0');
            }
            Settings::set($tid, 'sms_use_platform', post('sms_use_platform') === '0' ? '0' : '1');
            Settings::set($tid, 'sms_mask', mb_substr(trim((string)post('sms_mask')), 0, 11));
            $user = trim((string)post('sms_username'));
            if ($user !== Settings::get($tid, 'sms_username')) {
                Settings::set($tid, 'sms_username', mb_substr($user, 0, 100));
                Settings::set($tid, 'sms_token', '');
            }
            if ((string)post('sms_password') !== '') { // blank keeps the stored password
                Settings::set($tid, 'sms_password', (string)post('sms_password'));
                Settings::set($tid, 'sms_token', '');
            }
            Audit::log('sms_settings_update', 'tenant', $tid, null, ['enabled' => post('sms_enabled') ? 1 : 0, 'own_account' => post('sms_use_platform') === '0', 'mask' => post('sms_mask')]);
            flash('success', 'SMS settings saved.');
            redirect('sms/settings');
        }
        $s = Settings::all($tid) + Settings::DEFAULTS;
        $this->render('sms/settings', ['title' => 'SMS settings', 's' => $s, 'hasPassword' => ($s['sms_password'] ?? '') !== '']);
    }
}
