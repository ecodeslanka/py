<?php $fmtSize = fn($b) => $b > 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB'; ?>
<div class="page-head"><h1><?= icon('cloud-upload') ?> System update</h1><span class="badge badge-active" style="text-transform:none">Installed v<?= e($version) ?></span></div>
<div class="grid grid-4">
  <div class="stat"><div class="label">Version</div><div class="value"><?= e($version) ?></div></div>
  <div class="stat"><div class="label">PHP</div><div class="value" style="font-size:1.2rem"><?= e($php) ?></div></div>
  <div class="stat"><div class="label">Database</div><div class="value" style="font-size:1.2rem"><?= e(explode('-', $db)[0]) ?></div></div>
  <div class="stat"><div class="label">Pending migrations</div><div class="value"><?= count($pending) ?></div></div>
</div>

<div class="grid mt" style="grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:start">
<div>
<?php if ($preview): ?>
  <div class="card" style="border:2px solid var(--green)"><h3><?= icon('package') ?> Ready to install</h3>
    <dl class="meta"><dt>File</dt><dd><?= e($preview['name']) ?></dd><dt>Version</dt><dd><strong><?= e($version) ?> → <?= e($preview['version']) ?></strong> <?= $preview['downgrade'] ? '<span class="badge badge-failed">downgrade</span>' : '' ?></dd>
      <dt>Files</dt><dd><?= (int) $preview['count'] ?> to install<?= $preview['skipped'] ? ' · ' . (int) $preview['skipped'] . ' ignored (config, storage or outside the app folders)' : '' ?></dd>
      <dt>Migrations</dt><dd><?= $preview['pending'] ? e(implode(', ', $preview['pending'])) : 'None' ?></dd>
      <?php if ($preview['min_version']): ?><dt>Requires</dt><dd>v<?= e($preview['min_version']) ?>+</dd><?php endif; ?>
      <dt>SHA-256</dt><dd><code><?= e($preview['sha256']) ?></code></dd></dl>
    <?php if ($preview['notes']): ?><div class="alert alert-info mt"><?= icon('info') ?><span class="grow"><?= nl2br(e($preview['notes'])) ?></span></div><?php endif; ?>
    <div class="alert alert-warn mt"><?= icon('alert') ?><span class="grow">A full code and database backup is taken first. The site shows a short maintenance page while files are copied. <strong>config.php, storage and uploads are never changed.</strong></span></div>
    <form method="post" action="<?= url('/admin/system/install') ?>" data-confirm="Install version <?= e($preview['version']) ?> now?"><?= csrf_field() ?><input type="hidden" name="sha256" value="<?= e($preview['sha256']) ?>">
      <?php if ($preview['downgrade']): ?><label class="check"><input type="checkbox" name="allow_downgrade" value="1"> Allow installing an older version</label><?php endif; ?>
      <div class="form-actions"><button class="btn btn-primary btn-lg"><?= icon('download') ?> Install update</button></div></form>
    <form method="post" action="<?= url('/admin/system/cancel') ?>" class="mt"><?= csrf_field() ?><button class="btn btn-sm btn-ghost">Cancel</button></form>
  </div>
<?php else: ?>
  <form class="card" method="post" action="<?= url('/admin/system/upload') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <h3><?= icon('upload') ?> Upload update package</h3>
    <label class="dropzone"><?= icon('cloud-upload') ?><br><strong>Choose the MyTask .zip package</strong><br><span class="small">Max <?= UpdateService::MAX_ZIP_MB ?> MB. The package is checked before anything changes.</span>
      <input type="file" name="package" accept=".zip,application/zip" required style="max-width:340px;margin:1rem auto 0"></label>
    <button class="btn btn-primary btn-lg"><?= icon('search') ?> Upload & check</button>
  </form>
<?php endif; ?>

  <div class="card"><h3><?= icon('history') ?> Update history</h3>
    <?php if (!$updates): ?><p class="empty">No updates installed yet.</p><?php else: ?>
    <table class="table"><thead><tr><th>#</th><th>Version</th><th>Status</th><th>When</th><th>By</th><th></th></tr></thead>
    <?php foreach ($updates as $u): ?><tr><td>#<?= (int) $u['id'] ?></td><td class="nowrap"><?= e($u['version_from']) ?> → <strong><?= e($u['version_to']) ?></strong></td>
      <td><span class="badge badge-<?= e($u['status']) ?>"><?= e(str_replace('_', ' ', $u['status'])) ?></span></td><td class="small nowrap"><?= e(nice_dt($u['created_at'])) ?></td><td class="small"><?= e($u['user_name'] ?? '') ?></td>
      <td class="right"><details><summary class="btn btn-sm">Log</summary><div class="log-box mt"><?= e($u['log'] ?? '') ?></div>
        <?php if ($u['status'] === 'applied' && $u['backup_code']): ?><form method="post" action="<?= url('/admin/system/rollback/' . $u['id']) ?>" class="mt" style="text-align:left"><?= csrf_field() ?>
          <label class="check"><input type="checkbox" name="with_db" value="1"> Also restore the database (data entered since the update is lost)</label>
          <label>Type ROLLBACK to confirm<input name="confirm" autocomplete="off"></label><button class="btn btn-danger btn-sm"><?= icon('refresh') ?> Roll back</button></form><?php endif; ?></details></td></tr><?php endforeach; ?></table>
    <?php endif; ?></div>
</div>
<div>
  <div class="card"><h3><?= icon('shield-check') ?> Server checks</h3><ul class="list-plain small"><?php foreach ($checks as $k => $ok): ?><li class="flex between"><span><?= e($k) ?></span><?= $ok ? icon('check-circle', 'text-success') : icon('alert', 'text-danger') ?></li><?php endforeach; ?></ul></div>
  <div class="card"><h3><?= icon('database') ?> Database migrations</h3>
    <?php if ($pending): ?><p class="small">Pending: <?= e(implode(', ', $pending)) ?></p><form method="post" action="<?= url('/admin/system/migrate') ?>"><?= csrf_field() ?><button class="btn btn-sm"><?= icon('refresh') ?> Run migrations</button></form>
    <?php else: ?><p class="small muted mb0">Database schema is up to date.</p><?php endif; ?></div>
  <div class="card"><h3><?= icon('download') ?> Backups</h3>
    <?php if (!$backups): ?><p class="small muted mb0">Backups are created automatically before each update.</p><?php else: ?>
    <ul class="list-plain small"><?php foreach (array_slice($backups, 0, 12) as $bk): ?><li class="flex between"><span><?= icon(str_starts_with($bk['name'], 'db-') ? 'database' : 'package') ?> <?= e($bk['name']) ?><br><span class="muted"><?= $fmtSize($bk['size']) ?> · <?= e(gmdate('Y-m-d H:i', $bk['time'])) ?> UTC</span></span>
      <span class="flex"><a class="btn btn-sm btn-icon" href="<?= url('/admin/system/backup/' . rawurlencode($bk['name'])) ?>" title="Download"><?= icon('download') ?></a>
      <form method="post" action="<?= url('/admin/system/backup/' . rawurlencode($bk['name']) . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-icon btn-danger" data-confirm="Delete this backup?" title="Delete"><?= icon('trash') ?></button></form></span></li><?php endforeach; ?></ul><?php endif; ?></div>
  <div class="card"><h3><?= icon('info') ?> Building a package</h3><p class="small">Zip the <code>mytask</code> folder (or just the changed files with <code>app/bootstrap.php</code>, <code>app/routes.php</code>, <code>public/index.php</code> and <code>version.json</code>). Bump the version in <code>version.json</code> and put SQL changes in <code>database/migrations/YYYY_MM_DD_NNN_name.sql</code>. Optional <code>update.json</code>: <code>{"notes": "...", "min_version": "2.0.0", "delete": ["old/file.php"]}</code>.</p></div>
</div>
</div>
