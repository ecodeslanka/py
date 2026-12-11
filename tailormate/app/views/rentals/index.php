<?php
$prev = date('Y-m', strtotime($start . ' -1 month'));
$next = date('Y-m', strtotime($start . ' +1 month'));
$daysIn = (int)date('t', strtotime($start));
$back = $_SERVER['REQUEST_URI'] ?? url('rentals');
?>
<div class="page-head">
  <div><h1>Rentals</h1><div class="sub">Booking calendar and rental custody. Reserved bookings may overlap; stitched or delivered bookings block the dates.</div></div>
  <div class="actions"><?php if (can('orders.add')): ?><a class="btn btn-accent" href="<?= url('invoices/create', ['type' => 'RO']) ?>"><?= icon('plus') ?>New rentout</a><?php endif; ?></div>
</div>

<div class="card">
  <div class="card-head">
    <div class="actions">
      <a class="btn btn-sm btn-icon" href="<?= url('rentals', ['month' => $prev] + array_diff_key($f, ['r' => 1, 'month' => 1, 'page' => 1])) ?>"><?= icon('chevron-left') ?></a>
      <h2 style="min-width:130px;text-align:center"><?= date('F Y', strtotime($start)) ?></h2>
      <a class="btn btn-sm btn-icon" href="<?= url('rentals', ['month' => $next] + array_diff_key($f, ['r' => 1, 'month' => 1, 'page' => 1])) ?>"><?= icon('chevron-right') ?></a>
      <a class="btn btn-sm" href="<?= url('rentals') ?>">Today</a>
    </div>
    <form method="get" class="actions"><input type="hidden" name="r" value="rentals"><input type="hidden" name="month" value="<?= e($month) ?>">
      <select name="item_id" class="input input-sm" onchange="this.form.submit()" style="width:auto"><option value="">All rental items</option><?php foreach ($allItems as $it): ?><option value="<?= $it['id'] ?>"<?= selected($it['id'], $f['item_id'] ?? '') ?>><?= e($it['name']) ?><?= $it['size'] ? ' (' . e($it['size']) . ')' : '' ?></option><?php endforeach; ?></select>
    </form>
  </div>
  <div class="table-wrap" style="max-height:460px">
    <table class="cal">
      <thead><tr><th style="width:190px;text-align:left;padding-left:8px;position:sticky;left:0;z-index:2">Item</th>
        <?php for ($d = 1; $d <= $daysIn; $d++): $ds = sprintf('%s-%02d', $month, $d); ?><th title="<?= e(dmy($ds)) ?>" style="width:34px"><?= substr(date('D', strtotime($ds)), 0, 2) ?><br><?= $d ?></th><?php endfor; ?></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr><td class="name"><?= e($it['name']) ?><?= $it['size'] ? ' <span class="muted small">(' . e($it['size']) . ')</span>' : '' ?></td>
          <?php for ($d = 1; $d <= $daysIn; $d++): $ds = sprintf('%s-%02d', $month, $d); $cell = $grid[$it['id']][$ds] ?? []; $wk = in_array(date('N', strtotime($ds)), ['6', '7'], true); ?>
            <td class="<?= $wk ? 'wk' : '' ?><?= $ds === today() ? ' today' : '' ?>">
              <?php if ($cell):
                $blocking = array_filter($cell, fn($c) => $c['rental_status'] !== 'reserved');
                $first = $blocking ? reset($blocking) : $cell[0];
                $cls = count($cell) > 1 && !$blocking ? 'multi' : $first['rental_status'];
                $tip = implode("\n", array_map(fn($c) => $c['invoice_no'] . ' - ' . ($c['customer_name'] ?? '') . ' (' . $c['rental_status'] . ') ' . dmy($c['rent_from']) . ' to ' . dmy($c['rent_to']), $cell)); ?>
                <a class="bk bk-<?= e($cls) ?>" href="<?= url('invoices/view', ['id' => $first['invoice_id']]) ?>" title="<?= e($tip) ?>"><?= count($cell) > 1 ? count($cell) : substr(strtoupper($first['rental_status']), 0, 1) ?></a>
              <?php endif; ?>
            </td>
          <?php endfor; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="<?= $daysIn + 1 ?>" class="empty" style="padding:24px">No rental items. Add them in Master Data &rarr; Rentout items.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-body" style="padding-top:4px">
    <div class="legend"><span><i class="bk-reserved"></i>Reserved (R)</span><span><i class="bk-multi"></i>Several reservations</span><span><i class="bk-stitched"></i>Stitched / prepared (S)</span><span><i class="bk-delivered"></i>Delivered (D)</span><span><i style="box-shadow:inset 0 0 0 2px var(--orange)"></i>Today</span></div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Bookings</h2>
    <div class="chip-row">
      <?php foreach (['open' => 'Open', 'overdue' => 'Overdue', 'reserved' => 'Reserved', 'stitched' => 'Stitched', 'delivered' => 'Delivered', 'returned' => 'Returned', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $v): ?>
        <a class="chip<?= ($f['status'] ?? 'open') === $k ? ' active' : '' ?>" href="<?= url('rentals', ['status' => $k, 'month' => $month]) ?>"><?= e($v) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <form class="filters" method="get" style="border-radius:0">
    <input type="hidden" name="r" value="rentals"><input type="hidden" name="month" value="<?= e($month) ?>"><input type="hidden" name="status" value="<?= e($f['status']) ?>">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Invoice, customer, mobile, item"></div>
    <button class="btn"><?= icon('search') ?>Search</button>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Item</th><th>Invoice / customer</th><th>Period</th><th>Status</th><th class="num">Deposit held</th><th>NIC</th><th class="num">Balance</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): $over = $r['rental_status'] === 'delivered' && $r['rent_to'] < today(); ?>
        <tr>
          <td data-label="Item" class="strong"><?= e($r['description']) ?></td>
          <td data-label="Invoice"><a href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e($r['customer_name'] ?? '') ?> <?= e($r['mobile'] ?? '') ?></span></td>
          <td data-label="Period" class="nowrap"><?= dmy($r['rent_from']) ?> &rarr; <?= dmy($r['rent_to']) ?><?= $over ? ' <span class="badge badge-danger">Overdue</span>' : '' ?></td>
          <td data-label="Status"><?= status_badge((string)$r['rental_status']) ?></td>
          <td data-label="Deposit held" class="num"><?= money($r['custody']['deposit_held']) ?> <span class="muted small">/ <?= money($r['deposit']) ?></span></td>
          <td data-label="NIC"><?= $r['custody']['nic_held'] ? '<span class="badge badge-warning">Held</span>' : '<span class="muted">-</span>' ?></td>
          <td data-label="Balance" class="num"><?= money($r['balance']) ?></td>
          <td class="act"><?php if (can('orders.status') && !in_array($r['rental_status'], ['returned', 'cancelled'], true)): ?>
            <button class="btn btn-sm" data-rental-item='<?= e(json_encode(['id' => $r['id'], 'desc' => $r['description'], 'status' => $r['rental_status'], 'held' => $r['custody']['deposit_held'], 'nic' => $r['custody']['nic_held'], 'deposit' => $r['deposit']])) ?>'><?= icon('calendar') ?>Update</button><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="8" class="empty">No bookings found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($p) ?>
</div>

<?php if (can('orders.status')): ?>
<dialog class="modal" id="rentalModal">
  <div class="modal-head"><h3><span id="rtDesc"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body">
    <form method="post" action="<?= url('rentals/status') ?>" style="margin-bottom:14px">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="back" value="<?= e($back) ?>">
      <h4 style="margin-bottom:6px">Booking status</h4>
      <div class="form-grid">
        <div class="field col-6"><select name="status" id="rtStatus"><?php foreach (RentalService::STATUSES as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="field col-6"><input name="condition" placeholder="Condition on return (optional)"></div>
        <div class="field col-12"><input name="notes" placeholder="Notes"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-primary btn-sm" data-once>Update status</button></div>
    </form>
    <form method="post" action="<?= url('rentals/event') ?>">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="back" value="<?= e($back) ?>">
      <h4 style="margin-bottom:6px">Deposit &amp; NIC custody <span class="muted small" id="rtHeld"></span></h4>
      <div class="form-grid">
        <div class="field col-6"><select name="event_type"><?php foreach (['deposit_received', 'deposit_returned', 'nic_received', 'nic_returned', 'damage_fee'] as $k): ?><option value="<?= $k ?>"><?= e(RentalService::EVENTS[$k]) ?></option><?php endforeach; ?></select></div>
        <div class="field col-6"><input type="number" step="0.01" min="0" name="amount" placeholder="Amount (deposit / fee)"></div>
        <div class="field col-12"><input name="notes" placeholder="Notes"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-sm" data-once>Record event</button></div>
    </form>
  </div>
</dialog>
<?php endif; ?>
