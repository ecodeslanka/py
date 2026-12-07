<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$pageTitle = "Email (SMTP) Settings";
$active = 'email-settings';
$errors = [];
$saved = false;
$testResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_test'])) {
        $to = trim($_POST['test_to'] ?? '');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $testResult = ['ok' => false, 'message' => 'Please enter a valid email address to send the test to.'];
        } else {
            $body = '<p>This is a test email from your <strong>' . sanitize(SITE_NAME) . '</strong> admin panel.</p>'
                  . '<p>If you are reading this, your email settings are working correctly. ✅</p>'
                  . emailOtpBlock('123456', otpExpiryMinutes())
                  . '<p style="font-size:13px;color:#7A5A5D;">(The code above is only a sample of how verification codes look.)</p>';
            $ok = sendMail($to, 'Test email from ' . SITE_NAME, emailTemplate('Email settings work!', $body), null, true);
            $testResult = $ok
                ? ['ok' => true, 'message' => 'Test email sent to ' . $to . '. Check the inbox (and the Spam folder).']
                : ['ok' => false, 'message' => 'Sending failed: ' . lastMailError()];
        }
    } else {
        $mailer = in_array($_POST['mail_mailer'] ?? 'smtp', ['smtp', 'mail'], true) ? $_POST['mail_mailer'] : 'smtp';
        $enc = in_array($_POST['mail_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['mail_encryption'] : 'tls';
        $port = (int)($_POST['mail_port'] ?? 587);
        $fromEmail = trim($_POST['mail_from_email'] ?? '');
        $replyTo = trim($_POST['mail_reply_to'] ?? '');
        $adminEmail = trim($_POST['mail_admin_email'] ?? '');
        $enabled = isset($_POST['mail_enabled']) ? 1 : 0;

        if ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) $errors[] = '"From" email address is not valid.';
        if ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $errors[] = '"Reply-To" email address is not valid.';
        if ($adminEmail !== '' && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Admin notification email is not valid.';
        if ($enabled && $fromEmail === '') $errors[] = 'A "From" email address is required to enable email sending.';
        if ($enabled && $mailer === 'smtp' && trim($_POST['mail_host'] ?? '') === '') $errors[] = 'SMTP Host is required when using SMTP.';
        if ($port < 1 || $port > 65535) $errors[] = 'SMTP Port must be between 1 and 65535.';

        if (empty($errors)) {
            $password = (string)($_POST['mail_password'] ?? '');
            $pairs = [
                'mail_enabled' => $enabled,
                'mail_mailer' => $mailer,
                'mail_host' => trim($_POST['mail_host'] ?? ''),
                'mail_port' => $port,
                'mail_encryption' => $enc,
                'mail_username' => trim($_POST['mail_username'] ?? ''),
                'mail_from_email' => $fromEmail,
                'mail_from_name' => trim($_POST['mail_from_name'] ?? '') ?: SITE_NAME,
                'mail_reply_to' => $replyTo,
                'mail_admin_email' => $adminEmail,
                'mail_send_welcome' => isset($_POST['mail_send_welcome']) ? 1 : 0,
                'mail_notify_admin_new_ad' => isset($_POST['mail_notify_admin_new_ad']) ? 1 : 0,
                'mail_notify_admin_new_user' => isset($_POST['mail_notify_admin_new_user']) ? 1 : 0,
                'mail_notify_member_status' => isset($_POST['mail_notify_member_status']) ? 1 : 0,
            ];
            // Blank password field = keep the saved one (it's never shown back).
            if ($password !== '') $pairs['mail_password'] = $password;
            if (isset($_POST['clear_password'])) $pairs['mail_password'] = '';
            setSettings($pairs);
            $saved = true;
        }
    }
}

$s = getEmailSettings();
include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-grid-2">
<div class="admin-panel">
  <div class="admin-panel-head">
    <h3><i class="fa-solid fa-envelope-open-text"></i> Email Configuration</h3>
    <span class="status-badge <?= isEmailEnabled() ? 'status-approved' : 'status-pending' ?>"><?= isEmailEnabled() ? 'Active' : 'Not active' ?></span>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <?php if ($saved): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Email settings saved.</div><?php endif; ?>

  <form method="post" autocomplete="off">
    <div class="admin-form-grid">
      <div class="field field-wide toggle-row">
        <label class="switch"><input type="checkbox" name="mail_enabled" value="1" <?= $s['enabled'] ? 'checked' : '' ?>><span class="slider"></span></label>
        <div><strong>Enable email sending</strong><small class="field-hint">Master switch for every email: OTP codes, welcome emails, ad approval notices and admin alerts.</small></div>
      </div>

      <div class="field">
        <label>Send method</label>
        <select name="mail_mailer" id="mailMailer">
          <option value="smtp" <?= $s['mailer'] === 'smtp' ? 'selected' : '' ?>>SMTP (recommended)</option>
          <option value="mail" <?= $s['mailer'] === 'mail' ? 'selected' : '' ?>>PHP mail() — server default</option>
        </select>
      </div>
      <div class="field smtp-only">
        <label>Quick presets</label>
        <div class="preset-row">
          <button type="button" class="btn btn-ghost btn-sm" data-preset='{"host":"smtp.gmail.com","port":587,"enc":"tls"}'>Gmail</button>
          <button type="button" class="btn btn-ghost btn-sm" data-preset='{"host":"smtp.hostinger.com","port":465,"enc":"ssl"}'>Hostinger</button>
          <button type="button" class="btn btn-ghost btn-sm" data-preset='{"host":"smtp.zoho.com","port":465,"enc":"ssl"}'>Zoho</button>
          <button type="button" class="btn btn-ghost btn-sm" data-preset='{"host":"mail.varan.lk","port":465,"enc":"ssl"}'>cPanel</button>
        </div>
      </div>

      <div class="field smtp-only">
        <label>SMTP Host</label>
        <input type="text" name="mail_host" value="<?= sanitize($s['host']) ?>" placeholder="smtp.gmail.com / mail.varan.lk">
      </div>
      <div class="field smtp-only">
        <label>SMTP Port</label>
        <input type="number" name="mail_port" value="<?= (int)$s['port'] ?>" placeholder="587">
      </div>
      <div class="field smtp-only">
        <label>Encryption</label>
        <select name="mail_encryption">
          <option value="tls" <?= $s['encryption'] === 'tls' ? 'selected' : '' ?>>TLS / STARTTLS (port 587)</option>
          <option value="ssl" <?= $s['encryption'] === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
          <option value="none" <?= $s['encryption'] === 'none' ? 'selected' : '' ?>>None (port 25 — not recommended)</option>
        </select>
      </div>
      <div class="field smtp-only">
        <label>SMTP Username</label>
        <input type="text" name="mail_username" value="<?= sanitize($s['username']) ?>" placeholder="info@varan.lk" autocomplete="off">
      </div>
      <div class="field smtp-only field-wide">
        <label>SMTP Password</label>
        <input type="password" name="mail_password" placeholder="<?= $s['password'] !== '' ? '•••••••• saved — leave blank to keep' : 'Enter SMTP / App password' ?>" autocomplete="new-password">
        <small class="field-hint">For Gmail, create an <strong>App Password</strong> (Google Account → Security → 2-Step Verification → App passwords) and paste it here.
        <?php if ($s['password'] !== ''): ?><label class="checkbox-inline checkbox-inline--muted" style="margin-top:6px;"><input type="checkbox" name="clear_password" value="1"> Remove saved password</label><?php endif; ?></small>
      </div>

      <div class="form-section-title field-wide"><i class="fa-solid fa-paper-plane"></i> Sender details</div>
      <div class="field">
        <label>From Email</label>
        <input type="email" name="mail_from_email" value="<?= sanitize($s['from_email']) ?>" placeholder="no-reply@varan.lk">
      </div>
      <div class="field">
        <label>From Name</label>
        <input type="text" name="mail_from_name" value="<?= sanitize($s['from_name']) ?>" placeholder="Varan.lk">
      </div>
      <div class="field">
        <label>Reply-To Email (optional)</label>
        <input type="email" name="mail_reply_to" value="<?= sanitize($s['reply_to']) ?>" placeholder="info@varan.lk">
      </div>
      <div class="field">
        <label>Admin Notification Email</label>
        <input type="email" name="mail_admin_email" value="<?= sanitize($s['admin_email']) ?>" placeholder="admin@varan.lk">
      </div>

      <div class="form-section-title field-wide"><i class="fa-solid fa-bell"></i> Automatic emails</div>
      <div class="field field-wide check-list">
        <label class="checkbox-inline"><input type="checkbox" name="mail_send_welcome" value="1" <?= $s['send_welcome'] ? 'checked' : '' ?>> Send a welcome email to new members</label>
        <label class="checkbox-inline"><input type="checkbox" name="mail_notify_member_status" value="1" <?= $s['notify_member_status'] ? 'checked' : '' ?>> Email members when their ad is approved / rejected</label>
        <label class="checkbox-inline"><input type="checkbox" name="mail_notify_admin_new_ad" value="1" <?= $s['notify_admin_new_ad'] ? 'checked' : '' ?>> Email the admin when a new ad is submitted</label>
        <label class="checkbox-inline"><input type="checkbox" name="mail_notify_admin_new_user" value="1" <?= $s['notify_admin_new_user'] ? 'checked' : '' ?>> Email the admin when a new member registers</label>
      </div>

      <div class="field field-wide">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Email Settings</button>
      </div>
    </div>
  </form>
</div>

<div>
  <div class="admin-panel">
    <div class="admin-panel-head"><h3><i class="fa-solid fa-vial-circle-check"></i> Send a test email</h3></div>
    <?php if ($testResult): ?>
      <div class="alert <?= $testResult['ok'] ? 'alert-success' : 'alert-error' ?>"><i class="fa-solid <?= $testResult['ok'] ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i> <span><?= sanitize($testResult['message']) ?></span></div>
    <?php endif; ?>
    <p class="muted-text">Save your settings first, then send a test. The test works even while the master switch is off.</p>
    <form method="post" class="admin-inline-form">
      <input type="email" name="test_to" required placeholder="your@email.com" value="<?= sanitize($_POST['test_to'] ?? $s['admin_email']) ?>">
      <button type="submit" name="send_test" value="1" class="btn btn-gold"><i class="fa-solid fa-paper-plane"></i> Send Test</button>
    </form>
  </div>

  <div class="admin-panel" style="margin-top:20px;">
    <div class="admin-panel-head"><h3><i class="fa-solid fa-shield-halved"></i> Email OTP on registration</h3></div>
    <p class="muted-text">Email OTP verification for new members is switched on/off on the <a href="<?= SITE_URL ?>/admin/otp-settings" class="admin-link">OTP &amp; Verification</a> page.</p>
    <p><span class="status-badge <?= requiresEmailOtpForRegistration() ? 'status-approved' : 'status-pending' ?>">Email OTP: <?= requiresEmailOtpForRegistration() ? 'ON' : 'OFF' ?></span></p>
  </div>

  <div class="admin-panel help-panel" style="margin-top:20px;">
    <div class="admin-panel-head"><h3><i class="fa-regular fa-lightbulb"></i> Tips</h3></div>
    <ul class="help-list">
      <li><strong>Best deliverability:</strong> use an address on your own domain (e.g. <code>no-reply@varan.lk</code>) with your hosting's SMTP.</li>
      <li><strong>Gmail:</strong> host <code>smtp.gmail.com</code>, port <code>587</code>, TLS, username = full Gmail address, password = 16-character App Password.</li>
      <li><strong>cPanel / Hostinger:</strong> create a mailbox first, then use port <code>465</code> with SSL.</li>
      <li>If codes land in Spam, add SPF &amp; DKIM records for your domain (your host can enable them).</li>
    </ul>
  </div>
</div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
