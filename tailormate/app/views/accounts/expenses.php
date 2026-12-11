<div class="page-head">
  <div><h1>Expenses</h1><div class="sub">Shop and branch expenses. Cancelled expenses stay in history with their reason.</div></div>
  <div class="actions"><button class="btn btn-primary" data-open="expModal"><?= icon('plus') ?>Add expense</button>
    <?php if (can('expense_categories.manage') || can('expenses.manage')): ?><a class="btn" href="<?= url('masters', ['type' => 'expense_categories']) ?>">Categories</a><?php endif; ?></div>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="accounts/expenses">
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($f['from']) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($f['to']) ?>"></div>
    <div class="field"><label>Category</label><select name="category_id"><option value="">All</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected($c['id'], $f['category_id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Person</label><select name="person_id"><option value="">All</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], $f['person_id'] ?? '') ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="field"><label>Status</label><select name="status"><option value="">Active</option><option value="cancelled"<?= selected('cancelled', $f['status'] ?? '') ?>>Cancelled</option><option value="all"<?= selected('all', $f['status'] ?? '') ?>>All</option></select></div>
    <button class="btn"><?= icon('filter') ?>Filter</button>
    <span class="muted small" style="margin-left:auto;align-self:center">Total: <b><?= money($total) ?></b></span>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Person</th><th>Branch</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
          <td data-label="Date" class="nowrap"><?= dmy($r['expense_date']) ?></td>
          <td data-label="Category" class="strong"><?= e($r['category_name'] ?? '-') ?></td>
          <td data-label="Description"><?= e($r['description'] ?: '-') ?><?= $r['cancel_reason'] ? '<span class="sub">Cancelled: ' . e($r['cancel_reason']) . '</span>' : '' ?></td>
          <td data-label="Person"><?= e($r['person_name'] ?? '-') ?></td>
          <td data-label="Branch"><?= e($r['branch_name']) ?></td>
          <td data-label="Amount" class="num"><?= money($r['amount']) ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?></td>
          <td class="act"><?php if ($r['status'] === 'active'): ?>
            <form method="post" action="<?= url('accounts/cancel_expense') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="reason" value=""><button class="btn btn-sm btn-danger" data-ask-reason><?= icon('x') ?>Cancel</button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">No expenses in this period.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($p) ?>
</div>
<dialog class="modal" id="expModal"><form method="post" action="<?= url('accounts/save_expense') ?>">
  <?= csrf_field() ?>
  <div class="modal-head"><h3>Add expense</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <div class="field col-6"><label class="req">Date</label><input type="date" name="expense_date" value="<?= today() ?>" required></div>
    <div class="field col-6"><label class="req">Amount</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
    <div class="field col-6"><label>Category</label><select name="category_id"><option value="">-</option><?php foreach ($categories as $c): if ($c['status'] !== 'active') continue; ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Branch</label><select name="branch_id"><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], Tenant::branchId()) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-12"><label>Staff person (optional)</label><select name="person_id"><option value="">-</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-12"><label>Description</label><input name="description" maxlength="255"></div>
  </div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-primary" data-once>Save expense</button></div>
</form></dialog>
