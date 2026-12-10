<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;

/**
 * Dialog eSMS (e-sms.dialog.lk) integration - API v1.7.
 *
 *  POST /api/v1/login                     -> token (valid 12 hours). Called only initially / on expiry.
 *  POST /api/v1/sms                       -> send campaign (msisdn[], message, sourceAddress, transaction_id)
 *  POST /api/v1/sms/check-transaction     -> campaign status for a transaction_id
 *  GET  /api/v1/message-via-url/create/url-campaign?esmsqk=...  (optional fallback, response "1" = success)
 *
 * Each tenant can use the platform account or its own eSMS account (Settings > SMS).
 */
final class SmsService
{
    public const EVENTS = [
        'payment_received' => 'Payment confirmation',
        'loan_disbursed'   => 'Loan disbursed',
        'application_approved' => 'Application approved',
        'due_reminder'     => 'Upcoming instalment reminder',
        'overdue_notice'   => 'Overdue notice',
        'custom'           => 'Custom / bulk message',
    ];

    public const DEFAULT_TEMPLATES = [
        'payment_received' => [
            'en' => 'Dear {customer_name}, payment of Rs.{amount} received for loan {loan_no} on {date}. Receipt {receipt_no}. Balance Rs.{balance}. - {company}',
            'si' => 'හිතවත් {customer_name}, ණය {loan_no} සඳහා රු.{amount} ක ගෙවීම {date} දින ලැබුණි. රිසිට්පත {receipt_no}. ශේෂය රු.{balance}. - {company}',
            'ta' => 'அன்புள்ள {customer_name}, கடன் {loan_no} க்கு ரூ.{amount} செலுத்தல் {date} அன்று பெறப்பட்டது. ரசீது {receipt_no}. மீதி ரூ.{balance}. - {company}',
        ],
        'loan_disbursed' => [
            'en' => 'Dear {customer_name}, your loan {loan_no} of Rs.{amount} has been disbursed. First instalment Rs.{instalment} due on {due_date}. - {company}',
            'si' => 'හිතවත් {customer_name}, ඔබගේ රු.{amount} ණය {loan_no} නිකුත් කරන ලදී. පළමු වාරිකය රු.{instalment} {due_date} දිනට ගෙවිය යුතුය. - {company}',
            'ta' => 'அன்புள்ள {customer_name}, உங்கள் ரூ.{amount} கடன் {loan_no} வழங்கப்பட்டது. முதல் தவணை ரூ.{instalment} {due_date} அன்று செலுத்த வேண்டும். - {company}',
        ],
        'application_approved' => [
            'en' => 'Dear {customer_name}, your loan application {application_no} for Rs.{amount} has been approved. - {company}',
            'si' => 'හිතවත් {customer_name}, ඔබගේ රු.{amount} ණය අයදුම්පත {application_no} අනුමත කර ඇත. - {company}',
            'ta' => 'அன்புள்ள {customer_name}, உங்கள் ரூ.{amount} கடன் விண்ணப்பம் {application_no} அங்கீகரிக்கப்பட்டது. - {company}',
        ],
        'due_reminder' => [
            'en' => 'Reminder: Dear {customer_name}, instalment of Rs.{amount} for loan {loan_no} is due on {due_date}. - {company} {branch}',
            'si' => 'මතක් කිරීම: හිතවත් {customer_name}, ණය {loan_no} සඳහා රු.{amount} වාරිකය {due_date} දිනට ගෙවිය යුතුය. - {company} {branch}',
            'ta' => 'நினைவூட்டல்: அன்புள்ள {customer_name}, கடன் {loan_no} க்கான ரூ.{amount} தவணை {due_date} அன்று செலுத்த வேண்டும். - {company} {branch}',
        ],
        'overdue_notice' => [
            'en' => 'Dear {customer_name}, loan {loan_no} has an overdue amount of Rs.{amount} ({days} days). Please settle immediately. - {company} {branch}',
            'si' => 'හිතවත් {customer_name}, ණය {loan_no} හි රු.{amount} ක හිඟ මුදලක් ඇත (දින {days}). කරුණාකර වහාම ගෙවන්න. - {company} {branch}',
            'ta' => 'அன்புள்ள {customer_name}, கடன் {loan_no} இல் ரூ.{amount} நிலுவை உள்ளது ({days} நாட்கள்). உடனடியாக செலுத்தவும். - {company} {branch}',
        ],
    ];

    public static function seedTemplates(int $tenantId): void
    {
        foreach (self::DEFAULT_TEMPLATES as $event => $langs) {
            foreach ($langs as $lang => $body) {
                DB::query('INSERT IGNORE INTO sms_templates (tenant_id, event_key, language, body) VALUES (?,?,?,?)', [$tenantId, $event, $lang, $body]);
            }
        }
    }

    /** Normalise a Sri Lankan mobile to the 9-digit format eSMS expects (7XXXXXXXX). */
    public static function normalizeMobile(?string $m): ?string
    {
        $d = preg_replace('/\D/', '', (string)$m);
        if (preg_match('/^(?:94|0)?(7\d{8})$/', $d, $mm)) {
            return $mm[1];
        }
        return null;
    }

    public static function render(string $body, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $body = str_replace('{' . $k . '}', (string)$v, $body);
        }
        return $body;
    }

    // ------------------------------------------------------------------ business events
    /** Fire a templated SMS for a business event. Never throws (messaging must not break transactions). */
    public static function event(int $tenantId, string $event, int $loanOrAppId, ?int $txnId = null, array $extra = []): void
    {
        try {
            if (Settings::get($tenantId, 'sms_enabled') !== '1') {
                return;
            }
            $toggle = ['payment_received' => 'sms_on_payment', 'loan_disbursed' => 'sms_on_disbursement', 'application_approved' => 'sms_on_approval', 'due_reminder' => 'sms_due_reminder', 'overdue_notice' => 'sms_overdue_notice'][$event] ?? null;
            if ($toggle && Settings::get($tenantId, $toggle) !== '1') {
                return;
            }
            $company = DB::value('SELECT name FROM tenants WHERE id = ?', [$tenantId]);
            if ($event === 'application_approved') {
                $a = DB::row('SELECT a.*, c.full_name, c.preferred_name, c.mobile, c.language, c.sms_opt_in, c.id AS cid FROM loan_applications a JOIN customers c ON c.id = a.customer_id WHERE a.id = ? AND a.tenant_id = ?', [$loanOrAppId, $tenantId]);
                if (!$a) {
                    return;
                }
                $cust = $a;
                $vars = ['customer_name' => $a['preferred_name'] ?: $a['full_name'], 'application_no' => $a['application_no'], 'amount' => Money::format($a['approved_amount']), 'company' => $company];
                $loanId = null;
            } else {
                $l = DB::row('SELECT l.*, c.full_name, c.preferred_name, c.mobile, c.language, c.sms_opt_in, c.id AS cid, b.name AS branch_name FROM loans l JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id WHERE l.id = ? AND l.tenant_id = ?', [$loanOrAppId, $tenantId]);
                if (!$l) {
                    return;
                }
                $cust = $l;
                $loanId = (int)$l['id'];
                $pos = LoanService::position($loanId);
                $vars = ['customer_name' => $l['preferred_name'] ?: $l['full_name'], 'loan_no' => $l['loan_no'], 'company' => $company, 'branch' => $l['branch_name'], 'balance' => Money::format($pos['total'])];
                if ($event === 'payment_received' && $txnId) {
                    $t = DB::row('SELECT * FROM loan_transactions WHERE id = ? AND tenant_id = ?', [$txnId, $tenantId]);
                    $vars += ['amount' => Money::format($t['amount']), 'receipt_no' => $t['txn_no'], 'date' => $t['txn_date'], 'balance' => Money::format($t['balance_after'])];
                } elseif ($event === 'loan_disbursed') {
                    $first = LoanService::currentRows($loanId)[0] ?? null;
                    $vars += ['amount' => Money::format($l['principal']), 'instalment' => $first ? Money::format(Money::toCents($first['principal_due']) + Money::toCents($first['interest_due']) + Money::toCents($first['fee_due'])) : '', 'due_date' => $l['first_due_date']];
                }
                $vars = $extra + $vars;
            }
            if (!$cust['sms_opt_in']) {
                return; // consent / opt-out respected
            }
            $tpl = DB::row('SELECT body FROM sms_templates WHERE tenant_id = ? AND event_key = ? AND language = ? AND active = 1', [$tenantId, $event, $cust['language']])
                ?? DB::row("SELECT body FROM sms_templates WHERE tenant_id = ? AND event_key = ? AND language = 'en' AND active = 1", [$tenantId, $event]);
            if (!$tpl) {
                return;
            }
            self::send($tenantId, $cust['mobile'], self::render($tpl['body'], $vars), $event, (int)$cust['cid'], $loanId);
        } catch (\Throwable $e) {
            error_log('SMS event error: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------ sending
    /** Queue + send one message. Returns the sms_logs id. */
    public static function send(?int $tenantId, string $mobile, string $message, ?string $event = null, ?int $customerId = null, ?int $loanId = null): int
    {
        $norm = self::normalizeMobile($mobile);
        $id = DB::insert('sms_logs', [
            'tenant_id' => $tenantId, 'customer_id' => $customerId, 'loan_id' => $loanId, 'event_key' => $event,
            'mobile' => $norm ?? $mobile, 'message' => $message, 'status' => $norm ? 'queued' : 'failed',
            'provider_response' => $norm ? null : 'Invalid Sri Lankan mobile number', 'created_by' => Auth::id(),
        ]);
        if ($norm) {
            self::dispatch($id);
        }
        return $id;
    }

    /** Attempt delivery of a queued/failed log row. */
    public static function dispatch(int $logId): bool
    {
        $log = DB::row('SELECT * FROM sms_logs WHERE id = ?', [$logId]);
        if (!$log || $log['status'] === 'sent') {
            return true;
        }
        $cred = self::credentials($log['tenant_id'] ? (int)$log['tenant_id'] : null);
        if (!$cred['enabled'] || $cred['username'] === '' || $cred['password'] === '') {
            DB::update('sms_logs', ['status' => 'skipped', 'provider_response' => $cred['reason'] ?? 'SMS gateway not configured', 'attempts' => $log['attempts'] + 1], ['id' => $logId]);
            return false;
        }
        $txnId = self::transactionId($logId);
        $body = [
            'msisdn' => [['mobile' => $log['mobile']]],
            'message' => $log['message'],
            'transaction_id' => $txnId,
        ];
        if ($cred['mask'] !== '') {
            $body['sourceAddress'] = mb_substr($cred['mask'], 0, 11);
        }
        try {
            $token = self::token($cred);
            $res = self::http('POST', $cred['base_url'] . '/sms', $body, $token);
            if (($res['json']['errCode'] ?? '') == 100) { // invalid / expired token -> login again once
                $token = self::token($cred, true);
                $res = self::http('POST', $cred['base_url'] . '/sms', $body, $token);
            }
            $ok = ($res['json']['status'] ?? '') === 'success';
            DB::update('sms_logs', [
                'status' => $ok ? 'sent' : 'failed',
                'transaction_id' => $txnId,
                'campaign_id' => isset($res['json']['data']['campaignId']) ? (string)$res['json']['data']['campaignId'] : null,
                'provider_response' => mb_substr($res['raw'], 0, 2000),
                'attempts' => $log['attempts'] + 1,
                'sent_at' => $ok ? date('Y-m-d H:i:s') : null,
            ], ['id' => $logId]);
            return $ok;
        } catch (\Throwable $e) {
            DB::update('sms_logs', ['status' => 'failed', 'transaction_id' => $txnId, 'provider_response' => mb_substr($e->getMessage(), 0, 2000), 'attempts' => $log['attempts'] + 1], ['id' => $logId]);
            return false;
        }
    }

    /** Check campaign status for a sent message (POST /sms/check-transaction). */
    public static function checkStatus(int $logId): ?string
    {
        $log = DB::row('SELECT * FROM sms_logs WHERE id = ?', [$logId]);
        if (!$log || !$log['transaction_id']) {
            return null;
        }
        $cred = self::credentials($log['tenant_id'] ? (int)$log['tenant_id'] : null);
        $res = self::http('POST', $cred['base_url'] . '/sms/check-transaction', ['transaction_id' => (int)$log['transaction_id']], self::token($cred));
        $status = $res['json']['data']['campaign status'] ?? ($res['json']['comment'] ?? null);
        DB::update('sms_logs', ['campaign_status' => $status ? mb_substr((string)$status, 0, 40) : null], ['id' => $logId]);
        return $status;
    }

    /** Optional GET API (requires esmsqk key). Response "1" = success; see error ids 2001-2008. */
    public static function sendViaUrl(string $key, array $mobiles, string $message, string $mask = ''): array
    {
        $q = http_build_query(['esmsqk' => $key, 'list' => implode(',', $mobiles), 'source_address' => $mask, 'message' => $message]);
        $res = self::http('GET', config('sms.base_url') . '/message-via-url/create/url-campaign?' . $q);
        $codes = ['1' => 'Success', '2001' => 'Error occurred during campaign creation', '2002' => 'Bad request', '2003' => 'Empty number list', '2004' => 'Empty message body', '2005' => 'Invalid number list format', '2006' => 'Not eligible to send messages via GET requests', '2007' => 'Invalid key (esmsqk)', '2008' => 'Not enough money in the user wallet'];
        $code = trim($res['raw']);
        return ['ok' => $code === '1', 'code' => $code, 'message' => $codes[$code] ?? 'Unknown response'];
    }

    /** 1-19 digit unique integer per request: yymmddHHMMSS + 6 digits of the log id. */
    private static function transactionId(int $logId): int
    {
        return (int)(date('ymdHis') . str_pad((string)($logId % 1000000), 6, '0', STR_PAD_LEFT));
    }

    /** May companies send through the platform eSMS account? (Platform setting; otherwise every company uses its own account.) */
    public static function platformSharingAllowed(): bool
    {
        return \App\Core\Settings::platform('sms_allow_platform', '1') === '1';
    }

    /**
     * Save a company's own eSMS account from a form (used by the company's SMS settings and by the super admin).
     * A blank password keeps the stored one; changing the username or password drops the cached token.
     */
    public static function saveAccount(int $tenantId, array $in): void
    {
        $usePlatform = ($in['sms_use_platform'] ?? '0') === '1' && self::platformSharingAllowed() ? '1' : '0';
        Settings::set($tenantId, 'sms_use_platform', $usePlatform);
        Settings::set($tenantId, 'sms_enabled', !empty($in['sms_enabled']) ? '1' : '0');
        Settings::set($tenantId, 'sms_mask', mb_substr(trim((string)($in['sms_mask'] ?? '')), 0, 11));
        $user = mb_substr(trim((string)($in['sms_username'] ?? '')), 0, 100);
        if ($user !== (string)Settings::get($tenantId, 'sms_username')) {
            Settings::set($tenantId, 'sms_username', $user);
            Settings::set($tenantId, 'sms_token', '');
        }
        if ((string)($in['sms_password'] ?? '') !== '') {
            Settings::set($tenantId, 'sms_password', (string)$in['sms_password']);
            Settings::set($tenantId, 'sms_token', '');
        }
    }

    /** Summary of a company's SMS account for status displays. */
    public static function accountStatus(int $tenantId): array
    {
        $c = self::credentials($tenantId);
        $own = $c['scope'] === 'tenant';
        return [
            'mode' => $own ? 'own' : 'platform',
            'enabled' => Settings::get($tenantId, 'sms_enabled') === '1' && $c['enabled'],
            'configured' => $c['username'] !== '' && $c['password'] !== '',
            'username' => $c['username'],
            'mask' => $c['mask'],
            'wallet' => $own ? Settings::get($tenantId, 'sms_wallet_balance', '') : null,
            'token_until' => $own && (int)Settings::get($tenantId, 'sms_token_exp', '0') > time() ? date('Y-m-d H:i', (int)Settings::get($tenantId, 'sms_token_exp')) : null,
            'reason' => $c['reason'] ?? null,
            'sent_month' => (int)DB::value("SELECT COUNT(*) FROM sms_logs WHERE tenant_id = ? AND status = 'sent' AND created_at >= ?", [$tenantId, date('Y-m-01')]),
            'failed_month' => (int)DB::value("SELECT COUNT(*) FROM sms_logs WHERE tenant_id = ? AND status IN ('failed','skipped') AND created_at >= ?", [$tenantId, date('Y-m-01')]),
        ];
    }

    public static function credentials(?int $tenantId): array
    {
        $platform = [
            'enabled' => (bool)config('sms.enabled') || \App\Core\Settings::platform('sms_enabled') === '1',
            'base_url' => config('sms.base_url'),
            'username' => \App\Core\Settings::platform('sms_username') ?: (string)config('sms.username'),
            'password' => \App\Core\Settings::platform('sms_password') ?: (string)config('sms.password'),
            'mask' => \App\Core\Settings::platform('sms_mask') ?: (string)config('sms.mask'),
            'scope' => 'platform',
            'tenant_id' => null,
        ];
        if ($tenantId && Settings::get($tenantId, 'sms_use_platform') === '0') {
            return [
                'enabled' => Settings::get($tenantId, 'sms_enabled') === '1',
                'base_url' => config('sms.base_url'),
                'username' => (string)Settings::get($tenantId, 'sms_username'),
                'password' => (string)Settings::get($tenantId, 'sms_password'),
                'mask' => (string)Settings::get($tenantId, 'sms_mask'),
                'scope' => 'tenant',
                'tenant_id' => $tenantId,
            ];
        }
        if ($tenantId && !self::platformSharingAllowed()) {
            // Each company must use its own eSMS account.
            return ['enabled' => false, 'reason' => 'This company has no own eSMS account configured'] + $platform;
        }
        if ($tenantId && Settings::get($tenantId, 'sms_mask')) {
            $platform['mask'] = (string)Settings::get($tenantId, 'sms_mask');
        }
        return $platform;
    }

    /** Cached access token; login is only called initially and when the token has expired. */
    private static function token(array $cred, bool $force = false): string
    {
        $get = fn(string $k) => $cred['scope'] === 'tenant' ? Settings::get($cred['tenant_id'], $k) : Settings::platform($k);
        $set = fn(string $k, string $v) => $cred['scope'] === 'tenant' ? Settings::set($cred['tenant_id'], $k, $v) : Settings::setPlatform($k, $v);
        $token = $get('sms_token');
        $exp = (int)$get('sms_token_exp');
        if (!$force && $token && $exp > time() + 60) {
            return $token;
        }
        $res = self::http('POST', $cred['base_url'] . '/login', ['username' => $cred['username'], 'password' => $cred['password']]);
        if (($res['json']['status'] ?? '') !== 'success' || empty($res['json']['token'])) {
            $msg = $res['json']['comment'] ?? 'Login failed';
            if (isset($res['json']['remainingCount'])) {
                $msg .= ' (remaining attempts: ' . $res['json']['remainingCount'] . ')';
            }
            throw new \RuntimeException('eSMS login failed: ' . $msg);
        }
        $set('sms_token', $res['json']['token']);
        $set('sms_token_exp', (string)(time() + (int)($res['json']['expiration'] ?? 43200)));
        if (isset($res['json']['userData']['walletBalance'])) {
            $set('sms_wallet_balance', (string)$res['json']['userData']['walletBalance']);
        }
        return $res['json']['token'];
    }

    private static function http(string $method, string $url, ?array $body = null, ?string $token = null): array
    {
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('SMS gateway connection error: ' . $err);
        }
        curl_close($ch);
        return ['raw' => (string)$raw, 'json' => json_decode((string)$raw, true) ?: []];
    }
}
