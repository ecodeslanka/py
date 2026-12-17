<?php
$days = (int)setting('service_reminder_days', 3);
$svc = rows("SELECT s.*, c.name cname, c.mobile cmobile FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id
    WHERE s.status='pending' AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY s.due_date", [$days]);
$claims = rows("SELECT w.*, c.name cname FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id WHERE w.status IN ('open','in_progress') ORDER BY w.claim_date");
$recentClaims = rows("SELECT w.*, c.name cname FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id WHERE w.status IN ('resolved','rejected') AND w.closed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY w.closed_date DESC");
$recentSvc = rows("SELECT s.*, c.name cname FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id WHERE s.status='done' AND s.done_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY s.done_date DESC");
$expiring = rows("SELECT ii.name, ii.serial_nos, ii.invoice_id, i.doc_no, c.name cname, w.name wname, w.expiry_date warranty_expiry FROM invoice_item_warranties w
    JOIN invoice_items ii ON ii.id=w.invoice_item_id JOIN invoices i ON i.id=w.invoice_id AND i.doc_type='invoice' LEFT JOIN customers c ON c.id=i.customer_id
    WHERE w.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY w.expiry_date");
$low = rows("SELECT i.*, u.short_name ushort, t.is_spare FROM items i LEFT JOIN units u ON u.id=i.unit_id LEFT JOIN item_types t ON t.id=i.type_id WHERE " . low_stock_where('i') . " ORDER BY i.stock_qty > 0, i.name LIMIT 30");
$agrV = rows("SELECT v.*, a.agr_no, c.name cname FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id LEFT JOIN customers c ON c.id=a.customer_id
    WHERE a.status='active' AND v.status='pending' AND v.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY v.due_date LIMIT 50", [$days]);
$agrExp = rows("SELECT a.id, a.agr_no, a.end_date, c.name cname FROM agreements a LEFT JOIN customers c ON c.id=a.customer_id WHERE a.status='active' AND a.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY a.end_date");
$today = date('Y-m-d');
layout_start('Notifications', 'notifications');
?>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>AC services due (<?= count($svc) ?>)</h2><a class="btn sm" href="<?= e(url('services?f=due')) ?>">Manage &amp; SMS</a></div>
    <ul class="list"><?php foreach ($svc as $s): $late = $s['due_date'] < $today; ?>
      <li><span class="dot-ic <?= $late ? 'red' : ($s['due_date'] === $today ? 'blue' : 'amber') ?>"><?= icon('wrench', 18) ?></span>
        <div class="grow"><b><?= e($s['cname']) ?> · <?= e($s['item_name']) ?></b><small><?= e($s['label']) ?> · <?= $late ? 'overdue since ' : ($s['due_date'] === $today ? 'due today · ' : 'due ') ?><?= fdate($s['due_date']) ?></small></div>
        <a class="btn sm" href="<?= e(url('services/edit/' . $s['id'])) ?>">Open</a></li>
    <?php endforeach; ?></ul><?= $svc ? '' : '<div class="empty">Nothing due.</div>' ?></div>

  <div class="card"><div class="card-h"><h2>Agreement visits due (<?= count($agrV) ?>)</h2><a class="btn sm" href="<?= e(url('agreements?v=due')) ?>">All visits</a></div>
    <ul class="list"><?php foreach ($agrV as $v): $late = $v['due_date'] < $today; ?>
      <li><span class="dot-ic <?= $late ? 'red' : 'purple' ?>"><?= icon('contract', 18) ?></span><div class="grow"><b><?= e($v['cname'] ?: $v['agr_no']) ?> · <?= $v['kind'] === 'chemical' ? 'Chemical' : 'Regular' ?> service</b><small><?= e($v['agr_no']) ?> · <?= $late ? 'overdue since ' : 'due ' ?><?= fdate($v['due_date']) ?></small></div><a class="btn sm" href="<?= e(url('agreements/view/' . $v['agreement_id'])) ?>">Open</a></li>
    <?php endforeach; ?>
    <?php foreach ($agrExp as $x): ?>
      <li><span class="dot-ic amber"><?= icon('refresh', 18) ?></span><div class="grow"><b><?= e($x['cname'] ?: $x['agr_no']) ?> · agreement ends <?= fdate($x['end_date']) ?></b><small><?= e($x['agr_no']) ?> · renew it</small></div><a class="btn sm" href="<?= e(url('agreements/view/' . $x['id'])) ?>">Renew</a></li>
    <?php endforeach; ?></ul><?= ($agrV || $agrExp) ? '' : '<div class="empty">Nothing due.</div>' ?></div>

  <div class="card"><div class="card-h"><h2>Open warranty claims (<?= count($claims) ?>)</h2></div>
    <ul class="list"><?php foreach ($claims as $c): ?>
      <li><span class="dot-ic red"><?= icon('alert', 18) ?></span><div class="grow"><b><?= e($c['claim_no']) ?> · <?= e($c['item_name']) ?></b><small><?= e($c['cname']) ?> · since <?= fdate($c['claim_date']) ?></small></div><?= status_badge($c['status']) ?><a class="btn sm" href="<?= e(url('claims/edit/' . $c['id'])) ?>">Open</a></li>
    <?php endforeach; ?></ul><?= $claims ? '' : '<div class="empty">No open claims.</div>' ?></div>

  <div class="card"><div class="card-h"><h2>Low stock alerts (<?= low_stock_count() ?>)</h2><a class="btn sm" href="<?= e(url('reports/low')) ?>">Re-order list</a></div>
    <ul class="list"><?php foreach ($low as $l): ?>
      <li><span class="dot-ic <?= $l['stock_qty'] <= 0 ? 'red' : 'amber' ?>"><?= icon($l['is_spare'] ? 'tool' : 'box', 18) ?></span><div class="grow"><b><?= e($l['name']) ?></b><small><?= e($l['item_code']) ?> · alert at <?= e(qty_unit(alert_level($l), $l['ushort'])) ?></small></div><?= stock_badge($l) ?><a class="btn sm" href="<?= e(url('items/view/' . $l['id'] . ($l['is_spare'] ? '?from=spare' : ''))) ?>">Open</a></li>
    <?php endforeach; ?></ul><?= $low ? '' : '<div class="empty">Stock levels look good.</div>' ?></div>

  <div class="card"><div class="card-h"><h2>Warranties expiring in 30 days</h2></div>
    <ul class="list"><?php foreach ($expiring as $x): ?>
      <li><span class="dot-ic amber"><?= icon('shield', 18) ?></span><div class="grow"><b><?= e($x['cname']) ?> · <?= e($x['name']) ?></b><small><?= e($x['wname']) ?><?= $x['serial_nos'] ? ' · ' . e($x['serial_nos']) : '' ?> · expires <?= fdate($x['warranty_expiry']) ?></small></div><a class="btn sm" href="<?= e(url('invoices/view/' . $x['invoice_id'])) ?>"><?= e($x['doc_no']) ?></a></li>
    <?php endforeach; ?></ul><?= $expiring ? '' : '<div class="empty">None.</div>' ?></div>

  <div class="card"><div class="card-h"><h2>Recent activity (7 days)</h2></div>
    <ul class="list">
      <?php foreach ($recentSvc as $s): ?><li><span class="dot-ic green"><?= icon('check', 18) ?></span><div class="grow"><b>Service done · <?= e($s['cname']) ?></b><small><?= e($s['item_name']) ?> · <?= fdate($s['done_date']) ?></small></div></li><?php endforeach; ?>
      <?php foreach ($recentClaims as $c): ?><li><span class="dot-ic green"><?= icon('shield', 18) ?></span><div class="grow"><b>Claim <?= e($c['claim_no']) ?> <?= e($c['status']) ?></b><small><?= e($c['cname']) ?> · <?= fdate($c['closed_date']) ?></small></div></li><?php endforeach; ?>
    </ul><?= ($recentSvc || $recentClaims) ? '' : '<div class="empty">No recent activity.</div>' ?></div>
</div>
<?php layout_end('notifications');
