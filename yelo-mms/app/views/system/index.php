<?php partial('page_head', ['title' => 'System update', 'crumbs' => ['Administration' => null, 'System update' => null]]);
$kb = fn($b) => $b > 1048576 ? number_format($b / 1048576, 1) . ' MB' : number_format($b / 1024, 0) . ' KB'; ?>
<div class="grid" style="grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:start">
  <div>
    <form class="card" method="post" action="<?= e(url('system/upload')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <div class="card-head"><h2><?= icon('cloud') ?> Install an update</h2><span class="muted small" style="margin-left:auto">Installed version <b><?= e($info['version']) ?></b></span></div>
      <div class="card-body">
        <p class="mt0">Upload the update <b>.zip</b> you received. Nothing changes until you review the list of files and confirm.</p>
        <ol class="muted small" style="margin:0 0 12px;padding-left:18px;line-height:1.7">
          <li>Upload the package → the system checks it and shows every new and changed file and database change.</li>
          <li>Confirm with your password → the system goes into maintenance mode, backs up the files it will replace and the database, copies the new files and runs the database changes.</li>
          <li>If anything fails, the old files are put back automatically. You can also roll back later from the history below.</li>
        </ol>
        <div style="display:flex;gap:8px;align-items:center"><input class="input" type="file" name="package" accept=".zip,application/zip" required style="padding-top:5px"><button class="btn btn-brand"><?= icon('upload') ?>Upload &amp; check</button></div>
        <div class="help">Max <?= e($info['upload_max']) ?> per upload (server limit). Package format: <code>update.json</code> + <code>files/…</code> — see UPDATING.md.</div>
      </div>
    </form>
    <?php if ($pending): ?>
    <div class="card"><div class="card-head"><h3>Uploaded, not yet applied</h3></div><table class="tbl"><tbody>
      <?php foreach ($pending as $p): ?><tr><td><?= e($p['name']) ?></td><td class="muted"><?= e(date('Y-m-d H:i', $p['time'])) ?> · <?= $kb($p['size']) ?></td><td class="right"><a class="btn btn-sm" href="<?= e(url('system/review', ['f' => $p['name']])) ?>">Review</a>
        <form method="post" action="<?= e(url('system/discard')) ?>" class="inline" data-confirm="Remove this package?"><?= csrf_field() ?><input type="hidden" name="f" value="<?= e($p['name']) ?>"><button class="btn btn-sm btn-danger">Remove</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <div class="card"><div class="card-head"><h3>Update history</h3></div><div class="table-wrap"><table class="tbl">
      <thead><tr><th>Date</th><th>From → to</th><th class="num">Files</th><th>Database changes</th><th>Status</th><th>By</th><th></th></tr></thead><tbody>
      <?php if (!$history) partial('empty', ['cols' => 7, 'text' => 'No updates installed yet.']); ?>
      <?php foreach ($history as $h): ?><tr>
        <td class="nowrap"><?= e(fdate($h['applied_at'], 'Y-m-d H:i')) ?></td><td class="nowrap"><?= e($h['version_from']) ?> → <b><?= e($h['version_to']) ?></b></td><td class="num"><?= (int)$h['files_count'] ?></td>
        <td class="wrap small"><?= e($h['migrations_run'] ?: '—') ?><?php if ($h['status'] !== 'success' && $h['message']): ?><div class="text-red"><?= e($h['message']) ?></div><?php endif; ?></td>
        <td><?= status_badge($h['status']) ?></td><td><?= e($h['user']) ?></td>
        <td class="right"><?php if (in_array($h['status'], ['success', 'failed'], true) && $h['backup_file']): ?>
          <form method="post" action="<?= e(url('system/rollback')) ?>" class="rb-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="password"><button class="btn btn-sm" type="button" data-rollback><?= icon('undo') ?>Roll back</button></form>
        <?php endif; ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
  </div>
  <div>
    <div class="card"><div class="card-head"><h3>System</h3></div><div class="card-body"><div class="dl" style="grid-template-columns:1fr 1fr">
      <div><span>Version</span><b><?= e($info['version']) ?></b></div><div><span>PHP</span><b><?= e($info['php']) ?></b></div>
      <div><span>Database</span><b><?= e($info['mysql']) ?></b></div><div><span>Zip support</span><b><?= $info['zip'] ? '<span class="text-green">Yes</span>' : '<span class="text-red">No — ask hosting to enable ZipArchive</span>' ?></b></div>
      <div><span>Migrations applied</span><b><?= (int)$info['migrations'] ?></b></div><div><span>Pending migrations</span><b class="<?= $info['pending_migrations'] ? 'text-amber' : '' ?>"><?= (int)$info['pending_migrations'] ?></b></div>
      <div class="col-2" style="grid-column:1/-1"><span>Config file</span><b><?= e($info['config']) ?></b></div>
      <?php foreach ($info['writable'] as $k => $ok): ?><div><span><?= e($k) ?> writable</span><b class="<?= $ok ? 'text-green' : 'text-red' ?>"><?= $ok ? 'Yes' : 'No' ?></b></div><?php endforeach; ?>
    </div>
    <?php if ($info['pending_migrations']): ?><form method="post" action="<?= e(url('system/migrate')) ?>" class="mt" data-confirm="Run pending database migrations?" data-tone="info"><?= csrf_field() ?><button class="btn btn-primary"><?= icon('database') ?>Run pending migrations</button></form><?php endif; ?>
    </div></div>
    <div class="card"><div class="card-head"><h3>Backups</h3><div class="actions"><form method="post" action="<?= e(url('system/backup')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><?= icon('database') ?>Back up database now</button></form></div></div>
      <div class="table-wrap scroll-y" style="max-height:380px"><table class="tbl"><tbody>
      <?php if (!$backups) partial('empty', ['cols' => 3, 'text' => 'No backups yet.']); ?>
      <?php foreach ($backups as $b): ?><tr><td class="wrap small"><?= icon(str_ends_with($b['name'], '.sql') ? 'database' : 'package') ?> <?= e($b['name']) ?></td><td class="nowrap muted small"><?= $kb($b['size']) ?></td><td class="right nowrap">
        <a class="icon-btn" title="Download" href="<?= e(url('system/download', ['f' => $b['name']])) ?>"><?= icon('download') ?></a>
        <form method="post" action="<?= e(url('system/delete-backup')) ?>" class="inline" data-confirm="Delete backup <?= e($b['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="f" value="<?= e($b['name']) ?>"><button class="icon-btn danger" title="Delete"><?= icon('trash') ?></button></form></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <div class="card-foot small muted">Keep a weekly copy off the server: download the latest .sql file.</div>
    </div>
  </div>
</div>
<script>
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-rollback]'); if (!b) return;
  const f = b.closest('form');
  const bg = document.createElement('div'); bg.className = 'modal-bg';
  bg.innerHTML = '<div class="modal"><div class="modal-body"><h3>Roll back this update?</h3><p>The files replaced by this update are put back and files it added are removed. Database changes are not undone.</p><label class="lbl req">Your password</label><input type="password" class="input" autocomplete="current-password"></div><div class="modal-foot"><button class="btn" data-c>Cancel</button><button class="btn btn-brand" data-o>Roll back</button></div></div>';
  document.body.appendChild(bg); const pw = bg.querySelector('input'); pw.focus();
  bg.querySelector('[data-c]').onclick = () => bg.remove();
  bg.querySelector('[data-o]').onclick = () => { if (!pw.value) { pw.classList.add('is-invalid'); return; } f.querySelector('input[name=password]').value = pw.value; f.dataset.confirmed = '1'; f.submit(); };
});
</script>
