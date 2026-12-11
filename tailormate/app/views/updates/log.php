<div class="page-head"><div><h1>Update <?= e($u['version_from']) ?> &rarr; <?= e($u['version_to']) ?> <?= status_badge($u['status']) ?></h1><div class="sub"><?= dmy($u['created_at'], true) ?> &middot; <?= e($u['package_name'] ?? '') ?></div></div>
  <div class="actions"><a class="btn" href="<?= url('updates') ?>"><?= icon('chevron-left') ?>Updates</a></div></div>
<div class="card"><div class="card-body"><pre class="mono small" style="white-space:pre-wrap;margin:0"><?= e($u['log'] ?? '') ?></pre>
<?php if ($u['backup_file']): ?><p class="hint" style="margin-top:12px">File backup: <a href="<?= url('admin/download', ['f' => $u['backup_file']]) ?>" class="mono"><?= e($u['backup_file']) ?></a></p><?php endif; ?>
</div></div>
