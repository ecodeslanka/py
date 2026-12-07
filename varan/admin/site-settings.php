<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$pageTitle = "Site & Contact Settings";
$active = 'site-settings';
$saved = false;
$errors = [];

$fields = [
    'contact_phone'    => ['Contact Phone (shown on site)', 'text', DEFAULT_SUPPORT_PHONE_LOCAL, 'fa-solid fa-phone'],
    'contact_whatsapp' => ['WhatsApp Number', 'text', DEFAULT_SUPPORT_PHONE_LOCAL, 'fa-brands fa-whatsapp'],
    'contact_email'    => ['Contact Email', 'email', DEFAULT_SUPPORT_EMAIL, 'fa-regular fa-envelope'],
    'contact_address'  => ['Address / Area', 'text', 'Jaffna & Colombo, Sri Lanka', 'fa-solid fa-location-dot'],
    'contact_hours'    => ['Office Hours', 'text', 'Mon – Sat, 8.00 AM – 8.00 PM', 'fa-regular fa-clock'],
    'social_facebook'  => ['Facebook Page URL', 'url', '', 'fa-brands fa-facebook'],
    'social_instagram' => ['Instagram URL', 'url', '', 'fa-brands fa-instagram'],
    'social_youtube'   => ['YouTube URL', 'url', '', 'fa-brands fa-youtube'],
    'social_tiktok'    => ['TikTok URL', 'url', '', 'fa-brands fa-tiktok'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pairs = [];
    foreach ($fields as $key => $f) {
        $v = trim($_POST[$key] ?? '');
        if ($v !== '' && $f[1] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = $f[0] . ' is not a valid email.';
        if ($v !== '' && $f[1] === 'url' && !preg_match('~^https?://~i', $v)) $errors[] = $f[0] . ' must start with https://';
        if (in_array($key, ['contact_phone', 'contact_whatsapp'], true) && $v !== '' && strlen(preg_replace('/\D/', '', $v)) < 9) $errors[] = $f[0] . ' looks too short.';
        $pairs[$key] = $v;
    }
    if (empty($errors)) {
        setSettings($pairs);
        $saved = true;
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<form method="post" class="admin-panel">
  <div class="admin-panel-head"><h3><i class="fa-solid fa-address-card"></i> Contact details &amp; social links</h3></div>
  <?php if ($saved): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Saved. Changes appear across the website immediately.</div><?php endif; ?>
  <?php if (!empty($errors)): ?><div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <p class="muted-text" style="margin-top:-6px;">Shown in the top bar, footer, contact section, WhatsApp button and in every email. Leave a social link empty to hide its icon.</p>

  <div class="admin-form-grid">
    <?php foreach ($fields as $key => $f): ?>
      <div class="field">
        <label><i class="<?= $f[3] ?>"></i> <?= sanitize($f[0]) ?></label>
        <input type="<?= $f[1] === 'url' ? 'url' : $f[1] ?>" name="<?= $key ?>" value="<?= sanitize($_POST[$key] ?? getSetting($key, $f[2])) ?>" placeholder="<?= sanitize($f[2]) ?>">
      </div>
    <?php endforeach; ?>
  </div>
  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save</button>
</form>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
