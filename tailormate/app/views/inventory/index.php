<div class="page-head">
  <div><h1>Inventory</h1><div class="sub">Branch stock for materials and ready-made items. Every change is recorded in the movement ledger.</div></div>
  <div class="actions">
    <a class="btn" href="<?= url('inventory/movements', ['type' => $type]) ?>"><?= icon('activity') ?>Movement ledger</a>
    <?php if (can('inventory.adjust')): ?><button class="btn btn-primary" data-open="adjModal"><?= icon('plus') ?>Receive / adjust</button><?php endif; ?>
  </div>
</div>
<div class="tabs">
  <a class="<?= $type === 'material' ? 'active' : '' ?>" href="<?= url('inventory', ['type' => 'material']) ?>">Materials</a>
  <a class="<?= $type === 'readymade' ? 'active' : '' ?>" href="<?= url('inventory', ['type' => 'readymade']) ?>">Ready-made items</a>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="inventory"><input type="hidden" name="type" value="<?= e($type) ?>">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Name or code"></div>
    <?php if (count($branches) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All branches</option><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <label class="check" style="height:33px"><input type="checkbox" name="low" value="1"<?= checked(($f['low'] ?? '') === '1') ?>> Low stock only</label>
    <button class="btn"><?= icon('filter') ?>Filter</button>
    <span class="muted small" style="margin-left:auto;align-self:center">Stock value at cost: <b><?= money($value) ?></b></span>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Item</th><th>Code</th><th><?= $type === 'material' ? 'Unit' : 'Size' ?></th><th class="num">Cost</th><th class="num">Selling</th><th class="num">Reorder at</th><th class="num">In stock</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $low = (float)$r['reorder_level'] > 0 && (float)$r['qty'] <= (float)$r['reorder_level']; ?>
        <tr>
          <td data-label="Item" class="strong"><?= e($r['name']) ?></td>
          <td data-label="Code"><?= e($r['code'] ?: '-') ?></td>
          <td data-label="<?= $type === 'material' ? 'Unit' : 'Size' ?>"><?= e(($type === 'material' ? $r['unit'] : $r['size']) ?: '-') ?></td>
          <td data-label="Cost" class="num"><?= money($r['cost_price']) ?></td>
          <td data-label="Selling" class="num"><?= money($r['selling_price']) ?></td>
          <td data-label="Reorder at" class="num"><?= qty($r['reorder_level']) ?></td>
          <td data-label="In stock" class="num"><b style="color:<?= $low ? 'var(--danger)' : 'var(--navy)' ?>"><?= qty($r['qty']) ?></b><?= $low ? ' <span class="badge badge-danger">Low</span>' : '' ?></td>
          <td class="act"><a class="btn btn-sm" href="<?= url('inventory/movements', ['type' => $type, 'item_id' => $r['id']]) ?>">Ledger</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">No items. Add them in Master Data.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (can('inventory.adjust')): ?>
<dialog class="modal" id="adjModal"><form method="post" action="<?= url('inventory/adjust') ?>">
  <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>">
  <div class="modal-head"><h3>Receive / adjust <?= $type === 'material' ? 'material' : 'ready-made' ?> stock</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <div class="field col-12"><label class="req">Item</label><select name="item_id" required><option value="">Select...</option><?php foreach ($rows as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?><?= $type === 'readymade' && $r['size'] ? ' (' . e($r['size']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label class="req">Action</label><select name="mode" onchange="document.getElementById('toBranch').style.display=this.value==='transfer'?'':'none'">
      <option value="receipt">Receive stock (purchase)</option><option value="in">Adjust in (+)</option><option value="out">Adjust out (-)</option><?php if (count($branches) > 1): ?><option value="transfer">Transfer to branch</option><?php endif; ?></select></div>
    <div class="field col-6"><label class="req">Branch</label><select name="branch_id"><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], Tenant::branchId()) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6" id="toBranch" style="display:none"><label>To branch</label><select name="to_branch_id"><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label class="req">Quantity</label><input type="number" step="0.001" min="0.001" name="qty" required></div>
    <div class="field col-6"><label>Unit cost</label><input type="number" step="0.01" min="0" name="unit_price"></div>
    <div class="field col-12"><label>Notes / reason</label><input name="notes" maxlength="255" placeholder="Supplier, GRN no, or reason for adjustment"></div>
  </div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-primary" data-once>Save</button></div>
</form></dialog>
<?php endif; ?>
