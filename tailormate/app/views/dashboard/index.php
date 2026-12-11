<?php $shop = Tenant::shop(); $max = max(1, max($days)); ?>
<div class="page-head">
  <div><h1>Good <?= (int)date('H') < 12 ? 'morning' : ((int)date('H') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', Auth::user()['name'])[0]) ?></h1>
    <div class="sub"><?= e($shop['name']) ?> &middot; <?= date('l, d F Y') ?></div></div>
  <div class="actions">
    <?php if (can('orders.add')): ?>
      <a class="btn btn-sm" href="<?= url('invoices/create', ['type' => 'SO']) ?>">Sales Order</a>
      <a class="btn btn-sm" href="<?= url('invoices/create', ['type' => 'RO']) ?>">Rentout</a>
      <a class="btn btn-sm" href="<?= url('invoices/create', ['type' => 'RM']) ?>">Ready Made</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid g4" style="margin-bottom:14px">
  <div class="stat"><div class="si g"><?= icon('money') ?></div><div><div class="lbl">Today's receipts</div><div class="val"><?= money($income_today) ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('chart') ?></div><div><div class="lbl">Receipts this month</div><div class="val"><?= money($income_month) ?></div></div></div>
  <div class="stat"><div class="si o"><?= icon('wallet') ?></div><div><div class="lbl">Outstanding balances</div><div class="val"><?= money($outstanding) ?></div></div></div>
  <div class="stat"><div class="si r"><?= icon('money') ?></div><div><div class="lbl">Expenses this month</div><div class="val"><?= money($expenses_month) ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('scissors') ?></div><div><div class="lbl">Items in production</div><div class="val"><?= $in_production ?></div></div></div>
  <div class="stat"><div class="si o"><?= icon('clock') ?></div><div><div class="lbl">Due today / overdue</div><div class="val"><?= $due_today ?> <span class="muted" style="font-size:13px">/</span> <span style="color:var(--danger)"><?= $overdue_items ?></span></div></div></div>
  <div class="stat"><div class="si"><?= icon('calendar') ?></div><div><div class="lbl">Rentals out / overdue</div><div class="val"><?= $rent_out ?> <span class="muted" style="font-size:13px">/</span> <span style="color:var(--danger)"><?= $rent_overdue ?></span></div></div></div>
  <div class="stat"><div class="si r"><?= icon('box') ?></div><div><div class="lbl">Low stock items</div><div class="val"><?= $low_stock ?></div></div></div>
</div>

<div class="split">
  <div>
    <div class="card">
      <div class="card-head"><h2>Receipts &middot; last 7 days</h2><span class="muted small">Based on payments received</span></div>
      <div class="card-body">
        <div class="bars">
          <?php foreach ($days as $d => $v): ?>
            <div class="bar<?= $d === today() ? ' today' : '' ?>" title="<?= e(dmy($d)) ?>: <?= money($v) ?>">
              <b><?= $v > 0 ? e(number_format($v / 1000, $v < 10000 ? 1 : 0)) . 'k' : '' ?></b>
              <i style="height:<?= round($v / $max * 100) ?>%"></i>
              <span><?= date('D', strtotime($d)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Recent invoices</h2><a class="btn btn-sm" href="<?= url('invoices') ?>">View all</a></div>
      <div class="table-wrap">
        <table class="table stack">
          <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $r): ?>
            <tr class="<?= $r['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
              <td data-label="Invoice"><a class="strong" href="<?= url('invoices/view', ['id' => $r['id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e(invoice_type_label($r['invoice_type'])) ?></span></td>
              <td data-label="Customer"><?= e($r['customer_name'] ?? 'Walk-in') ?></td>
              <td data-label="Date"><?= dmy($r['invoice_date']) ?></td>
              <td data-label="Total" class="num"><?= money($r['total']) ?></td>
              <td data-label="Balance" class="num"><?= (float)$r['balance'] > 0 ? '<b style="color:var(--orange-2)">' . money($r['balance']) . '</b>' : money(0) ?></td>
              <td data-label="Status"><?= status_badge($r['status']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recent): ?><tr><td colspan="6" class="empty">No invoices yet. Create your first invoice to get started.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h2>Production by status</h2><a class="btn btn-sm" href="<?= url('production') ?>">Queue</a></div>
      <div class="card-body">
        <?php if (!$by_status): ?><p class="muted">No items in production.</p><?php endif; ?>
        <?php foreach ($by_status as $s): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px dashed var(--border)"><?= color_badge($s['name'], $s['color']) ?><b><?= (int)$s['n'] ?></b></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Deliveries due (3 days)</h2></div>
      <div class="card-body tight">
        <table class="table"><tbody>
          <?php foreach ($deliveries as $d): ?>
            <tr><td><a class="strong" href="<?= url('invoices/view', ['id' => $d['invoice_id']]) ?>"><?= e($d['invoice_no']) ?></a><span class="sub"><?= e($d['description']) ?> &middot; <?= e($d['customer_name'] ?? '') ?></span></td>
              <td class="num"><span style="color:<?= $d['item_date'] < today() ? 'var(--danger)' : 'inherit' ?>"><?= dmy($d['item_date']) ?></span><span class="sub"><?= color_badge($d['status_name'], $d['status_color']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (!$deliveries): ?><tr><td class="empty">Nothing due.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Rentals starting this week</h2><a class="btn btn-sm" href="<?= url('rentals') ?>">Calendar</a></div>
      <div class="card-body tight">
        <table class="table"><tbody>
          <?php foreach ($rent_upcoming as $r): ?>
            <tr><td><a class="strong" href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e($r['description']) ?> &middot; <?= e($r['customer_name'] ?? '') ?></span></td>
              <td class="num"><?= dmy($r['rent_from']) ?><span class="sub"><?= status_badge($r['rental_status']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (!$rent_upcoming): ?><tr><td class="empty">No rentals starting this week.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
  </div>
</div>
