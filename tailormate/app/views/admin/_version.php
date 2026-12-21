<?php
$vInfo = json_decode((string)@file_get_contents(BASE_PATH . '/version.json'), true) ?: [];
$lastUpd = DB::one('SELECT version_to, created_at FROM system_updates WHERE status = "installed" ORDER BY id DESC LIMIT 1');
$showForm = $showForm ?? true;
?>
<div class="ver-hero">
  <div>
    <div class="vh-lbl">Installed version</div>
    <div class="vh-num">v<?= e(Updater::currentVersion()) ?></div>
    <div class="vh-meta">
      <?= !empty($vInfo['released']) ? 'Released ' . dmy($vInfo['released']) : 'TailorMate' ?>
      <?= $lastUpd ? ' &middot; last update ' . dmy($lastUpd['created_at'], true) : ' &middot; no updates installed yet' ?>
      &middot; PHP <?= e(PHP_VERSION) ?>
    </div>
  </div>
  <?php if ($showForm): ?>
  <form method="post" action="<?= url('updates/upload') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="file" name="package" accept=".zip,application/zip" required aria-label="Update package (.zip)">
    <button class="btn btn-accent" data-once<?= class_exists('ZipArchive') ? '' : ' disabled' ?>><?= icon('upload') ?>Upload update (.zip)</button>
  </form>
  <?php endif; ?>
</div>
