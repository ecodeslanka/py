<?php
/**
 * Sri Lankan messaging providers.
 *
 *  - Dialog eSMS (3rd-party SMS API v1.7): token login (12h, cached encrypted), JSON send with unique transaction_id,
 *    transaction status check, and the optional "URL message key" (esmsqk) GET mode.
 *  - ECODES WA API: Bearer-key WhatsApp gateway (send-message, status, usage, on-whatsapp).
 *
 * Every send returns [ok, providerMessageId, error, permanent] – permanent=true means retrying cannot help
 * (bad credentials, blocked account, invalid number) so the queue stops retrying.
 */
class MessagingProviders
{
    public const DIALOG_BASE = 'https://e-sms.dialog.lk/api/v1';
    public const DIALOG_ERRORS = [100 => 'Invalid token', 101 => 'Invalid request parameters', 102 => 'User account not found or not valid',
        103 => 'Logical error', 104 => 'Transaction ID already used', 999 => 'Dialog internal server error'];
    public const DIALOG_URL_ERRORS = [2001 => 'Error occurred during campaign creation', 2002 => 'Bad request', 2003 => 'Empty number list',
        2004 => 'Empty message body', 2005 => 'Invalid number list format', 2006 => 'Not eligible to send messages via GET (ask Dialog to enable it)',
        2007 => 'Invalid URL message key (esmsqk)', 2008 => 'Not enough money in the eSMS wallet'];
    public const ECODES_ERRORS = [401 => 'Wrong or missing API key', 403 => 'Account or number blocked',
        409 => 'WhatsApp number not connected – scan the QR code again in the ECODES dashboard', 422 => 'Invalid number or number not on WhatsApp',
        429 => 'Daily limit reached – resets at midnight'];

    private static ?string $dialogToken = null;

    /** Dialog API base (overridable with the dialog_base_url setting, e.g. for a sandbox). */
    private static function dialogBase(): string { return rtrim((string) (setting('dialog_base_url') ?: self::DIALOG_BASE), '/'); }

    // ------------------------------------------------------------------ HTTP
    public static function http(string $method, string $url, ?string $payload = null, array $headers = [], int $timeout = 20): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, (string) $res, $err];
    }

    /** Sri Lankan mobile as 9 digits (7XXXXXXXX) as Dialog expects; null if not a local mobile. */
    public static function lkMobile9(string $phone): ?string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (str_starts_with($d, '94') && strlen($d) === 11) $d = substr($d, 2);
        elseif (str_starts_with($d, '0') && strlen($d) === 10) $d = substr($d, 1);
        return preg_match('/^7\d{8}$/', $d) ? $d : null;
    }

    /** Unique integer (max 19 digits) per Dialog request. */
    public static function transactionId(): string
    {
        return (string) ((int) (microtime(true) * 1000)) . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT); // 13 + 5 = 18 digits
    }

    // ------------------------------------------------------------------ Dialog eSMS
    /** Login and cache the access token (valid 12h). Returns [token|null, error|null, userData]. */
    public static function dialogLogin(bool $force = false): array
    {
        if (!$force) {
            if (self::$dialogToken) return [self::$dialogToken, null, null];
            $tok = setting('dialog_token'); $exp = (int) setting('dialog_token_exp', 0);
            if ($tok && $exp > time() + 300) return [self::$dialogToken = $tok, null, null];
        }
        $user = (string) setting('sms_user_id'); $pass = (string) setting('sms_api_key');
        if ($user === '' || $pass === '') return [null, 'Dialog eSMS username/password not configured', null];
        [$code, $res, $err] = self::http('POST', self::dialogBase() . '/login', jenc(['username' => $user, 'password' => $pass]), ['Content-Type: application/json']);
        $j = json_decode($res, true) ?: [];
        $token = $j['token'] ?? $j['accessToken'] ?? null;
        if (($j['status'] ?? '') !== 'success' || !$token) {
            $msg = $j['comment'] ?? ($err ?: "HTTP $code");
            if (isset($j['remainingCount']) && $j['remainingCount'] !== null) $msg .= " ({$j['remainingCount']} login attempts left before the account is locked)";
            return [null, 'Dialog login failed: ' . $msg, null];
        }
        set_setting('dialog_token', $token, true);
        set_setting('dialog_token_exp', (string) (time() + (int) ($j['expiration'] ?? 43200)));
        return [self::$dialogToken = $token, null, $j['userData'] ?? null];
    }

    public static function dialogSend(string $to, string $message): array
    {
        $mobile = self::lkMobile9($to);
        if (!$mobile) return [false, null, 'Dialog eSMS only accepts Sri Lankan mobile numbers (07XXXXXXXX)', true];
        if (setting('dialog_mode', 'api') === 'url') return self::dialogSendUrl($mobile, $message);
        $mask = trim((string) setting('sms_sender_id'));
        for ($try = 0; $try < 2; $try++) {
            [$token, $err] = self::dialogLogin($try > 0);
            if (!$token) return [false, null, $err, str_contains((string) $err, 'not configured')];
            $txn = self::transactionId();
            $body = ['msisdn' => [['mobile' => $mobile]], 'message' => $message, 'transaction_id' => $txn];
            if ($mask !== '') $body['sourceAddress'] = mb_substr($mask, 0, 11);
            [$code, $res, $herr] = self::http('POST', self::dialogBase() . '/sms', jenc($body), ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);
            $j = json_decode($res, true) ?: [];
            if (($j['status'] ?? '') === 'success') return [true, 'dialog:' . $txn . (isset($j['data']['campaignId']) ? ':c' . $j['data']['campaignId'] : ''), null, false];
            $ec = (int) ($j['errCode'] ?? 0);
            if (($ec === 100 || $code === 401) && $try === 0) { set_setting('dialog_token', null); self::$dialogToken = null; continue; } // token expired → re-login once
            $msg = (self::DIALOG_ERRORS[$ec] ?? '') . (isset($j['comment']) ? ' – ' . $j['comment'] : '');
            return [false, null, 'Dialog: ' . trim($msg ?: ($herr ?: "HTTP $code " . substr($res, 0, 200)), ' –'), in_array($ec, [101, 102], true)];
        }
        return [false, null, 'Dialog: authentication failed', false];
    }

    private static function dialogSendUrl(string $mobile, string $message): array
    {
        $key = (string) setting('dialog_esmsqk');
        if ($key === '') return [false, null, 'Dialog URL message key (esmsqk) not configured', true];
        $q = ['esmsqk' => $key, 'list' => $mobile, 'message' => $message];
        if ($m = trim((string) setting('sms_sender_id'))) $q['source_address'] = $m;
        [$code, $res, $err] = self::http('GET', self::dialogBase() . '/message-via-url/create/url-campaign?' . http_build_query($q));
        $r = (int) trim($res);
        if ($r === 1) return [true, 'dialog-url:' . self::transactionId(), null, false];
        return [false, null, 'Dialog: ' . (self::DIALOG_URL_ERRORS[$r] ?? ($err ?: "HTTP $code " . substr($res, 0, 200))), in_array($r, [2005, 2006, 2007], true)];
    }

    public static function dialogCheckTransaction(string $txn): array
    {
        [$token, $err] = self::dialogLogin();
        if (!$token) return [false, $err];
        [$code, $res] = self::http('POST', self::dialogBase() . '/sms/check-transaction', jenc(['transaction_id' => $txn]), ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);
        $j = json_decode($res, true) ?: [];
        return [($j['status'] ?? '') === 'success', $j['data']['campaign status'] ?? ($j['comment'] ?? "HTTP $code")];
    }

    // ------------------------------------------------------------------ ECODES WA API
    private static function ecodesBase(): string { return rtrim((string) setting('wa_ecodes_url', 'https://ecodes.online'), '/'); }

    private static function ecodes(string $method, string $path, ?array $body = null): array
    {
        $key = (string) setting('wa_ecodes_key');
        if ($key === '') return [0, ['error' => 'ECODES API key not configured'], 'ECODES API key not configured'];
        $h = ['Authorization: Bearer ' . $key, 'Accept: application/json'];
        if ($body !== null) $h[] = 'Content-Type: application/json';
        [$code, $res, $err] = self::http($method, self::ecodesBase() . $path, $body !== null ? jenc($body) : null, $h);
        return [$code, json_decode($res, true) ?: ['raw' => substr($res, 0, 300)], $err];
    }

    /** Local format accepted by ECODES: 0771234567 / +94771234567, or a group id (contains @ or "-"). */
    public static function ecodesRecipient(string $to): string
    {
        if (str_contains($to, '@') || str_contains($to, '-')) return $to;
        return normalize_phone($to);
    }

    /** @param array $media optional ['imageUrl'|'videoUrl'|'documentUrl'|'audioUrl' => url, 'fileName' => name] */
    public static function ecodesSend(string $to, string $text, array $media = []): array
    {
        $body = ['to' => self::ecodesRecipient($to), 'text' => $text];
        foreach (['imageUrl', 'videoUrl', 'documentUrl', 'audioUrl', 'fileName'] as $k) if (!empty($media[$k])) $body[$k] = (string) $media[$k];
        [$code, $j, $err] = self::ecodes('POST', '/api/send-message', $body);
        if ($code >= 200 && $code < 300 && !empty($j['success'])) return [true, $j['data']['msgId'] ?? null, null, false];
        if ($code === 0) return [false, null, 'ECODES: ' . ($err ?: 'connection failed'), str_contains((string) $err, 'not configured')];
        $msg = self::ECODES_ERRORS[$code] ?? ('HTTP ' . $code);
        if (!empty($j['error']) && is_string($j['error'])) $msg .= ' – ' . $j['error'];
        elseif (!empty($j['message']) && is_string($j['message'])) $msg .= ' – ' . $j['message'];
        return [false, null, 'ECODES: ' . $msg, in_array($code, [401, 403, 422], true)];
    }

    public static function ecodesStatus(): array { return self::ecodes('GET', '/api/status'); }
    public static function ecodesUsage(): array { return self::ecodes('GET', '/api/usage'); }
    public static function ecodesOnWhatsApp(string $number): array
    {
        $n = preg_replace('/[^0-9+]/', '', $number);
        return self::ecodes('GET', '/api/on-whatsapp/' . rawurlencode($n));
    }
}
