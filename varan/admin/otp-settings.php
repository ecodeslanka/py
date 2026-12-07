<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$pageTitle = "OTP & Verification";
$active = 'otp-settings';
$saved = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $smsReg   = isset($_POST['otp_sms_register']) ? 1 : 0;
    $smsAd    = isset($_POST['otp_sms_post_ad']) ? 1 : 0;
    $emailReg = isset($_POST['otp_email_register']) ? 1 : 0;
    $expiry   = (int)($_POST['otp_expiry_minutes'] ?? 10);
    $cooldown = (int)($_POST['otp_resend_cooldown'] ?? 60);

    if ($expiry < 1 || $expiry > 60) $errors[] = 'Code validity must be between 1 and 60 minutes.';
    if ($cooldown < 0 || $cooldown > 600) $errors[] = 'Resend wait time must be between 0 and 600 seconds.';

    if (empty($errors)) {
        // SMS toggles live in the existing sms_settings row.
        ensureSmsSettingsTable();
        $stmt = db()->prepare('UPDATE sms_settings SET require_otp_registration = ?, require_otp_post_ad = ? WHERE id = 1');
        $stmt->bind_param('ii', $smsReg, $smsAd);
        $stmt->execute();

        setSettings([
            'otp_email_register' => $emailReg,
            'otp_expiry_minutes' => $expiry,
            'otp_resend_cooldown' => $cooldown,
        ]);
        $saved = true;
    }
}

$sms = getSmsSettings(true);
$smsReady = isSmsGatewayEnabled();
$emailReady = isEmailEnabled();
$emailRegOn = (int)getSetting('otp_email_register', 0) === 1;

include __DIR__ . '/includes/admin-header.php';
?>

<?php if ($saved): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Verification settings saved.</div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="gateway-status">
  <div class="gw-card <?= $smsReady ? 'ok' : 'off' ?>">
    <i class="fa-solid fa-comment-sms"></i>
    <div><strong>SMS Gateway (Dialog eSMS)</strong><span><?= $smsReady ? 'Connected & enabled' : 'Not enabled — configure it first' ?></span></div>
    <a href="<?= SITE_URL ?>/admin/sms-settings" class="btn btn-ghost btn-sm">Configure</a>
  </div>
  <div class="gw-card <?= $emailReady ? 'ok' : 'off' ?>">
    <i class="fa-solid fa-envelope-open-text"></i>
    <div><strong>Email (SMTP)</strong><span><?= $emailReady ? 'Configured & enabled' : 'Not enabled — configure it first' ?></span></div>
    <a href="<?= SITE_URL ?>/admin/email-settings" class="btn btn-ghost btn-sm">Configure</a>
  </div>
</div>

<form method="post" class="admin-panel">
  <div class="admin-panel-head"><h3><i class="fa-solid fa-user-shield"></i> New member registration</h3></div>
  <p class="muted-text" style="margin-top:-6px;">Choose which one-time codes a new member must enter before their account is created. You can require SMS, email, both, or neither.</p>

  <div class="otp-option <?= $smsReady ? '' : 'is-muted' ?>">
    <label class="switch"><input type="checkbox" name="otp_sms_register" value="1" <?= !empty($sms['require_otp_registration']) ? 'checked' : '' ?>><span class="slider"></span></label>
    <div>
      <strong><i class="fa-solid fa-mobile-screen-button"></i> SMS OTP on registration</strong>
      <small class="field-hint">A 6-digit code is sent by SMS to the member's Sri Lankan mobile number (+94). <?= $smsReady ? '' : '<b>Only works once the SMS gateway is enabled.</b>' ?></small>
    </div>
  </div>

  <div class="otp-option <?= $emailReady ? '' : 'is-muted' ?>">
    <label class="switch"><input type="checkbox" name="otp_email_register" value="1" <?= $emailRegOn ? 'checked' : '' ?>><span class="slider"></span></label>
    <div>
      <strong><i class="fa-solid fa-envelope-circle-check"></i> Email OTP on registration</strong>
      <small class="field-hint">A 6-digit code is emailed to the address the member enters. Confirms the email is real before the account is created. <?= $emailReady ? '' : '<b>Only works once email sending is enabled.</b>' ?></small>
    </div>
  </div>

  <div class="admin-panel-head" style="margin-top:26px;"><h3><i class="fa-solid fa-bullhorn"></i> Posting an ad</h3></div>
  <div class="otp-option <?= $smsReady ? '' : 'is-muted' ?>">
    <label class="switch"><input type="checkbox" name="otp_sms_post_ad" value="1" <?= !empty($sms['require_otp_post_ad']) ? 'checked' : '' ?>><span class="slider"></span></label>
    <div>
      <strong><i class="fa-solid fa-phone-volume"></i> SMS OTP after posting a new ad</strong>
      <small class="field-hint">Confirms the ad's contact number. Skipped automatically for non-Sri Lankan numbers.</small>
    </div>
  </div>

  <div class="admin-panel-head" style="margin-top:26px;"><h3><i class="fa-solid fa-sliders"></i> Code options</h3></div>
  <div class="admin-form-grid">
    <div class="field">
      <label>Code valid for (minutes)</label>
      <input type="number" name="otp_expiry_minutes" min="1" max="60" value="<?= (int)otpExpiryMinutes() ?>">
    </div>
    <div class="field">
      <label>Wait before "Resend" (seconds)</label>
      <input type="number" name="otp_resend_cooldown" min="0" max="600" value="<?= (int)otpResendCooldown() ?>">
    </div>
  </div>

  <p class="muted-text"><i class="fa-solid fa-circle-info"></i> A switch that is ON but whose gateway is not enabled is simply ignored — registration keeps working without that step.</p>
  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Verification Settings</button>
</form>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
