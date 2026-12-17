<?php
$today = date('Y-m-d');
$days = (int)setting('service_reminder_days', 3);
$tSales = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM invoices WHERE doc_type='invoice' AND doc_date=?", [$today]);
$mSales = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM invoices WHERE doc_type='invoice' AND doc_date BETWEEN ? AND ?", [date('Y-m-01'), $today]);
$tPaid = (float)val("SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE paid_date=?", [$today]);
$outstanding = (float)val("SELECT COALESCE(SUM(balance),0) FROM invoices WHERE doc_type='invoice' AND balance>0");
$mProfit = is_admin() ? (float)val("SELECT COALESCE(SUM(i.total),0) - COALESCE((SELECT SUM(ii.qty*ii.cost_price) FROM invoice_items ii JOIN invoices x ON x.id=ii.invoice_id WHERE x.doc_type='invoice' AND x.doc_date BETWEEN ? AND ?),0) FROM invoices i WHERE i.doc_type='invoice' AND i.doc_date BETWEEN ? AND ?", [date('Y-m-01'), $today, date('Y-m-01'), $today]) : 0;
$nc = notif_counts();
$due = rows("SELECT s.*, c.name cname, c.mobile cmobile FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id
    WHERE s.status='pending' AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY s.due_date LIMIT 8", [$days]);
$claims = rows("SELECT w.*, c.name cname FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id WHERE w.status IN ('open','in_progress') ORDER BY w.id DESC LIMIT 5");
$recent = rows("SELECT i.*, c.name cname FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id ORDER BY i.id DESC LIMIT 6");
$low = rows("SELECT i.id, i.name, i.item_code, i.stock_qty, i.reorder_level, i.is_service, u.short_name ushort, t.is_spare FROM items i LEFT JOIN units u ON u.id=i.unit_id LEFT JOIN item_types t ON t.id=i.type_id
    WHERE " . low_stock_where('i') . " ORDER BY i.stock_qty > 0, i.stock_qty - COALESCE(i.reorder_level, " . low_stock_default() . "), i.name LIMIT 8");
$outN = (int)val("SELECT COUNT(*) FROM items i WHERE " . low_stock_where('i') . " AND i.stock_qty <= 0");
// last 14 days chart
$chart = [];
foreach (rows("SELECT doc_date d, SUM(total) t FROM invoices WHERE doc_type='invoice' AND doc_date > DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY doc_date") as $r) $chart[$r['d']] = (float)$r['t'];
$max = max([1, ...array_values($chart)]);
layout_start('Dashboard', 'dashboard');
?>
<?php if (($nc['overdue'] + $nc['today']) > 0): ?>
  <a class="flash info" style="display:block" href="<?= e(url('services?f=due')) ?>"><?= icon('bell', 16) ?> <b><?= $nc['today'] ?></b> AC service(s) due today and <b><?= $nc['overdue'] ?></b> overdue — tap to view and send reminders.</a>
<?php endif; ?>
<?php if (($aw = awaiting_installation_count()) > 0): ?>
  <a class="flash info" style="display:block" href="<?= e(url('services?f=install')) ?>"><?= icon('wrench', 16) ?> <b><?= $aw ?></b> sold AC(s) are waiting for installation — set the installation date to start their service schedule.</a>
<?php endif; ?>
<?php if ($nc['low'] > 0): ?>
  <a class="flash warn" style="display:block" href="<?= e(url('reports/low')) ?>"><?= icon('alert', 16) ?> <b><?= $nc['low'] ?></b> item(s) are at or below their alert qty<?= $outN ? ' — <b>' . $outN . '</b> out of stock' : '' ?>. Tap to see the re-order list.</a>
<?php endif; ?>
<?php if ($nc['agr'] > 0): ?>
  <a class="flash info" style="display:block" href="<?= e(url('agreements?v=due')) ?>"><?= icon('contract', 16) ?> <b><?= $nc['agr'] ?></b> maintenance agreement visit(s) are due — tap to see and mark them done.</a>
<?php endif; ?>
<div class="stats">
  <a class="stat blue" href="<?= e(url('reports?from=' . $today . '&to=' . $today)) ?>"><div class="k"><?= icon('file', 16) ?> Today's sales</div><div class="v"><?= money($tSales['t']) ?></div><div class="s"><?= (int)$tSales['n'] ?> invoices · received <?= money($tPaid, false) ?></div></a>
  <a class="stat green" href="<?= e(url('reports')) ?>"><div class="k"><?= icon('chart', 16) ?> This month</div><div class="v"><?= money($mSales['t']) ?></div><div class="s"><?= (int)$mSales['n'] ?> invoices<?= is_admin() ? ' · profit ' . money($mProfit, false) : '' ?></div></a>
  <a class="stat amber" href="<?= e(url('services?f=due')) ?>"><div class="k"><?= icon('wrench', 16) ?> Services due</div><div class="v"><?= $nc['overdue'] + $nc['today'] + $nc['upcoming'] ?></div><div class="s"><?= $nc['overdue'] ?> overdue · <?= $nc['today'] ?> today · <?= $nc['upcoming'] ?> next <?= $days ?>d</div></a>
  <a class="stat red" href="<?= e(url('reports/outstanding')) ?>"><div class="k"><?= icon('money', 16) ?> Outstanding</div><div class="v"><?= money($outstanding) ?></div><div class="s"><?= $nc['claims'] ?> open warranty claims</div></a>
</div>

<div class="grid split">
  <div>
    <div class="card"><div class="card-h"><h2>Today &amp; upcoming AC services</h2><a class="btn sm ghost" href="<?= e(url('services')) ?>">View all</a></div>
      <ul class="list">
      <?php foreach ($due as $s): $late = $s['due_date'] < $today; $tod = $s['due_date'] === $today; ?>
        <li><span class="dot-ic <?= $late ? 'red' : ($tod ? 'blue' : 'amber') ?>"><?= icon('wrench', 18) ?></span>
          <div class="grow"><b><?= e($s['cname'] ?: '-') ?> · <?= e($s['item_name']) ?></b><small><?= e($s['label']) ?> · <?= $late ? '<span class="text-red">overdue ' . fdate($s['due_date']) . '</span>' : ($tod ? '<b>today</b>' : fdate($s['due_date'])) ?><?= $s['cmobile'] ? ' · ' . e($s['cmobile']) : '' ?></small></div>
          <form method="post" class="inline" action="<?= e(url('services/sms/' . $s['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="dashboard"><button class="btn sm ghost" title="Send SMS" <?= sms_enabled() && $s['cmobile'] ? '' : 'disabled' ?>><?= icon('sms', 16) ?></button></form>
          <a class="btn sm" href="<?= e(url('services/edit/' . $s['id'])) ?>">Open</a></li>
      <?php endforeach; ?>
      </ul>
      <?= $due ? '' : '<div class="empty">' . icon('check', 30) . 'No services due in the next ' . $days . ' days.</div>' ?>
    </div>

    <div class="card"><div class="card-h"><h2>Sales — last 14 days</h2></div>
      <div class="card-b"><div style="display:flex;align-items:flex-end;gap:4px;height:140px">
        <?php for ($i = 13; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i days")); $v = $chart[$d] ?? 0; ?>
          <div title="<?= fdate($d) ?>: <?= money($v) ?>" style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end">
            <div style="width:100%;max-width:28px;border-radius:5px 5px 0 0;background:<?= $d === $today ? 'var(--accent)' : 'var(--brand)' ?>;height:<?= max(2, round($v / $max * 115)) ?>px;opacity:<?= $v ? 1 : .2 ?>"></div>
            <small style="font-size:10px"><?= date('d', strtotime($d)) ?></small></div>
        <?php endfor; ?>
      </div></div>
    </div>

    <div class="card"><div class="card-h"><h2>Recent invoices &amp; quotations</h2><a class="btn sm ghost" href="<?= e(url('invoices')) ?>">View all</a></div>
      <ul class="list"><?php foreach ($recent as $r): ?>
        <li><span class="dot-ic <?= $r['doc_type'] === 'invoice' ? 'blue' : 'amber' ?>"><?= icon($r['doc_type'] === 'invoice' ? 'file' : 'quote', 18) ?></span>
          <div class="grow"><b><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><?= e($r['doc_no']) ?></a> · <?= e($r['cname'] ?: 'Walk-in') ?></b><small><?= fdate($r['doc_date']) ?></small></div>
          <div class="tr"><b><?= money($r['total'], false) ?></b><br><?= pay_status($r) ?></div></li>
      <?php endforeach; ?></ul>
      <?= $recent ? '' : '<div class="empty">No invoices yet. <a href="' . e(url('invoices/new')) . '">Create the first one</a>.</div>' ?>
    </div>
  </div>

  <div>
    <div class="card"><div class="card-h"><h2>Quick actions</h2></div><div class="card-b grid g2">
      <a class="btn" href="<?= e(url('invoices/new')) ?>"><?= icon('file', 16) ?> Invoice</a>
      <a class="btn" href="<?= e(url('quotations/new')) ?>"><?= icon('quote', 16) ?> Quotation</a>
      <a class="btn" href="<?= e(url('warranty-check')) ?>"><?= icon('shield', 16) ?> Warranty</a>
      <a class="btn" href="<?= e(url('items/add')) ?>"><?= icon('box', 16) ?> New item</a>
      <a class="btn" href="<?= e(url('jobs/add')) ?>"><?= icon('briefcase', 16) ?> New job</a>
      <a class="btn" href="<?= e(url('grn/new')) ?>"><?= icon('inbox', 16) ?> New GRN</a>
      <a class="btn" href="<?= e(url('calendar')) ?>"><?= icon('calendar', 16) ?> Calendar</a>
      <a class="btn" href="<?= e(url('accounts/expense-add')) ?>"><?= icon('money', 16) ?> Expense</a>
    </div></div>
    <?php $aj = rows("SELECT j.id, j.job_no, j.title, j.status, j.due_date, c.name cname FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id WHERE j.status NOT IN ('billed','cancelled') ORDER BY COALESCE(j.due_date, j.job_date) LIMIT 5"); ?>
    <div class="card"><div class="card-h"><h2>Active jobs</h2><a class="btn sm ghost" href="<?= e(url('jobs')) ?>">All</a></div>
      <ul class="list"><?php foreach ($aj as $j): ?>
        <li><div class="grow"><a href="<?= e(url('jobs/view/' . $j['id'])) ?>"><b><?= e($j['title']) ?></b></a><small><?= e($j['job_no']) ?><?= $j['cname'] ? ' · ' . e($j['cname']) : '' ?><?= $j['due_date'] ? ' · due ' . fdate($j['due_date']) : '' ?></small></div><?= job_badge($j['status']) ?></li>
      <?php endforeach; ?></ul>
      <?= $aj ? '' : '<div class="empty">No active jobs.</div>' ?>
    </div>

    <div class="card"><div class="card-h"><h2>Recent warranty claims</h2><a class="btn sm ghost" href="<?= e(url('claims')) ?>">All</a></div>
      <ul class="list"><?php foreach ($claims as $c): ?>
        <li><div class="grow"><b><a href="<?= e(url('claims/edit/' . $c['id'])) ?>"><?= e($c['claim_no']) ?></a> · <?= e($c['item_name']) ?></b><small><?= e($c['cname']) ?> · <?= fdate($c['claim_date']) ?></small></div><?= status_badge($c['status']) ?></li>
      <?php endforeach; ?></ul>
      <?= $claims ? '' : '<div class="empty" style="padding:18px">No open claims.</div>' ?>
    </div>

    <div class="card"><div class="card-h"><h2>⚠ Low stock alerts (<?= $nc['low'] ?>)</h2><a class="btn sm ghost" href="<?= e(url('reports/low')) ?>">Re-order list</a></div>
      <ul class="list"><?php foreach ($low as $l): ?>
        <li><span class="dot-ic <?= $l['stock_qty'] <= 0 ? 'red' : 'amber' ?>"><?= icon($l['is_spare'] ? 'tool' : 'box', 18) ?></span><div class="grow"><b><a href="<?= e(url('items/view/' . $l['id'] . ($l['is_spare'] ? '?from=spare' : ''))) ?>"><?= e($l['name']) ?></a></b><small><?= e($l['item_code']) ?> · alert at <?= e(qty_unit(alert_level($l), $l['ushort'])) ?></small></div><?= stock_badge($l) ?></li>
      <?php endforeach; ?></ul>
      <?= $low ? '' : '<div class="empty" style="padding:18px">Stock levels look good.</div>' ?>
    </div>
  </div>
</div>
<?php layout_end('dashboard');
