<?php
/**
 * includes/sms.php
 * Dialog eSMS gateway — written against "Dialog 3rd Party SMS API v1.7".
 *
 * Two ways to send (choose in Admin -> SMS Gateway):
 *
 *  1. API (username + password)          — document sections 3, 4, 5
 *       POST https://e-sms.dialog.lk/api/v1/login                 -> token (valid 12h)
 *       POST https://e-sms.dialog.lk/api/v1/sms                   (Bearer token)
 *       POST https://e-sms.dialog.lk/api/v1/sms/check-transaction (Bearer token)
 *
 *  2. URL Message Key (esmsqk)           — document section 7
 *       GET  https://e-sms.dialog.lk/api/v1/message-via-url/create/url-campaign
 *            ?esmsqk=KEY&list=07XXXXXXXX&source_address=MASK&message=TEXT
 *       (must be enabled for your account by Dialog; response "1" = success)
 *
 * Important rules from the document that this file follows:
 *  - Log in only on first use and when the token expires (token is cached
 *    in the database). An account is LOCKED after 5 wrong passwords, so
 *    after a failed login we wait 15 minutes before trying automatically.
 *  - msisdn = array of 9-digit numbers: [{"mobile":"7XXXXXXXX"}].
 *  - transaction_id = a unique integer (max 19 digits) for every request.
 *  - sourceAddress (mask) is optional, max 11 characters; if empty the
 *    account's default mask is used.
 */

if (!defined('ESMS_DEFAULT_BASE_URL')) {
    define('ESMS_DEFAULT_BASE_URL', 'https://e-sms.dialog.lk/api/v1');
}

/* ============================================================
   Tables
   ============================================================ */
function ensureSmsSettingsTable() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $conn->query(
        "CREATE TABLE IF NOT EXISTS sms_settings (
            id                          INT PRIMARY KEY DEFAULT 1,
            enabled                     TINYINT(1) NOT NULL DEFAULT 0,
            send_method                 VARCHAR(10) NOT NULL DEFAULT 'api',
            esms_username               VARCHAR(100) DEFAULT NULL,
            esms_password               VARCHAR(255) DEFAULT NULL,
            url_key                     TEXT DEFAULT NULL,
            default_mask                VARCHAR(11) DEFAULT NULL,
            api_base_url                VARCHAR(190) DEFAULT NULL,
            access_token                TEXT DEFAULT NULL,
            token_expires_at            DATETIME DEFAULT NULL,
            wallet_balance              VARCHAR(30) DEFAULT NULL,
            account_masks               TEXT DEFAULT NULL,
            last_login_error            VARCHAR(255) DEFAULT NULL,
            last_login_fail_at          DATETIME DEFAULT NULL,
            require_otp_registration    TINYINT(1) NOT NULL DEFAULT 0,
            require_otp_post_ad         TINYINT(1) NOT NULL DEFAULT 0,
            updated_at                  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $conn->query("INSERT IGNORE INTO sms_settings (id, enabled) VALUES (1, 0)");

    // Older installs: add the new columns if missing.
    $have = [];
    if ($res = $conn->query("SHOW COLUMNS FROM sms_settings")) {
        while ($r = $res->fetch_assoc()) $have[$r['Field']] = true;
    }
    $add = [
        'send_method'        => "VARCHAR(10) NOT NULL DEFAULT 'api' AFTER enabled",
        'url_key'            => "TEXT DEFAULT NULL AFTER esms_password",
        'api_base_url'       => "VARCHAR(190) DEFAULT NULL AFTER default_mask",
        'wallet_balance'     => "VARCHAR(30) DEFAULT NULL AFTER token_expires_at",
        'account_masks'      => "TEXT DEFAULT NULL AFTER wallet_balance",
        'last_login_error'   => "VARCHAR(255) DEFAULT NULL AFTER account_masks",
        'last_login_fail_at' => "DATETIME DEFAULT NULL AFTER last_login_error",
    ];
    $alters = [];
    foreach ($add as $col => $def) {
        if (!isset($have[$col])) $alters[] = "ADD COLUMN $col $def";
    }
    if ($alters) {
        try { $conn->query("ALTER TABLE sms_settings " . implode(', ', $alters)); } catch (Throwable $e) {}
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS sms_logs (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            mobile          VARCHAR(255) NOT NULL,
            message         TEXT,
            purpose         VARCHAR(40) DEFAULT NULL,
            method          VARCHAR(10) DEFAULT NULL,
            transaction_id  VARCHAR(20) DEFAULT NULL,
            status          VARCHAR(10) NOT NULL,
            campaign_id     VARCHAR(40) DEFAULT NULL,
            response        TEXT,
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** The single settings row (cached per request; pass true to reload). */
function getSmsSettings($refresh = false) {
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;
    ensureSmsSettingsTable();
    $res = db()->query("SELECT * FROM sms_settings WHERE id = 1 LIMIT 1");
    $cache = $res ? $res->fetch_assoc() : null;
    return $cache;
}

/** Update any of the allowed columns, e.g. saveSmsSettings(['enabled' => 1]). */
function saveSmsSettings(array $data) {
    ensureSmsSettingsTable();
    $allowed = ['enabled', 'send_method', 'esms_username', 'esms_password', 'url_key', 'default_mask', 'api_base_url',
                'access_token', 'token_expires_at', 'wallet_balance', 'account_masks', 'last_login_error',
                'last_login_fail_at', 'require_otp_registration', 'require_otp_post_ad'];
    $sets = []; $vals = [];
    foreach ($data as $k => $v) {
        if (!in_array($k, $allowed, true)) continue;
        $sets[] = "$k = ?";
        $vals[] = ($v === null) ? null : (string)$v;
    }
    if (!$sets) return false;
    $stmt = db()->prepare("UPDATE sms_settings SET " . implode(', ', $sets) . " WHERE id = 1");
    $stmt->bind_param(str_repeat('s', count($vals)), ...$vals);
    $ok = $stmt->execute();
    getSmsSettings(true);
    return $ok;
}

/** Backwards-compatible wrapper used by older code. */
function updateSmsSettings($enabled, $username, $password, $defaultMask, $requireOtpRegistration, $requireOtpPostAd) {
    return saveSmsSettings([
        'enabled' => (int)$enabled, 'esms_username' => $username, 'esms_password' => $password,
        'default_mask' => $defaultMask, 'require_otp_registration' => (int)$requireOtpRegistration,
        'require_otp_post_ad' => (int)$requireOtpPostAd, 'access_token' => null, 'token_expires_at' => null,
        'last_login_fail_at' => null,
    ]);
}

function esmsSendMethod() {
    $s = getSmsSettings();
    return (($s['send_method'] ?? 'api') === 'url') ? 'url' : 'api';
}

function esmsBaseUrl() {
    $s = getSmsSettings();
    $u = trim((string)($s['api_base_url'] ?? ''));
    return rtrim($u !== '' ? $u : ESMS_DEFAULT_BASE_URL, '/');
}

/** Gateway is usable when switched on AND the chosen method has its credentials. */
function isSmsGatewayEnabled() {
    $s = getSmsSettings();
    if (!$s || (int)$s['enabled'] !== 1) return false;
    if (esmsSendMethod() === 'url') return trim((string)$s['url_key']) !== '';
    return !empty($s['esms_username']) && !empty($s['esms_password']);
}

/** OTP is only required if the gateway works AND the specific switch is on. */
function requiresOtpForRegistration() {
    $s = getSmsSettings();
    return isSmsGatewayEnabled() && $s && (int)$s['require_otp_registration'] === 1;
}
function requiresOtpForPostAd() {
    $s = getSmsSettings();
    return isSmsGatewayEnabled() && $s && (int)$s['require_otp_post_ad'] === 1;
}

/* ============================================================
   Number helpers
   ============================================================ */

/**
 * Any Sri Lankan mobile format -> the 9-digit form eSMS wants.
 * Accepts 0771234567, 771234567, 94771234567, +94 77 123 4567.
 * Returns null if it isn't a valid Sri Lankan mobile number.
 */
function esmsNormalizeMobile($number) {
    $d = preg_replace('/\D/', '', (string)$number);
    if (strlen($d) === 11 && strpos($d, '94') === 0) $d = substr($d, 2);
    elseif (strlen($d) === 10 && $d[0] === '0') $d = substr($d, 1);
    return (strlen($d) === 9 && $d[0] === '7') ? $d : null;
}

/** Country code + local number -> 9-digit eSMS number (Sri Lanka +94 only). */
function toEsmsMsisdn($countryCode, $localNumber) {
    $countryCode = preg_replace('/\D/', '', (string)$countryCode);
    if ($countryCode !== '94') return null;
    return esmsNormalizeMobile($localNumber);
}

/** Unique integer transaction id (≤ 19 digits) as the API requires. */
function esmsTransactionId() {
    static $last = 0;
    $id = (int)(microtime(true) * 1000) * 1000 + random_int(0, 999);   // ~16 digits
    if ($id <= $last) $id = $last + 1;
    return $last = $id;
}

/** Human-readable meaning of the error codes in section 8 + section 7. */
function esmsErrorText($code) {
    $map = [
        '100' => 'Invalid token (it will be renewed automatically)',
        '101' => 'Invalid request parameters',
        '102' => 'User account not found or not a valid account',
        '103' => 'Logical error',
        '104' => 'Transaction ID already used',
        '999' => 'eSMS internal server error',
        '2001' => 'Error occurred during campaign creation',
        '2002' => 'Bad request',
        '2003' => 'Empty number list',
        '2004' => 'Empty message body',
        '2005' => 'Invalid number list format',
        '2006' => 'Your account is not enabled for sending via URL key — ask Dialog eSMS to enable it, or use the API method',
        '2007' => 'Invalid URL Message Key (esmsqk)',
        '2008' => 'Not enough money in the eSMS wallet',
    ];
    $code = trim((string)$code);
    return $map[$code] ?? ($code !== '' ? 'Error code ' . $code : '');
}

/* ============================================================
   HTTP
   ============================================================ */

/**
 * Minimal HTTP helper. Returns
 * ['http' => int, 'body' => string|null, 'json' => array|null, 'error' => string]
 */
function esmsHttp($method, $url, $jsonBody = null, $bearer = null) {
    $headers = ['Accept: application/json'];
    if ($jsonBody !== null) $headers[] = 'Content-Type: application/json';
    if ($bearer) $headers[] = 'Authorization: Bearer ' . $bearer;
    $payload = ($jsonBody !== null) ? json_encode($jsonBody, JSON_UNESCAPED_UNICODE) : null;

    $out = ['http' => 0, 'body' => null, 'json' => null, 'error' => ''];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => SITE_NAME . ' eSMS client',
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $payload ?? '';
        }
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $out['http'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
            $out['error'] = 'Connection failed: ' . curl_error($ch);
        } else {
            $out['body'] = $body;
        }
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $payload ?? '',
            'timeout' => 25, 'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            $out['error'] = 'Connection failed (enable the PHP cURL extension for best results).';
        } else {
            $out['body'] = $body;
            if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $out['http'] = (int)$m[1];
        }
    }
    if ($out['body'] !== null) {
        $j = json_decode($out['body'], true);
        if (is_array($j)) $out['json'] = $j;
    }
    return $out;
}

/* ============================================================
   Login / token (method: api)
   ============================================================ */

/**
 * Log in to eSMS and cache the token. Returns
 * ['ok' => bool, 'message' => string, 'token' => ?string].
 * $force = true is used by the admin "Test Connection" button and skips
 * the 15-minute wait after a failed login.
 */
function esmsLogin($force = false) {
    $s = getSmsSettings();
    if (empty($s['esms_username']) || empty($s['esms_password'])) {
        return ['ok' => false, 'message' => 'eSMS username / password not set.', 'token' => null];
    }
    if (!$force && !empty($s['last_login_fail_at']) && strtotime($s['last_login_fail_at']) > time() - 900) {
        return ['ok' => false, 'token' => null,
                'message' => 'Last eSMS login failed (' . ($s['last_login_error'] ?: 'unknown') . '). Waiting 15 minutes before retrying to protect your account from being locked — fix the password and press "Test Connection".'];
    }

    $r = esmsHttp('POST', esmsBaseUrl() . '/login', [
        'username' => (string)$s['esms_username'],
        'password' => (string)$s['esms_password'],
    ]);
    $j = $r['json'];
    $token = $j['token'] ?? ($j['accessToken'] ?? null);

    if ($j && ($j['status'] ?? '') === 'success' && $token) {
        $expSeconds = (int)($j['expiration'] ?? 43200);
        $ud = is_array($j['userData'] ?? null) ? $j['userData'] : [];
        $masks = [];
        if (!empty($ud['defaultMask'])) $masks[] = (string)$ud['defaultMask'];
        if (!empty($ud['additional_mask']) && is_array($ud['additional_mask'])) {
            foreach ($ud['additional_mask'] as $m) {
                if (!empty($m['mask'])) $masks[] = (string)$m['mask'];
            }
        }
        saveSmsSettings([
            'access_token' => $token,
            // renew 5 minutes early so a send never uses an expiring token
            'token_expires_at' => date('Y-m-d H:i:s', time() + max(60, $expSeconds - 300)),
            'wallet_balance' => isset($ud['walletBalance']) ? (string)$ud['walletBalance'] : null,
            'account_masks' => $masks ? implode(',', array_unique($masks)) : null,
            'last_login_error' => null,
            'last_login_fail_at' => null,
        ]);
        return ['ok' => true, 'message' => $j['comment'] ?? 'Logged in', 'token' => $token];
    }

    if ($r['error'] !== '') {
        $msg = $r['error'];
    } elseif ($j) {
        $msg = trim(($j['comment'] ?? 'Login failed') . (isset($j['remainingCount']) && $j['remainingCount'] !== null ? ' — attempts left before lock: ' . $j['remainingCount'] : ''));
        if (!empty($j['errCode'])) $msg .= ' (' . esmsErrorText($j['errCode']) . ')';
    } else {
        $msg = 'Unexpected response from eSMS (HTTP ' . $r['http'] . ').';
    }
    // Only count real credential failures towards the 15-minute pause.
    $credentialFailure = ($r['error'] === '' && $j && ($j['status'] ?? '') !== 'success');
    saveSmsSettings([
        'access_token' => null, 'token_expires_at' => null,
        'last_login_error' => mb_substr($msg, 0, 250),
        'last_login_fail_at' => $credentialFailure ? date('Y-m-d H:i:s') : null,
    ]);
    return ['ok' => false, 'message' => $msg, 'token' => null];
}

/** Cached token, logging in only when there is none or it has expired. */
function esmsGetAccessToken() {
    $s = getSmsSettings();
    if (!empty($s['access_token']) && !empty($s['token_expires_at']) && strtotime($s['token_expires_at']) > time()) {
        return $s['access_token'];
    }
    $r = esmsLogin(false);
    return $r['ok'] ? $r['token'] : null;
}

/* ============================================================
   Sending
   ============================================================ */

/** Last send result, for screens that want to show why it failed. */
function esmsLastResult($set = null) {
    static $r = ['ok' => false, 'message' => ''];
    if ($set !== null) $r = $set;
    return $r;
}

/**
 * Send an SMS. $mobiles = one number or an array (any Sri Lankan format).
 * Returns true on success. Never throws — SMS is best-effort so it can't
 * break the page that triggered it. Details: esmsLastResult().
 * $force = true sends even while the gateway switch is off (admin test).
 */
function esmsSendSms($mobiles, $message, $purpose = '', $force = false) {
    $mobiles = is_array($mobiles) ? $mobiles : [$mobiles];
    $list = [];
    foreach ($mobiles as $m) {
        $n = esmsNormalizeMobile($m);
        if ($n !== null) $list[$n] = $n;
    }
    $list = array_values($list);
    $message = trim((string)$message);

    $fail = function ($msg, $tx = null, $raw = null) use ($list, $message, $purpose) {
        esmsLogSms($list ?: ['-'], $message, $purpose, 'failed', $tx, null, $raw ?? $msg);
        esmsLastResult(['ok' => false, 'message' => $msg]);
        return false;
    };

    if (!$force && !isSmsGatewayEnabled()) return $fail('SMS gateway is switched off or not configured.');
    if (!$list) return $fail('No valid Sri Lankan mobile number (use 07XXXXXXXX).');
    if ($message === '') return $fail('Message is empty.');

    $s = getSmsSettings();
    $mask = trim((string)($s['default_mask'] ?? ''));

    /* ---------- Method 2: URL Message Key (GET) ---------- */
    if (esmsSendMethod() === 'url') {
        if (trim((string)$s['url_key']) === '') return $fail('URL Message Key (esmsqk) is not set.');
        $query = ['esmsqk' => trim($s['url_key']), 'list' => implode(',', $list)];
        if ($mask !== '') $query['source_address'] = $mask;
        $query['message'] = $message;
        $r = esmsHttp('GET', esmsBaseUrl() . '/message-via-url/create/url-campaign?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        if ($r['error'] !== '') return $fail($r['error']);
        $code = trim((string)$r['body']);
        if ($code === '1') {
            esmsLogSms($list, $message, $purpose, 'sent', null, null, $r['body']);
            esmsLastResult(['ok' => true, 'message' => 'SMS sent (URL key method).']);
            return true;
        }
        return $fail(esmsErrorText($code) ?: ('Unexpected response: ' . mb_substr($code, 0, 120)), null, $r['body']);
    }

    /* ---------- Method 1: API with Bearer token (POST) ---------- */
    $token = esmsGetAccessToken();
    if (!$token) {
        $st = getSmsSettings(true);
        return $fail('Could not log in to eSMS: ' . ($st['last_login_error'] ?: 'unknown error'));
    }

    $attempt = 0;
    while (true) {
        $attempt++;
        $tx = esmsTransactionId();
        $body = [
            'msisdn' => array_map(function ($n) { return ['mobile' => $n]; }, $list),
            'message' => $message,
            'transaction_id' => $tx,
        ];
        if ($mask !== '') $body['sourceAddress'] = mb_substr($mask, 0, 11);

        $r = esmsHttp('POST', esmsBaseUrl() . '/sms', $body, $token);
        if ($r['error'] !== '') return $fail($r['error'], $tx);
        $j = $r['json'];

        if ($j && ($j['status'] ?? '') === 'success') {
            $data = is_array($j['data'] ?? null) ? $j['data'] : [];
            if (isset($data['walletBalance'])) saveSmsSettings(['wallet_balance' => (string)$data['walletBalance']]);
            esmsLogSms($list, $message, $purpose, 'sent', $tx, $data['campaignId'] ?? null, $r['body']);
            $note = !empty($data['invalidNumbers']) ? ' (some numbers were rejected as invalid)' : '';
            esmsLastResult(['ok' => true, 'message' => ($j['comment'] ?? 'SMS sent') . $note, 'transaction_id' => $tx, 'campaign_id' => $data['campaignId'] ?? null]);
            return true;
        }

        $err = (string)($j['errCode'] ?? '');
        $comment = (string)($j['comment'] ?? '');
        $tokenProblem = ($err === '100' || stripos($comment, 'expired') !== false || stripos($comment, 'invalid token') !== false || $r['http'] === 401);

        if ($attempt === 1 && $tokenProblem) {
            // Token expired early — log in again once and retry.
            saveSmsSettings(['access_token' => null, 'token_expires_at' => null]);
            $login = esmsLogin(false);
            if (!$login['ok']) return $fail('Token expired and re-login failed: ' . $login['message'], $tx, $r['body']);
            $token = $login['token'];
            continue;
        }
        if ($attempt === 1 && $err === '104') {
            continue; // transaction id clash — retry with a new id
        }
        $msg = trim($comment . ($err !== '' ? ' [' . esmsErrorText($err) . ']' : ''));
        return $fail($msg !== '' ? $msg : ('Unexpected response from eSMS (HTTP ' . $r['http'] . ').'), $tx, $r['body']);
    }
}

/** Check a campaign by transaction id (document section 5). */
function esmsCheckTransaction($transactionId) {
    if (esmsSendMethod() !== 'api') return ['ok' => false, 'message' => 'Status check is only available with the API method.'];
    $token = esmsGetAccessToken();
    if (!$token) return ['ok' => false, 'message' => 'Could not log in to eSMS.'];
    $r = esmsHttp('POST', esmsBaseUrl() . '/sms/check-transaction', ['transaction_id' => (int)$transactionId], $token);
    if ($r['error'] !== '') return ['ok' => false, 'message' => $r['error']];
    $j = $r['json'];
    if ($j && ($j['status'] ?? '') === 'success') {
        $st = $j['data']['campaign status'] ?? ($j['data']['campaign_status'] ?? 'unknown');
        return ['ok' => true, 'message' => 'Campaign status: ' . $st];
    }
    return ['ok' => false, 'message' => trim(($j['comment'] ?? 'Not found') . (!empty($j['errCode']) ? ' [' . esmsErrorText($j['errCode']) . ']' : ''))];
}

/* ============================================================
   Log (Admin -> SMS Gateway shows the latest entries)
   ============================================================ */
function esmsLogSms(array $list, $message, $purpose, $status, $tx = null, $campaignId = null, $response = null) {
    try {
        ensureSmsSettingsTable();
        // Never store OTP codes in the log.
        $safeMsg = preg_replace('/\b\d{4,8}\b/', '******', (string)$message);
        $mob = implode(',', $list);
        $method = esmsSendMethod();
        $txs = $tx !== null ? (string)$tx : null;
        $cid = $campaignId !== null ? (string)$campaignId : null;
        $resp = $response !== null ? mb_substr(preg_replace('/"token"\s*:\s*"[^"]+"/', '"token":"***"', (string)$response), 0, 1000) : null;
        $stmt = db()->prepare('INSERT INTO sms_logs (mobile, message, purpose, method, transaction_id, status, campaign_id, response) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->bind_param('ssssssss', $mob, $safeMsg, $purpose, $method, $txs, $status, $cid, $resp);
        $stmt->execute();
        // keep the log small
        db()->query("DELETE FROM sms_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    } catch (Throwable $e) {
        error_log('sms log failed: ' . $e->getMessage());
    }
}

function getSmsLogs($limit = 50) {
    ensureSmsSettingsTable();
    $limit = max(1, min(500, (int)$limit));
    $rows = [];
    if ($res = db()->query("SELECT * FROM sms_logs ORDER BY id DESC LIMIT $limit")) {
        while ($r = $res->fetch_assoc()) $rows[] = $r;
    }
    return $rows;
}
