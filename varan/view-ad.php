<?php
require_once __DIR__ . '/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ad = $id ? getAdById($id) : null;

if (!$ad || $ad['status'] !== 'approved') {
    header('HTTP/1.0 404 Not Found');
    $pageTitle = "Ad Not Found";
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="form-page">
      <div class="form-wrap form-wrap--narrow" style="text-align:center;">
        <div class="success-icon" style="background:var(--grad-red);"><i class="fa-solid fa-heart-crack"></i></div>
        <h2 class="section-title"><?= te('Ad not found') ?></h2>
        <p class="section-desc"><?= te('This ad may have been removed, or is still awaiting approval.') ?></p><br>
        <a href="<?= SITE_URL ?>/ads" class="btn btn-primary"><?= te('Browse Other Ads') ?></a>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$adNo = $ad['ad_no'] ?: formatAdNo($ad['id']);
$pageTitle = $adNo;
$age = calculateAge($ad['dob']);

recordAdView($ad['id']);

$needText = t('Seeking a ' . $ad['looking_for']);
$loggedIn = isUserLoggedIn();
// Real photo for logged-in members only; everyone else sees the bride / groom avatar.
$adPhoto = ($loggedIn && !empty($ad['profile_photo'])) ? PHOTO_URL . rawurlencode($ad['profile_photo']) : adAvatarUrl($ad['looking_for']);

$viewer = $loggedIn ? currentUser() : null;
$currentPath = 'view-ad?id=' . (int)$ad['id'];

/** Show a translated value or a dash. */
$val = function ($v) { return ($v !== null && $v !== '') ? te($v) : '—'; };

include __DIR__ . '/includes/header.php';
?>

<section class="profile-detail">
  <div class="section-inner profile-detail-grid">
    <div class="profile-detail-photo reveal">
      <div class="profile-photo-placeholder">
        <img src="<?= sanitize($adPhoto) ?>" alt="<?= sanitize($needText) ?>">
      </div>
      <?php if (!$loggedIn && !empty($ad['profile_photo'])): ?>
        <small class="pf-photo-locked"><i class="fa-solid fa-lock"></i> <?= te('Login to see the photo') ?></small>
      <?php endif; ?>
      <span class="verified-tag verified-tag--static"><i class="fa-solid fa-circle-check"></i> <?= te('Approved Ad') ?></span>
      <span class="ad-no-display ad-no-display--compact">
        <span><?= te('Ad No') ?></span>
        <strong><?= sanitize($adNo) ?></strong>
      </span>
    </div>

    <div class="profile-detail-info reveal">
      <h1><?= sanitize($needText) ?></h1>
      <p class="profile-sub"><i class="fa-solid fa-briefcase" style="color:var(--gold)"></i> <?= $ad['career_designation'] ? te($ad['career_designation']) : $val($ad['education']) ?> &middot; <i class="fa-solid fa-location-dot" style="color:var(--gold)"></i> <?= $ad['living_place'] ? sanitize($ad['living_place']) : te($ad['living_country']) ?></p>

      <div class="profile-detail-table">
        <div><span><?= te('Looking For') ?></span><strong><?= te($ad['looking_for']) ?></strong></div>
        <div><span><?= te('Age') ?></span><strong><?= te('{n} years', ['n' => (int)$age]) ?></strong></div>
      </div>

      <?php renderAdDetails($ad, $loggedIn ? 'members' : 'public'); ?>

      <?php if (!$loggedIn): ?>
        <p class="pf-members-note"><i class="fa-solid fa-lock"></i> <?= te('More details (photo, birth time, habits and health) are shown to logged-in members.') ?></p>
      <?php endif; ?>

      <?php if (!empty($ad['birth_horoscope']) || !empty($ad['navamsam_horoscope'])): ?>
        <div class="profile-about">
          <h4><i class="fa-solid fa-scroll"></i> <?= te('Horoscope') ?></h4>
          <div class="horoscope-links">
            <?php if (!empty($ad['birth_horoscope'])): ?>
              <button type="button" class="btn btn-ghost btn-sm js-horoscope-btn" data-src="<?= sanitize(HOROSCOPE_URL . rawurlencode($ad['birth_horoscope'])) ?>" data-label="<?= te('Horoscope Chart') ?>">
                <i class="fa-solid fa-scroll"></i> <?= te('Horoscope Chart') ?>
              </button>
            <?php endif; ?>
            <?php if (!empty($ad['navamsam_horoscope'])): ?>
              <button type="button" class="btn btn-ghost btn-sm js-horoscope-btn" data-src="<?= sanitize(HOROSCOPE_URL . rawurlencode($ad['navamsam_horoscope'])) ?>" data-label="<?= te('Navamsam Horoscope') ?>">
                <i class="fa-solid fa-scroll"></i> <?= te('Navamsam Horoscope') ?>
              </button>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="profile-contact-box">
        <p><i class="fa-solid fa-shield-heart" style="color:var(--red)"></i> <?= t('Quote Ad No {no} when you get in touch.', ['no' => '<strong>' . sanitize($adNo) . '</strong>']) ?></p>

        <?php if ($loggedIn): ?>
          <p class="login-status-note"><i class="fa-solid fa-circle-check"></i> <?= te('Logged in as {name} — contact details unlocked below.', ['name' => $viewer['first_name'] ?? 'Member']) ?></p>
          <div class="contact-buttons">
            <?php if (!empty($ad['receive_call']) && !empty($ad['call_phone'])): ?>
              <a href="<?= telLink($ad['call_country_code'], $ad['call_phone']) ?>" class="btn btn-primary"><i class="fa-solid fa-phone"></i> <?= te('Call Now') ?></a>
            <?php endif; ?>
            <?php if (!empty($ad['receive_whatsapp']) && !empty($ad['whatsapp_phone'])): ?>
              <a href="<?= whatsappLink(fullPhoneE164($ad['whatsapp_country_code'], $ad['whatsapp_phone']), $adNo) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp"><i class="fa-brands fa-whatsapp"></i> <?= te('Connect on WhatsApp') ?></a>
            <?php endif; ?>
            <?php if (empty($ad['receive_call']) && empty($ad['receive_whatsapp'])): ?>
              <p class="muted-text"><?= te('The advertiser has not enabled direct contact for this ad. Please contact {site} support quoting the Ad No above.', ['site' => SITE_NAME]) ?></p>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <p class="login-status-note login-status-note--out"><i class="fa-solid fa-circle-info"></i> <?= te('You are not logged in.') ?></p>
          <div class="contact-locked">
            <i class="fa-solid fa-lock contact-locked-icon"></i>
            <p><?= te('Login or register free to view call & WhatsApp contact details for this ad.') ?></p>
            <div class="contact-buttons">
              <a href="<?= SITE_URL ?>/login?redirect=<?= rawurlencode($currentPath) ?>" class="btn btn-primary"><i class="fa-solid fa-right-to-bracket"></i> <?= te('Login') ?></a>
              <a href="<?= SITE_URL ?>/register?redirect=<?= rawurlencode($currentPath) ?>" class="btn btn-ghost"><i class="fa-solid fa-user-plus"></i> <?= te('Register') ?></a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<div class="modal-overlay" id="horoscopeModal" aria-hidden="true">
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="horoscopeModalTitle">
    <button type="button" class="modal-close" id="horoscopeModalClose" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    <h4 id="horoscopeModalTitle" class="modal-title"><i class="fa-solid fa-scroll"></i> <span id="horoscopeModalLabel"><?= te('Horoscope') ?></span></h4>
    <div class="modal-body"><img src="" id="horoscopeModalImg" alt="Horoscope"></div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
