<div class="page-head"><h1>Help centre</h1><?php if (can('support')): ?><a class="btn" href="<?= url('/app/support/new') ?>">Ask our team</a><?php endif; ?></div>
<?php $total = array_sum(array_map('count', $grouped)); $n = count(array_intersect($done, array_merge(...array_map(fn($i) => array_map(fn($t) => (int) $t['id'], $i), array_values($grouped) ?: [[]])))); ?>
<div class="card"><strong>Your progress:</strong> <?= $n ?> of <?= $total ?> guides completed<div class="bar mt"><span style="width:<?= $total ? round($n / $total * 100) : 0 ?>%"></span></div></div>
<div class="grid grid-3"><?php foreach ($grouped as $cat => $items): ?>
  <div class="card"><h3><?= e($cat) ?></h3><ul class="list-plain"><?php foreach ($items as $t): $isDone = in_array((int) $t['id'], $done, true); ?>
    <li class="flex between"><span><?= $isDone ? icon('check-circle','text-success') : icon('circle','muted') ?> <a href="<?= url('/help/' . $t['slug']) ?>" target="_blank"><?= e($t['title']) ?></a><?php if ($t['type'] !== 'article'): ?> <span class="tag"><?= e($t['type']) ?></span><?php endif; ?></span>
      <?php if (!$isDone): ?><form method="post" action="<?= url('/app/tutorial/' . $t['id'] . '/done') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-link">mark done</button></form><?php endif; ?></li><?php endforeach; ?></ul></div>
<?php endforeach; ?></div>
