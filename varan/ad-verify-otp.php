<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/otp-ui.php';
requireUser();

$pageTitle = "Verify Your Ad";
$errors = [];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ad = $id ? getAdById($id) : null;

// Only the owner can verify their own ad.
if (!$ad || (int)$ad['user_id'] !== (int)$_SESSION['user_id']) {
    header('HTTP/1.0 404 Not Found');
    $pageTitle = "Ad Not Found";
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="form-page">
      <div class="form-wrap form-wrap--narrow" style="text-align:center;">
        <h2 class="section-title"><?= te('Ad not found') ?></h2>
        <a href="<?= SITE_URL ?>/dashboard" class="btn btn-primary"><?= te('Go to My Ad Panel') ?></a>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Already verified, or OTP for ads switched off -> straight to confirmation.
if (!empty($ad['otp_verified']) || !requiresOtpForPostAd()) {
    redirect('ad-submitted?id=' . $id);
}

$otpMobile = getAdOtpMobile($ad);
if ($otpMobile === null) {
    redirect('ad-submitted?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_otp'])) {
    if (otpCooldownRemaining('ad_' . $id) === 0) {
        createAndSendOtp($otpMobile, 'post_ad:' . $id);
        otpMarkSent('ad_' . $id);
        setFlash('success', t('A new verification code has been sent to your phone.'));
    }
    redirect('ad-verify-otp?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    if (verifyOtpCode($otpMobile, 'post_ad:' . $id, $_POST['otp'] ?? '')) {
        $stmt = db()->prepare('UPDATE ads SET otp_verified = 1 WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        redirect('ad-submitted?id=' . $id);
    } else {
        $errors[] = t('That verification code is incorrect or has expired. Please try again or request a new code.');
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap form-wrap--narrow reveal">
    <div class="section-head">
      <div class="section-eyebrow"><?= te('One last step') ?></div>
      <h2 class="section-title"><?= te('Verify Your Phone Number') ?></h2>
      <p class="section-desc"><?= te('Enter the 6-digit SMS code to confirm your ad and send it for admin review.') ?></p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
        <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form class="reg-form" method="post" novalidate>
      <div class="form-grid">
        <?php renderOtpBlock('otp', 'fa-solid fa-mobile-screen-button', t('SMS verification'),
            te('Code sent to') . ' <strong>+94 ' . sanitize($otpMobile) . '</strong>', false, 'resend_otp', otpCooldownRemaining('ad_' . $id)); ?>
        <div class="field field-wide">
          <button type="submit" name="verify_otp" value="1" class="btn btn-primary btn-block btn-lg"><i class="fa-solid fa-check"></i> <?= te('Verify Ad') ?></button>
        </div>
      </div>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
