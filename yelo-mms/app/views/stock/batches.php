<?php
$a = Auth::can('item_batches.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
$a .= '<button class="btn" type="submit" form="lbl-form">' . icon('printer') . 'Print labels for ticked</button>';
partial('page_head', ['title' => 'Batches', 'crumbs' => ['Stock' => null, 'Batches' => null], 'actions' => $a]);
$canP = Auth::can('items.price');
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="batches">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Batch no, item code or name"></div></div>
    <div class="field"><label>Supplier</label><select class="input" name="f_supplier" data-search data-autosubmit><?= select_options(lookup('suppliers'), input('f_supplier'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Status</label><select class="input" name="f_status" data-autosubmit><?= select_options(['open' => 'Open', 'finished' => 'Finished', 'blocked' => 'Blocked'], input('f_status'), 'id', 'name', true, 'Open + blocked') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <form id="lbl-form" method="get" target="_blank"><input type="hidden" name="r" value="batches/labels">
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all=".lbl-pick"></th><th>Batch</th><th>Item</th><th>Supplier</th><th>Received</th><th class="num">Age</th><th class="num">Received qty</th><th class="num">Warehouse</th><th class="num">Routes</th><th class="num">Damaged</th><?php if ($canP): ?><th class="num">Landed</th><?php endif; ?><th class="num">Assortment</th><th class="num">Ready cash</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 15]); ?>
    <?php foreach ($page['rows'] as $b): ?>
      <tr><td><input type="checkbox" class="lbl-pick" name="ids[]" value="<?= (int)$b['id'] ?>"></td><td class="nowrap"><b><?= e($b['batch_no']) ?></b></td><td><?= e($b['item_code']) ?></td><td><?= e($b['supplier_name'] ?: ucfirst($b['source'])) ?></td><td><?= e($b['received_date']) ?></td><td class="num"><?= (int)$b['age'] ?>d</td>
        <td class="num"><?= qty($b['qty_received'] + $b['free_qty']) ?></td><td class="num"><?= qty($b['wh']) ?></td><td class="num"><?= qty($b['routes']) ?></td><td class="num"><?= $b['damaged'] ? qty($b['damaged']) : '' ?></td>
        <?php if ($canP): ?><td class="num"><?= money($b['landed_cost']) ?></td><?php endif; ?><td class="num"><?= money($b['assortment_price']) ?></td><td class="num"><?= money($b['ready_cash_price']) ?></td><td><?= status_badge($b['status']) ?></td>
        <td><div class="row-actions">
          <?php if (Auth::can('item_batches.price') && $b['status'] === 'open'): ?><button type="button" class="icon-btn" title="Change selling prices" data-reprice='<?= e(json_encode(['id' => $b['id'], 'no' => $b['batch_no'], 'ap' => $b['assortment_price'], 'rp' => $b['ready_cash_price']])) ?>'><?= icon('tag') ?></button><?php endif; ?>
          <?php if (Auth::can('item_batches.select') && $b['status'] !== 'finished'): ?><button type="submit" form="blk-<?= (int)$b['id'] ?>" class="icon-btn" title="<?= $b['status'] === 'blocked' ? 'Unblock' : 'Block (skip in FIFO)' ?>"><?= icon($b['status'] === 'blocked' ? 'check' : 'lock') ?></button><?php endif; ?>
        </div></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  </form>
  <?php foreach ($page['rows'] as $b): ?><form id="blk-<?= (int)$b['id'] ?>" method="post" action="<?= e(url('batches/block-batch')) ?>" data-confirm="<?= $b['status'] === 'blocked' ? 'Unblock' : 'Block' ?> batch <?= e($b['batch_no']) ?>?" data-tone="info"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"></form><?php endforeach; ?>
  <?php partial('pager', ['page' => $page]); ?>
</div>
<script>
document.addEventListener('click', e => {
  const b = e.target.closest('[data-reprice]'); if (!b) return;
  const d = JSON.parse(b.dataset.reprice);
  const bg = document.createElement('div'); bg.className = 'modal-bg';
  bg.innerHTML = `<form class="modal" method="post" action="<?= e(url('batches/save-price')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="${d.id}"><div class="modal-body"><h3>Selling prices · ${d.no}</h3><p>The change is written to the price log.</p>
    <label class="lbl">Assortment price</label><input class="input num mb" type="number" step="0.01" min="0" name="assortment_price" value="${d.ap}">
    <label class="lbl">Ready cash price</label><input class="input num mb" type="number" step="0.01" min="0" name="ready_cash_price" value="${d.rp}">
    <label class="lbl">Reason</label><input class="input" name="reason"></div><div class="modal-foot"><button type="button" class="btn" data-x>Cancel</button><button class="btn btn-primary">Save</button></div></form>`;
  document.body.appendChild(bg); bg.querySelector('[data-x]').onclick = () => bg.remove();
});
</script>
