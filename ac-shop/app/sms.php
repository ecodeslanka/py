<?php
/**
 * SMS sending.
 *  - Dialog eSMS (https://e-sms.dialog.lk) — two methods from "Dialog SMS API v1.7":
 *      dialog_url : "Send SMS via GET request" using the URL Message Key (esmsqk)
 *      dialog_api : Login (username/password -> 12h token) + POST /api/v1/sms
 *  - Generic HTTP gateway for any other provider (placeholders {user} {apikey} {sender} {to} {message})
 */
const DIALOG_BASE = 'https://e-sms.dialog.lk/api/v1';

function sms_presets(): array
{
    return [
        'dialog_url' => ['label' => 'Dialog eSMS — URL message key (GET)', 'phone' => '0'],
        'dialog_api' => ['label' => 'Dialog eSMS — API (username & password)', 'phone' => '0'],
        'notifylk' => [
            'label' => 'Notify.lk', 'method' => 'GET',
            'url' => 'https://app.notify.lk/api/v1/send?user_id={user}&api_key={apikey}&sender_id={sender}&to={to}&message={message}',
            'body' => '', 'headers' => '', 'success' => 'success', 'phone' => '94',
        ],
        'textlk' => [
            'label' => 'Text.lk', 'method' => 'POSTJSON', 'url' => 'https://app.text.lk/api/v3/sms/send',
            'body' => '{"recipient":"{to}","sender_id":"{sender}","type":"plain","message":"{message}"}',
            'headers' => "Authorization: Bearer {apikey}\nAccept: application/json", 'success' => 'success', 'phone' => '94',
        ],
        'custom' => ['label' => 'Custom HTTP gateway', 'method' => 'GET', 'url' => '', 'body' => '', 'headers' => '', 'success' => '', 'phone' => '94'],
    ];
}

function sms_is_dialog(): bool { return in_array(setting('sms_provider'), ['dialog_url', 'dialog_api'], true); }

/** Normalise a Sri Lankan mobile to the gateway format */
function sms_phone(string $m): string
{
    $d = preg_replace('/\D/', '', $m);
    $nine = sms_mobile9($d);
    $fmt = setting('sms_phone_format', '94');
    if (strlen($nine) !== 9) return $d;
    return match ($fmt) { '0' => '0' . $nine, '+94' => '+94' . $nine, '9' => $nine, default => '94' . $nine };
}
/** 7XXXXXXXX (9 digits) — format required by the Dialog JSON API */
function sms_mobile9(string $m): string
{
    $d = preg_replace('/\D/', '', $m);
    if (str_starts_with($d, '94') && strlen($d) === 11) return substr($d, 2);
    if (str_starts_with($d, '0') && strlen($d) === 10) return substr($d, 1);
    return $d;
}

function sms_render(string $tpl, array $vars): string
{
    $vars += ['shop' => setting('shop_name'), 'shop_mobile' => setting('mobile1'), 'link' => ''];
    foreach ($vars as $k => $v) $tpl = str_replace('{' . $k . '}', (string)$v, $tpl);
    return trim(preg_replace('/[ \t]+/', ' ', $tpl));
}

function sms_enabled(): bool
{
    if (setting('sms_enabled') !== '1') return false;
    return match (setting('sms_provider')) {
        'dialog_url' => setting('sms_apikey') !== '',
        'dialog_api' => setting('sms_user') !== '' && setting('sms_password') !== '',
        default => setting('sms_url') !== '',
    };
}

/** Minimal HTTP client. Returns [http_code, body, error] */
function http_call(string $method, string $url, array $headers = [], ?string $body = null): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CUSTOMREQUEST => $method]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = $resp === false ? curl_error($ch) : '';
        curl_close($ch);
        return [$code, (string)$resp, $err];
    }
    $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body ?? '', 'timeout' => 25, 'ignore_errors' => true]]);
    $resp = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})/', $http_response_header[0], $m)) $code = (int)$m[1];
    return [$code, (string)$resp, $resp === false ? 'Connection failed' : ''];
}

/* ------------------------------------------------------------------ Dialog */
function dialog_url_error(string $code): string
{
    $map = [
        '2001' => 'Error occurred during campaign creation', '2002' => 'Bad request', '2003' => 'Empty number list',
        '2004' => 'Empty message body', '2005' => 'Invalid number list format',
        '2006' => 'Not eligible to send messages via GET requests (ask Dialog eSMS admin to enable URL messaging)',
        '2007' => 'Invalid key (URL message key / esmsqk is wrong — generate it again in the eSMS portal)',
        '2008' => 'Not enough money in the eSMS wallet',
    ];
    return $map[$code] ?? ('Unexpected reply: ' . mb_substr($code, 0, 200));
}
function dialog_api_error($code): string
{
    $map = ['100' => 'Invalid token', '101' => 'Invalid request parameters', '102' => 'User account not found or not valid',
        '103' => 'Logical error', '104' => 'Transaction ID is already used', '999' => 'Dialog internal server error'];
    return $map[(string)$code] ?? '';
}

/** Log in to Dialog eSMS and cache the access token (valid 12 hours). Returns [token|null, message, userData] */
function dialog_login(bool $force = false): array
{
    if (!$force && setting('dialog_token') !== '' && (int)setting('dialog_token_exp') > time() + 60) {
        return [setting('dialog_token'), 'cached', null];
    }
    [$code, $resp, $err] = http_call('POST', DIALOG_BASE . '/login', ['Content-Type: application/json', 'Accept: application/json'],
        json_encode(['username' => setting('sms_user'), 'password' => setting('sms_password')]));
    if ($err) return [null, 'Cannot reach Dialog eSMS: ' . $err, null];
    $j = json_decode($resp, true);
    $token = $j['token'] ?? $j['accessToken'] ?? null;
    if (($j['status'] ?? '') === 'success' && $token) {
        save_setting('dialog_token', $token);
        save_setting('dialog_token_exp', (string)(time() + (int)($j['expiration'] ?? 43200) - 300));
        return [$token, 'Logged in', $j['userData'] ?? null];
    }
    $msg = 'Dialog login failed: ' . ($j['comment'] ?? "HTTP $code " . mb_substr($resp, 0, 200));
    if (isset($j['remainingCount']) && $j['remainingCount'] !== null) $msg .= ' (' . $j['remainingCount'] . ' login attempts left before the account is locked)';
    if (!empty($j['errCode']) && dialog_api_error($j['errCode'])) $msg .= ' — ' . dialog_api_error($j['errCode']);
    save_setting('dialog_token', '');
    return [null, $msg, null];
}

function dialog_transaction_id(): int
{
    // unique integer, max 19 digits: milliseconds (13) + 3 random digits
    return (int)(floor(microtime(true) * 1000) . random_int(100, 999));
}

function dialog_send_api(string $mobile, string $message): array
{
    [$token, $msg] = dialog_login();
    if (!$token) return [false, $msg];
    $send = function (string $token) use ($mobile, $message) {
        $body = ['msisdn' => [['mobile' => sms_mobile9($mobile)]], 'message' => $message, 'transaction_id' => dialog_transaction_id()];
        if (setting('sms_sender') !== '') $body['sourceAddress'] = mb_substr(setting('sms_sender'), 0, 11);
        return http_call('POST', DIALOG_BASE . '/sms', ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token], json_encode($body, JSON_UNESCAPED_UNICODE));
    };
    [$code, $resp, $err] = $send($token);
    $j = json_decode($resp, true);
    // token expired / invalid -> log in again once and retry
    if (!$err && (($j['errCode'] ?? '') == 100 || $code === 401)) {
        [$token, $msg] = dialog_login(true);
        if (!$token) return [false, $msg];
        [$code, $resp, $err] = $send($token);
        $j = json_decode($resp, true);
    }
    if ($err) return [false, 'Cannot reach Dialog eSMS: ' . $err];
    if (($j['status'] ?? '') === 'success') {
        $d = $j['data'] ?? [];
        $info = $j['comment'] ?? 'Sent';
        if (!empty($d['invalidNumbers'])) return [false, 'Invalid mobile number: ' . $mobile];
        if (isset($d['walletBalance'])) { save_setting('dialog_wallet', (string)$d['walletBalance']); $info .= ' · wallet balance LKR ' . $d['walletBalance']; }
        return [true, $info];
    }
    $e = $j['comment'] ?? ("HTTP $code " . mb_substr($resp, 0, 200));
    if (!empty($j['errCode']) && dialog_api_error($j['errCode'])) $e .= ' — ' . dialog_api_error($j['errCode']);
    return [false, $e];
}

function dialog_send_url(string $mobile, string $message): array
{
    $q = http_build_query(array_filter([
        'esmsqk' => setting('sms_apikey'),
        'list' => sms_phone($mobile),
        'source_address' => setting('sms_sender') !== '' ? mb_substr(setting('sms_sender'), 0, 11) : null,
        'message' => $message,
    ], fn($v) => $v !== null), '', '&', PHP_QUERY_RFC3986);
    [$code, $resp, $err] = http_call('GET', DIALOG_BASE . '/message-via-url/create/url-campaign?' . $q);
    if ($err) return [false, 'Cannot reach Dialog eSMS: ' . $err];
    $r = trim($resp, " \t\n\r\"");
    if ($r === '1') return [true, 'Sent (Dialog reply 1)'];
    return [false, "Dialog reply $r: " . dialog_url_error($r)];
}

/* ------------------------------------------------------------- generic */
function generic_send(string $mobile, string $message): array
{
    $to = sms_phone($mobile);
    $rep = ['{user}' => setting('sms_user'), '{apikey}' => setting('sms_apikey'), '{sender}' => setting('sms_sender'), '{to}' => $to, '{message}' => $message];
    $method = setting('sms_method', 'GET');
    $urlRep = array_map('rawurlencode', $rep);
    $url = strtr(setting('sms_url'), $urlRep);
    $headers = [];
    foreach (preg_split('/\r?\n/', (string)setting('sms_headers')) as $h) if (trim($h) !== '') $headers[] = strtr(trim($h), $rep);
    $body = null;
    if ($method === 'POST') { $body = strtr((string)setting('sms_body'), $urlRep); $headers[] = 'Content-Type: application/x-www-form-urlencoded'; }
    elseif ($method === 'POSTJSON') {
        $jsonRep = array_map(fn($v) => substr(json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1), $rep);
        $body = strtr((string)setting('sms_body'), $jsonRep);
        $headers[] = 'Content-Type: application/json';
    }
    [$code, $resp, $err] = http_call($body !== null ? 'POST' : 'GET', $url, $headers, $body);
    if ($err) return [false, $err];
    $match = trim((string)setting('sms_success'));
    $ok = $code >= 200 && $code < 300 && ($match === '' || stripos($resp, $match) !== false);
    return [$ok, ($ok ? '' : "HTTP $code: ") . $resp];
}

/** Send an SMS. Returns [bool ok, string response] and writes to sms_log. */
function sms_send(string $mobile, string $message, string $context = ''): array
{
    if (!sms_enabled()) return [false, 'SMS is disabled or not configured in SMS Settings'];
    if (strlen(sms_mobile9($mobile)) !== 9) return [false, 'Invalid mobile number: ' . $mobile];
    try {
        [$ok, $resp] = match (setting('sms_provider')) {
            'dialog_api' => dialog_send_api($mobile, $message),
            'dialog_url' => dialog_send_url($mobile, $message),
            default => generic_send($mobile, $message),
        };
    } catch (Throwable $ex) {
        [$ok, $resp] = [false, $ex->getMessage()];
    }
    q("INSERT INTO sms_log (mobile, message, context, ok, response) VALUES (?,?,?,?,?)", [sms_phone($mobile), $message, $context, $ok ? 1 : 0, mb_substr((string)$resp, 0, 2000)]);
    return [$ok, (string)$resp];
}

/** SMS segments (160 chars GSM / 70 unicode; multipart 153 / 67) */
function sms_parts(string $msg): int
{
    $uni = (bool)preg_match('/[^\x00-\x7F]/', $msg);
    $len = mb_strlen($msg);
    if ($len === 0) return 0;
    return $uni ? ($len <= 70 ? 1 : (int)ceil($len / 67)) : ($len <= 160 ? 1 : (int)ceil($len / 153));
}
