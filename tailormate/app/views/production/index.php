<?php $back = $_SERVER['REQUEST_URI'] ?? url('production'); ?>
<div class="page-head">
  <div><h1>Production Queue</h1><div class="sub">Tailoring items by status, person and delivery date. Status changes are kept as history.</div></div>
</div>
<div class="chip-row" style="margin-bottom:12px">
  <a class="chip<?= !input_int('status_id') && input('show') !== 'all' ? ' active' : '' ?>" href="<?= url('production') ?>">Open items</a>
  <?php foreach ($counts as $c): ?>
    <a class="chip<?= input_int('status_id') === (int)$c['id'] ? ' active' : '' ?>" href="<?= url('production', ['status_id' => $c['id']]) ?>"><i class="dot" style="width:8px;height:8px;border-radius:50%;background:<?= e($c['color']) ?>"></i><?= e($c['name']) ?> <b><?= (int)$c['n'] ?></b></a>
  <?php endforeach; ?>
  <a class="chip<?= input('overdue') === '1' ? ' active' : '' ?>" href="<?= url('production', ['overdue' => 1]) ?>" style="color:var(--danger)">Overdue</a>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="production"><input type="hidden" name="status_id" value="<?= e($f['status_id'] ?? '') ?>">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Invoice, customer, item"></div>
    <div class="field"><label>Person</label><select name="worker_id"><option value="">Anyone</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"<?= selected($w['id'], $f['worker_id'] ?? '') ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Due from</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>Due to</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <label class="check" style="height:33px"><input type="checkbox" name="unassigned" value="1"<?= checked(($f['unassigned'] ?? '') === '1') ?>> Unassigned</label>
    <label class="check" style="height:33px"><input type="checkbox" name="show" value="all"<?= checked(($f['show'] ?? '') === 'all') ?>> Include completed</label>
    <button class="btn"><?= icon('filter') ?>Filter</button>
  </form>
  <form method="post" action="<?= url('production/bulk') ?>">
    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="table-wrap">
      <table class="table stack">
        <thead><tr><?php if (can('orders.status')): ?><th style="width:28px"><input type="checkbox" data-check-all=".pcb"></th><?php endif; ?><th>Due</th><th>Item</th><th>Invoice / customer</th><th>Status</th><th>Tailor</th><th>Cutter</th><th>Branch</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $over = $r['item_date'] && $r['item_date'] < today(); ?>
          <tr>
            <?php if (can('orders.status')): ?><td data-label="Select"><input type="checkbox" class="pcb" name="items[]" value="<?= $r['id'] ?>"></td><?php endif; ?>
            <td data-label="Due" class="nowrap" style="<?= $over ? 'color:var(--danger);font-weight:600' : '' ?>"><?= dmy($r['item_date']) ?></td>
            <td data-label="Item"><span class="strong"><?= e($r['description']) ?></span> <span class="muted small">&times;<?= qty($r['qty']) ?></span><?= $r['notes'] ? '<span class="sub">' . e($r['notes']) . '</span>' : '' ?></td>
            <td data-label="Invoice"><a href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e($r['customer_name'] ?? '') ?> <?= e($r['mobile'] ?? '') ?></span></td>
            <td data-label="Status"><?= color_badge($r['status_name'], $r['status_color']) ?></td>
            <td data-label="Tailor"><?= e($r['tailor_name'] ?? '-') ?></td>
            <td data-label="Cutter"><?= e($r['cutter_name'] ?? '-') ?></td>
            <td data-label="Branch"><?= e($r['branch_name']) ?></td>
            <td class="act"><?php if (can('orders.status')): ?><button type="button" class="btn btn-sm" data-status-item='<?= e(json_encode(['id' => $r['id'], 'desc' => $r['description'], 'status' => $r['status_id'], 'tailor' => $r['tailor_id'], 'cutter' => $r['cutter_id'], 'tamt' => $r['tailor_amount'], 'camt' => $r['cutter_amount']])) ?>'><?= icon('refresh') ?>Update</button><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">No items in this view.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="pager">
      <?php if (can('orders.status') && $rows): ?>
        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><span class="small muted">Move selected to</span>
          <select name="status_id" class="input input-sm" style="width:auto"><?php foreach ($statuses as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
          <button class="btn btn-sm btn-primary">Apply</button></div>
      <?php endif; ?>
      <?= pager($p) ?>
    </div>
  </form>
</div>

<?php if (can('orders.status')): ?>
<dialog class="modal" id="statusModal"><form method="post" action="<?= url('production/status') ?>">
  <?= csrf_field() ?><input type="hidden" name="item_id" id="stItem"><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="modal-head"><h3>Update <span id="stDesc"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <div class="field col-12"><label class="req">Status</label><select name="status_id" id="stStatus"><?php foreach ($statuses as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Tailor</label><select name="tailor_id" id="stTailor"><option value="">-</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Tailor amount</label><input type="number" step="0.01" min="0" name="tailor_amount" id="stTamt"></div>
    <div class="field col-6"><label>Cutter</label><select name="cutter_id" id="stCutter"><option value="">-</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Cutter amount</label><input type="number" step="0.01" min="0" name="cutter_amount" id="stCamt"></div>
    <div class="field col-12"><label>Notes</label><input name="notes" maxlength="255"></div>
  </div><p class="hint">Leave amounts empty to use the item's standard rate.</p></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-primary" data-once>Save status</button></div>
</form></dialog>
<?php endif; ?>
