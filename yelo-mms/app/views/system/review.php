<?php partial('page_head', ['title' => 'Review update ' . $p['version'], 'crumbs' => ['System update' => url('system'), 'Review' => null]]);
$c = $p['counts']; ?>
<?php if ($p['errors']): ?><div class="alert alert-error"><?= icon('alert') ?><span><b>This package cannot be installed:</b><br><?= implode('<br>', array_map('e', $p['errors'])) ?></span></div><?php endif; ?>
<?php if ($p['is_downgrade']): ?><div class="alert alert-warning"><?= icon('alert') ?><span>This package is an older version (<?= e($p['version']) ?>) than the one installed (<?= e($p['current']) ?>).</span></div><?php endif; ?>
<div class="grid grid-4 mb">
  <div class="stat tone-gray"><div class="stat-ic"><?= icon('cloud') ?></div><div><div class="stat-label">Version</div><div class="stat-value"><?= e($p['current']) ?> → <?= e($p['version']) ?></div></div></div>
  <div class="stat tone-green"><div class="stat-ic"><?= icon('plus') ?></div><div><div class="stat-label">New files</div><div class="stat-value"><?= $c['new'] ?></div></div></div>
  <div class="stat tone-amber"><div class="stat-ic"><?= icon('edit') ?></div><div><div class="stat-label">Changed files</div><div class="stat-value"><?= $c['changed'] ?></div></div></div>
  <div class="stat tone-blue"><div class="stat-ic"><?= icon('database') ?></div><div><div class="stat-label">Database changes</div><div class="stat-value"><?= count($p['migrations']) ?></div></div></div>
</div>
<?php if ($p['notes']): ?><div class="card"><div class="card-head"><h3>Release notes</h3></div><div class="card-body" style="white-space:pre-wrap"><?= e($p['notes']) ?></div></div><?php endif; ?>
<div class="grid grid-2" style="align-items:start">
<div class="card"><div class="card-head"><h3>Files</h3><span class="muted small"><?= $c['same'] ?> unchanged file(s) are skipped</span></div>
  <div class="table-wrap scroll-y" style="max-height:420px"><table class="tbl tbl-compact"><tbody>
    <?php foreach ($p['files'] as $f): if ($f['state'] === 'same') continue; ?><tr><td><?= $f['state'] === 'new' ? '<span class="badge badge-green">new</span>' : '<span class="badge badge-amber">changed</span>' ?></td><td class="wrap"><?= e($f['path']) ?></td><td class="num muted small"><?= number_format($f['size']) ?> B</td></tr><?php endforeach; ?>
    <?php foreach ($p['deletes'] as $d): ?><tr><td><span class="badge badge-red">delete</span></td><td class="wrap"><?= e($d) ?></td><td></td></tr><?php endforeach; ?>
    <?php if (!$c['new'] && !$c['changed'] && !$p['deletes']): ?><tr><td class="muted">No file changes.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<form class="card" method="post" action="<?= e(url('system/apply')) ?>" data-confirm="Install version <?= e($p['version']) ?> now?" data-confirm-text="Users will see a short maintenance page while files are copied." data-tone="info" data-ok="Install">
  <?= csrf_field() ?><input type="hidden" name="f" value="<?= e($p['name']) ?>">
  <div class="card-head"><h3>Install</h3></div>
  <div class="card-body">
    <?php if ($p['migrations']): ?><p class="mt0"><b>Database changes that will run:</b></p><ul class="small" style="margin-top:0"><?php foreach ($p['migrations'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <label class="check mb"><input type="checkbox" name="db_backup" value="1" checked> Back up the database first (recommended)</label>
    <div class="field mt"><label class="req">Confirm with your password</label><input class="input" type="password" name="password" required autocomplete="current-password"></div>
  </div>
  <div class="sticky-actions"><button class="btn btn-brand" <?= $p['errors'] ? 'disabled' : '' ?>><?= icon('cloud') ?>Install update</button><a class="btn btn-ghost" href="<?= e(url('system')) ?>">Cancel</a></div>
</form>
</div>
