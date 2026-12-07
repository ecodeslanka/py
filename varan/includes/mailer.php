<?php
/**
 * includes/mailer.php
 * Email sending for Varan.lk — configured from Admin -> Email Settings.
 * Uses the bundled PHPMailer (includes/lib/PHPMailer), so no Composer
 * install is needed on the server. Supports SMTP (Gmail, Zoho, cPanel
 * mail, Hostinger, Brevo, etc.) or the server's built-in PHP mail().
 */

require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/** All email settings with sensible defaults. */
function getEmailSettings() {
    return [
        'enabled'          => (int)getSetting('mail_enabled', 0),
        'mailer'           => getSetting('mail_mailer', 'smtp'),         // smtp | mail
        'host'             => getSetting('mail_host', ''),
        'port'             => (int)getSetting('mail_port', 587),
        'encryption'       => getSetting('mail_encryption', 'tls'),      // tls | ssl | none
        'username'         => getSetting('mail_username', ''),
        'password'         => getSetting('mail_password', ''),
        'from_email'       => getSetting('mail_from_email', ''),
        'from_name'        => getSetting('mail_from_name', SITE_NAME),
        'reply_to'         => getSetting('mail_reply_to', ''),
        'admin_email'      => getSetting('mail_admin_email', ''),
        'notify_admin_new_ad'   => (int)getSetting('mail_notify_admin_new_ad', 1),
        'notify_admin_new_user' => (int)getSetting('mail_notify_admin_new_user', 0),
        'notify_member_status'  => (int)getSetting('mail_notify_member_status', 1),
        'send_welcome'          => (int)getSetting('mail_send_welcome', 1),
    ];
}

/** True when email is switched on AND minimally configured. */
function isEmailEnabled() {
    $s = getEmailSettings();
    if (!$s['enabled'] || $s['from_email'] === '') return false;
    if ($s['mailer'] === 'smtp' && $s['host'] === '') return false;
    return true;
}

/** Email OTP is only required when email works AND the admin toggle is on. */
function requiresEmailOtpForRegistration() {
    return isEmailEnabled() && (int)getSetting('otp_email_register', 0) === 1;
}

/** Store the last mail error so the admin "Send Test Email" can show it. */
function lastMailError($set = null) {
    static $err = '';
    if ($set !== null) $err = $set;
    return $err;
}

/**
 * Send an email. Returns true on success. Never throws — a failed email
 * must not break registration or ad posting.
 * $force = true sends even if the "enabled" switch is off (used by the
 * admin test button so settings can be tested before switching on).
 */
function sendMail($to, $subject, $htmlBody, $altBody = null, $force = false) {
    $s = getEmailSettings();
    if (!$force && !isEmailEnabled()) {
        lastMailError('Email sending is disabled in Admin -> Email Settings.');
        return false;
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        lastMailError('Invalid recipient email address.');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        if ($s['mailer'] === 'smtp') {
            $mail->isSMTP();
            $mail->Host = $s['host'];
            $mail->Port = $s['port'] ?: 587;
            $mail->SMTPAuth = ($s['username'] !== '');
            $mail->Username = $s['username'];
            $mail->Password = $s['password'];
            if ($s['encryption'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($s['encryption'] === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }
            $mail->Timeout = 20;
        } else {
            $mail->isMail();
        }

        $fromEmail = $s['from_email'] ?: $s['username'];
        $mail->setFrom($fromEmail, $s['from_name'] ?: SITE_NAME);
        if ($s['reply_to'] && filter_var($s['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($s['reply_to']);
        }
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $altBody ?: trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));

        $mail->send();
        lastMailError('');
        return true;
    } catch (Throwable $e) {
        $msg = isset($mail) && $mail->ErrorInfo ? $mail->ErrorInfo : $e->getMessage();
        lastMailError($msg);
        error_log('Varan.lk mail error: ' . $msg);
        return false;
    }
}

/**
 * Branded HTML email wrapper (red & gold, matching the logo).
 * $bodyHtml is trusted HTML built by our own code — escape any user
 * values with sanitize() before putting them in.
 */
function emailTemplate($title, $bodyHtml, $ctaText = null, $ctaUrl = null) {
    $logo = SITE_URL . '/assets/images/logo-white.jpg';
    $year = date('Y');
    $cta = '';
    if ($ctaText && $ctaUrl) {
        $cta = '<p style="text-align:center;margin:28px 0 8px;"><a href="' . htmlspecialchars($ctaUrl, ENT_QUOTES) . '" style="background:#B3001B;background-image:linear-gradient(135deg,#C8102E,#7A0A14);color:#FFE9A8;text-decoration:none;font-weight:bold;padding:13px 28px;border-radius:40px;display:inline-block;font-family:Arial,sans-serif;">' . htmlspecialchars($ctaText, ENT_QUOTES) . '</a></p>';
    }
    $phone = htmlspecialchars(SUPPORT_PHONE_DISPLAY, ENT_QUOTES);
    $email = htmlspecialchars(SUPPORT_EMAIL, ENT_QUOTES);
    $site  = htmlspecialchars(SITE_NAME, ENT_QUOTES);
    $tag   = htmlspecialchars(SITE_TAGLINE, ENT_QUOTES);
    $t     = htmlspecialchars($title, ENT_QUOTES);
    return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#FBF3E4;font-family:Arial,Helvetica,sans-serif;color:#2A0A0E;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF3E4;padding:24px 10px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #F1D9A6;">
<tr><td style="height:6px;background:#C8102E;background-image:linear-gradient(90deg,#C8102E,#D4A017,#C8102E);"></td></tr>
<tr><td align="center" style="padding:26px 24px 8px;"><img src="{$logo}" alt="{$site}" width="220" style="display:block;max-width:220px;height:auto;"></td></tr>
<tr><td style="padding:8px 32px 6px;"><h1 style="margin:0 0 6px;font-size:22px;color:#8B0A1A;font-family:Georgia,serif;text-align:center;">{$t}</h1>
<div style="text-align:center;color:#B8860B;font-size:13px;letter-spacing:3px;">❀ ✦ ❀</div></td></tr>
<tr><td style="padding:14px 32px 26px;font-size:15px;line-height:1.65;color:#3B1A1D;">{$bodyHtml}{$cta}</td></tr>
<tr><td style="background:#7A0A14;color:#FFE9A8;padding:18px 24px;text-align:center;font-size:12.5px;line-height:1.7;">
<strong style="color:#fff;">{$site}</strong> — {$tag}<br>
📞 {$phone} &nbsp;|&nbsp; ✉ {$email}<br>
<span style="color:#E8C77A;">&copy; {$year} {$site}. All rights reserved.</span>
</td></tr>
</table></td></tr></table></body></html>
HTML;
}

/** Big, easy-to-read OTP block for emails. */
function emailOtpBlock($otp, $minutes) {
    $otp = htmlspecialchars($otp, ENT_QUOTES);
    return '<div style="text-align:center;margin:22px 0;"><div style="display:inline-block;background:#FFF6DC;border:2px dashed #D4A017;border-radius:14px;padding:14px 26px;font-size:32px;letter-spacing:10px;font-weight:bold;color:#8B0A1A;font-family:Courier New,monospace;">' . $otp . '</div>'
         . '<div style="font-size:12.5px;color:#7A5A5D;margin-top:8px;">This code is valid for ' . (int)$minutes . ' minutes. / இந்த குறியீடு ' . (int)$minutes . ' நிமிடங்களுக்கு மட்டுமே செல்லுபடியாகும்.</div></div>';
}

/* ============================================================
   Ready-made notification emails
   ============================================================ */

function sendWelcomeEmail($user) {
    $s = getEmailSettings();
    if (!$s['send_welcome'] || empty($user['email'])) return false;
    $name = sanitize($user['first_name'] ?? '');
    $body = "<p>Dear {$name},</p>"
          . '<p>Welcome to <strong>' . sanitize(SITE_NAME) . '</strong>! Your account has been created successfully. You can now publish your matrimonial ad — every ad is reviewed by our team and receives its own unique Ad No.</p>'
          . '<p style="color:#7A5A5D;">வணக்கம்! ' . sanitize(SITE_NAME) . '-இல் உங்கள் கணக்கு வெற்றிகரமாக உருவாக்கப்பட்டது. இப்போது உங்கள் திருமண விளம்பரத்தை வெளியிடலாம்.</p>';
    return sendMail($user['email'], 'Welcome to ' . SITE_NAME . ' ❤', emailTemplate('Welcome to ' . SITE_NAME, $body, 'Publish My Ad', SITE_URL . '/post-ad'));
}

function sendAdminNewAdEmail($ad, $user) {
    $s = getEmailSettings();
    if (!$s['notify_admin_new_ad'] || !filter_var($s['admin_email'], FILTER_VALIDATE_EMAIL)) return false;
    $adNo = sanitize($ad['ad_no'] ?? formatAdNo($ad['id']));
    $body = '<p>A new matrimonial ad has been submitted and is waiting for your review.</p>'
          . '<table cellpadding="6" style="font-size:14px;border-collapse:collapse;">'
          . '<tr><td><strong>Ad No</strong></td><td>' . $adNo . '</td></tr>'
          . '<tr><td><strong>Looking For</strong></td><td>' . sanitize($ad['looking_for']) . '</td></tr>'
          . '<tr><td><strong>Member</strong></td><td>' . sanitize(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) . '</td></tr>'
          . '<tr><td><strong>Phone</strong></td><td>' . sanitize($user['phone'] ?? '') . '</td></tr>'
          . '</table>';
    return sendMail($s['admin_email'], 'New ad ' . $adNo . ' waiting for approval', emailTemplate('New Ad Submitted', $body, 'Review Ad', SITE_URL . '/admin/view-ad?id=' . (int)$ad['id']));
}

function sendAdminNewUserEmail($user) {
    $s = getEmailSettings();
    if (!$s['notify_admin_new_user'] || !filter_var($s['admin_email'], FILTER_VALIDATE_EMAIL)) return false;
    $body = '<p>A new member has registered.</p><p><strong>' . sanitize($user['first_name'] . ' ' . $user['last_name']) . '</strong><br>'
          . 'Phone: ' . sanitize($user['phone']) . '<br>Email: ' . sanitize($user['email'] ?? '—') . '</p>';
    return sendMail($s['admin_email'], 'New member registered on ' . SITE_NAME, emailTemplate('New Member', $body, 'View Members', SITE_URL . '/admin/members'));
}

/** Email the ad owner when the admin approves / rejects their ad. */
function sendAdStatusEmail($adId, $status) {
    $s = getEmailSettings();
    if (!$s['notify_member_status']) return false;
    $stmt = db()->prepare('SELECT ads.id, ads.ad_no, ads.looking_for, users.first_name, users.email FROM ads JOIN users ON users.id = ads.user_id WHERE ads.id = ? LIMIT 1');
    $stmt->bind_param('i', $adId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row || empty($row['email'])) return false;

    $adNo = sanitize($row['ad_no'] ?: formatAdNo($row['id']));
    $name = sanitize($row['first_name']);
    if ($status === 'approved') {
        $body = "<p>Dear {$name},</p><p>Good news! Your matrimonial ad <strong>{$adNo}</strong> has been <strong style=\"color:#1B7A43;\">approved</strong> and is now live on " . sanitize(SITE_NAME) . '. Interested families can now contact you directly.</p>'
              . '<p style="color:#7A5A5D;">நல்ல செய்தி! உங்கள் விளம்பரம் ' . $adNo . ' அங்கீகரிக்கப்பட்டு இப்போது வெளியிடப்பட்டுள்ளது.</p>';
        return sendMail($row['email'], 'Your ad ' . $adNo . ' is now live!', emailTemplate('Your Ad is Live 🎉', $body, 'View My Ad', SITE_URL . '/view-ad?id=' . (int)$row['id']));
    }
    if ($status === 'rejected') {
        $body = "<p>Dear {$name},</p><p>Unfortunately your ad <strong>{$adNo}</strong> could not be approved in its current form. Please contact us on <strong>" . sanitize(SUPPORT_PHONE_DISPLAY) . '</strong> and we will gladly help you correct it.</p>'
              . '<p style="color:#7A5A5D;">மன்னிக்கவும், உங்கள் விளம்பரம் ' . $adNo . ' தற்போது அங்கீகரிக்கப்படவில்லை. உதவிக்கு எங்களைத் தொடர்பு கொள்ளவும்.</p>';
        return sendMail($row['email'], 'Update about your ad ' . $adNo, emailTemplate('Ad Review Update', $body, 'Contact Support', 'https://wa.me/' . SUPPORT_WHATSAPP_E164));
    }
    return false;
}
