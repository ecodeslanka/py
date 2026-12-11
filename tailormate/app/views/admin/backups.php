<div class="page-head">
  <div><h1>Backups</h1><div class="sub">Database dumps and the file backups taken automatically before each update. Store copies off the server too.</div></div>
  <div class="actions"><form method="post"><?= csrf_field() ?><button class="btn btn-primary" data-once><?= icon('database') ?>Back up database now</button></form></div>
</div>
<div class="card"><div class="table-wrap"><table class="table stack">
  <thead><tr><th>File</th><th>Type</th><th class="num">Size</th><th>Created</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($files as $f): ?>
    <tr><td data-label="File" class="mono strong"><?= e($f['name']) ?></td>
      <td data-label="Type"><?= str_starts_with($f['name'], 'files-') ? 'Application files (pre-update)' : 'Database' ?></td>
      <td data-label="Size" class="num"><?= number_format($f['size'] / 1024, 1) ?> KB</td>
      <td data-label="Created"><?= date('d M Y, h:i A', $f['time']) ?></td>
      <td class="act"><a class="btn btn-sm" href="<?= url('admin/download', ['f' => $f['name']]) ?>"><?= icon('download') ?>Download</a>
        <form method="post" action="<?= url('admin/delete_backup') ?>" style="display:inline" data-confirm="Delete this backup permanently?"><?= csrf_field() ?><input type="hidden" name="f" value="<?= e($f['name']) ?>"><button class="btn btn-sm btn-icon btn-danger"><?= icon('trash') ?></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$files): ?><tr><td colspan="5" class="empty">No backups yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<p class="hint">To restore a database backup, import the .sql file with phpMyAdmin (Import tab) into an empty database.</p>
