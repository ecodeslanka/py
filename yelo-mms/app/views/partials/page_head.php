<div class="page-head">
  <div>
    <div class="crumbs"><a href="<?= e(url('dashboard')) ?>">Home</a><?php foreach (($crumbs ?? []) as $l => $u): ?> / <?php if ($u): ?><a href="<?= e($u) ?>"><?= e($l) ?></a><?php else: ?><?= e($l) ?><?php endif; ?><?php endforeach; ?></div>
    <h1><?= e($title) ?></h1>
  </div>
  <?php if (!empty($actions)): ?><div class="actions"><?= $actions ?></div><?php endif; ?>
</div>
