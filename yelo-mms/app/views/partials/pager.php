<?php /** @var array $page */ $from = $page['total'] ? (($page['page'] - 1) * $page['per_page'] + 1) : 0; $to = min($page['total'], $page['page'] * $page['per_page']); ?>
<div class="pager">
  <span><?= $from ?>–<?= $to ?> of <?= number_format($page['total']) ?></span>
  <form method="get" class="inline">
    <?php foreach (query_except(['per', 'page']) as $k => $v): if (is_array($v)) continue; ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <select name="per" data-autosubmit><?php foreach ([25, 50, 100] as $n): ?><option value="<?= $n ?>" <?= $page['per_page'] == $n ? 'selected' : '' ?>><?= $n ?> / page</option><?php endforeach; ?></select>
  </form>
  <?php if ($page['pages'] > 1): ?>
  <div class="pages">
    <?php $p = $page['page']; $last = $page['pages'];
    $show = array_unique(array_filter([1, $p - 2, $p - 1, $p, $p + 1, $p + 2, $last], fn($x) => $x >= 1 && $x <= $last)); sort($show); $prev = 0;
    if ($p > 1): ?><a href="?<?= e(http_build_query(query_except(['page'], ['page' => $p - 1]))) ?>">‹</a><?php endif;
    foreach ($show as $n): if ($prev && $n - $prev > 1): ?><span>…</span><?php endif; $prev = $n;
      if ($n == $p): ?><span class="cur"><?= $n ?></span><?php else: ?><a href="?<?= e(http_build_query(query_except(['page'], ['page' => $n]))) ?>"><?= $n ?></a><?php endif;
    endforeach;
    if ($p < $last): ?><a href="?<?= e(http_build_query(query_except(['page'], ['page' => $p + 1]))) ?>">›</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>
