<?php
declare(strict_types=1);

/**
 * Dialog eSMS integration (https://e-sms.dialog.lk). Credentials are stored encrypted and
 * never returned to the browser. Provider acceptance is NOT proof of handset delivery.
 */
final class SmsService
{
    public static function settings(int $shopId): array
    {
        return DB::one('SELECT * FROM shop_sms_settings WHERE shop_id = ?', [$shopId]) ?: [
            'shop_id' => $shopId, 'enabled' => 0, 'provider' => 'dialog_esms', 'api_url' => 'https://e-sms.dialog.lk/api/v1',
            'username' => '', 'password_enc' => '', 'sender_mask' => '', 'send_on_create' => 1, 'send_on_payment' => 0, 'template' => '',
        ];
    }

    public static function render(string $template, array $inv, array $shop): string
    {
        $map = [
            '{customer}' => $inv['customer_name'] ?? '', '{invoice}' => $inv['invoice_no'] ?? '',
            '{total}' => money($inv['total'] ?? 0), '{paid}' => money($inv['paid'] ?? 0), '{balance}' => money($inv['balance'] ?? 0),
            '{delivery_date}' => dmy($inv['delivery_date'] ?? ($inv['return_date'] ?? null)), '{shop}' => $shop['name'] ?? '',
        ];
        return strtr($template, $map);
    }

    public static function sendForInvoice(int $invoiceId, bool $manual = false): array
    {
        $shopId = (int)Tenant::shopId();
        $s = self::settings($shopId);
        $data = InvoiceService::load($invoiceId);
        $inv = $data['invoice'];
        if (!$s['enabled']) {
            return [false, 'SMS is disabled for this shop.'];
        }
        $mobile = Nic::normalizeMobile((string)($inv['customer_mobile'] ?? ''));
        if (!$mobile) {
            self::log($shopId, $invoiceId, (string)($inv['customer_mobile'] ?? '-'), '', 'skipped', null, 'No valid mobile number');
            return [false, 'Customer does not have a valid mobile number.'];
        }
        $message = self::render((string)$s['template'], $inv, Tenant::shop() ?? []);
        return self::send($s, $mobile, $message, $shopId, $invoiceId);
    }

    public static function send(array $s, string $mobile, string $message, int $shopId, ?int $invoiceId = null): array
    {
        $base = rtrim((string)$s['api_url'], '/');
        if (!$base || !$s['username'] || !$s['password_enc'] || !$s['sender_mask']) {
            return [false, 'SMS settings are incomplete.'];
        }
        if (!str_starts_with($base, 'https://')) {
            return [false, 'SMS API URL must use HTTPS.'];
        }
        $password = Crypto::decrypt($s['password_enc']);
        [$code, $body] = self::http($base . '/login', ['username' => $s['username'], 'password' => $password]);
        $login = json_decode((string)$body, true);
        $token = $login['token'] ?? null;
        if ($code >= 300 || !$token) {
            self::log($shopId, $invoiceId, $mobile, $message, 'failed', null, 'Login failed (HTTP ' . $code . '): ' . mb_substr((string)($login['comment'] ?? $login['errMsg'] ?? 'no token'), 0, 200));
            return [false, 'SMS provider login failed.'];
        }
        $txn = (int)(microtime(true) * 1000) % 2147483647;
        $mobileLocal = preg_replace('/^94/', '', $mobile);
        [$code, $body] = self::http($base . '/sms', [
            'sourceAddress' => $s['sender_mask'], 'message' => $message, 'transaction_id' => $txn,
            'payment_method' => 0, 'msisdn' => [['mobile' => $mobileLocal]],
        ], $token);
        $resp = json_decode((string)$body, true) ?: [];
        $ok = $code < 300 && (($resp['status'] ?? '') === 'success');
        $summary = 'HTTP ' . $code . ' ' . mb_substr((string)($resp['comment'] ?? $resp['status'] ?? ''), 0, 200);
        self::log($shopId, $invoiceId, $mobile, $message, $ok ? 'accepted' : 'failed', (string)$txn, $summary);
        return [$ok, $ok ? 'SMS accepted by the provider (delivery to the handset is not confirmed).' : 'SMS provider rejected the message: ' . $summary];
    }

    private static function http(string $url, array $payload, ?string $token = null): array
    {
        $ch = curl_init($url);
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
            $body = json_encode(['comment' => curl_error($ch)]);
        }
        curl_close($ch);
        return [$code, $body];
    }

    private static function log(int $shopId, ?int $invoiceId, string $mobile, string $message, string $status, ?string $ref, string $response): void
    {
        DB::insert('sms_logs', [
            'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'mobile' => substr($mobile, 0, 30), 'message' => $message,
            'status' => $status, 'provider_ref' => $ref, 'response' => $response, 'created_by' => $_SESSION['user_id'] ?? null, 'created_at' => now(),
        ]);
    }
}
