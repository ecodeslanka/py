<?php
$s = get('s');
$results = [];
$stockHits = [];
if ($s !== '') {
    $results = rows("SELECT ii.*, i.doc_no, i.doc_date, i.customer_id, c.name cname, c.mobile cmobile, c.address caddress
        FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id AND i.doc_type='invoice' LEFT JOIN customers c ON c.id=i.customer_id
        WHERE ii.serial_nos LIKE ? OR i.doc_no = ? OR (c.mobile <> '' AND c.mobile = ?)
        ORDER BY i.doc_date DESC LIMIT 50", ["%$s%", $s, $s]);
    $stockHits = rows("SELECT s.*, it.name FROM item_serials s JOIN items it ON it.id=s.item_id WHERE s.serial_no = ? AND s.status='in_stock'", [$s]);
}
layout_start('Warranty Check', 'warranty-check');
?>
<form class="card" method="get"><div class="card-b">
  <label>Serial no, invoice no or customer mobile</label>
  <div class="btns" style="flex-wrap:nowrap"><input type="search" name="s" value="<?= e($s) ?>" autofocus placeholder="e.g. SN123456" style="flex:1"><button class="btn primary"><?= icon('search', 18) ?> Check</button></div>
</div></form>

<?php if ($s !== '' && !$results && !$stockHits): ?>
  <div class="result-hero bad"><?= icon('alert', 32) ?><div><b>No sale found</b>Nothing matches “<?= e($s) ?>”. Check the number and try again.</div></div>
<?php endif; ?>

<?php foreach ($stockHits as $h): ?>
  <div class="result-hero" style="background:var(--blue-soft);color:var(--blue)"><?= icon('box', 32) ?><div><b>In stock — not sold yet</b><?= e($h['name']) ?> · serial <?= e($h['serial_no']) ?> · <a href="<?= e(url('items/view/' . $h['item_id'])) ?>">open item</a></div></div>
<?php endforeach; ?>

<?php $results = attach_line_warranties($results);
foreach ($results as $r):
    $st = warranty_status($r['warranty_expiry']);   // latest expiry of all warranties on the line
    $daysLeft = $r['warranty_expiry'] ? (int)floor((strtotime($r['warranty_expiry']) - strtotime(date('Y-m-d'))) / 86400) : null;
    $svcs = rows("SELECT * FROM service_schedules WHERE invoice_id=? AND item_name=? ORDER BY due_date", [$r['invoice_id'], $r['name']]);
    $claims = rows("SELECT * FROM warranty_claims WHERE invoice_item_id=? OR (invoice_id=? AND item_name=?) ORDER BY id DESC", [$r['id'], $r['invoice_id'], $r['name']]); ?>
  <div class="card">
    <div class="result-hero <?= $st === 'active' ? 'ok' : 'bad' ?>" style="margin:0;border-radius:var(--radius) var(--radius) 0 0">
      <?= icon($st === 'active' ? 'shield' : 'alert', 32) ?>
      <div><b><?= $st === 'active' ? 'Under warranty' : ($st === 'expired' ? 'Warranty expired' : 'No warranty on this item') ?></b>
        <?= $st === 'active' ? (count(array_filter($r['warranties'], fn($w) => warranty_status($w['expiry_date']) === 'active')) . ' of ' . count($r['warranties']) . ' warranties active · longest until ' . fdate($r['warranty_expiry'])) : ($st === 'expired' ? 'Expired on ' . fdate($r['warranty_expiry']) : '') ?></div>
    </div>
    <div class="card-b grid g2">
      <dl class="kv">
        <dt>Item</dt><dd><?= e($r['name']) ?></dd>
        <dt>Serial no</dt><dd><?= e($r['serial_nos'] ?: '-') ?></dd>
        <dt>Warranties</dt><dd><?php foreach ($r['warranties'] as $w): $ws = warranty_status($w['expiry_date']); $dl = (int)floor((strtotime((string)$w['expiry_date']) - strtotime(date('Y-m-d'))) / 86400); ?>
          <div style="margin-bottom:4px"><?= e($w['name']) ?> (<?= e(period_text((int)$w['period_count'], $w['period_unit'])) ?>)<br><small>until <?= fdate($w['expiry_date']) ?></small>
            <?= $ws === 'active' ? '<span class="badge green">Active · ' . $dl . ' days left</span>' : '<span class="badge red">Expired</span>' ?></div>
        <?php endforeach; ?><?= $r['warranties'] ? '' : '-' ?></dd>
        <dt>Invoice</dt><dd><a href="<?= e(url('invoices/view/' . $r['invoice_id'])) ?>"><?= e($r['doc_no']) ?></a> · <?= fdate($r['doc_date']) ?></dd>
        <dt>Customer</dt><dd><?= $r['customer_id'] ? '<a href="' . e(url('customers/view/' . $r['customer_id'])) . '">' . e($r['cname']) . '</a>' : 'Walk-in' ?></dd>
        <dt>Mobile</dt><dd><?= e($r['cmobile'] ?: '-') ?></dd>
      </dl>
      <div>
        <div class="section-title">Services</div>
        <?php foreach ($svcs as $sv): ?><div style="margin-bottom:4px"><?= e($sv['label']) ?> · <?= fdate($sv['due_date']) ?> <?= status_badge($sv['status'] === 'pending' && $sv['due_date'] < date('Y-m-d') ? 'overdue' : $sv['status']) ?></div><?php endforeach; ?>
        <?= $svcs ? '' : '<span class="muted">No services</span>' ?>
        <div class="section-title mt">Claims</div>
        <?php foreach ($claims as $cl): ?><div style="margin-bottom:4px"><a href="<?= e(url('claims/edit/' . $cl['id'])) ?>"><?= e($cl['claim_no']) ?></a> · <?= fdate($cl['claim_date']) ?> <?= status_badge($cl['status']) ?></div><?php endforeach; ?>
        <?= $claims ? '' : '<span class="muted">No previous claims</span>' ?>
      </div>
      <div class="btns span2">
        <a class="btn primary" href="<?= e(url('claims/add?' . http_build_query(['invoice' => $r['invoice_id'], 'line' => $r['id'], 'serial' => $r['serial_nos']]))) ?>"><?= icon('plus', 16) ?> New warranty claim</a>
        <a class="btn" href="<?= e(url('invoices/print/' . $r['invoice_id'])) ?>" target="_blank"><?= icon('print', 16) ?> Invoice</a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php layout_end('warranty-check');
