<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2"><div><h1>System updates</h1><span class="fc-sub">Installed version <strong><?= e($current) ?></strong> · upload a FINCORE update ZIP to install a new version</span></div></div>
<?php if ($maintenance): ?><div class="alert alert-warning"><i class="bi bi-cone-striped"></i> Maintenance mode is on — users other than platform admins see a "system is being updated" page.</div><?php endif; ?>
<?php if ($pending): ?><div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2"><span><i class="bi bi-database-exclamation"></i> <?= count($pending) ?> database migration(s) pending: <?= e(implode(', ', $pending)) ?></span>
 <form method="post" action="<?= url('admin/migrate') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-warning">Run migrations now</button></form></div><?php endif; ?>
<?php if (!$limits['zip']): ?><div class="alert alert-danger">The PHP zip extension is missing; packages cannot be installed from this page. Install php-zip or apply updates by copying the files and running <code>php database/migrate.php</code>.</div><?php endif; ?>

<?php if ($sel && in_array($sel['status'], ['uploaded', 'failed'], true) && !$sel['backup_path']): ?>
<div class="card mb-3 border-primary"><div class="card-header bg-primary text-white">Ready to install: FINCORE <?= e($sel['version']) ?> · <?= e($sel['title']) ?></div><div class="card-body">
 <?php if (!empty($preview['error'])): ?><div class="alert alert-danger"><?= e($preview['error']) ?></div><?php else: ?>
 <div class="row g-3">
  <div class="col-md-6"><h6>Release notes</h6><div class="small" style="white-space:pre-line"><?= e($sel['notes'] ?: '—') ?></div>
   <p class="small text-muted mt-2 mb-0">File <?= e($sel['file_name']) ?> · SHA-256 <code class="small"><?= e(substr($sel['sha256'], 0, 16)) ?>…</code></p></div>
  <div class="col-md-6"><h6><?= count($preview['files']) ?> file(s)<?= $preview['deletes'] ? ', ' . count($preview['deletes']) . ' removal(s)' : '' ?><?= $preview['migrations'] ? ', ' . count($preview['migrations']) . ' database migration(s)' : '' ?></h6>
   <div class="border rounded small p-2" style="max-height:180px;overflow:auto"><?php foreach ($preview['files'] as $f): ?><div><?= e($f) ?></div><?php endforeach; ?><?php foreach ($preview['deletes'] as $f): ?><div class="text-danger">delete <?= e($f) ?></div><?php endforeach; ?></div>
   <?php if ($preview['unwritable']): ?><div class="alert alert-danger small mt-2 mb-0">Not writable by the web server: <?= e(implode(', ', array_slice($preview['unwritable'], 0, 10))) ?>. Fix permissions before installing.</div><?php endif; ?></div>
 </div>
 <form method="post" class="mt-3 border-top pt-3"><?= csrf_field() ?><input type="hidden" name="do" value="apply"><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
  <div class="form-check"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="cf"><label class="form-check-label" for="cf">I have a recent database backup. Install now (changed files are backed up automatically and can be rolled back).</label></div>
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="notify" value="1" id="nt" checked><label class="form-check-label" for="nt">Email the update to company admins after installing (designed email in each admin's language)</label></div>
  <button class="btn btn-primary" <?= $preview['unwritable'] ? 'disabled' : '' ?>><i class="bi bi-cloud-arrow-down"></i> Install FINCORE <?= e($sel['version']) ?></button>
 </form>
 <?php endif; ?>
</div></div>
<?php endif; ?>

<div class="row g-3">
 <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-file-earmark-zip"></i> Upload update package</div><div class="card-body">
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="upload">
   <input class="form-control mb-2" type="file" name="package" accept=".zip,application/zip" required>
   <button class="btn btn-primary"><i class="bi bi-upload"></i> Upload &amp; check</button></form>
  <p class="small text-muted mt-2 mb-0">The ZIP must contain <code>fincore-update.json</code> (version, title, notes) and a <code>files/</code> folder. It is checked before anything is changed: only newer versions, only application folders (never <code>storage/</code> or <code>config.local.php</code>), no links or "../" paths. Server limits: upload <?= e($limits['upload_max_filesize']) ?>, post <?= e($limits['post_max_size']) ?>. Build a package with <code>php tools/make_update.php</code>.</p>
  <hr>
  <div class="small fw-semibold mb-1"><i class="bi bi-folder2-open"></i> ZIP too large to upload?</div>
  <p class="small text-muted mb-2">Copy it with your hosting File Manager or FTP into <code>storage/updates/inbox/</code>, then click <span class="fw-semibold">Check</span> next to it here.</p>
  <?php if (empty($inbox)): ?><div class="small text-muted fst-italic">No ZIP files in the folder.</div><?php endif; ?>
  <?php foreach ($inbox ?? [] as $f): ?>
   <form method="post" class="d-flex align-items-center gap-2 border rounded p-2 mb-1"><?= csrf_field() ?><input type="hidden" name="do" value="inbox"><input type="hidden" name="name" value="<?= e($f['name']) ?>">
    <i class="bi bi-file-earmark-zip"></i><span class="small text-truncate flex-grow-1"><?= e($f['name']) ?> <span class="text-muted">(<?= number_format($f['size'] / 1048576, 1) ?> MB)</span></span>
    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-check2-circle"></i> Check</button></form>
  <?php endforeach; ?>
 </div></div></div>
 <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-megaphone"></i> Publish a release note (What's new)</div><div class="card-body">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="note">
   <div class="row g-2"><div class="col-4"><input class="form-control" name="version" placeholder="Version" value="<?= e($current) ?>" required></div><div class="col-8"><input class="form-control" name="title" placeholder="Title" required></div>
   <div class="col-12"><textarea class="form-control" name="notes" rows="3" placeholder="One change per line, e.g. - Faster center collection"></textarea></div>
   <div class="col-12 d-flex justify-content-between align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="notify" value="1" id="nn"><label class="form-check-label small" for="nn">Email company admins</label></div><button class="btn btn-outline-primary">Publish</button></div></div>
  </form>
 </div></div></div>
</div>

<div class="card mt-3"><div class="card-header">Update history</div><div class="table-wrap"><table class="table table-sm align-middle mb-0"><thead><tr><th>Version</th><th>Title</th><th>Status</th><th>From</th><th>When</th><th>By</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
 <td class="fw-semibold"><?= e($r['version']) ?></td>
 <td><?= e($r['title']) ?><?php if ($r['log']): ?><details class="small text-muted"><summary>log</summary><pre class="small mb-0" style="white-space:pre-wrap"><?= e($r['log']) ?></pre></details><?php endif; ?></td>
 <td><?= status_badge($r['status'] === 'release_note' ? 'note' : $r['status']) ?></td><td><?= e($r['from_version']) ?></td><td class="small"><?= e($r['applied_at'] ?: $r['created_at']) ?></td><td class="small"><?= e($r['applied_by_name']) ?></td>
 <td class="text-end text-nowrap">
  <?php if (in_array($r['status'], ['uploaded', 'failed'], true) && !$r['backup_path']): ?><a class="btn btn-sm btn-primary py-0" href="<?= url('admin/updates', ['id' => $r['id']]) ?>">Review</a><?php endif; ?>
  <?php if ($r['status'] === 'uploaded' && $r['backup_path']): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="finish"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-warning py-0">Finish install</button></form><?php endif; ?>
  <?php if ($r['backup_path'] && in_array($r['status'], ['applied', 'failed', 'uploaded'], true)): ?><form method="post" class="d-inline" onsubmit="return confirm('Restore the files from before this update? Database changes are kept.')"><?= csrf_field() ?><input type="hidden" name="do" value="rollback"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Roll back files</button></form><?php endif; ?>
  <?php if (in_array($r['status'], ['applied', 'release_note'], true)): ?>
   <a class="btn btn-sm btn-light py-0" target="_blank" href="<?= url('admin/update_email', ['id' => $r['id']]) ?>" title="Preview the email"><i class="bi bi-eye"></i></a>
   <button class="btn btn-sm btn-outline-primary py-0" type="button" data-bs-toggle="collapse" data-bs-target="#em<?= (int)$r['id'] ?>"><i class="bi bi-envelope"></i> Email</button>
  <?php endif; ?>
  <?php if (in_array($r['status'], ['uploaded', 'failed', 'rolled_back'], true) && !($r['status'] === 'failed' && $r['backup_path'])): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0" title="Remove"><i class="bi bi-trash"></i></button></form><?php endif; ?>
 </td></tr>
 <?php if (in_array($r['status'], ['applied', 'release_note'], true)): ?><tr class="collapse" id="em<?= (int)$r['id'] ?>"><td colspan="7" class="bg-light">
  <div class="d-flex flex-wrap align-items-center gap-2 small">
   <span><i class="bi bi-envelope-paper"></i> Email FINCORE <?= e($r['version']) ?> to the admins of every company<?= !empty($r['emailed_at']) ? ' · last sent ' . e(substr($r['emailed_at'], 0, 16)) . ' to ' . (int)$r['emailed_count'] : '' ?>.
    Preview: <a target="_blank" href="<?= url('admin/update_email', ['id' => $r['id']]) ?>">English</a> · <a target="_blank" href="<?= url('admin/update_email', ['id' => $r['id'], 'lang' => 'si']) ?>">සිංහල</a> · <a target="_blank" href="<?= url('admin/update_email', ['id' => $r['id'], 'lang' => 'ta']) ?>">தமிழ்</a></span>
   <form method="post" class="d-flex gap-1 ms-auto"><?= csrf_field() ?><input type="hidden" name="do" value="email_test"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <input class="form-control form-control-sm" style="width:220px" type="email" name="test_email" placeholder="Test to (your email)" value="<?= e(\App\Core\Auth::user()['email'] ?? '') ?>"><button class="btn btn-sm btn-light">Send test</button></form>
   <form method="post" onsubmit="return confirm('Email this update to the admins of every company now?')"><?= csrf_field() ?><input type="hidden" name="do" value="email"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <button class="btn btn-sm btn-primary"><i class="bi bi-send"></i> Email all companies (<?= (int)($recipients ?? 0) ?>)</button></form>
  </div></td></tr><?php endif; ?>
 <?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-muted">No updates yet.</td></tr><?php endif; ?></tbody></table></div></div>
