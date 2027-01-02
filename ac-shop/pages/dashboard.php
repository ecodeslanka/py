<?php
/* ---------------------------------------------------------------- Dashboard: overview of the shop at a glance */
$today = date('Y-m-d');
$yest = date('Y-m-d', strtotime('-1 day'));
$mFrom = date('Y-m-01');
$days = (int)setting('service_reminder_days', 3);
$admin = is_admin();
$u = user();

// same part of last month (1st .. same day) for a fair comparison
$lmFrom = date('Y-m-01', strtotime('first day of last month'));
$lmTo = date('Y-m-d', min(strtotime(date('Y-m-t', strtotime($lmFrom))), strtotime(date('Y-m-', strtotime($lmFrom)) . date('d'))));

$salesBetween = fn(string $a, string $b) => row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM invoices WHERE doc_type='invoice' AND doc_date BETWEEN ? AND ?", [$a, $b]);
$tSales = $salesBetween($today, $today);
$ySales = $salesBetween($yest, $yest);
$mSales = $salesBetween($mFrom, $today);
$lmSales = $salesBetween($lmFrom, $lmTo);
$tPaid = (float)val("SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE paid_date=? AND method<>'deduction'", [$today]);
$mPaid = (float)val("SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE paid_date BETWEEN ? AND ? AND method<>'deduction'", [$mFrom, $today]);
$out = row("SELECT COALESCE(SUM(balance),0) t, COUNT(DISTINCT customer_id) c, COUNT(*) n FROM invoices WHERE doc_type='invoice' AND balance>0");
$overdueInv = row("SELECT COUNT(*) n, COALESCE(SUM(balance),0) t FROM invoices WHERE doc_type='invoice' AND balance>0 AND doc_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$quotesOpen = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM invoices WHERE doc_type='quotation' AND doc_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");

if ($admin) {
    $mCogs = (float)val("SELECT COALESCE(SUM(ii.qty*ii.cost_price),0) FROM invoice_items ii JOIN invoices x ON x.id=ii.invoice_id WHERE x.doc_type='invoice' AND x.doc_date BETWEEN ? AND ?", [$mFrom, $today]);
    $mProfit = (float)$mSales['t'] - $mCogs;
    $mExp = (float)val("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE exp_date BETWEEN ? AND ?", [$mFrom, $today]);
    $stockVal = fifo_value();
    $stockItems = (int)val("SELECT COUNT(*) FROM items WHERE is_service=0 AND is_active=1 AND stock_qty>0");
    $payables = (float)val("SELECT COALESCE(SUM(s.opening_balance + COALESCE((SELECT SUM(total) FROM grns g WHERE g.supplier_id=s.id),0) - COALESCE((SELECT SUM(amount) FROM supplier_payments p WHERE p.supplier_id=s.id),0)),0) FROM suppliers s");
    $mPurch = (float)val("SELECT COALESCE(SUM(total),0) FROM grns WHERE grn_date BETWEEN ? AND ?", [$mFrom, $today]);
}

$nc = notif_counts();
$aw = awaiting_installation_count();
$outN = (int)val("SELECT COUNT(*) FROM items i WHERE " . low_stock_where('i') . " AND i.stock_qty <= 0");
$jobsLate = (int)val("SELECT COUNT(*) FROM jobs WHERE status IN ('open','in_progress') AND due_date IS NOT NULL AND due_date <= CURDATE()");
$jobCounts = [];
foreach (rows("SELECT status, COUNT(*) n FROM jobs WHERE status NOT IN ('billed','cancelled') GROUP BY status") as $r) $jobCounts[$r['status']] = (int)$r['n'];

// agenda: services, agreement visits, jobs due
$due = rows("SELECT s.*, c.name cname, c.mobile cmobile FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id
    WHERE s.status='pending' AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY s.due_date LIMIT 8", [$days]);
$visits = rows("SELECT v.*, a.agr_no, a.id aid, c.name cname FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id LEFT JOIN customers c ON c.id=a.customer_id
    WHERE v.status='pending' AND a.status='active' AND v.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY v.due_date LIMIT 6", [$days]);
$aj = rows("SELECT j.id, j.job_no, j.title, j.status, j.due_date, c.name cname FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id WHERE j.status NOT IN ('billed','cancelled') ORDER BY j.status='completed', COALESCE(j.due_date, j.job_date) LIMIT 6");
$claims = rows("SELECT w.*, c.name cname FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id WHERE w.status IN ('open','in_progress') ORDER BY w.id DESC LIMIT 5");
$recent = rows("SELECT i.*, c.name cname FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id ORDER BY i.id DESC LIMIT 7");
$low = rows("SELECT i.id, i.name, i.item_code, i.stock_qty, i.reorder_level, i.is_service, u.short_name ushort, t.is_spare FROM items i LEFT JOIN units u ON u.id=i.unit_id LEFT JOIN item_types t ON t.id=i.type_id
    WHERE " . low_stock_where('i') . " ORDER BY i.stock_qty > 0, i.stock_qty - COALESCE(i.reorder_level, " . low_stock_default() . "), i.name LIMIT 6");

// this month: top items, top customers, payment status, payment methods
$topItems = rows("SELECT ii.item_id, ii.name, SUM(ii.qty) q, MAX(ii.unit) unit, SUM(ii.line_total) amt FROM invoice_items ii JOIN invoices x ON x.id=ii.invoice_id
    WHERE x.doc_type='invoice' AND x.doc_date BETWEEN ? AND ? GROUP BY ii.item_id, ii.name ORDER BY amt DESC LIMIT 5", [$mFrom, $today]);
$topCust = rows("SELECT x.customer_id, COALESCE(c.name, 'Walk-in') name, COUNT(*) n, SUM(x.total) amt, SUM(x.balance) bal FROM invoices x LEFT JOIN customers c ON c.id=x.customer_id
    WHERE x.doc_type='invoice' AND x.doc_date BETWEEN ? AND ? GROUP BY x.customer_id, c.name ORDER BY amt DESC LIMIT 5", [$mFrom, $today]);
$st = row("SELECT SUM(balance<=0) paid, SUM(balance>0 AND paid>0) part, SUM(balance>0 AND paid<=0) unpaid FROM invoices WHERE doc_type='invoice' AND doc_date BETWEEN ? AND ?", [$mFrom, $today]);
$st = array_map('intval', $st ?: ['paid' => 0, 'part' => 0, 'unpaid' => 0]);
$stN = max(1, array_sum($st));
$methods = rows("SELECT method, SUM(amount) t FROM invoice_payments WHERE paid_date BETWEEN ? AND ? AND method<>'deduction' GROUP BY method ORDER BY t DESC", [$mFrom, $today]);

// chart: 30 days of sales and money received
$cs = $cp = [];
foreach (rows("SELECT doc_date d, SUM(total) t, COUNT(*) n FROM invoices WHERE doc_type='invoice' AND doc_date > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY doc_date") as $r) $cs[$r['d']] = [(float)$r['t'], (int)$r['n']];
foreach (rows("SELECT paid_date d, SUM(amount) t FROM invoice_payments WHERE paid_date > DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND method<>'deduction' GROUP BY paid_date") as $r) $cp[$r['d']] = (float)$r['t'];
$range = [];
foreach ([7, 14, 30] as $n) {
    $s = $p = $c = 0; $mx = 1;
    for ($i = 0; $i < $n; $i++) { $d = date('Y-m-d', strtotime("-$i days")); $s += $cs[$d][0] ?? 0; $c += $cs[$d][1] ?? 0; $p += $cp[$d] ?? 0; $mx = max($mx, $cs[$d][0] ?? 0, $cp[$d] ?? 0); }
    $range[$n] = ['s' => $s, 'p' => $p, 'c' => $c, 'max' => $mx];
}

/** % change badge: ▲ 12% (green) / ▼ 8% (red) */
$trend = function (float $now, float $prev, string $label): string {
    if ($prev <= 0 && $now <= 0) return '<span class="trend flat">— ' . e($label) . '</span>';
    if ($prev <= 0) return '<span class="trend up">▲ new · ' . e($label) . '</span>';
    $p = ($now - $prev) / $prev * 100;
    if ($p >= 1000) return '<span class="trend up">▲ ' . number_format($now / $prev, 0) . '× ' . e($label) . '</span>';
    return '<span class="trend ' . ($p >= 0 ? 'up' : 'down') . '">' . ($p >= 0 ? '▲' : '▼') . ' ' . number_format(abs($p), 0) . '% ' . e($label) . '</span>';
};
$short = function (float $v): string {
    if ($v >= 1000000) return number_format($v / 1000000, $v >= 10000000 ? 0 : 1) . 'M';
    if ($v >= 1000) return number_format($v / 1000, $v >= 100000 ? 0 : 1) . 'K';
    return number_format($v, 0);
};
$h = (int)date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');

// things that need attention (only the ones with a count)
$att = [];
if ($nc['overdue']) $att[] = ['red', 'wrench', $nc['overdue'], 'Services overdue', url('services?f=due')];
if ($nc['today']) $att[] = ['blue', 'wrench', $nc['today'], 'Services due today', url('services?f=due')];
if ($aw) $att[] = ['blue', 'snow', $aw, 'Waiting for installation', url('services?f=install')];
if ($nc['agr']) $att[] = ['purple', 'contract', $nc['agr'], 'Agreement visits due', url('agreements?v=due')];
if ($jobsLate) $att[] = ['amber', 'briefcase', $jobsLate, 'Jobs due / late', url('jobs')];
if ($outN) $att[] = ['red', 'box', $outN, 'Out of stock', url('reports/low')];
if ($nc['low'] - $outN > 0) $att[] = ['amber', 'alert', $nc['low'] - $outN, 'Low stock items', url('reports/low')];
if ($nc['claims']) $att[] = ['amber', 'shield', $nc['claims'], 'Open warranty claims', url('claims')];
if ($overdueInv['n']) $att[] = ['red', 'money', (int)$overdueInv['n'], 'Unpaid over 30 days', url('reports/outstanding')];

layout_start('Dashboard', 'dashboard');
?>
<div class="dash">

<!-- greeting + quick actions -->
<section class="dash-hero">
  <div class="dh-top">
    <div>
      <div class="dh-date"><?= icon('calendar', 14) ?> <?= date('l, d F Y') ?></div>
      <h1><?= $greet ?>, <?= e(explode(' ', trim($u['full_name'] ?: $u['username']))[0]) ?> 👋</h1>
      <p><?= $att ? count($att) . ' thing' . (count($att) > 1 ? 's' : '') . ' need your attention today.' : 'Everything is up to date — have a great day!' ?></p>
    </div>
    <div class="dh-today">
      <small>Today</small>
      <b><?= money($tSales['t']) ?></b>
      <span><?= (int)$tSales['n'] ?> invoice<?= $tSales['n'] == 1 ? '' : 's' ?> · received <?= money($tPaid, false) ?></span>
    </div>
  </div>
  <div class="dh-actions">
    <a href="<?= e(url('invoices/new')) ?>" class="act-main"><span><?= icon('file', 20) ?></span>Invoice</a>
    <a href="<?= e(url('quotations/new')) ?>"><span><?= icon('quote', 20) ?></span>Quotation</a>
    <a href="<?= e(url('jobs/add')) ?>"><span><?= icon('briefcase', 20) ?></span>Job</a>
    <a href="<?= e(url('grn/new')) ?>"><span><?= icon('in', 20) ?></span>Receive stock</a>
    <a href="<?= e(url('customers/add')) ?>"><span><?= icon('users', 20) ?></span>Customer</a>
    <a href="<?= e(url('warranty-check')) ?>"><span><?= icon('shield', 20) ?></span>Warranty</a>
    <a href="<?= e(url('accounts/expense-add')) ?>"><span><?= icon('wallet', 20) ?></span>Expense</a>
    <a href="<?= e(url('calendar')) ?>"><span><?= icon('calendar', 20) ?></span>Calendar</a>
  </div>
</section>

<!-- needs attention -->
<?php if ($att): ?>
<section class="att-strip" aria-label="Needs attention">
  <?php foreach ($att as [$c, $ic, $n, $lbl, $href]): ?>
    <a class="att <?= $c ?>" href="<?= e($href) ?>"><span class="att-ic"><?= icon($ic, 18) ?></span><span><b><?= $n ?></b><small><?= e($lbl) ?></small></span></a>
  <?php endforeach; ?>
</section>
<?php else: ?>
<div class="att-ok"><?= icon('check', 18) ?> All clear — no overdue services, stock alerts or late jobs.</div>
<?php endif; ?>

<!-- key figures -->
<section class="kpis">
  <a class="kpi" href="<?= e(url('reports?from=' . $today . '&to=' . $today)) ?>">
    <span class="kpi-ic blue"><?= icon('file', 20) ?></span>
    <div><small>Today's sales</small><b><?= money($tSales['t']) ?></b><?= $trend((float)$tSales['t'], (float)$ySales['t'], 'vs yesterday') ?></div></a>
  <a class="kpi" href="<?= e(url('reports/payments')) ?>">
    <span class="kpi-ic teal"><?= icon('wallet', 20) ?></span>
    <div><small>Received this month</small><b><?= money($mPaid) ?></b><span class="kpi-s">Today <?= money($tPaid, false) ?></span></div></a>
  <a class="kpi" href="<?= e(url('reports?from=' . $mFrom . '&to=' . $today)) ?>">
    <span class="kpi-ic green"><?= icon('chart', 20) ?></span>
    <div><small>Sales — <?= date('F') ?></small><b><?= money($mSales['t']) ?></b><?= $trend((float)$mSales['t'], (float)$lmSales['t'], 'vs last month') ?></div></a>
  <a class="kpi" href="<?= e(url('reports/outstanding')) ?>">
    <span class="kpi-ic red"><?= icon('money', 20) ?></span>
    <div><small>Customers owe you</small><b><?= money($out['t']) ?></b><span class="kpi-s"><?= (int)$out['n'] ?> invoices · <?= (int)$out['c'] ?> customers</span></div></a>
  <?php if ($admin): $margin = $mSales['t'] > 0 ? $mProfit / $mSales['t'] * 100 : 0; ?>
  <a class="kpi" href="<?= e(url('reports/profit?from=' . $mFrom . '&to=' . $today)) ?>">
    <span class="kpi-ic green"><?= icon('tag', 20) ?></span>
    <div><small>Gross profit (FIFO)</small><b><?= money($mProfit) ?></b><span class="kpi-s"><?= number_format($margin, 1) ?>% margin · net <?= money($mProfit - $mExp, false) ?></span></div></a>
  <a class="kpi" href="<?= e(url('accounts')) ?>">
    <span class="kpi-ic amber"><?= icon('out', 20) ?></span>
    <div><small>Expenses this month</small><b><?= money($mExp) ?></b><span class="kpi-s">Purchases (GRN) <?= money($mPurch, false) ?></span></div></a>
  <a class="kpi" href="<?= e(url('reports/stock')) ?>">
    <span class="kpi-ic purple"><?= icon('layers', 20) ?></span>
    <div><small>Stock value (FIFO)</small><b><?= money($stockVal) ?></b><span class="kpi-s"><?= $stockItems ?> items in stock · <?= $outN ?> out</span></div></a>
  <a class="kpi" href="<?= e(url('suppliers?f=due')) ?>">
    <span class="kpi-ic grey"><?= icon('truck', 20) ?></span>
    <div><small>You owe suppliers</small><b><?= money($payables) ?></b><span class="kpi-s">Supplier payables</span></div></a>
  <?php else: ?>
  <a class="kpi" href="<?= e(url('services?f=due')) ?>">
    <span class="kpi-ic amber"><?= icon('wrench', 20) ?></span>
    <div><small>Services due</small><b><?= $nc['overdue'] + $nc['today'] + $nc['upcoming'] ?></b><span class="kpi-s"><?= $nc['overdue'] ?> overdue · <?= $nc['today'] ?> today · <?= $nc['upcoming'] ?> next <?= $days ?> days</span></div></a>
  <a class="kpi" href="<?= e(url('jobs')) ?>">
    <span class="kpi-ic purple"><?= icon('briefcase', 20) ?></span>
    <div><small>Active jobs</small><b><?= array_sum($jobCounts) - ($jobCounts['completed'] ?? 0) ?></b><span class="kpi-s"><?= $jobsLate ?> due or late</span></div></a>
  <?php endif; ?>
</section>

<div class="grid split dash-grid">
  <div>
    <!-- sales chart -->
    <div class="card chart-card" id="salesChart" data-range="14">
      <div class="card-h"><h2>Sales &amp; money received</h2>
        <div class="dseg" role="tablist"><?php foreach ([7, 14, 30] as $n): ?><button type="button" data-r="<?= $n ?>" class="<?= $n === 14 ? 'on' : '' ?>"><?= $n ?> days</button><?php endforeach; ?></div></div>
      <div class="card-b">
        <?php foreach ($range as $n => $r): ?>
        <div class="chart-sum" data-for="<?= $n ?>">
          <div><small><span class="lg s"></span>Sales</small><b><?= money($r['s']) ?></b></div>
          <div><small><span class="lg p"></span>Received</small><b><?= money($r['p']) ?></b></div>
          <div><small>Invoices</small><b><?= $r['c'] ?></b></div>
          <div><small>Avg / day</small><b><?= money($r['s'] / $n, false) ?></b></div>
        </div>
        <?php endforeach; ?>
        <div class="bars">
          <?php for ($i = 29; $i >= 0; $i--):
            $d = date('Y-m-d', strtotime("-$i days")); $sv = $cs[$d][0] ?? 0; $pv = $cp[$d] ?? 0;
            $cls = ($i < 7 ? 'r7 ' : '') . ($i < 14 ? 'r14 ' : '') . ($d === $today ? 'today' : ''); ?>
            <div class="bar <?= $cls ?>" data-s="<?= $sv ?>" data-p="<?= $pv ?>">
              <div class="tip"><b><?= date('D d M', strtotime($d)) ?></b>Sales <?= money($sv, false) ?><?= isset($cs[$d]) ? ' (' . $cs[$d][1] . ')' : '' ?><br>Received <?= money($pv, false) ?></div>
              <div class="cols"><i class="s"></i><i class="p"></i></div>
              <small><?= date('d', strtotime($d)) ?></small>
            </div>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <!-- agenda -->
    <div class="card"><div class="card-h"><h2>Today's agenda</h2><a class="btn sm ghost" href="<?= e(url('calendar')) ?>"><?= icon('calendar', 15) ?> Calendar</a></div>
      <?php if (!$due && !$visits): ?>
        <div class="empty"><?= icon('check', 30) ?>No services or agreement visits due in the next <?= $days ?> days.</div>
      <?php endif; ?>
      <?php if ($due): ?><div class="sub-h"><?= icon('wrench', 14) ?> AC services <a href="<?= e(url('services?f=due')) ?>">View all</a></div>
      <ul class="list">
      <?php foreach ($due as $s): $late = $s['due_date'] < $today; $tod = $s['due_date'] === $today; ?>
        <li><span class="dot-ic <?= $late ? 'red' : ($tod ? 'blue' : 'amber') ?>"><?= icon('wrench', 18) ?></span>
          <div class="grow"><b><?= e($s['cname'] ?: '-') ?></b><small><?= e($s['item_name']) ?> · <?= e($s['label']) ?></small>
            <small><?= $late ? '<span class="text-red b">Overdue · ' . fdate($s['due_date']) . '</span>' : ($tod ? '<span class="text-blue b">Today</span>' : 'Due ' . fdate($s['due_date'])) ?><?= $s['cmobile'] ? ' · <a href="tel:' . e($s['cmobile']) . '">' . e($s['cmobile']) . '</a>' : '' ?></small></div>
          <form method="post" class="inline" action="<?= e(url('services/sms/' . $s['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="dashboard"><button class="btn sm ghost" title="Send SMS reminder" <?= sms_enabled() && $s['cmobile'] ? '' : 'disabled' ?>><?= icon('sms', 16) ?></button></form>
          <a class="btn sm" href="<?= e(url('services/edit/' . $s['id'])) ?>">Open</a></li>
      <?php endforeach; ?>
      </ul><?php endif; ?>
      <?php if ($visits): ?><div class="sub-h"><?= icon('contract', 14) ?> Agreement visits <a href="<?= e(url('agreements?v=due')) ?>">View all</a></div>
      <ul class="list">
      <?php foreach ($visits as $v): $late = $v['due_date'] < $today; ?>
        <li><span class="dot-ic purple"><?= icon('contract', 18) ?></span>
          <div class="grow"><b><?= e($v['cname'] ?: '-') ?></b><small><?= e($v['agr_no']) ?> · visit <?= (int)$v['visit_no'] ?> · <?= $v['kind'] === 'chemical' ? 'Chemical wash' : 'Regular service' ?></small>
            <small><?= $late ? '<span class="text-red b">Overdue · ' . fdate($v['due_date']) . '</span>' : ($v['due_date'] === $today ? '<span class="text-blue b">Today</span>' : 'Due ' . fdate($v['due_date'])) ?></small></div>
          <a class="btn sm" href="<?= e(url('agreements/view/' . $v['aid'])) ?>">Open</a></li>
      <?php endforeach; ?>
      </ul><?php endif; ?>
    </div>

    <!-- recent documents -->
    <div class="card"><div class="card-h"><h2>Recent invoices &amp; quotations</h2><a class="btn sm ghost" href="<?= e(url('invoices')) ?>">View all</a></div>
      <ul class="list"><?php foreach ($recent as $r): $inv = $r['doc_type'] === 'invoice'; ?>
        <li><span class="dot-ic <?= $inv ? 'blue' : 'amber' ?>"><?= icon($inv ? 'file' : 'quote', 18) ?></span>
          <div class="grow"><b><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><?= e($r['doc_no']) ?></a> · <?= e($r['cname'] ?: 'Walk-in') ?></b><small><?= fdate($r['doc_date']) ?><?= $inv && $r['balance'] > 0 ? ' · <span class="text-red">due ' . money($r['balance'], false) . '</span>' : '' ?></small></div>
          <div class="tr"><b><?= money($r['total'], false) ?></b><br><?= pay_status($r) ?></div></li>
      <?php endforeach; ?></ul>
      <?= $recent ? '' : '<div class="empty">No invoices yet. <a href="' . e(url('invoices/new')) . '">Create the first one</a>.</div>' ?>
    </div>

    <div class="grid g2 dash-pair">
      <div class="card"><div class="card-h"><h2>Top items — <?= date('M') ?></h2><a class="btn sm ghost" href="<?= e(url('reports/profit')) ?>">Report</a></div>
        <?php $tmax = max([1, ...array_map(fn($r) => (float)$r['amt'], $topItems)]); ?>
        <ul class="rank"><?php foreach ($topItems as $k => $r): ?>
          <li><span class="rk"><?= $k + 1 ?></span><div class="grow"><div class="rk-h"><b><?= $r['item_id'] ? '<a href="' . e(url('items/view/' . $r['item_id'])) . '">' . e($r['name']) . '</a>' : e($r['name']) ?></b><span><?= money($r['amt'], false) ?></span></div>
            <div class="dmeter"><i style="width:<?= round($r['amt'] / $tmax * 100) ?>%"></i></div><small><?= (float)$r['q'] ?> <?= e((string)$r['unit']) ?> sold</small></div></li>
        <?php endforeach; ?></ul>
        <?= $topItems ? '' : '<div class="empty" style="padding:18px">No sales this month yet.</div>' ?>
      </div>
      <div class="card"><div class="card-h"><h2>Top customers — <?= date('M') ?></h2><a class="btn sm ghost" href="<?= e(url('customers')) ?>">All</a></div>
        <?php $cmax = max([1, ...array_map(fn($r) => (float)$r['amt'], $topCust)]); ?>
        <ul class="rank"><?php foreach ($topCust as $k => $r): ?>
          <li><span class="rk"><?= $k + 1 ?></span><div class="grow"><div class="rk-h"><b><?= $r['customer_id'] ? '<a href="' . e(url('customers/view/' . $r['customer_id'])) . '">' . e($r['name']) . '</a>' : e($r['name']) ?></b><span><?= money($r['amt'], false) ?></span></div>
            <div class="dmeter green"><i style="width:<?= round($r['amt'] / $cmax * 100) ?>%"></i></div><small><?= (int)$r['n'] ?> invoice<?= $r['n'] == 1 ? '' : 's' ?><?= $r['bal'] > 0 ? ' · <span class="text-red">owes ' . money($r['bal'], false) . '</span>' : ' · fully paid' ?></small></div></li>
        <?php endforeach; ?></ul>
        <?= $topCust ? '' : '<div class="empty" style="padding:18px">No sales this month yet.</div>' ?>
      </div>
    </div>
  </div>

  <div>
    <!-- month at a glance -->
    <div class="card"><div class="card-h"><h2><?= date('F') ?> at a glance</h2></div>
      <div class="card-b">
        <div class="glance">
          <?php $a = $st['paid'] / $stN * 100; $b = $a + $st['part'] / $stN * 100; ?>
          <div class="donut" style="--a:<?= $a ?>%;--b:<?= $b ?>%"><div><b><?= array_sum($st) ?></b><small>invoices</small></div></div>
          <ul class="legend">
            <li><i class="g"></i>Paid <b><?= $st['paid'] ?></b></li>
            <li><i class="a"></i>Partly paid <b><?= $st['part'] ?></b></li>
            <li><i class="r"></i>Unpaid <b><?= $st['unpaid'] ?></b></li>
          </ul>
        </div>
        <div class="sub-t">Money received by method</div>
        <?php $mmax = max([1, ...array_map(fn($r) => (float)$r['t'], $methods)]); foreach ($methods as $m): ?>
          <div class="mrow"><span><?= e(PAY_METHODS[$m['method']] ?? ucfirst((string)$m['method'])) ?></span><div class="dmeter teal"><i style="width:<?= round($m['t'] / $mmax * 100) ?>%"></i></div><b><?= $short((float)$m['t']) ?></b></div>
        <?php endforeach; ?>
        <?= $methods ? '' : '<p class="muted" style="margin:4px 0 0">No payments this month yet.</p>' ?>
        <dl class="mini-kv">
          <dt>Quotations (30 days)</dt><dd><?= (int)$quotesOpen['n'] ?> · <?= money($quotesOpen['t'], false) ?></dd>
          <dt>Avg invoice</dt><dd><?= money($mSales['n'] ? $mSales['t'] / $mSales['n'] : 0, false) ?></dd>
          <?php if ($overdueInv['n']): ?><dt>Unpaid &gt; 30 days</dt><dd class="text-red"><?= money($overdueInv['t'], false) ?></dd><?php endif; ?>
        </dl>
      </div>
    </div>

    <!-- jobs -->
    <div class="card"><div class="card-h"><h2>Jobs</h2><a class="btn sm ghost" href="<?= e(url('jobs')) ?>">All</a></div>
      <?php if ($jobCounts): ?><div class="job-chips">
        <?php foreach (['open' => 'blue', 'in_progress' => 'amber', 'quoted' => 'grey', 'completed' => 'green'] as $k => $c): if (empty($jobCounts[$k])) continue; ?>
          <a class="<?= $c ?>" href="<?= e(url('jobs?status=' . $k)) ?>"><b><?= $jobCounts[$k] ?></b> <?= e(JOB_STATUSES[$k]) ?></a>
        <?php endforeach; ?></div><?php endif; ?>
      <ul class="list"><?php foreach ($aj as $j): $late = $j['due_date'] && $j['due_date'] <= $today && in_array($j['status'], ['open', 'in_progress'], true); ?>
        <li><div class="grow"><a href="<?= e(url('jobs/view/' . $j['id'])) ?>"><b><?= e($j['title']) ?></b></a><small><?= e($j['job_no']) ?><?= $j['cname'] ? ' · ' . e($j['cname']) : '' ?></small><?= $j['due_date'] ? '<small class="' . ($late ? 'text-red b' : '') . '">Due ' . fdate($j['due_date']) . '</small>' : '' ?></div><?= job_badge($j['status']) ?></li>
      <?php endforeach; ?></ul>
      <?= $aj ? '' : '<div class="empty" style="padding:18px">No active jobs. <a href="' . e(url('jobs/add')) . '">Add a job</a></div>' ?>
    </div>

    <!-- stock -->
    <div class="card"><div class="card-h"><h2>Low stock (<?= $nc['low'] ?>)</h2><a class="btn sm ghost" href="<?= e(url('reports/low')) ?>">Re-order list</a></div>
      <ul class="list"><?php foreach ($low as $l): ?>
        <li><span class="dot-ic <?= $l['stock_qty'] <= 0 ? 'red' : 'amber' ?>"><?= icon($l['is_spare'] ? 'tool' : 'box', 18) ?></span><div class="grow"><b><a href="<?= e(url('items/view/' . $l['id'] . ($l['is_spare'] ? '?from=spare' : ''))) ?>"><?= e($l['name']) ?></a></b><small><?= e($l['item_code']) ?> · alert at <?= e(qty_unit(alert_level($l), $l['ushort'])) ?></small></div><?= stock_badge($l) ?></li>
      <?php endforeach; ?></ul>
      <?= $low ? ($nc['low'] > count($low) ? '<div class="card-f"><a href="' . e(url('reports/low')) . '">+ ' . ($nc['low'] - count($low)) . ' more items</a></div>' : '') : '<div class="empty" style="padding:18px">' . icon('check', 26) . 'Stock levels look good.</div>' ?>
    </div>

    <!-- claims -->
    <div class="card"><div class="card-h"><h2>Open warranty claims</h2><a class="btn sm ghost" href="<?= e(url('claims')) ?>">All</a></div>
      <ul class="list"><?php foreach ($claims as $c): ?>
        <li><span class="dot-ic amber"><?= icon('shield', 18) ?></span><div class="grow"><b><a href="<?= e(url('claims/edit/' . $c['id'])) ?>"><?= e($c['claim_no']) ?></a> · <?= e($c['item_name']) ?></b><small><?= e((string)$c['cname']) ?> · <?= fdate($c['claim_date']) ?></small></div><?= status_badge($c['status']) ?></li>
      <?php endforeach; ?></ul>
      <?= $claims ? '' : '<div class="empty" style="padding:18px">No open claims.</div>' ?>
    </div>
  </div>
</div>
</div>

<script>
(function () {
  var c = document.getElementById('salesChart'); if (!c) return;
  function draw(r) {
    c.dataset.range = r;
    c.querySelectorAll('.dseg button').forEach(function (b) { b.classList.toggle('on', b.dataset.r == r); });
    var bars = [].slice.call(c.querySelectorAll('.bar')).filter(function (b) { return r == 30 || b.classList.contains('r' + r); });
    var mx = 1; bars.forEach(function (b) { mx = Math.max(mx, +b.dataset.s, +b.dataset.p); });
    bars.forEach(function (b) {
      b.querySelector('.s').style.height = Math.max(+b.dataset.s ? 3 : 0, b.dataset.s / mx * 100) + '%';
      b.querySelector('.p').style.height = Math.max(+b.dataset.p ? 3 : 0, b.dataset.p / mx * 100) + '%';
    });
  }
  c.querySelectorAll('.dseg button').forEach(function (b) { b.addEventListener('click', function () { draw(b.dataset.r); }); });
  draw(window.innerWidth < 600 ? 7 : 14);
})();
</script>
<?php layout_end('dashboard');
