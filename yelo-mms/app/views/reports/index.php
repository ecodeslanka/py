<?php partial('page_head', ['title' => 'Reports', 'crumbs' => ['Reports' => null]]);
$icons = ['Samples' => 'clipboard', 'Stock' => 'box', 'Loading' => 'truck', 'Purchasing' => 'cart', 'System' => 'shield']; ?>
<div class="grid grid-3">
<?php foreach ($groups as $g => $list): ?>
  <div class="card"><div class="card-head"><span class="stat-ic" style="width:28px;height:28px;background:var(--gray-bg)"><?= icon($icons[$g] ?? 'chart') ?></span><h3><?= e($g) ?></h3></div>
    <div class="report-list"><?php foreach ($list as $r): ?><a href="<?= e($r['url']) ?>"><?= icon(!empty($r['link']) ? 'arrow-left' : 'chart') ?><span><?= e($r['title']) ?></span><?= icon('chevron') ?></a><?php endforeach; ?></div>
  </div>
<?php endforeach; ?>
</div>
