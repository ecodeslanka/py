<?php
/**
 * Dialog eSMS integration (https://e-sms.dialog.lk)
 *  - "api" method: POST /api/v1/login -> token (valid 12h, cached), POST /api/v1/sms
 *  - "url" method: GET /api/v1/message-via-url/create/url-campaign?esmsqk=KEY&list=..&source_address=..&message=..
 */

const ESMS_BASE = 'https://e-sms.dialog.lk/api/v1';

/** Normalise a Sri Lankan mobile to 9 digits (7XXXXXXXX), or '' if invalid. */
function sms_mobile(string $m): string
{
    $d = preg_replace('~\D~', '', $m);
    if (strlen($d) === 11 && strpos($d, '94') === 0) $d = substr($d, 2);
    if (strlen($d) === 10 && $d[0] === '0') $d = substr($d, 1);
    return (strlen($d) === 9 && $d[0] === '7') ? $d : '';
}

function sms_http(string $method, string $url, ?array $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw === false ? '' : $raw, 'error' => $err, 'json' => $raw ? json_decode($raw, true) : null];
}

/** Get a cached access token or log in again (token valid for 12 hours). */
function sms_token(bool $force = false): array
{
    $tok = setting('sms_token');
    if (!$force && $tok && (int)setting('sms_token_exp') > time() + 60) return [true, $tok];
    $r = sms_http('POST', ESMS_BASE . '/login', [
        'username' => setting('sms_username'),
        'password' => setting('sms_password'),
    ]);
    $j = $r['json'];
    $token = $j['token'] ?? ($j['accessToken'] ?? null);
    if (($j['status'] ?? '') === 'success' && $token) {
        set_setting('sms_token', $token);
        set_setting('sms_token_exp', time() + (int)($j['expiration'] ?? 43200));
        setting('__reload');
        return [true, $token];
    }
    $msg = $j['comment'] ?? ($r['error'] ?: 'Login failed (HTTP ' . $r['code'] . ')');
    return [false, $msg];
}

/**
 * Send one SMS. Returns [bool ok, string message].
 * $kind is only used for the log (idcard, attendance, payment, test...).
 */
function sms_send(string $mobile, string $message, string $kind = 'general'): array
{
    if (setting('sms_enabled') !== '1') return [false, 'SMS is disabled in settings'];
    $to = sms_mobile($mobile);
    if ($to === '') {
        sms_log($mobile, $message, $kind, 'invalid', 'Invalid mobile number');
        return [false, 'Invalid mobile number'];
    }
    $mask = setting('sms_mask');

    if (setting('sms_method') === 'url') {
        $qs = http_build_query(array_filter([
            'esmsqk' => setting('sms_url_key'),
            'list' => $to,
            'source_address' => $mask,
            'message' => $message,
        ], fn($v) => $v !== ''));
        $r = sms_http('GET', ESMS_BASE . '/message-via-url/create/url-campaign?' . $qs);
        $body = trim($r['raw']);
        $ok = $body === '1';
        $codes = ['2001' => 'Error occurred during campaign creation', '2002' => 'Bad request', '2003' => 'Empty number list',
            '2004' => 'Empty message body', '2005' => 'Invalid number list format', '2006' => 'Not eligible to send messages via GET',
            '2007' => 'Invalid key (esmsqk)', '2008' => 'Not enough money in the wallet'];
        $msg = $ok ? 'Sent' : ($codes[$body] ?? ($r['error'] ?: 'Failed: ' . $body));
        sms_log($to, $message, $kind, $ok ? 'sent' : 'failed', $r['raw'] ?: $r['error']);
        return [$ok, $msg];
    }

    // API method
    for ($attempt = 0; $attempt < 2; $attempt++) {
        [$ok, $token] = sms_token($attempt > 0);
        if (!$ok) {
            sms_log($to, $message, $kind, 'failed', 'Login: ' . $token);
            return [false, 'eSMS login failed: ' . $token];
        }
        $payload = [
            'msisdn' => [['mobile' => $to]],
            'message' => $message,
            'transaction_id' => (string)(time() . random_int(100000, 999999)),
        ];
        if ($mask !== '') $payload['sourceAddress'] = $mask;
        $r = sms_http('POST', ESMS_BASE . '/sms', $payload, ['Authorization: Bearer ' . $token]);
        $j = $r['json'];
        // Token expired / invalid -> log in again once
        if ($attempt === 0 && ((string)($j['errCode'] ?? '') === '100' || $r['code'] === 401)) continue;
        $ok = ($j['status'] ?? '') === 'success';
        $msg = $ok ? 'Sent' : ($j['comment'] ?? ($r['error'] ?: 'Failed (HTTP ' . $r['code'] . ')'));
        sms_log($to, $message, $kind, $ok ? 'sent' : 'failed', $r['raw'] ?: $r['error']);
        return [$ok, $msg];
    }
    return [false, 'Failed'];
}

function sms_log(string $mobile, string $message, string $kind, string $status, string $response): void
{
    q('INSERT INTO sms_log (institute_id, mobile, message, kind, status, response) VALUES (?,?,?,?,?,?)',
        [(int)iid(), $mobile, $message, $kind, $status, mb_substr($response, 0, 2000)]);
}

function sms_render(string $tpl, array $vars): string
{
    $vars['institute'] = $vars['institute'] ?? setting('inst_name');
    return strtr($tpl, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_values($vars)));
}

/** Send a templated notice to a student if the global + student switches allow it. */
function sms_student(array $student, string $kind, array $vars = []): array
{
    $flag = ['idcard' => 'sms_idcard', 'attendance' => 'sms_attendance', 'payment' => 'sms_payment', 'admission' => 'sms_payment'][$kind];
    if (setting('sms_enabled') !== '1') return [false, 'SMS disabled'];
    if (setting($flag) !== '1') return [false, 'This SMS type is disabled in settings'];
    if (empty($student[$flag])) return [false, 'SMS disabled for this student'];
    $vars += [
        'name' => $student['name'],
        'id' => student_code($student),
        'link' => abs_url('card?t=' . $student['token']),
        'date' => date('Y-m-d'),
        'time' => date('g:i A'),
    ];
    $msg = sms_render((string)setting('tpl_' . $kind), $vars);
    $to = $student['mobile'] ?: ($student['parent_mobile'] ?? '');
    return sms_send($to, $msg, $kind);
}
