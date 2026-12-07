<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/tamil-art.php';
$pageTitle = "Browse Ads";

$filters = [
    'looking_for'    => $_GET['looking_for'] ?? '',
    'marital_status' => $_GET['marital_status'] ?? '',
    'living_country' => $_GET['living_country'] ?? '',
    'age_min'        => $_GET['age_min'] ?? '',
    'age_max'        => $_GET['age_max'] ?? '',
    'sevvai_dosham'  => $_GET['sevvai_dosham'] ?? '',
    'field_of_study' => $_GET['field_of_study'] ?? '',
    'partner_from'   => $_GET['partner_from'] ?? '',
];
$ads = getApprovedAds($filters);

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <?= artKolam('') ?>
  <div class="section-inner">
    <div class="section-eyebrow on-dark"><?= te('Admin reviewed proposals') ?></div>
    <h1 class="section-title"><?= te('Browse Matrimonial Ads') ?></h1>
    <p class="section-desc"><?= te('Every ad is reviewed by our team. Filter to find a match, then connect directly by call or WhatsApp.') ?></p>
  </div>
</section>

<div class="section-inner" style="padding:0 20px;">
  <form class="search-panel search-panel--inline" method="get">
    <div class="field">
      <label><?= te('I am looking for') ?></label>
      <select name="looking_for" class="select2-field">
        <option value=""><?= te('Any') ?></option>
        <option value="Bride" <?= $filters['looking_for'] === 'Bride' ? 'selected' : '' ?>><?= te('Bride') ?></option>
        <option value="Groom" <?= $filters['looking_for'] === 'Groom' ? 'selected' : '' ?>><?= te('Groom') ?></option>
      </select>
    </div>
    <div class="field">
      <label><?= te('Marital Status') ?></label>
      <select name="marital_status" class="select2-field">
        <option value=""><?= te('Any') ?></option>
        <?php foreach (optionsMaritalStatus() as $ms): ?>
          <option value="<?= sanitize($ms) ?>" <?= $filters['marital_status'] === $ms ? 'selected' : '' ?>><?= te($ms) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label><?= te('Living Country') ?></label>
      <select name="living_country" class="select2-field">
        <option value=""><?= te('Any') ?></option>
        <?php foreach (array_keys(optionsCountries()) as $c): ?>
          <option value="<?= sanitize($c) ?>" <?= $filters['living_country'] === $c ? 'selected' : '' ?>><?= te($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label><?= te('Min Age') ?></label>
      <input type="number" name="age_min" min="18" max="90" value="<?= sanitize($filters['age_min']) ?>" placeholder="18">
    </div>
    <div class="field">
      <label><?= te('Max Age') ?></label>
      <input type="number" name="age_max" min="18" max="90" value="<?= sanitize($filters['age_max']) ?>" placeholder="60">
    </div>
    <div class="field field-small">
      <label><?= te('Sevvai Dosham') ?></label>
      <select name="sevvai_dosham" class="select2-field select2-field--small">
        <option value=""><?= te('Any') ?></option>
        <?php foreach (optionsSevvaiDosham() as $sd): ?>
          <option value="<?= sanitize($sd) ?>" <?= $filters['sevvai_dosham'] === $sd ? 'selected' : '' ?>><?= te($sd) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field-small">
      <label><?= te('Field of Study') ?></label>
      <select name="field_of_study" class="select2-field select2-field--small">
        <option value=""><?= te('Any') ?></option>
        <?php foreach (optionsFieldOfStudy() as $fs): ?>
          <option value="<?= sanitize($fs) ?>" <?= $filters['field_of_study'] === $fs ? 'selected' : '' ?>><?= te($fs) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field-small">
      <label><?= te('Partner From') ?></label>
      <select name="partner_from" class="select2-field select2-field--small">
        <option value=""><?= te('Any') ?></option>
        <?php foreach (optionsPartnerFrom() as $pf): ?>
          <option value="<?= sanitize($pf) ?>" <?= $filters['partner_from'] === $pf ? 'selected' : '' ?>><?= te($pf) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="search-btn" type="submit"><i class="fa-solid fa-filter"></i> <?= te('Filter') ?></button>
  </form>
</div>

<section class="profiles" style="padding-top:40px;">
  <div class="section-inner">
    <p class="results-count"><i class="fa-solid fa-heart" style="color:var(--red)"></i> <?= t('{n} ads found', ['n' => '<strong>' . count($ads) . '</strong>']) ?></p>
    <div class="profiles-grid profiles-grid--wide">
      <?php if (empty($ads)): ?>
        <div class="empty-note"><i class="fa-regular fa-face-smile"></i> <?= te('No ads match your search.') ?> <a href="<?= SITE_URL ?>/register"><?= te('Register and publish your own ad') ?></a> <?= te('or try different filters.') ?></div>
      <?php else: foreach ($ads as $ad): $age = calculateAge($ad['dob']); ?>
        <a class="profile-card reveal" href="<?= SITE_URL ?>/view-ad?id=<?= (int)$ad['id'] ?>">
          <div class="profile-photo">
            <img src="<?= sanitize(adAvatarUrl($ad['looking_for'])) ?>" alt="<?= te(adAdvertiserLabel($ad['looking_for'])) ?>" loading="lazy">
            <span class="verified-tag"><i class="fa-solid fa-circle-check"></i> <?= te('Approved') ?></span>
            <span class="gender-tag"><?= te('Seeking a ' . $ad['looking_for']) ?></span>
          </div>
          <div class="profile-info">
            <span class="ad-no-chip"><?= sanitize($ad['ad_no'] ?: formatAdNo($ad['id'])) ?></span>
            <h4><?= te(adAdvertiserLabel($ad['looking_for'])) ?> · <?= te('{n} yrs', ['n' => (int)$age]) ?></h4>
            <p><i class="fa-solid fa-graduation-cap"></i> <?= $ad['education'] ? te($ad['education']) : te('Education N/A') ?></p>
            <p><i class="fa-solid fa-location-dot"></i> <?= te($ad['living_country']) ?></p>
            <span class="btn btn-ghost btn-sm btn-block"><?= te('View Ad') ?> <i class="fa-solid fa-arrow-right"></i></span>
          </div>
        </a>
      <?php endforeach; endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
