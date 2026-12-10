<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;

/**
 * Minimal SMTP client (no external libraries): SSL or STARTTLS, AUTH LOGIN, UTF-8 text/HTML mail.
 * Configured by the super admin under Platform settings -> Email (SMTP); a company may use its own
 * SMTP server or just its own sender name / reply-to address.
 */
final class MailService
{
    public const KEYS = ['smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'smtp_from_email', 'smtp_from_name', 'smtp_reply_to'];

    /** Effective SMTP configuration for a tenant (null = platform). */
    public static function config(?int $tenantId = null): array
    {
        $cfg = [];
        foreach (self::KEYS as $k) {
            $cfg[$k] = (string)Settings::platform($k, '');
        }
        $cfg['smtp_port'] = $cfg['smtp_port'] ?: '587';
        $cfg['smtp_encryption'] = $cfg['smtp_encryption'] ?: 'tls';
        if ($tenantId) {
            if (Settings::get($tenantId, 'email_own_smtp', '0') === '1' && Settings::get($tenantId, 'smtp_host', '')) {
                foreach (self::KEYS as $k) {
                    $v = (string)Settings::get($tenantId, $k, '');
                    if ($v !== '' || $k === 'smtp_reply_to') {
                        $cfg[$k] = $v;
                    }
                }
                $cfg['smtp_enabled'] = '1';
            } else {
                // Platform server, company's own sender name and reply-to.
                if ($n = Settings::get($tenantId, 'email_from_name', '')) {
                    $cfg['smtp_from_name'] = $n;
                }
                if ($r = Settings::get($tenantId, 'email_reply_to', '')) {
                    $cfg['smtp_reply_to'] = $r;
                }
            }
            if (Settings::get($tenantId, 'email_enabled', '1') !== '1') {
                $cfg['smtp_enabled'] = '0';
            }
        }
        return $cfg;
    }

    public static function enabled(?int $tenantId = null): bool
    {
        $c = self::config($tenantId);
        return $c['smtp_enabled'] === '1' && $c['smtp_host'] !== '' && $c['smtp_from_email'] !== '';
    }

    /**
     * Send and log an email. Never throws: returns [ok, error].
     * $body is plain text; an HTML part is generated from it (or pass $html).
     */
    public static function send(?int $tenantId, string $to, string $subject, string $body, ?string $event = null, ?string $html = null, ?array $cfgOverride = null): array
    {
        $to = trim($to);
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));
        $cfg = $cfgOverride ?? self::config($tenantId);
        $status = 'sent';
        $error = null;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            [$status, $error] = ['failed', 'Invalid recipient address'];
        } elseif ($cfg['smtp_enabled'] !== '1' || $cfg['smtp_host'] === '' || $cfg['smtp_from_email'] === '') {
            [$status, $error] = ['disabled', 'Email (SMTP) is not configured'];
        } else {
            try {
                self::smtp($cfg, $to, $subject, $body, $html);
            } catch (\Throwable $e) {
                [$status, $error] = ['failed', mb_substr($e->getMessage(), 0, 480)];
            }
        }
        try {
            DB::insert('email_logs', ['tenant_id' => $tenantId, 'to_email' => mb_substr($to, 0, 190), 'subject' => mb_substr($subject, 0, 255), 'event' => $event,
                'status' => $status, 'error' => $error, 'created_by' => Auth::id()]);
        } catch (\Throwable) {
            // logging must never break the caller (e.g. before the migration has run)
        }
        return [$status === 'sent', $error];
    }

    /** @throws \RuntimeException */
    private static function smtp(array $c, string $to, string $subject, string $text, ?string $html): void
    {
        $host = $c['smtp_host'];
        $port = (int)$c['smtp_port'];
        $enc = $c['smtp_encryption']; // ssl | tls | none
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new \RuntimeException("Cannot connect to $host:$port ($errstr)");
        }
        stream_set_timeout($fp, 20);
        try {
            self::expect($fp, [220]);
            $ehlo = 'EHLO ' . (gethostname() ?: 'fincore.local');
            $caps = self::cmd($fp, $ehlo, [250]);
            if ($enc === 'tls') {
                self::cmd($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new \RuntimeException('STARTTLS negotiation failed');
                }
                $caps = self::cmd($fp, $ehlo, [250]);
            }
            if ($c['smtp_username'] !== '') {
                if (stripos($caps, 'AUTH') !== false && stripos($caps, 'LOGIN') === false && stripos($caps, 'PLAIN') !== false) {
                    self::cmd($fp, 'AUTH PLAIN ' . base64_encode("\0" . $c['smtp_username'] . "\0" . $c['smtp_password']), [235]);
                } else {
                    self::cmd($fp, 'AUTH LOGIN', [334]);
                    self::cmd($fp, base64_encode($c['smtp_username']), [334]);
                    self::cmd($fp, base64_encode($c['smtp_password']), [235]);
                }
            }
            self::cmd($fp, 'MAIL FROM:<' . $c['smtp_from_email'] . '>', [250]);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::cmd($fp, 'DATA', [354]);
            $msg = self::build($c, $to, $subject, $text, $html);
            // dot-stuffing
            $msg = preg_replace('/^\./m', '..', $msg);
            fwrite($fp, $msg . "\r\n.\r\n");
            self::expect($fp, [250]);
            @fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }

    private static function build(array $c, string $to, string $subject, string $text, ?string $html): string
    {
        $enc = fn(string $s) => preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
        $fromName = $c['smtp_from_name'] ?: 'FINCORE';
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($c['smtp_from_email'], '@') ?: '@fincore.local', 1);
        $h = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $enc($fromName) . ' <' . $c['smtp_from_email'] . '>',
            'To: <' . $to . '>',
            'Subject: ' . $enc($subject),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: FINCORE',
        ];
        if (!empty($c['smtp_reply_to']) && filter_var($c['smtp_reply_to'], FILTER_VALIDATE_EMAIL)) {
            $h[] = 'Reply-To: <' . $c['smtp_reply_to'] . '>';
        }
        $html ??= '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1f2937;line-height:1.5">'
            . nl2br(preg_replace('~(https?://[^\s<]+)~', '<a href="$1">$1</a>', htmlspecialchars($text, ENT_QUOTES, 'UTF-8')))
            . '<hr style="border:0;border-top:1px solid #e5e7eb;margin:20px 0"><div style="color:#6b7280;font-size:12px">Sent by FINCORE</div></div>';
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
            . "--$boundary--";
        return implode("\r\n", $h) . "\r\n\r\n" . $body;
    }

    private static function cmd($fp, string $line, array $ok): string
    {
        fwrite($fp, $line . "\r\n");
        return self::expect($fp, $ok);
    }

    private static function expect($fp, array $ok): string
    {
        $resp = '';
        while (($l = fgets($fp, 1024)) !== false) {
            $resp .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($resp, 0, 3);
        if (!in_array($code, $ok, true)) {
            throw new \RuntimeException('SMTP error: ' . ($resp !== '' ? trim($resp) : 'no response (timeout)'));
        }
        return $resp;
    }
}
