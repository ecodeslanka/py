<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/otp-ui.php';

if (isUserLoggedIn()) {
    redirect('dashboard');
}

$pageTitle = "Forgot Password";
$errors = [];
$reset = $_SESSION['pw_reset'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_over'])) {
    unset($_SESSION['pw_reset']);
    redirect('forgot-password');
}

/* ---------- Step 1: find the account and send a code ---------- */
if (!$reset && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_account'])) {
    $identifier = trim($_POST['identifier'] ?? '');
    $nic = normalizeNIC($identifier);
    $phoneDigits = preg_replace('/\D/', '', $identifier);
    $email = strtolower($identifier);

    $stmt = db()->prepare('SELECT * FROM users WHERE nic = ? OR (phone <> \'\' AND phone = ?) OR (email IS NOT NULL AND email = ?) LIMIT 1');
    $stmt->bind_param('sss', $nic, $phoneDigits, $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Same message whether or not the account exists, so this page can't be
    // used to discover who is registered.
    $generic = t('If an account matches, a reset code has been sent to its registered email or mobile.');

    if (otpCooldownRemaining('pw_reset') > 0) {
        $errors[] = t('Please wait a moment before requesting another code.');
    } elseif ($user) {
        $channel = null; $target = null;
        if (!empty($user['email']) && isEmailEnabled()) {
            $channel = 'email'; $target = strtolower($user['email']);
        } elseif (isSmsGatewayEnabled() && ($m = toEsmsMsisdn('94', $user['phone'])) !== null) {
            $channel = 'sms'; $target = $m;
        }
        if ($channel === null) {
            $errors[] = t('Online password reset is not available for this account. Please call or WhatsApp us on {phone} and we will help you.', ['phone' => SUPPORT_PHONE_DISPLAY]);
        } else {
            if ($channel === 'email') {
                createAndSendEmailOtp($target, 'pw_reset');
            } else {
                createAndSendOtp($target, 'pw_reset');
            }
            otpMarkSent('pw_reset');
            $_SESSION['pw_reset'] = ['user_id' => (int)$user['id'], 'channel' => $channel, 'target' => $target, 'attempts' => 0];
            setFlash('success', $generic);
            redirect('forgot-password');
        }
    } else {
        otpMarkSent('pw_reset');
        setFlash('success', $generic);
        redirect('forgot-password');
    }
}

/* ---------- Step 2: verify code + set new password ---------- */
if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
    if (otpCooldownRemaining('pw_reset') === 0) {
        $reset['channel'] === 'email' ? createAndSendEmailOtp($reset['target'], 'pw_reset') : createAndSendOtp($reset['target'], 'pw_reset');
        otpMarkSent('pw_reset');
        setFlash('success', t('A new code has been sent.'));
    }
    redirect('forgot-password');
}

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['confirm_password'] ?? '';
    if (strlen($pw) < 6) {
        $errors[] = t('Password must be at least 6 characters.');
    } elseif ($pw !== $pw2) {
        $errors[] = t('Passwords do not match.');
    } elseif (!verifyOtpCode($reset['target'], 'pw_reset', $_POST['otp'] ?? '')) {
        $reset['attempts']++;
        $_SESSION['pw_reset'] = $reset;
        if ($reset['attempts'] >= 5) {
            unset($_SESSION['pw_reset']);
            setFlash('error', t('Too many incorrect attempts. Please start again.'));
            redirect('forgot-password');
        }
        $errors[] = t('That code is incorrect or has expired.');
    } else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $col = $reset['channel'] === 'email' ? 'email_verified' : 'phone_verified';
        $stmt = db()->prepare("UPDATE users SET password = ?, $col = 1 WHERE id = ?");
        $stmt->bind_param('si', $hash, $reset['user_id']);
        $stmt->execute();
        unset($_SESSION['pw_reset']);
        setFlash('success', t('Your password has been changed. Please log in with your new password.'));
        redirect('login');
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="form-page">
  <div class="form-wrap form-wrap--narrow reveal">
    <div class="section-head">
      <div class="section-eyebrow"><?= te('Account help') ?></div>
      <h2 class="section-title"><?= te('Reset your password') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-key"></i><span></span></div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
        <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form class="reg-form" method="post" novalidate>
      <div class="form-grid">
      <?php if (!$reset): ?>
        <div class="field field-wide">
          <label><?= te('NIC, Mobile Number or Email') ?></label>
          <div class="input-icon"><i class="fa-regular fa-user"></i><input type="text" name="identifier" required autofocus placeholder="991234567V / 0771234567 / name@gmail.com"></div>
          <small class="field-hint"><?= te('We will send a one-time code to the email (or mobile) on your account.') ?></small>
        </div>
        <div class="field field-wide">
          <button type="submit" name="find_account" value="1" class="btn btn-primary btn-block btn-lg"><i class="fa-solid fa-paper-plane"></i> <?= te('Send Reset Code') ?></button>
        </div>
      <?php else: ?>
        <?php renderOtpBlock('otp', $reset['channel'] === 'email' ? 'fa-solid fa-envelope-open-text' : 'fa-solid fa-mobile-screen-button',
            $reset['channel'] === 'email' ? t('Email verification') : t('SMS verification'),
            te('Code sent to') . ' <strong>' . sanitize($reset['channel'] === 'email' ? maskEmail($reset['target']) : '+94 ***' . substr($reset['target'], -3)) . '</strong>',
            false, 'resend', otpCooldownRemaining('pw_reset')); ?>
        <div class="field">
          <label><?= te('New Password') ?></label>
          <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="password" id="pwInput" minlength="6" autocomplete="new-password"><button type="button" class="pw-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
          <div class="pw-meter"><span id="pwMeter"></span></div><small class="field-hint" id="pwLabel"></small>
        </div>
        <div class="field">
          <label><?= te('Confirm Password') ?></label>
          <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="confirm_password" minlength="6" autocomplete="new-password"></div>
        </div>
        <div class="field field-wide">
          <button type="submit" name="reset_password" value="1" class="btn btn-primary btn-block btn-lg"><i class="fa-solid fa-check"></i> <?= te('Change Password') ?></button>
        </div>
        <div class="field field-wide" style="text-align:center;">
          <button type="submit" name="start_over" value="1" class="btn btn-ghost btn-sm" formnovalidate><i class="fa-solid fa-arrow-left"></i> <?= te('Start over') ?></button>
        </div>
      <?php endif; ?>
        <div class="field field-wide" style="text-align:center;">
          <span class="muted-text"><?= te('Remembered it?') ?> <a href="<?= SITE_URL ?>/login"><?= te('Login here') ?></a></span>
        </div>
      </div>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
