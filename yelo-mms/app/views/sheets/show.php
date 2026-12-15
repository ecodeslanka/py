<?php
$st = $s['status'];
$id = (int)$s['id'];
$btn = function (string $route, string $label, string $icon, string $confirm, string $cls = 'btn-primary', bool $reason = false) use ($id) {
    return '<form method="post" action="' . e(url($route)) . '" class="inline" data-confirm="' . e($confirm) . '"' . ($reason ? ' data-reason="1"' : ' data-tone="info"') . ' data-ok="' . e($label) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="btn ' . $cls . '">' . icon($icon) . e($label) . '</button></form>';
};
$a = '<a class="btn" target="_blank" href="' . e(url('order-sheets/print', ['id' => $id])) . '">' . icon('printer') . 'Print loading sheet</a>';
if (in_array($st, ['unloaded', 'completed'], true)) $a .= '<a class="btn" target="_blank" href="' . e(url('order-sheets/print', ['id' => $id, 'kind' => 'unloading'])) . '">' . icon('printer') . 'Print unloading</a>';
if ($st === 'pending' && Auth::can('order_sheets.edit')) $a .= '<a class="btn" href="' . e(url('order-sheets/edit', ['id' => $id])) . '">' . icon('edit') . 'Edit</a>';
if ($st === 'pending' && Auth::can('loading.approve')) $a .= $btn('order-sheets/process', 'Process loading', 'truck', 'Load this sheet? Stock moves from the warehouse to route ' . $s['route_code'] . ' (FIFO by batch).');
if ($st === 'processed' && Auth::can('route_stock_out.approve')) $a .= $btn('order-sheets/stock-out', 'Mark stock out', 'send', 'Mark the vehicle as left with this stock?');
if ($st === 'stock_out_processed' && Auth::can('unloading.create')) $a .= '<a class="btn btn-primary" href="' . e(url('unloading/entry', ['id' => $id])) . '">' . icon('download') . 'Enter unloading</a>';
if ($st === 'unloaded' && Auth::can('unloading.approve')) $a .= $btn('unloading/complete', 'Complete', 'check', 'Mark this sheet as completed? It can no longer be changed.', 'btn-success');
partial('page_head', ['title' => 'Order sheet ' . $s['order_sheet_no'], 'crumbs' => ['Order sheets' => url('order-sheets'), $s['order_sheet_no'] => null], 'actions' => $a]);
$keys = array_keys(OrderSheetsController::FLOW); $pos = array_search($st, $keys, true);
$stamp = ['pending' => [$s['created_at'], $s['created_user']], 'processed' => [$s['loaded_at'], $s['loaded_user']], 'stock_out_processed' => [$s['stock_out_at'], $s['stock_out_user']], 'unloaded' => [$s['unloaded_at'], $s['unloaded_user']], 'completed' => [$s['completed_at'], $s['completed_user']]];
?>
<div class="card mb"><div class="card-body">
  <div class="flow mb">
    <?php foreach (OrderSheetsController::FLOW as $k => $label): $i = array_search($k, $keys, true); ?>
      <?= $i ? '<span class="arrow">›</span>' : '' ?><span class="step <?= $i < $pos ? 'done' : ($i === $pos ? 'now' : '') ?>" title="<?= e(trim(($stamp[$k][0] ?? '') . ' ' . ($stamp[$k][1] ?? ''))) ?>"><?= e($label) ?></span>
    <?php endforeach; ?>
  </div>
  <div class="dl">
    <div><span>Route</span><b><?= e($s['route_code'] . ' · ' . $s['route_name']) ?></b></div>
    <div><span>Month</span><b><?= e($s['order_month']) ?></b></div>
    <div><span>Sales rep / driver</span><b><?= e(($s['rep'] ?: '—') . ' / ' . ($s['driver'] ?: '—')) ?></b></div>
    <div><span>Sales order</span><b><?= e($s['order_no'] ?: '—') ?></b></div>
    <?php foreach (['processed' => 'Loaded', 'stock_out_processed' => 'Stock out', 'unloaded' => 'Unloaded', 'completed' => 'Completed'] as $k => $label): if ($stamp[$k][0]): ?>
      <div><span><?= e($label) ?></span><b><?= e(fdate($stamp[$k][0], 'Y-m-d H:i')) ?> · <?= e($stamp[$k][1]) ?></b></div>
    <?php endif; endforeach; ?>
    <?php if ($s['remarks']): ?><div style="grid-column:span 4"><span>Remarks</span><b><?= e($s['remarks']) ?></b></div><?php endif; ?>
  </div>
</div></div>
<div class="card">
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><?php if ($st === 'pending'): ?><th class="num">Warehouse</th><?php endif; ?><th class="num">Order</th><th class="num">Sample</th><th class="num">Loading</th><th>Loaded from batches</th>
    <?php if (in_array($st, ['unloaded', 'completed'], true)): ?><th class="num">Route bal.</th><th class="num">Unload</th><th class="num">Damage</th><th class="num">Remain</th><?php endif; ?></tr></thead><tbody>
  <?php $t = ['o' => 0, 's' => 0, 'l' => 0, 'u' => 0, 'd' => 0, 'r' => 0, 'b' => 0];
  foreach ($lines as $l): $t['o'] += $l['order_qty']; $t['s'] += $l['sample_qty']; $t['l'] += $l['loading_qty']; $t['u'] += $l['unloading_qty']; $t['d'] += $l['damaged_qty']; $t['r'] += $l['remain_qty']; $t['b'] += $l['route_balance_qty'];
    $short = $st === 'pending' && $l['loading_qty'] > ($avail[$l['item_id']] ?? 0); ?>
    <tr class="<?= $short ? 'row-red' : '' ?>"><td><?= e($l['item_code']) ?> <span class="muted"><?= e($l['item_name']) ?></span><?= ref_si($l['ref_name'] ?? '') ?></td>
      <?php if ($st === 'pending'): ?><td class="num <?= $short ? 'text-red strong' : '' ?>"><?= qty($avail[$l['item_id']] ?? 0) ?></td><?php endif; ?>
      <td class="num"><?= qty($l['order_qty']) ?></td><td class="num"><?= qty($l['sample_qty']) ?></td><td class="num strong"><?= qty($l['loading_qty']) ?></td>
      <td class="small muted"><?= e(implode(', ', array_map(fn($b) => $b['batch_no'] . ' ×' . $b['qty'], $batches[$l['item_id']]['loading'] ?? []))) ?></td>
      <?php if (in_array($st, ['unloaded', 'completed'], true)): ?><td class="num"><?= qty($l['route_balance_qty']) ?></td><td class="num"><?= qty($l['unloading_qty']) ?></td><td class="num <?= $l['damaged_qty'] ? 'text-red' : '' ?>"><?= qty($l['damaged_qty']) ?></td><td class="num"><?= qty($l['remain_qty']) ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody><tfoot><tr><th class="right">Totals</th><?php if ($st === 'pending'): ?><th></th><?php endif; ?><th class="num"><?= qty($t['o']) ?></th><th class="num"><?= qty($t['s']) ?></th><th class="num"><?= qty($t['l']) ?></th><th></th>
    <?php if (in_array($st, ['unloaded', 'completed'], true)): ?><th class="num"><?= qty($t['b']) ?></th><th class="num"><?= qty($t['u']) ?></th><th class="num"><?= qty($t['d']) ?></th><th class="num"><?= qty($t['r']) ?></th><?php endif; ?></tr></tfoot></table></div>
  <div class="pad flex gap">
    <?php if (in_array($st, ['processed', 'stock_out_processed'], true) && Auth::can('order_sheets.reverse')) echo $btn('order-sheets/reverse', $st === 'processed' ? 'Reverse loading' : 'Undo stock out', 'undo', $st === 'processed' ? 'Reverse loading? Stock goes back from the route to the warehouse, same batches.' : 'Move this sheet back to Loaded?', 'btn-sm', true); ?>
    <?php if ($st === 'unloaded' && Auth::can('unloading.reverse')) echo $btn('unloading/reverse', 'Reverse unloading', 'undo', 'Reverse unloading? Stock goes back from the warehouse to the route, same batches.', 'btn-sm', true); ?>
    <?php if ($st === 'pending' && Auth::can('order_sheets.delete')) echo $btn('order-sheets/delete', 'Delete sheet', 'trash', 'Delete this pending order sheet?', 'btn-sm btn-danger', true); ?>
  </div>
</div>
