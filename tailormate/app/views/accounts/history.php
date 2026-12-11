<div class="page-head">
  <div><h1>Settlement History</h1><div class="sub">Cancelled settlements are kept with their reason and release the work for re-settlement.</div></div>
  <div class="actions"><a class="btn" href="<?= url('accounts/settlements') ?>"><?= icon('chevron-left') ?>Settlements</a></div>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="accounts/history">
    <div class="field"><label>Group ID</label><input name="group" value="<?= e($f['group'] ?? '') ?>"></div>
    <div class="field"><label>Person</label><select name="worker_id"><option value="">All</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"<?= selected($w['id'], $f['worker_id'] ?? '') ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <button class="btn"><?= icon('filter') ?>Filter</button>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Date</th><th>Person</th><th>Group</th><th>Method</th><th class="num">Items</th><th class="num">Amount</th><th>Status</th><th>By</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
          <td data-label="Date" class="nowrap"><?= dmy($r['paid_at']) ?></td>
          <td data-label="Person" class="strong"><?= e($r['worker_name']) ?></td>
          <td data-label="Group"><a href="<?= url('accounts/history', ['group' => $r['group_ref']]) ?>" class="mono small"><?= e($r['group_ref']) ?></a></td>
          <td data-label="Method"><?= e(InvoiceService::PAYMENT_METHODS[$r['method']] ?? $r['method']) ?></td>
          <td data-label="Items" class="num"><?= (int)$r['line_count'] ?></td>
          <td data-label="Amount" class="num"><?= money($r['amount']) ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?><?= $r['cancel_reason'] ? '<span class="sub">' . e($r['cancel_reason']) . '</span>' : '' ?></td>
          <td data-label="By"><?= e($r['created_by_name'] ?? '-') ?></td>
          <td class="act"><?php if ($r['status'] === 'active' && can('payments.cancel')): ?>
            <form method="post" action="<?= url('accounts/cancel_settlement') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="reason" value=""><button class="btn btn-sm btn-danger" data-ask-reason><?= icon('undo') ?>Cancel</button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="9" class="empty">No settlements found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($p) ?>
</div>
