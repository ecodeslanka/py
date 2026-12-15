<?php $unl = $kind === 'unloading'; ?>
<div class="meta">
  <div><span>Sheet no</span><b><?= e($s['order_sheet_no']) ?></b></div><div><span>Route</span><?= e($s['route_code'] . ' - ' . $s['route_name']) ?></div><div><span>Month</span><?= e($s['order_month']) ?></div><div><span>Status</span><?= e(OrderSheetsController::FLOW[$s['status']] ?? $s['status']) ?></div>
  <div><span>Sales rep</span><?= e($s['rep'] ?: '—') ?></div><div><span>Driver</span><?= e($s['driver'] ?: '—') ?></div><div><span>Sales order</span><?= e($s['order_no'] ?: '—') ?></div><div><span><?= $unl ? 'Unloaded' : 'Loaded' ?></span><?= e(($unl ? $s['unloaded_at'] : $s['loaded_at']) ?: '—') ?></div>
</div>
<table>
  <thead><tr><th>#</th><th>Item code</th><th>Item</th><?php if ($unl): ?><th class="num">Loading</th><th class="num">Route bal.</th><th class="num">Unload</th><th class="num">Damage</th><th class="num">Remain</th><?php else: ?><th class="num">Order</th><th class="num">Sample</th><th class="num">Loading</th><th>Batches</th><th class="num">Checked</th><?php endif; ?></tr></thead>
  <tbody><?php $n = 0; $t = [0, 0, 0, 0, 0]; foreach ($lines as $l): $n++; ?>
    <tr><td><?= $n ?></td><td><?= e($l['item_code']) ?></td><td><?= e($l['item_name']) ?><?php if (!empty($l['ref_name'])): ?> <span class="si">(<?= e($l['ref_name']) ?>)</span><?php endif; ?></td>
    <?php if ($unl): $t[0] += $l['loading_qty']; $t[1] += $l['route_balance_qty']; $t[2] += $l['unloading_qty']; $t[3] += $l['damaged_qty']; $t[4] += $l['remain_qty']; ?>
      <td class="num"><?= (int)$l['loading_qty'] ?></td><td class="num"><?= (int)$l['route_balance_qty'] ?></td><td class="num"><?= (int)$l['unloading_qty'] ?></td><td class="num"><?= (int)$l['damaged_qty'] ?></td><td class="num"><?= (int)$l['remain_qty'] ?></td>
    <?php else: $t[0] += $l['order_qty']; $t[1] += $l['sample_qty']; $t[2] += $l['loading_qty']; ?>
      <td class="num"><?= (int)$l['order_qty'] ?></td><td class="num"><?= (int)$l['sample_qty'] ?></td><td class="num"><b><?= (int)$l['loading_qty'] ?></b></td><td class="small"><?= e(implode(', ', $batches[$l['item_id']]['loading'] ?? [])) ?></td><td></td>
    <?php endif; ?></tr>
  <?php endforeach; ?></tbody>
  <tfoot><tr><th colspan="3" class="right">Totals</th><?php if ($unl): ?><th class="num"><?= $t[0] ?></th><th class="num"><?= $t[1] ?></th><th class="num"><?= $t[2] ?></th><th class="num"><?= $t[3] ?></th><th class="num"><?= $t[4] ?></th><?php else: ?><th class="num"><?= $t[0] ?></th><th class="num"><?= $t[1] ?></th><th class="num"><?= $t[2] ?></th><th colspan="2"></th><?php endif; ?></tr></tfoot>
</table>
<div class="signs"><div>Prepared by</div><div>Stock keeper</div><div>Driver</div><div>Sales rep</div><div>Checked by</div><div>Approved by</div></div>
