<?php
/**
 * verify-email.php — lets a logged-in member add / change and verify
 * their email address (useful for members who registered before email
 * was added, or who skipped verification).
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/otp-ui.php';
requireUser();

$pageTitle = "Verify Email";
$user = currentUser();
$errors = [];
$pendingEmail = $_SESSION['email_change'] ?? null;

if (!isEmailEnabled()) {
    setFlash('error', t('Email verification is not available right now. Please contact support.'));
    redirect('dashboard');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    unset($_SESSION['email_change']);
    redirect('verify-email');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_code'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('Please enter a valid email address.');
    } elseif (emailTaken($email, (int)$user['id'])) {
        $errors[] = t('This email address is already registered. Please log in or use another email.');
    } elseif (otpCooldownRemaining('verify_email') > 0) {
        $errors[] = t('Please wait a moment before requesting another code.');
    } else {
        createAndSendEmailOtp($email, 'verify_email:' . (int)$user['id']);
        otpMarkSent('verify_email');
        $_SESSION['email_change'] = ['email' => $email, 'attempts' => 0];
        setFlash('success', t('A new verification code has been sent to your email.'));
        redirect('verify-email');
    }
}

if ($pendingEmail && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
    if (otpCooldownRemaining('verify_email') === 0) {
        createAndSendEmailOtp($pendingEmail['email'], 'verify_email:' . (int)$user['id']);
        otpMarkSent('verify_email');
        setFlash('success', t('A new verification code has been sent to your email.'));
    }
    redirect('verify-email');
}

if ($pendingEmail && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    if (verifyOtpCode($pendingEmail['email'], 'verify_email:' . (int)$user['id'], $_POST['otp'] ?? '')) {
        if (emailTaken($pendingEmail['email'], (int)$user['id'])) {
            $errors[] = t('This email address is already registered. Please log in or use another email.');
        } else {
            $stmt = db()->prepare('UPDATE users SET email = ?, email_verified = 1 WHERE id = ?');
            $stmt->bind_param('si', $pendingEmail['email'], $user['id']);
            $stmt->execute();
            unset($_SESSION['email_change']);
            setFlash('success', t('Your email address has been verified.'));
            redirect('dashboard');
        }
    } else {
        $pendingEmail['attempts']++;
        $_SESSION['email_change'] = $pendingEmail;
        if ($pendingEmail['attempts'] >= 5) {
            unset($_SESSION['email_change']);
            setFlash('error', t('Too many incorrect attempts. Please start again.'));
            redirect('verify-email');
        }
        $errors[] = t('That code is incorrect or has expired.');
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="form-page">
  <div class="form-wrap form-wrap--narrow reveal">
    <div class="section-head">
      <div class="section-eyebrow"><?= te('My account') ?></div>
      <h2 class="section-title"><?= te('Verify your email') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-envelope"></i><span></span></div>
    </div>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
        <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <form class="reg-form" method="post" novalidate>
      <div class="form-grid">
      <?php if (!$pendingEmail): ?>
        <div class="field field-wide">
          <label><?= te('Email Address') ?></label>
          <div class="input-icon"><i class="fa-regular fa-envelope"></i><input type="email" name="email" required value="<?= sanitize($user['email'] ?? '') ?>" placeholder="name@gmail.com"></div>
        </div>
        <div class="field field-wide"><button type="submit" name="send_code" value="1" class="btn btn-primary btn-block"><i class="fa-solid fa-paper-plane"></i> <?= te('Send Verification Code') ?></button></div>
      <?php else: ?>
        <?php renderOtpBlock('otp', 'fa-solid fa-envelope-open-text', t('Email verification'),
            te('Code sent to') . ' <strong>' . sanitize(maskEmail($pendingEmail['email'])) . '</strong>', false, 'resend', otpCooldownRemaining('verify_email')); ?>
        <div class="field field-wide"><button type="submit" name="verify" value="1" class="btn btn-primary btn-block"><i class="fa-solid fa-check"></i> <?= te('Verify Email') ?></button></div>
        <div class="field field-wide" style="text-align:center;"><button type="submit" name="cancel" value="1" class="btn btn-ghost btn-sm"><?= te('Use a different email') ?></button></div>
      <?php endif; ?>
        <div class="field field-wide" style="text-align:center;"><a class="muted-text" href="<?= SITE_URL ?>/dashboard"><i class="fa-solid fa-arrow-left"></i> <?= te('Back to My Ad Panel') ?></a></div>
      </div>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
