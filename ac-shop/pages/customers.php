<?php
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    if (val("SELECT COUNT(*) FROM invoices WHERE customer_id=?", [$id])) flash('error', 'This customer has invoices/quotations and cannot be deleted.');
    else { q("DELETE FROM customers WHERE id=?", [$id]); flash('success', 'Customer deleted.'); }
    redirect('customers');
}

if (in_array($action, ['add', 'edit'], true)) {
    $c = $action === 'edit' ? row("SELECT * FROM customers WHERE id=?", [$id]) : ['name' => '', 'mobile' => '', 'address' => '', 'remark' => ''];
    if (!$c) redirect('customers');
    if (is_post()) {
        check_csrf();
        $d = [post('name'), post('mobile'), post('address'), post('remark')];
        if ($d[0] === '') { flash('error', 'Customer name is required.'); }
        else {
            if ($action === 'edit') q("UPDATE customers SET name=?, mobile=?, address=?, remark=? WHERE id=?", [...$d, $id]);
            else { q("INSERT INTO customers (name, mobile, address, remark) VALUES (?,?,?,?)", $d); $id = (int)db()->lastInsertId(); }
            flash('success', 'Customer saved.');
            redirect('customers/view/' . $id);
        }
    }
    layout_start($action === 'add' ? 'New Customer' : 'Edit Customer', 'customers', ['back' => 'customers']);
    ?>
    <form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
      <div class="card-b grid g2">
        <div class="field"><label>Customer name *</label><input type="text" name="name" required value="<?= e($c['name']) ?>"></div>
        <div class="field"><label>Mobile no</label><input type="tel" name="mobile" value="<?= e($c['mobile']) ?>"></div>
        <div class="field span2"><label>Address</label><textarea name="address" rows="2"><?= e($c['address']) ?></textarea></div>
        <div class="field span2"><label>Remark</label><input type="text" name="remark" value="<?= e($c['remark']) ?>"></div>
        <div class="btns span2"><button class="btn primary">Save customer</button><a class="btn" href="<?= e(url('customers')) ?>">Cancel</a></div>
      </div>
    </form>
    <?php
    layout_end('customers');
    return;
}

if ($action === 'view') {
    $c = row("SELECT * FROM customers WHERE id=?", [$id]);
    if (!$c) redirect('customers');
    $invs = rows("SELECT * FROM invoices WHERE customer_id=? ORDER BY doc_date DESC, id DESC", [$id]);
    $svcs = rows("SELECT * FROM service_schedules WHERE customer_id=? ORDER BY due_date", [$id]);
    $tot = array_sum(array_map(fn($i) => $i['doc_type'] === 'invoice' ? (float)$i['total'] : 0, $invs));
    $bal = array_sum(array_map(fn($i) => $i['doc_type'] === 'invoice' ? (float)$i['balance'] : 0, $invs));
    layout_start($c['name'], 'customers', ['back' => 'customers']);
    ?>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Invoices &amp; quotations</h2><a class="btn primary sm" href="<?= e(url('invoices/new?customer=' . $id)) ?>"><?= icon('plus', 16) ?> New invoice</a></div>
          <table class="tbl cards">
            <thead><tr><th>No</th><th>Date</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($invs as $i): ?>
              <tr><td class="t-main"><a href="<?= e(url('invoices/view/' . $i['id'])) ?>"><b><?= e($i['doc_no']) ?></b></a></td><td data-l="Date"><?= fdate($i['doc_date']) ?></td><td data-l="Total" class="num"><?= money($i['total']) ?></td><td data-l="Balance" class="num"><?= money($i['balance']) ?></td><td data-l="Status"><?= pay_status($i) ?></td></tr>
            <?php endforeach; ?></tbody>
          </table>
          <?= $invs ? '' : '<div class="empty">No invoices yet.</div>' ?>
        </div>
        <?php $agrs = rows("SELECT * FROM agreements WHERE customer_id=? ORDER BY end_date DESC", [$id]); ?>
        <div class="card"><div class="card-h"><h2>Maintenance agreements</h2><a class="btn sm" href="<?= e(url('agreements/add?customer=' . $id)) ?>"><?= icon('plus', 15) ?> Agreement</a></div>
          <ul class="list"><?php foreach ($agrs as $g): ?>
            <li><div class="grow"><b><a href="<?= e(url('agreements/view/' . $g['id'])) ?>"><?= e($g['agr_no']) ?></a></b><small><?= fdate($g['start_date']) ?> – <?= fdate($g['end_date']) ?> · <?= money($g['total']) ?></small></div><?= agr_badge($g) ?></li>
          <?php endforeach; ?></ul>
          <?= $agrs ? '' : '<div class="empty">No agreements.</div>' ?>
        </div>
        <div class="card"><div class="card-h"><h2>AC services</h2></div>
          <ul class="list"><?php foreach ($svcs as $s): ?>
            <li><div class="grow"><b><?= e($s['item_name']) ?> — <?= e($s['label']) ?></b><small>Due <?= fdate($s['due_date']) ?><?= $s['serial_no'] ? ' · SN ' . e($s['serial_no']) : '' ?></small></div><?= status_badge($s['status']) ?><a class="btn sm" href="<?= e(url('services/edit/' . $s['id'])) ?>">Open</a></li>
          <?php endforeach; ?></ul>
          <?= $svcs ? '' : '<div class="empty">No services scheduled.</div>' ?>
        </div>
      </div>
      <div class="card"><div class="card-h"><h2>Customer</h2><a class="btn sm" href="<?= e(url('customers/edit/' . $id)) ?>"><?= icon('edit', 16) ?> Edit</a><?= can_here('delete') ? delete_btn('customers/delete/' . $id) : '' ?></div>
        <div class="card-b"><dl class="kv">
          <dt>Mobile</dt><dd><?= $c['mobile'] ? '<a href="tel:' . e($c['mobile']) . '">' . e($c['mobile']) . '</a>' : '-' ?></dd>
          <dt>Address</dt><dd><?= nl2br(e($c['address'] ?: '-')) ?></dd>
          <dt>Remark</dt><dd><?= e($c['remark'] ?: '-') ?></dd>
          <dt>Total sales</dt><dd><?= money($tot) ?></dd>
          <dt>Outstanding</dt><dd class="<?= $bal > 0 ? 'text-red' : '' ?>"><?= money($bal) ?></dd>
        </dl></div>
      </div>
    </div>
    <?php
    layout_end('customers');
    return;
}

$s = get('s');
$where = '1=1'; $p = [];
if ($s !== '') { $where = '(c.name LIKE ? OR c.mobile LIKE ? OR c.address LIKE ?)'; $p = ["%$s%", "%$s%", "%$s%"]; }
$pg = paginate((int)val("SELECT COUNT(*) FROM customers c WHERE $where", $p));
$list = rows("SELECT c.*, (SELECT COUNT(*) FROM invoices i WHERE i.customer_id=c.id AND i.doc_type='invoice') inv_count,
  (SELECT COALESCE(SUM(balance),0) FROM invoices i WHERE i.customer_id=c.id AND i.doc_type='invoice') due
  FROM customers c WHERE $where ORDER BY c.name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
layout_start('Customers', 'customers');
?>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1"><div class="field grow"><input type="search" name="s" placeholder="Search name, mobile or address" value="<?= e($s) ?>"></div><button class="btn"><?= icon('search', 16) ?></button></form>
    <a class="btn primary" href="<?= e(url('customers/add')) ?>"><?= icon('plus', 16) ?> New customer</a>
  </div>
  <table class="tbl cards">
    <thead><tr><th>Customer</th><th>Mobile</th><th>Address</th><th class="num">Invoices</th><th class="num">Outstanding</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $c): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('customers/view/' . $c['id'])) ?>"><b><?= e($c['name']) ?></b></a><small><?= e($c['remark']) ?></small></td>
        <td data-l="Mobile"><?= e($c['mobile']) ?></td>
        <td data-l="Address"><?= e($c['address']) ?></td>
        <td data-l="Invoices" class="num"><?= (int)$c['inv_count'] ?></td>
        <td data-l="Outstanding" class="num <?= $c['due'] > 0 ? 'text-red b' : '' ?>"><?= money($c['due'], false) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('customers/view/' . $c['id'])) ?>"><?= icon('eye', 16) ?></a> <a class="btn sm ghost" href="<?= e(url('customers/edit/' . $c['id'])) ?>"><?= icon('edit', 16) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('users', 34) . 'No customers found.</div>' ?>
</div>
<?php layout_end('customers');
