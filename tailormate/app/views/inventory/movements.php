<div class="page-head">
  <div><h1>Stock Movement Ledger</h1><div class="sub">Receipts, sales, consumption, adjustments, transfers and reversals.</div></div>
  <div class="actions"><a class="btn" href="<?= url('inventory', ['type' => ($f['type'] ?? '') ?: 'material']) ?>"><?= icon('chevron-left') ?>Inventory</a></div>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="inventory/movements"><input type="hidden" name="item_id" value="<?= e($f['item_id'] ?? '') ?>">
    <div class="field"><label>Type</label><select name="type"><option value="">All</option><option value="material"<?= selected('material', $f['type'] ?? '') ?>>Materials</option><option value="readymade"<?= selected('readymade', $f['type'] ?? '') ?>>Ready-made</option></select></div>
    <div class="field"><label>Reason</label><select name="reason"><option value="">All</option><?php foreach (InventoryService::REASONS as $k => $v): ?><option value="<?= $k ?>"<?= selected($k, $f['reason'] ?? '') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <button class="btn"><?= icon('filter') ?>Filter</button>
    <?php if (!empty($f['item_id'])): ?><a class="btn btn-link" href="<?= url('inventory/movements', ['type' => $f['type'] ?? '']) ?>">Show all items</a><?php endif; ?>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Date</th><th>Item</th><th>Branch</th><th>Reason</th><th class="num">Qty</th><th class="num">Balance</th><th>Reference / notes</th><th>By</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Date" class="nowrap"><?= dmy($r['created_at'], true) ?></td>
          <td data-label="Item" class="strong"><?= e($r['item_name']) ?></td>
          <td data-label="Branch"><?= e($r['branch_name']) ?></td>
          <td data-label="Reason"><span class="badge badge-<?= (float)$r['qty'] >= 0 ? 'success' : 'warning' ?>"><?= e(InventoryService::REASONS[$r['reason']] ?? $r['reason']) ?></span></td>
          <td data-label="Qty" class="num" style="color:<?= (float)$r['qty'] < 0 ? 'var(--danger)' : 'var(--success)' ?>"><?= (float)$r['qty'] > 0 ? '+' : '' ?><?= qty($r['qty']) ?> <?= e($r['unit'] ?? '') ?></td>
          <td data-label="Balance" class="num"><?= qty($r['balance_after']) ?></td>
          <td data-label="Notes"><?= e($r['notes'] ?: '-') ?></td>
          <td data-label="By"><?= e($r['actor_name'] ?? '-') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">No movements recorded.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($p) ?>
</div>
