<?php
// Dialog eSMS integration (3rd party SMS API v1.7).
declare(strict_types=1);
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function sms_http(string $method, string $url, ?array $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$code, $res === false ? '' : (string)$res, $err];
}

/** Get (and cache for ~12h) a Dialog access token. Token API must only be called on first use / expiry. */
function dialog_token(bool $force = false): string
{
    if (!$force) {
        $t = row('SELECT token FROM sms_tokens WHERE id = 1 AND expires_at > DATE_ADD(NOW(), INTERVAL 5 MINUTE)');
        if ($t) return $t['token'];
    }
    $s = cfg('sms');
    [$code, $res, $err] = sms_http('POST', $s['base_url'] . '/api/v1/login', ['username' => $s['username'], 'password' => $s['password']]);
    $j = json_decode($res, true) ?: [];
    $token = $j['token'] ?? $j['accessToken'] ?? '';
    if (($j['status'] ?? '') !== 'success' || !$token) {
        throw new ApiError('SMS gateway login failed: ' . ($j['comment'] ?? $err ?: "HTTP $code"), 502);
    }
    $exp = (int)($j['expiration'] ?? 43200);
    q('REPLACE INTO sms_tokens (id, token, expires_at) VALUES (1, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))', [$token, $exp]);
    return $token;
}

/** Unique transaction id (1-19 digits) as required by the API. */
function sms_txn_id(): string
{
    return date('ymdHis') . str_pad((string)random_int(0, 99999), 5, '0', STR_PAD_LEFT);
}

/** Send one SMS. Returns true on success. $mobile = 9 digit 7XXXXXXXX. */
function send_sms(string $mobile, string $message): bool
{
    $s = cfg('sms');
    $txn = sms_txn_id();
    $status = 'failed';
    $resp = '';
    try {
        if ($s['mode'] === 'api') {
            $body = ['msisdn' => [['mobile' => $mobile]], 'message' => $message, 'transaction_id' => $txn];
            if ($s['mask'] !== '') $body['sourceAddress'] = substr($s['mask'], 0, 11);
            for ($try = 0; $try < 2; $try++) {
                $tok = dialog_token($try > 0);
                [$code, $resp] = sms_http('POST', $s['base_url'] . '/api/v1/sms', $body, ['Authorization: Bearer ' . $tok]);
                $j = json_decode($resp, true) ?: [];
                if (($j['status'] ?? '') === 'success') { $status = 'success'; break; }
                // errCode 100 = invalid token -> refresh once and retry with a new transaction id
                if ((string)($j['errCode'] ?? '') === '100' || $code === 401) { $body['transaction_id'] = $txn = sms_txn_id(); continue; }
                break;
            }
        } elseif ($s['mode'] === 'url') {
            $qs = http_build_query(['esmsqk' => $s['esmsqk'], 'list' => $mobile, 'source_address' => $s['mask'], 'message' => $message]);
            [$code, $resp] = sms_http('GET', $s['base_url'] . '/api/v1/message-via-url/create/url-campaign?' . $qs);
            if (trim($resp) === '1') $status = 'success';
        } else {
            $status = 'disabled';
        }
    } catch (Throwable $e) {
        $resp = $e->getMessage();
    }
    q('INSERT INTO sms_log (mobile, message, transaction_id, status, response) VALUES (?, ?, ?, ?, ?)',
        [$mobile, preg_replace('/\b\d{6}\b/', '******', $message), $txn, $status, substr((string)$resp, 0, 2000)]);
    return $status === 'success';
}
