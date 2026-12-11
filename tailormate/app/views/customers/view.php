<div class="page-head">
  <div><h1><?= e($c['name']) ?></h1><div class="sub">Customer since <?= dmy($c['created_at']) ?></div></div>
  <div class="actions">
    <a class="btn" href="<?= url('customers') ?>"><?= icon('chevron-left') ?>Back</a>
    <?php if (can('orders.add')): ?><a class="btn btn-accent" href="<?= url('invoices/create', ['customer_id' => $c['id']]) ?>"><?= icon('plus') ?>New invoice</a><?php endif; ?>
    <?php if (can('customers.edit')): ?><a class="btn" href="<?= url('customers/edit', ['id' => $c['id']]) ?>"><?= icon('edit') ?>Edit</a><?php endif; ?>
    <?php if (can('customers.delete') && !$invoices): ?>
      <form method="post" action="<?= url('customers/delete') ?>" data-confirm="Delete this customer?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-danger"><?= icon('trash') ?>Delete</button></form>
    <?php endif; ?>
  </div>
</div>
<div class="split">
  <div class="card">
    <div class="card-head"><h2>Invoices</h2></div>
    <div class="table-wrap"><table class="table stack">
      <thead><tr><th>Invoice</th><th>Date</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $r): ?>
        <tr class="<?= $r['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
          <td data-label="Invoice"><a class="strong" href="<?= url('invoices/view', ['id' => $r['id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e(invoice_type_label($r['invoice_type'])) ?></span></td>
          <td data-label="Date"><?= dmy($r['invoice_date']) ?></td>
          <td data-label="Total" class="num"><?= money($r['total']) ?></td>
          <td data-label="Paid" class="num"><?= money($r['paid']) ?></td>
          <td data-label="Balance" class="num"><?= money($r['balance']) ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$invoices): ?><tr><td colspan="6" class="empty">No invoices yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div>
    <div class="card"><div class="card-head"><h2>Details</h2></div><div class="card-body">
      <dl class="kv">
        <dt>Mobile</dt><dd><?= e($c['mobile'] ?: '-') ?></dd>
        <dt>NIC</dt><dd class="mono"><?= e(mask_nic($c['nic']) ?: '-') ?></dd>
        <dt>Birthday</dt><dd><?= dmy($c['birthday']) ?></dd>
        <dt>Email</dt><dd><?= e($c['email'] ?: '-') ?></dd>
        <dt>Address</dt><dd><?= e($c['address'] ?: '-') ?></dd>
        <dt>Notes</dt><dd><?= nl2br(e($c['notes'] ?: '-')) ?></dd>
      </dl>
    </div></div>
    <?php if ($measurements): ?>
    <div class="card"><div class="card-head"><h2>Recent measurements</h2></div><div class="card-body">
      <?php $grp = []; foreach ($measurements as $m) { $grp[$m['description'] . ' &middot; ' . dmy($m['created_at'])][] = $m; } ?>
      <?php foreach (array_slice($grp, 0, 4, true) as $label => $ms): ?>
        <div style="margin-bottom:10px"><b class="small"><?= $label ?></b>
          <div class="meas-grid" style="grid-template-columns:repeat(auto-fill,minmax(90px,1fr))"><?php foreach ($ms as $m): ?><div><label><?= e($m['name']) ?></label><b><?= e($m['value']) ?></b></div><?php endforeach; ?></div>
        </div>
      <?php endforeach; ?>
    </div></div>
    <?php endif; ?>
  </div>
</div>
