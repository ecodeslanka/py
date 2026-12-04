<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/schema-form.php';

if (post_guard()) {
    $all = [];
    foreach ($SETTINGS_SCHEMA as $g) $all += $g['fields'];
    $errors = save_schema_fields($all);
    // Keep the WhatsApp social link in step with the WhatsApp number
    $wa = preg_replace('/\D/', '', s('whatsapp'));
    if ($wa) q("UPDATE social_links SET url = ? WHERE icon LIKE '%fa-whatsapp%' AND url LIKE 'https://wa.me/%'", ['https://wa.me/' . $wa]);
    foreach ($errors as $er) flash($er, 'err');
    flash('Settings saved.');
    go('settings.php' . (isset($_POST['tab']) ? '#' . preg_replace('/[^a-z]/', '', $_POST['tab']) : ''));
}

admin_header('Site Settings', 'settings');
?>
<form method="post" enctype="multipart/form-data" class="js-tabs-form">
  <?= csrf_field() ?>
  <input type="hidden" name="tab" value="general" class="js-tab-input">
  <div class="tabs">
    <?php foreach ($SETTINGS_SCHEMA as $gk => $g): ?><a href="#<?= e($gk) ?>" data-tab="<?= e($gk) ?>"><i class="<?= e($g['icon']) ?>"></i> <?= e($g['title']) ?></a><?php endforeach; ?>
    <a href="manage.php?t=social"><i class="fa-solid fa-share-nodes"></i> Social Media</a>
    <a href="manage.php?t=menu"><i class="fa-solid fa-bars"></i> Menu Links</a>
  </div>
  <?php foreach ($SETTINGS_SCHEMA as $gk => $g): ?>
    <section class="card tab-panel" id="tab-<?= e($gk) ?>">
      <h2 class="card-title"><i class="<?= e($g['icon']) ?>"></i> <?= e($g['title']) ?></h2>
      <?php render_schema_group($g); ?>
    </section>
  <?php endforeach; ?>
  <div class="save-bar"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save settings</button></div>
</form>
<?php admin_footer();
