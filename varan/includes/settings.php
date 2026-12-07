<?php
/**
 * includes/settings.php
 * Generic key/value site settings (stored in the `site_settings` table),
 * used for: contact details, email (SMTP) configuration and OTP options.
 * The table is created automatically the first time it's needed.
 */

function ensureSiteSettingsTable() {
    static $done = false;
    if ($done) return;
    $done = true;
    db()->query(
        "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key   VARCHAR(80) PRIMARY KEY,
            setting_value TEXT DEFAULT NULL,
            updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** Load every setting once per request. */
function allSettings($refresh = false) {
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;
    ensureSiteSettingsTable();
    $cache = [];
    $res = db()->query("SELECT setting_key, setting_value FROM site_settings");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache;
}

function getSetting($key, $default = null) {
    $all = allSettings();
    return (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') ? $all[$key] : $default;
}

function setSetting($key, $value) {
    ensureSiteSettingsTable();
    $value = ($value === null) ? null : (string)$value;
    $stmt = db()->prepare(
        "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->bind_param('ss', $key, $value);
    $ok = $stmt->execute();
    allSettings(true);
    return $ok;
}

/** Save many settings at once from an associative array. */
function setSettings(array $pairs) {
    foreach ($pairs as $k => $v) {
        setSetting($k, $v);
    }
}

/* ============================================================
   Contact details — admin-editable (Admin -> Site & Contact
   Settings), falling back to the defaults in config.php.
   Defined as constants so every template can keep using
   SUPPORT_PHONE_DISPLAY / SUPPORT_PHONE_E164 / SUPPORT_EMAIL.
   ============================================================ */
function localToE164Lk($local) {
    $d = preg_replace('/\D/', '', (string)$local);
    if (strpos($d, '94') === 0 && strlen($d) === 11) return $d;
    return '94' . ltrim($d, '0');
}

$__phoneLocal = getSetting('contact_phone', DEFAULT_SUPPORT_PHONE_LOCAL);
$__waLocal    = getSetting('contact_whatsapp', $__phoneLocal);
$__digits     = preg_replace('/\D/', '', $__phoneLocal);
$__display    = (strlen($__digits) === 10) ? substr($__digits, 0, 3) . ' ' . substr($__digits, 3, 3) . ' ' . substr($__digits, 6) : $__phoneLocal;

if (!defined('SUPPORT_PHONE_DISPLAY')) define('SUPPORT_PHONE_DISPLAY', $__display);
if (!defined('SUPPORT_PHONE_LOCAL'))   define('SUPPORT_PHONE_LOCAL', $__digits);
if (!defined('SUPPORT_PHONE_E164'))    define('SUPPORT_PHONE_E164', localToE164Lk($__phoneLocal));
if (!defined('SUPPORT_WHATSAPP_E164')) define('SUPPORT_WHATSAPP_E164', localToE164Lk($__waLocal));
if (!defined('SUPPORT_EMAIL'))         define('SUPPORT_EMAIL', getSetting('contact_email', DEFAULT_SUPPORT_EMAIL));
unset($__phoneLocal, $__waLocal, $__digits, $__display);

function contactAddress()   { return getSetting('contact_address', 'Jaffna & Colombo, Sri Lanka'); }
function contactHours()     { return getSetting('contact_hours', 'Mon – Sat, 8.00 AM – 8.00 PM'); }
function socialFacebook()   { return getSetting('social_facebook', ''); }
function socialInstagram()  { return getSetting('social_instagram', ''); }
function socialYoutube()    { return getSetting('social_youtube', ''); }
function socialTiktok()     { return getSetting('social_tiktok', ''); }

/* ============================================================
   OTP / verification options (Admin -> OTP & Verification)
   ============================================================ */
function otpExpiryMinutes()  { return max(1, min(60, (int)getSetting('otp_expiry_minutes', 10))); }
function otpResendCooldown() { return max(0, min(600, (int)getSetting('otp_resend_cooldown', 60))); }
