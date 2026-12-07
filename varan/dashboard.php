<?php
require_once __DIR__ . '/functions.php';
requireUser();

$pageTitle = "My Ad Panel";
$user = currentUser();
$myAds = getAdsByUser($_SESSION['user_id']);
$initials = mb_strtoupper(mb_substr($user['first_name'] ?? '', 0, 1) . mb_substr($user['last_name'] ?? '', 0, 1));

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <div class="section-eyebrow on-dark"><?= te('My account') ?></div>
    <h1 class="section-title"><?= te('My Ad Panel') ?></h1>
    <p class="section-desc"><?= te('Welcome, {name}. Manage your matrimonial ads and track their approval status here.', ['name' => $user['first_name'] ?? '']) ?></p>
  </div>
</section>

<section class="dashboard-section">
  <div class="section-inner">

    <div class="dashboard-toolbar">
      <div class="dashboard-account">
        <div class="dashboard-avatar"><?= sanitize($initials ?: '♥') ?></div>
        <div>
          <strong><?= sanitize(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
          <span><?= te('On behalf of') ?>: <?= te($user['on_behalf'] ?? '') ?> &middot; <i class="fa-solid fa-phone"></i> <?= sanitize($user['phone'] ?? '') ?><?php if (!empty($user['email'])): ?> &middot; <i class="fa-regular fa-envelope"></i> <?= sanitize($user['email']) ?><?php endif; ?></span>
          <div class="verify-chips">
            <span class="verify-chip <?= !empty($user['phone_verified']) ? 'ok' : '' ?>"><i class="fa-solid <?= !empty($user['phone_verified']) ? 'fa-circle-check' : 'fa-mobile-screen' ?>"></i> <?= !empty($user['phone_verified']) ? te('Mobile verified') : te('Mobile not verified') ?></span>
            <?php if (!empty($user['email_verified'])): ?>
              <span class="verify-chip ok"><i class="fa-solid fa-circle-check"></i> <?= te('Email verified') ?></span>
            <?php else: ?>
              <span class="verify-chip warn"><i class="fa-regular fa-envelope"></i> <?= empty($user['email']) ? te('No email added') : te('Email not verified') ?>
                <?php if (isEmailEnabled()): ?> · <a href="<?= SITE_URL ?>/verify-email"><?= te('Verify now') ?></a><?php endif; ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <a href="<?= SITE_URL ?>/post-ad" class="btn btn-primary btn-shine"><i class="fa-solid fa-bullhorn"></i> <?= te('Publish New Ad') ?></a>
    </div>

    <?php if (empty($myAds)): ?>
      <div class="dashboard-empty reveal">
        <i class="fa-solid fa-heart-circle-plus"></i>
        <h3><?= te("You haven't published an ad yet") ?></h3>
        <p><?= te('Create your matrimonial ad now — it takes a few minutes and your details are reviewed by our team before going live.') ?></p>
        <a href="<?= SITE_URL ?>/post-ad" class="btn btn-primary"><i class="fa-solid fa-plus"></i> <?= te('Publish Your First Ad') ?></a>
      </div>
    <?php else: ?>
      <div class="ad-list">
        <?php foreach ($myAds as $ad): $age = calculateAge($ad['dob']); ?>
          <div class="ad-list-item reveal">
            <div class="ad-list-main">
              <span class="ad-no-badge"><?= sanitize($ad['ad_no'] ?: formatAdNo($ad['id'])) ?></span>
              <h4><?= te('Seeking a ' . $ad['looking_for']) ?> &middot; <?= te(adAdvertiserLabel($ad['looking_for'])) ?>, <?= te('{n} yrs', ['n' => (int)$age]) ?></h4>
              <p><?= $ad['education'] ? te($ad['education']) : '—' ?> &middot; <?= $ad['career_designation'] ? te($ad['career_designation']) : '—' ?> &middot; <?= te($ad['living_country']) ?></p>
              <span class="ad-date"><i class="fa-regular fa-calendar"></i> <?= te('Submitted') ?> <?= date('d M Y', strtotime($ad['created_at'])) ?></span>
            </div>
            <div class="ad-list-side">
              <span class="status-badge status-<?= sanitize($ad['status']) ?>"><?= te(ucfirst($ad['status'])) ?></span>
              <?php if ($ad['status'] === 'approved'): ?>
                <a href="<?= SITE_URL ?>/view-ad?id=<?= (int)$ad['id'] ?>" class="btn btn-ghost btn-sm"><i class="fa-regular fa-eye"></i> <?= te('View Public Ad') ?></a>
              <?php elseif ($ad['status'] === 'pending'): ?>
                <span class="muted-text"><i class="fa-regular fa-clock"></i> <?= te('Awaiting review') ?></span>
              <?php else: ?>
                <a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> <?= te('Contact Support') ?></a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
