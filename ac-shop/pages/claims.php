<?php
$statuses = ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'rejected' => 'Rejected'];

if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    q("DELETE FROM warranty_claims WHERE id=?", [$id]);
    flash('success', 'Claim deleted.');
    redirect('claims');
}

function claim_sms(int $cid): array
{
    $c = row("SELECT w.*, cu.name cname, cu.mobile cmobile FROM warranty_claims w LEFT JOIN customers cu ON cu.id=w.customer_id WHERE w.id=?", [$cid]);
    if (!$c) return ['', ''];
    return [(string)$c['cmobile'], sms_render(setting('sms_tpl_claim'), ['customer' => $c['cname'] ?: 'Customer', 'claim_no' => $c['claim_no'], 'item' => $c['item_name'], 'status' => str_replace('_', ' ', $c['status']), 'serial' => $c['serial_no']])];
}

if (in_array($action, ['add', 'edit'], true)) {
    $c = $action === 'edit' ? row("SELECT w.*, cu.name cname, cu.mobile cmobile, i.doc_no, ii.warranty_text, ii.warranty_expiry FROM warranty_claims w LEFT JOIN customers cu ON cu.id=w.customer_id LEFT JOIN invoices i ON i.id=w.invoice_id LEFT JOIN invoice_items ii ON ii.id=w.invoice_item_id WHERE w.id=?", [$id]) : null;
    if ($action === 'edit' && !$c) redirect('claims');
    $inv = null; $lines = [];
    $invId = $c['invoice_id'] ?? (int)get('invoice');
    if ($invId) {
        $inv = row("SELECT i.*, c.name cname, c.mobile cmobile FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE i.id=?", [$invId]);
        $lines = rows("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order", [$invId]);
    }
    $preLine = (int)get('line');

    if (is_post()) {
        check_csrf();
        $status = array_key_exists(post('status'), $statuses) ? post('status') : 'open';
        $closed = in_array($status, ['resolved', 'rejected'], true) ? (post('closed_date') ?: date('Y-m-d')) : null;
        if ($action === 'add') {
            $lineId = (int)post('invoice_item_id');
            $line = $lineId ? row("SELECT * FROM invoice_items WHERE id=?", [$lineId]) : null;
            $custId = $inv['customer_id'] ?? null;
            $prefix = setting('claim_prefix', 'WC-');
            $no = $prefix . str_pad((string)((int)val("SELECT COALESCE(MAX(id),0) FROM warranty_claims") + 1), 5, '0', STR_PAD_LEFT);
            $itemName = $line['name'] ?? post('item_name');
            if ($itemName === '') { flash('error', 'Select the item for the claim.'); redirect('claims/add' . ($invId ? '?invoice=' . $invId : '')); }
            q("INSERT INTO warranty_claims (claim_no, invoice_id, invoice_item_id, customer_id, item_name, serial_no, claim_date, issue, status, resolution, closed_date, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                [$no, $inv['id'] ?? null, $line['id'] ?? null, $custId, $itemName, post('serial_no') ?: ($line['serial_nos'] ?? null), post('claim_date') ?: date('Y-m-d'), post('issue'), $status, post('resolution'), $closed, user()['id']]);
            $id = (int)db()->lastInsertId();
            flash('success', "Claim $no created.");
        } else {
            q("UPDATE warranty_claims SET claim_date=?, serial_no=?, issue=?, status=?, resolution=?, closed_date=? WHERE id=?", [post('claim_date'), post('serial_no'), post('issue'), $status, post('resolution'), $closed, $id]);
            flash('success', 'Claim updated.');
        }
        if (post('send_sms') && sms_enabled()) {
            [$m, $msg] = claim_sms($id);
            if ($m) { [$ok] = sms_send($m, $msg, 'claim'); flash($ok ? 'success' : 'error', $ok ? 'SMS sent.' : 'SMS failed.'); }
        }
        redirect('claims/edit/' . $id);
    }
    layout_start($action === 'add' ? 'New Warranty Claim' : 'Claim ' . $c['claim_no'], 'claims', ['back' => 'claims']);
    ?>
    <div class="grid split">
    <form class="card" method="post"><?= csrf_field() ?>
      <div class="card-h"><h2><?= $action === 'add' ? 'Claim details' : e($c['claim_no'] . ' · ' . $c['item_name']) ?></h2><?= $c ? status_badge($c['status']) : '' ?></div>
      <div class="card-b grid g2">
        <?php if ($action === 'add'): ?>
          <?php if (!$inv): ?>
            <div class="span2 flash info" style="margin:0">Tip: find the sold unit in <a href="<?= e(url('warranty-check')) ?>">Warranty Check</a> and click “New claim” to link it to the invoice automatically.</div>
            <div class="field"><label>Item *</label><input type="text" name="item_name" required></div>
          <?php else: ?>
            <div class="field span2"><label>Item from <?= e($inv['doc_no']) ?> (<?= e($inv['cname']) ?>)</label>
              <select name="invoice_item_id" required><?php foreach ($lines as $l): $st = warranty_status($l['warranty_expiry']); ?>
                <option value="<?= $l['id'] ?>" <?= $preLine == $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?><?= $l['serial_nos'] ? ' — SN ' . e($l['serial_nos']) : '' ?> — <?= $st === 'active' ? 'warranty until ' . fdate($l['warranty_expiry']) : ($st === 'expired' ? 'WARRANTY EXPIRED' : 'no warranty') ?></option>
              <?php endforeach; ?></select></div>
          <?php endif; ?>
        <?php endif; ?>
        <div class="field"><label>Serial no</label><input type="text" name="serial_no" value="<?= e($c['serial_no'] ?? get('serial')) ?>"></div>
        <div class="field"><label>Claim date</label><input type="date" name="claim_date" value="<?= e($c['claim_date'] ?? date('Y-m-d')) ?>"></div>
        <div class="field span2"><label>Issue / complaint</label><textarea name="issue" rows="3"><?= e($c['issue'] ?? '') ?></textarea></div>
        <div class="field"><label>Status</label><select name="status" id="cl_status"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= ($c['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <div class="field" data-show-when="cl_status:resolved,rejected"><label>Closed date</label><input type="date" name="closed_date" value="<?= e($c['closed_date'] ?? date('Y-m-d')) ?>"></div>
        <div class="field span2"><label>Resolution / action taken</label><textarea name="resolution" rows="3"><?= e($c['resolution'] ?? '') ?></textarea></div>
        <?php if (sms_enabled()): ?><div class="field span2"><label class="check"><input type="checkbox" name="send_sms" value="1"> Send status SMS to customer</label></div><?php endif; ?>
        <div class="btns span2"><button class="btn primary">Save claim</button></div>
      </div>
    </form>
    <?php if ($c): ?>
      <div><div class="card"><div class="card-h"><h2>Linked sale</h2></div><div class="card-b"><dl class="kv">
        <dt>Customer</dt><dd><?= $c['customer_id'] ? '<a href="' . e(url('customers/view/' . $c['customer_id'])) . '">' . e($c['cname']) . '</a>' : '-' ?></dd>
        <dt>Mobile</dt><dd><?= e($c['cmobile'] ?: '-') ?></dd>
        <dt>Invoice</dt><dd><?= $c['invoice_id'] ? '<a href="' . e(url('invoices/view/' . $c['invoice_id'])) . '">' . e($c['doc_no']) . '</a>' : '-' ?></dd>
        <dt>Warranties</dt><dd><?php $cw = $c['invoice_item_id'] ? rows("SELECT * FROM invoice_item_warranties WHERE invoice_item_id=?", [$c['invoice_item_id']]) : [];
          foreach ($cw as $w): ?><div><?= e($w['name']) ?> — until <?= fdate($w['expiry_date']) ?> <?= status_badge(warranty_status($w['expiry_date'])) ?></div><?php endforeach; ?><?= $cw ? '' : '-' ?></dd>
      </dl></div></div>
      <?= can_here('delete') ? delete_btn('claims/delete/' . $id, 'Delete claim') : '' ?></div>
    <?php endif; ?>
    </div>
    <?php
    layout_end('claims');
    return;
}

$f = get('f', 'active');
$s = get('s');
$where = []; $p = [];
if ($f === 'active') $where[] = "w.status IN ('open','in_progress')";
elseif (isset($statuses[$f])) { $where[] = 'w.status=?'; $p[] = $f; }
else $where[] = '1=1';
if ($s !== '') { $where[] = '(w.claim_no LIKE ? OR w.serial_no LIKE ? OR w.item_name LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id WHERE $w", $p));
$list = rows("SELECT w.*, c.name cname, c.mobile cmobile, i.doc_no FROM warranty_claims w LEFT JOIN customers c ON c.id=w.customer_id LEFT JOIN invoices i ON i.id=w.invoice_id WHERE $w ORDER BY w.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
layout_start('Warranty Claims', 'claims');
?>
<div class="chips" style="margin-bottom:12px">
  <?php foreach (['active' => 'Open & in progress', 'open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $v): ?><a href="?f=<?= $k ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1"><input type="hidden" name="f" value="<?= e($f) ?>"><div class="field grow"><input type="search" name="s" placeholder="Claim no, serial, item, customer" value="<?= e($s) ?>"></div><button class="btn"><?= icon('search', 16) ?></button></form>
    <a class="btn primary" href="<?= e(url('warranty-check')) ?>"><?= icon('plus', 16) ?> New claim</a>
  </div>
  <table class="tbl cards">
    <thead><tr><th>Claim</th><th>Customer</th><th>Item / serial</th><th>Date</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('claims/edit/' . $r['id'])) ?>"><b><?= e($r['claim_no']) ?></b></a><small><?= e(mb_strimwidth((string)$r['issue'], 0, 60, '…')) ?></small></td>
        <td data-l="Customer"><?= e($r['cname'] ?: '-') ?><br><small><?= e($r['cmobile']) ?></small></td>
        <td data-l="Item"><?= e($r['item_name']) ?><br><small><?= e($r['serial_no']) ?></small></td>
        <td data-l="Date"><?= fdate($r['claim_date']) ?></td>
        <td data-l="Status"><?= status_badge($r['status']) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('claims/edit/' . $r['id'])) ?>"><?= icon('edit', 16) ?> Open</a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('alert', 34) . 'No claims.</div>' ?>
</div>
<?php layout_end('claims');
