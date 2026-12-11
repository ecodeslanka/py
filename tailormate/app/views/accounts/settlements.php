<div class="page-head">
  <div><h1>Staff Settlements</h1><div class="sub">Earned work amounts for tailors and cutters. Balance = earned &minus; settled.</div></div>
  <div class="actions"><a class="btn" href="<?= url('accounts/history') ?>"><?= icon('clock') ?>Settlement history</a></div>
</div>
<?php if ($summary): ?>
<div class="grid g4" style="margin-bottom:14px">
  <?php foreach (array_slice($summary, 0, 8, true) as $wid => $s): ?>
    <a class="stat" href="<?= url('accounts/settlements', ['worker_id' => $wid] + array_diff_key($f, ['r' => 1, 'worker_id' => 1])) ?>" style="color:inherit">
      <div class="si o"><?= icon('user') ?></div>
      <div style="min-width:0"><div class="lbl"><?= e($s['name']) ?><?= $s['designation'] ? ' &middot; ' . e($s['designation']) : '' ?></div><div class="val"><?= money($s['remaining']) ?></div>
        <div class="small muted">Earned <?= money($s['earned']) ?> &middot; paid <?= money($s['settled']) ?></div></div>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="accounts/settlements">
    <div class="field"><label>Person</label><select name="worker_id"><option value="">All</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"<?= selected($w['id'], $f['worker_id'] ?? '') ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Designation</label><select name="designation_id"><option value="">All</option><?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"<?= selected($d['id'], $f['designation_id'] ?? '') ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Work</label><select name="role"><option value="">Tailor &amp; cutter</option><option value="tailor"<?= selected('tailor', $f['role'] ?? '') ?>>Tailor</option><option value="cutter"<?= selected('cutter', $f['role'] ?? '') ?>>Cutter</option></select></div>
    <div class="field"><label>Order from</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>Order to</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <label class="check" style="height:33px"><input type="checkbox" name="completed" value="1"<?= checked(($f['completed'] ?? '') === '1') ?>> Past pending only</label>
    <label class="check" style="height:33px"><input type="checkbox" name="all" value="1"<?= checked(($f['all'] ?? '') === '1') ?>> Include settled</label>
    <button class="btn"><?= icon('filter') ?>Filter</button>
  </form>
  <form method="post" action="<?= url('accounts/settle') ?>" data-confirm="Record this settlement payment?">
    <?= csrf_field() ?>
    <div class="table-wrap">
      <table class="table stack">
        <thead><tr><?php if (can('payments.add')): ?><th style="width:28px"><input type="checkbox" data-check-all=".settle-cb"></th><?php endif; ?><th>Person</th><th>Work</th><th>Item</th><th>Invoice</th><th>Status</th><th class="num">Earned</th><th class="num">Settled</th><th class="num">Balance</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <?php if (can('payments.add')): ?><td data-label="Select"><?php if ($r['remaining'] > 0): ?><input type="checkbox" class="settle-cb" name="keys[]" value="<?= $r['item_id'] ?>:<?= $r['work_role'] ?>" data-amount="<?= $r['remaining'] ?>"><?php endif; ?></td><?php endif; ?>
            <td data-label="Person" class="strong"><?= e($r['worker_name']) ?></td>
            <td data-label="Work"><span class="badge badge-<?= $r['work_role'] === 'tailor' ? 'info' : 'orange' ?>"><?= ucfirst($r['work_role']) ?></span></td>
            <td data-label="Item"><?= e($r['description']) ?> <span class="muted small">&times;<?= qty($r['qty']) ?></span></td>
            <td data-label="Invoice"><a href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= dmy($r['invoice_date']) ?></span></td>
            <td data-label="Status"><?= color_badge($r['status_name'], $r['status_color']) ?></td>
            <td data-label="Earned" class="num"><?= money($r['earned']) ?></td>
            <td data-label="Settled" class="num"><?= money($r['settled']) ?></td>
            <td data-label="Balance" class="num"><b><?= money($r['remaining']) ?></b></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">No unsettled work for this filter.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($rows): ?><tfoot><tr><td colspan="<?= can('payments.add') ? 6 : 5 ?>">Totals</td><td class="num" data-label="Earned"><?= money(array_sum(array_column($rows, 'earned'))) ?></td><td class="num" data-label="Settled"><?= money(array_sum(array_column($rows, 'settled'))) ?></td><td class="num" data-label="Balance"><?= money(array_sum(array_column($rows, 'remaining'))) ?></td></tr></tfoot><?php endif; ?>
      </table>
    </div>
    <?php if (can('payments.add') && $rows): ?>
    <div class="card-body" style="border-top:1px solid var(--border)">
      <div class="form-grid" style="align-items:end">
        <div class="field col-3"><label>Payment date</label><input type="date" name="paid_at" value="<?= today() ?>"></div>
        <div class="field col-3"><label>Method</label><select name="method"><?php foreach (InvoiceService::PAYMENT_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="field col-3"><label>Notes</label><input name="notes" maxlength="255"></div>
        <div class="col-3" style="text-align:right"><div class="small muted">Selected: <b id="settleTotal">0.00 (0 items)</b></div><button class="btn btn-success" style="margin-top:6px" data-once><?= icon('wallet') ?>Pay selected</button></div>
      </div>
      <p class="hint">Selecting items for several people creates one settlement per person under a shared group ID.</p>
    </div>
    <?php endif; ?>
  </form>
</div>
