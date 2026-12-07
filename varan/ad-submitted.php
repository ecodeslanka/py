<?php
require_once __DIR__ . '/functions.php';
requireUser();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ad = $id ? getAdById($id) : null;

// Only the ad's own owner may see this confirmation page
if (!$ad || (int)$ad['user_id'] !== (int)$_SESSION['user_id']) {
    redirect('dashboard');
}

$pageTitle = "Ad Submitted";
$adNo = $ad['ad_no'] ?: formatAdNo($ad['id']);
$channels = [];
if ($ad['receive_call']) $channels[] = t('call');
if ($ad['receive_whatsapp']) $channels[] = t('WhatsApp');
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap reveal" style="text-align:center;">
    <div class="success-icon"><i class="fa-solid fa-check"></i></div>
    <h2 class="section-title"><?= te('Your ad has been submitted!') ?></h2>
    <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-heart"></i><span></span></div>

    <div class="ad-no-display">
      <span><?= te('Your Ad Number') ?></span>
      <strong><?= sanitize($adNo) ?></strong>
    </div>

    <p class="section-desc">
      <?= te('This ad now goes to our admin team for approval. Once approved it will appear on Browse Ads and other members can reach you by {channels}, exactly as you set up.', ['channels' => implode(' & ', $channels)]) ?>
      <?php if (isEmailEnabled() && !empty(currentUser()['email'])): ?><br><strong><?= te('We will email you as soon as it is live.') ?></strong><?php endif; ?>
    </p>

    <div class="approval-steps">
      <div class="approval-step">
        <div class="approval-step-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div><strong><?= te('Submitted') ?></strong><span><?= te('Your ad {no} has been received', ['no' => $adNo]) ?></span></div>
      </div>
      <div class="approval-step approval-step--active">
        <div class="approval-step-icon"><i class="fa-regular fa-clock"></i></div>
        <div><strong><?= te('Under Review') ?></strong><span><?= te('Our team is verifying the details') ?></span></div>
      </div>
      <div class="approval-step approval-step--pending">
        <div class="approval-step-icon"><i class="fa-solid fa-bullhorn"></i></div>
        <div><strong><?= te('Published') ?></strong><span><?= te('Your ad goes live on the site') ?></span></div>
      </div>
    </div>

    <p class="muted-text"><?= te('Need help? Contact us quoting your Ad No:') ?>
      <a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a> ·
      <a href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>"><?= sanitize(SUPPORT_EMAIL) ?></a>
    </p>

    <div class="hero-ctas" style="justify-content:center; margin-top:18px;">
      <a href="<?= SITE_URL ?>/dashboard" class="btn btn-primary"><i class="fa-solid fa-gauge"></i> <?= te('Go to My Ad Panel') ?></a>
      <a href="<?= SITE_URL ?>/ads" class="btn btn-ghost"><?= te('Browse Other Ads') ?></a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
