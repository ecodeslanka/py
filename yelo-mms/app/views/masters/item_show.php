<?php
$actions = Auth::can('items.edit') ? '<a class="btn btn-primary" href="' . e(url('items/edit', ['id' => $item['id']])) . '">' . icon('edit') . 'Edit item</a>' : '';
partial('page_head', ['title' => $item['item_code'] . ' · ' . $item['item_name'], 'crumbs' => ['Items' => url('items'), $item['item_code'] => null], 'actions' => $actions]);
$tot = array_sum(array_column($locations, 'good'));
?>
<div class="card">
  <div class="card-body">
    <div class="dl">
      <div><span>Category</span><b><?= e($item['category']) ?></b></div>
      <div><span>Reference name</span><b class="si"><?= e(($item['ref_name'] ?? '') ?: '—') ?></b></div>
      <div><span>Warranty</span><b><?= e(($item['warranty'] ?? '') ?: 'No') ?></b></div>
      <div><span>Manufacturer</span><b><?= e(trim(($item['manufacturer_name'] ?? '') . ' ' . ($item['manufacturer_code'] ?? '') . ' ' . ($item['manufacturer_item_name'] ?? '')) ?: '—') ?></b></div>
      <div><span>Status</span><b><?= status_badge((int)$item['is_active'] ? 'active' : 'inactive') ?></b></div>
      <?php if (Auth::can('items.price')): ?><div><span>Purchase price</span><b><?= money($item['purchase_price']) ?></b></div><?php endif; ?>
      <div><span>Assortment price</span><b><?= money($item['assortment_price']) ?></b></div>
      <div><span>Ready cash price</span><b><?= money($item['ready_cash_price']) ?></b></div>
      <div><span>Stock (good)</span><b><?= qty($tot) ?></b></div>
      <?php if (!empty($item['item_image'])): ?><div><span>Picture</span><b><a href="<?= e(public_url($item['item_image'])) ?>" target="_blank"><img class="img-thumb" src="<?= e(public_url($item['item_image'])) ?>" alt=""></a></b></div><?php endif; ?>
    </div>
  </div>
  <div class="tabs">
    <?php foreach (['stock' => 'Stock by place', 'batches' => 'Batches', 'card' => 'Stock card', 'prices' => 'Price history'] as $k => $l): ?>
      <a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('items/show', ['id' => $item['id'], 'tab' => $k])) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($tab === 'stock'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Place</th><th class="num">Good</th><th class="num">Damaged</th></tr></thead><tbody>
      <?php if (!$locations) partial('empty', ['cols' => 3, 'text' => 'No stock for this item yet.']); ?>
      <?php foreach ($locations as $l): ?><tr><td><?= e($l['place']) ?></td><td class="num"><?= qty($l['good']) ?></td><td class="num"><?= qty($l['damaged']) ?></td></tr><?php endforeach; ?>
    </tbody><tfoot><tr><td>Total</td><td class="num"><?= qty($tot) ?></td><td class="num"><?= qty(array_sum(array_column($locations, 'damaged'))) ?></td></tr></tfoot></table></div>
  <?php elseif ($tab === 'batches'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Batch no</th><th>Received</th><th>Supplier</th><th class="num">Received</th><th class="num">On hand</th><th class="num">Damaged</th><?php if (Auth::can('items.price')): ?><th class="num">Purchase</th><th class="num">Landed</th><?php endif; ?><th class="num">Assortment</th><th class="num">Ready cash</th><th>Status</th></tr></thead><tbody>
      <?php if (!$batches) partial('empty', ['cols' => 11]); ?>
      <?php foreach ($batches as $b): ?><tr><td><?= e($b['batch_no']) ?></td><td><?= e($b['received_date']) ?></td><td><?= e($b['supplier_name'] ?: ucfirst($b['source'])) ?></td><td class="num"><?= qty($b['qty_received'] + $b['free_qty']) ?></td><td class="num"><?= qty($b['on_hand']) ?></td><td class="num"><?= qty($b['damaged']) ?></td>
        <?php if (Auth::can('items.price')): ?><td class="num"><?= money($b['purchase_price']) ?></td><td class="num"><?= money($b['landed_cost']) ?></td><?php endif; ?>
        <td class="num"><?= money($b['assortment_price']) ?></td><td class="num"><?= money($b['ready_cash_price']) ?></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php elseif ($tab === 'card'): ?>
    <form class="filters" method="get"><input type="hidden" name="r" value="items/show"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="tab" value="card">
      <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
      <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
      <div class="field"><label>&nbsp;</label><button class="btn">Show</button></div></form>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Type</th><th>Place</th><th>Batch</th><th>Reference</th><th>Cond.</th><th class="num">In</th><th class="num">Out</th><th class="num">Running (good, all places)</th><th>User</th></tr></thead><tbody>
      <tr><td colspan="8" class="strong">Opening balance at <?= e($from) ?></td><td class="num strong"><?= qty($opening) ?></td><td></td></tr>
      <?php $run = $opening; foreach ($moves as $m): if ($m['condition_status'] === 'good') $run += $m['qty_in'] - $m['qty_out']; ?>
        <tr><td class="nowrap"><?= e(fdate($m['moved_at'], 'Y-m-d H:i')) ?></td><td><?= e(str_replace('_', ' ', $m['movement_type'])) ?></td><td><?= e($m['place']) ?></td><td><?= e($m['batch_no']) ?></td><td><?= e($m['reference_no']) ?></td><td><?= e($m['condition_status']) ?></td>
          <td class="num"><?= $m['qty_in'] ? qty($m['qty_in']) : '' ?></td><td class="num"><?= $m['qty_out'] ? qty($m['qty_out']) : '' ?></td><td class="num"><?= qty($run) ?></td><td><?= e($m['user']) ?></td></tr>
      <?php endforeach; ?>
      <tr><td colspan="8" class="strong">Closing balance at <?= e($to) ?></td><td class="num strong"><?= qty($run) ?></td><td></td></tr>
    </tbody></table></div>
    <p class="help pad">Transfers between the warehouse and a route show an Out and an In, so the running total of all places stays the same.</p>
  <?php else: ?>
    <?php $pts = array_reverse(array_values(array_filter($prices, fn($p) => in_array($p['price_type'], ['current assortment', 'assortment'], true)))); if (count($pts) > 1):
      $vals = array_map(fn($p) => (float)$p['new_price'], $pts); $mx = max($vals) ?: 1; $mn = min($vals); $w = 600; $h = 90; $n = count($vals);
      $path = ''; foreach ($vals as $i => $v) { $x = $n > 1 ? $i * ($w / ($n - 1)) : 0; $y = $h - (($v - $mn) / max(1, $mx - $mn)) * ($h - 10) - 5; $path .= ($i ? 'L' : 'M') . round($x, 1) . ' ' . round($y, 1); } ?>
      <div class="card-body"><div class="small muted">Assortment price over time</div><svg viewBox="0 0 <?= $w ?> <?= $h ?>" style="width:100%;max-width:640px;height:90px"><path d="<?= $path ?>" fill="none" stroke="#e11d2a" stroke-width="2"/></svg></div>
    <?php endif; ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Price type</th><th class="num">Old</th><th class="num">New</th><th class="num">Change</th><th>Source</th><th>Reference</th><th>Status</th><th>User</th></tr></thead><tbody>
      <?php if (!$prices) partial('empty', ['cols' => 9, 'text' => 'No price changes yet.']); ?>
      <?php foreach ($prices as $p): ?><tr><td class="nowrap"><?= e(fdate($p['created_at'], 'Y-m-d H:i')) ?></td><td><?= e($p['price_type']) ?></td><td class="num"><?= money($p['old_price']) ?></td><td class="num"><?= money($p['new_price']) ?></td>
        <td class="num <?= abs((float)$p['change_pct']) > PriceService::alertPct() ? 'text-red strong' : '' ?>"><?= e(number_format((float)$p['change_pct'], 2)) ?>%</td><td><?= e($p['source']) ?></td><td><?= e($p['reference_no']) ?></td><td><?= status_badge($p['status']) ?></td><td><?= e($p['user']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>
