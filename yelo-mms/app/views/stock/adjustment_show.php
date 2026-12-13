<?php
partial('page_head', ['title' => 'Stock adjustment ' . $a['adj_no'], 'crumbs' => ['Adjustments' => url('adjustments'), $a['adj_no'] => null],
    'actions' => '<button class="btn" onclick="window.print()">' . icon('printer') . 'Print</button>']); ?>
<div class="card mb"><div class="card-body"><div class="dl">
  <div><span>Date</span><b><?= e($a['adj_date']) ?></b></div><div><span>Place</span><b><?= e($a['place']) ?></b></div>
  <div><span>Reason</span><b><?= e($a['reason']) ?></b></div><div><span>Reference</span><b><?= e($a['reference']) ?></b></div>
  <div><span>Posted by</span><b><?= e($a['user']) ?> · <?= e(fdate($a['created_at'], 'Y-m-d H:i')) ?></b></div><div><span>Status</span><b><?= status_badge($a['status']) ?></b></div>
</div></div></div>
<div class="card"><div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th>Batch</th><th>Adjustment</th><th class="num">Qty</th></tr></thead><tbody>
<?php foreach ($lines as $l): ?><tr><td><?= e($l['item_code']) ?> <span class="muted"><?= e($l['item_name']) ?></span></td><td><?= e($l['batch_no']) ?></td><td><?= e(AdjustmentsController::TYPES[$l['adj_type']] ?? $l['adj_type']) ?></td><td class="num"><?= qty($l['qty']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
