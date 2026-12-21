<?php $log = $_SESSION['update_log'] ?? null; unset($_SESSION['update_log']); ?>
<div class="page-head">
  <div><h1>System Updates</h1><div class="sub">Upload a TailorMate update package (.zip) from <?= e(POWERED_BY) ?>, review it and install it. Files and the database are backed up first.</div></div>
  <div class="actions"><a class="btn" href="<?= url('admin/backups') ?>"><?= icon('database') ?>Backups</a></div>
</div>

<?= View::partial('admin/_version', ['showForm' => false]) ?>
<div class="grid g4" style="margin-bottom:14px">
  <div class="stat"><div class="si"><?= icon('package') ?></div><div><div class="lbl">Installed version</div><div class="val">v<?= e($current) ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('activity') ?></div><div><div class="lbl">Updates installed</div><div class="val"><?= count(array_filter($history, fn($h) => $h['status'] === 'installed')) ?></div></div></div>
  <div class="stat"><div class="si <?= $zipOk ? 'g' : 'r' ?>"><?= icon($zipOk ? 'check' : 'alert') ?></div><div><div class="lbl">Zip support</div><div class="val"><?= $zipOk ? 'Ready' : 'Missing' ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('upload') ?></div><div><div class="lbl">Max upload</div><div class="val"><?= e($maxUpload) ?></div></div></div>
</div>

<?php if ($log): ?>
<div class="card"><div class="card-head"><h2>Installation log</h2></div><div class="card-body"><pre class="mono small" style="white-space:pre-wrap;margin:0"><?= e(implode("\n", $log)) ?></pre></div></div>
<?php endif; ?>

<div class="split">
  <div>
  <?php if ($pending && $preview): $m = $preview['manifest']; $ok = !$preview['errors']; ?>
    <div class="card" style="border-color:<?= $ok ? 'var(--primary)' : 'var(--danger)' ?>">
      <div class="card-head"><h2><?= icon('package') ?> Ready to install: version <?= e($m['version']) ?></h2><span class="badge badge-<?= $ok ? 'success' : 'danger' ?>"><?= $ok ? 'Valid package' : 'Cannot install' ?></span></div>
      <div class="card-body">
        <dl class="kv">
          <dt>Package</dt><dd class="mono"><?= e($pending['name']) ?></dd>
          <dt>Upgrade</dt><dd><?= e($preview['current']) ?> &rarr; <b><?= e($m['version']) ?></b></dd>
          <?php if (!empty($m['released'])): ?><dt>Released</dt><dd><?= dmy($m['released']) ?></dd><?php endif; ?>
          <?php if (!empty($m['min_version'])): ?><dt>Requires</dt><dd>Version <?= e($m['min_version']) ?>+<?= !empty($m['min_php']) ? ', PHP ' . e($m['min_php']) . '+' : '' ?></dd><?php endif; ?>
          <dt>Changes</dt><dd><?= count($preview['files']) ?> file(s)<?= $preview['deletes'] ? ', ' . count($preview['deletes']) . ' removed' : '' ?>, <?= count($preview['migrations']) ?> database migration(s)</dd>
        </dl>
        <?php if (!empty($m['notes'])): ?><div class="alert alert-info" style="margin-top:10px;white-space:pre-line"><?= e(is_array($m['notes']) ? implode("\n", $m['notes']) : $m['notes']) ?></div><?php endif; ?>
        <?php foreach ($preview['errors'] as $err): ?><div class="alert alert-error" style="margin-top:10px"><?= e($err) ?></div><?php endforeach; ?>
        <details style="margin-top:10px"><summary class="small muted" style="cursor:pointer">Show file list</summary>
          <div class="mono small" style="max-height:220px;overflow:auto;margin-top:6px;background:#f6f8fb;padding:8px;border-radius:6px">
            <?php foreach ($preview['files'] as $f): ?><?= e($f) ?><br><?php endforeach; ?>
            <?php foreach ($preview['deletes'] as $f): ?><span style="color:var(--danger)">- <?= e($f) ?></span><br><?php endforeach; ?>
          </div></details>
        <div class="form-actions" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
          <form method="post" action="<?= url('updates/cancel') ?>"><?= csrf_field() ?><button class="btn"><?= icon('x') ?>Remove package</button></form>
          <?php if ($ok): ?>
          <form method="post" action="<?= url('updates/install') ?>" data-confirm="Install version <?= e($m['version']) ?> now? Users will briefly see a maintenance message.">
            <?= csrf_field() ?>
            <label class="check" style="margin-right:10px"><input type="checkbox" name="backup_db" value="1" checked> Back up database first</label>
            <button class="btn btn-primary" data-once><?= icon('download') ?>Install update</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php else: ?>
    <form method="post" action="<?= url('updates/upload') ?>" enctype="multipart/form-data" class="card">
      <?= csrf_field() ?>
      <div class="card-head"><h2><?= icon('upload') ?> Upload update package</h2></div>
      <div class="card-body">
        <div class="field"><label class="req">Update file (.zip)</label><input type="file" name="package" accept=".zip,application/zip" required class="input" style="height:auto;padding:6px"></div>
        <p class="hint">Use only official packages named like <span class="mono">tailormate-update-1.1.0.zip</span>. Your settings (config) and uploaded files (storage) are never touched by an update.</p>
        <div class="form-actions"><button class="btn btn-primary" data-once<?= $zipOk ? '' : ' disabled' ?>><?= icon('upload') ?>Upload &amp; check</button></div>
      </div>
    </form>
  <?php endif; ?>
  </div>
  <div class="card"><div class="card-head"><h2>How updates work</h2></div><div class="card-body small">
    <ol style="margin:0;padding-left:18px;line-height:1.7">
      <li>Upload the zip. It is checked: version, compatibility and every file path.</li>
      <li>Review the details, then click <b>Install update</b>.</li>
      <li>Changed files and the database are backed up to <i>Backups</i>.</li>
      <li>Files are copied and database migrations run. Shops see a short maintenance notice.</li>
      <li>If anything fails, files are restored automatically.</li>
      <li>The latest update can be rolled back from the history below.</li>
    </ol>
    <p class="muted" style="margin-top:10px">Support: <?= e(setting('support_name', POWERED_BY)) ?> &middot; <?= e(setting('support_phone', '0769778608')) ?> &middot; <a href="<?= e(POWERED_URL) ?>" target="_blank" rel="noopener">ecodes.lk</a></p>
  </div></div>
</div>

<div class="card"><div class="card-head"><h2>Update history</h2></div>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Date</th><th>Version</th><th>Package</th><th>By</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($history as $u): ?>
      <tr><td data-label="Date" class="nowrap"><?= dmy($u['created_at'], true) ?></td>
        <td data-label="Version"><b><?= e($u['version_from']) ?> &rarr; <?= e($u['version_to']) ?></b></td>
        <td data-label="Package" class="mono small"><?= e($u['package_name'] ?? '') ?></td>
        <td data-label="By"><?= e($u['by_name'] ?? '-') ?></td>
        <td data-label="Status"><?= status_badge($u['status']) ?></td>
        <td class="act"><a class="btn btn-sm" href="<?= url('updates/log', ['id' => $u['id']]) ?>"><?= icon('eye') ?>Log</a>
          <?php if ((int)$u['id'] === $latestId && $u['status'] === 'installed'): ?>
          <form method="post" action="<?= url('updates/rollback') ?>" style="display:inline" data-confirm="Restore the application files of version <?= e($u['version_from']) ?>? Database changes are not reverted."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-danger"><?= icon('undo') ?>Roll back</button></form>
          <?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="6" class="empty">No updates installed yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
