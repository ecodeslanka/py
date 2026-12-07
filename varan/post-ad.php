<?php
require_once __DIR__ . '/functions.php';
requireUser();

$pageTitle = "Post an Ad";
$errors = [];
$user = currentUser();

$values = [];
$contact = ['receive_call' => 0, 'call_country_code' => '94', 'call_phone' => $user['phone'] ?? '',
            'receive_whatsapp' => 0, 'whatsapp_same_as_call' => 0, 'whatsapp_country_code' => '94', 'whatsapp_phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = adCollectInput(false);
    $contactIn = adCollectContact();
    $values = $input['values'];
    $contact = $contactIn['cols'];
    $errors = array_merge($input['errors'], $contactIn['errors']);

    $files = [];
    if (empty($errors)) {
        $up = adHandleUploads();
        $files = $up['files'];
        $errors = array_merge($errors, $up['errors']);
    }

    if (empty($errors)) {
        try {
            $cols = adBuildColumns($input, $files);
            $cols = array_merge(['user_id' => (int)$_SESSION['user_id']], $cols, $contact, ['status' => 'pending']);
            $adId = adSaveRow($cols);

            $adNo = formatAdNo($adId);
            $upd = db()->prepare('UPDATE ads SET ad_no = ? WHERE id = ?');
            $upd->bind_param('si', $adNo, $adId);
            $upd->execute();

            // Email the admin about the new ad (if enabled in Admin -> Email Settings).
            $freshForMail = getAdById($adId);
            if ($freshForMail) {
                sendAdminNewAdEmail($freshForMail, currentUser() ?: []);
            }

            if (requiresOtpForPostAd()) {
                $freshAd = getAdById($adId);
                $otpMobile = getAdOtpMobile($freshAd);
                if ($otpMobile !== null) {
                    createAndSendOtp($otpMobile, 'post_ad:' . $adId);
                    redirect('ad-verify-otp?id=' . $adId);
                }
            }
            redirect('ad-submitted?id=' . $adId);
        } catch (Throwable $e) {
            error_log('post-ad save failed: ' . $e->getMessage());
            $errors[] = t('Something went wrong while saving your ad. Please try again.');
        }
    }
}


require_once __DIR__ . '/includes/otp-ui.php';

include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap reveal">
    <?php renderStepper(3); ?>
    <div class="section-head">
      <div class="section-eyebrow"><?= te('Ad Application Form') ?></div>
      <h2 class="section-title"><?= te('Publish Your Matrimonial Ad') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-ring"></i><span></span></div>
      <p class="section-desc"><?= te('Fill in the details below. Your ad will be reviewed by our team and given a unique Ad No before it goes live.') ?></p>
      <p class="section-desc" style="font-size:14px;"><i class="fa-solid fa-user-shield" style="color:var(--gold)"></i> <?= te('Names, addresses, workplace and family names are seen only by our team — they are never shown on the public ad.') ?></p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
        <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form class="reg-form" method="post" enctype="multipart/form-data" novalidate>
      <div class="form-grid">
<?php $ctx = 'site'; include __DIR__ . '/includes/ad-form-body.php'; ?>

        <div class="field field-wide">
          <button type="submit" class="btn btn-primary btn-block btn-lg btn-shine"><i class="fa-solid fa-paper-plane"></i> <?= te('Submit Ad for Approval') ?></button>
        </div>

      </div>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
