<?php
/* Suppliers — maintenance, balances, ledger and payments */

if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    if (val("SELECT COUNT(*) FROM grns WHERE supplier_id=?", [$id]) || val("SELECT COUNT(*) FROM supplier_payments WHERE supplier_id=?", [$id])) {
        q("UPDATE suppliers SET is_active=0 WHERE id=?", [$id]);
        flash('info', 'This supplier has GRNs / payments, so it was deactivated instead of deleted.');
    } else { q("DELETE FROM suppliers WHERE id=?", [$id]); flash('success', 'Supplier deleted.'); }
    redirect('suppliers');
}

if ($action === 'payment-delete' && is_post()) {
    check_csrf();
    require_delete();
    $p = row("SELECT * FROM supplier_payments WHERE id=?", [$id]);
    if ($p) { q("DELETE FROM supplier_payments WHERE id=?", [$id]); flash('success', 'Payment deleted.'); redirect('suppliers/view/' . $p['supplier_id']); }
    redirect('suppliers');
}

if (in_array($action, ['add', 'edit'], true)) {
    $sp = $action === 'edit' ? row("SELECT * FROM suppliers WHERE id=?", [$id]) : ['name' => '', 'contact_person' => '', 'mobile' => '', 'email' => '', 'address' => '', 'opening_balance' => 0, 'notes' => '', 'is_active' => 1];
    if (!$sp) redirect('suppliers');
    if (is_post()) {
        check_csrf();
        $d = [post('name'), post('contact_person'), post('mobile'), post('email'), post('address'), num(post('opening_balance')), post('notes'), post('is_active') ? 1 : 0];
        if ($d[0] === '') flash('error', 'Supplier name is required.');
        else {
            if ($action === 'edit') q("UPDATE suppliers SET name=?, contact_person=?, mobile=?, email=?, address=?, opening_balance=?, notes=?, is_active=? WHERE id=?", [...$d, $id]);
            else { q("INSERT INTO suppliers (name, contact_person, mobile, email, address, opening_balance, notes, is_active) VALUES (?,?,?,?,?,?,?,?)", $d); $id = (int)db()->lastInsertId(); }
            flash('success', 'Supplier saved.');
            redirect(get('return') === 'grn' ? 'grn/new?supplier=' . $id : 'suppliers/view/' . $id);
        }
        $sp = array_merge($sp, $_POST);
    }
    layout_start($action === 'add' ? 'New Supplier' : 'Edit Supplier', 'suppliers', ['back' => 'suppliers']);
    ?>
    <form class="card" method="post" style="max-width:720px"><?= csrf_field() ?>
      <div class="card-b grid g2">
        <div class="field"><label>Supplier / company name *</label><input type="text" name="name" required value="<?= e($sp['name']) ?>"></div>
        <div class="field"><label>Contact person</label><input type="text" name="contact_person" value="<?= e($sp['contact_person']) ?>"></div>
        <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($sp['mobile']) ?>"></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($sp['email']) ?>"></div>
        <div class="field span2"><label>Address</label><textarea name="address" rows="2"><?= e($sp['address']) ?></textarea></div>
        <div class="field"><label>Opening balance (amount you owe now)</label><input type="number" step="0.01" name="opening_balance" value="<?= e($sp['opening_balance']) ?>"></div>
        <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= $sp['is_active'] ? 'checked' : '' ?>> Active</label></div>
        <div class="field span2"><label>Notes</label><textarea name="notes" rows="2"><?= e($sp['notes']) ?></textarea></div>
        <div class="btns span2"><button class="btn primary">Save supplier</button><a class="btn" href="<?= e(url('suppliers')) ?>">Cancel</a></div>
      </div>
    </form>
    <?php
    layout_end('suppliers');
    return;
}

/* ---------------- pay a supplier ---------------- */
if ($action === 'pay') {
    $sp = row("SELECT * FROM suppliers WHERE id=?", [$id]);
    if (!$sp) redirect('suppliers');
    $bal = supplier_balance($id);
    $openGrns = rows("SELECT g.id, g.grn_no, g.grn_date, g.total, COALESCE((SELECT SUM(amount) FROM supplier_payments p WHERE p.grn_id=g.id),0) paid FROM grns g WHERE g.supplier_id=? HAVING total > paid + 0.009 ORDER BY g.grn_date", [$id]);
    if (is_post()) {
        check_csrf();
        $amt = num(post('amount'));
        $gid = (int)post('grn_id') ?: null;
        if ($amt <= 0) flash('error', 'Enter the amount paid.');
        else {
            $method = array_key_exists(post('method'), PAY_METHODS) ? post('method') : 'cash';
            q("INSERT INTO supplier_payments (supplier_id, grn_id, pay_date, method, amount, reference, remark, created_by) VALUES (?,?,?,?,?,?,?,?)",
                [$id, $gid, post('pay_date') ?: date('Y-m-d'), $method, $amt, post('reference'), post('remark'), user()['id']]);
            flash('success', 'Payment of ' . money($amt) . ' recorded.');
            redirect('suppliers/view/' . $id);
        }
    }
    $selGrn = (int)get('grn');
    $sugg = $bal;
    foreach ($openGrns as $g) if ((int)$g['id'] === $selGrn) $sugg = $g['total'] - $g['paid'];
    layout_start('Pay ' . $sp['name'], 'suppliers', ['back' => 'suppliers/view/' . $id]);
    ?>
    <form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
      <div class="card-h"><h2>Supplier payment</h2><span class="badge <?= $bal > 0 ? 'red' : 'green' ?>">Balance <?= money($bal) ?></span></div>
      <div class="card-b grid g2">
        <div class="field span2"><label>Against GRN (optional)</label>
          <select name="grn_id"><option value="">General payment (on account)</option>
            <?php foreach ($openGrns as $g): ?><option value="<?= (int)$g['id'] ?>" <?= (int)$g['id'] === $selGrn ? 'selected' : '' ?>><?= e($g['grn_no']) ?> · <?= fdate($g['grn_date']) ?> · due <?= money($g['total'] - $g['paid'], false) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label>Amount *</label><input type="number" step="0.01" min="0.01" name="amount" required value="<?= $sugg > 0 ? number_format($sugg, 2, '.', '') : '' ?>"></div>
        <div class="field"><label>Date</label><input type="date" name="pay_date" value="<?= date('Y-m-d') ?>"></div>
        <div class="field"><label>Method</label><select name="method"><?php foreach (PAY_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Reference / cheque no</label><input type="text" name="reference"></div>
        <div class="field span2"><label>Remark</label><input type="text" name="remark"></div>
        <div class="btns span2"><button class="btn primary"><?= icon('check', 16) ?> Save payment</button></div>
      </div>
    </form>
    <?php
    layout_end('suppliers');
    return;
}

/* ---------------- view: ledger ---------------- */
if ($action === 'view') {
    $sp = row("SELECT * FROM suppliers WHERE id=?", [$id]);
    if (!$sp) redirect('suppliers');
    $tx = [];
    foreach (rows("SELECT id, grn_no, grn_date, supplier_ref, total FROM grns WHERE supplier_id=?", [$id]) as $g)
        $tx[] = ['d' => $g['grn_date'], 'k' => 'g' . $g['id'], 'type' => 'GRN', 'ref' => $g['grn_no'], 'url' => 'grn/view/' . $g['id'], 'note' => $g['supplier_ref'], 'cr' => (float)$g['total'], 'dr' => 0, 'pid' => 0];
    foreach (rows("SELECT p.*, g.grn_no FROM supplier_payments p LEFT JOIN grns g ON g.id=p.grn_id WHERE p.supplier_id=?", [$id]) as $p)
        $tx[] = ['d' => $p['pay_date'], 'k' => 'p' . $p['id'], 'type' => 'Payment', 'ref' => PAY_METHODS[$p['method']] ?? $p['method'], 'url' => $p['grn_id'] ? 'grn/view/' . $p['grn_id'] : '', 'note' => trim(($p['grn_no'] ? 'For ' . $p['grn_no'] . ' ' : '') . ($p['reference'] ? '#' . $p['reference'] . ' ' : '') . $p['remark']), 'cr' => 0, 'dr' => (float)$p['amount'], 'pid' => (int)$p['id']];
    usort($tx, fn($a, $b) => [$a['d'], $a['k']] <=> [$b['d'], $b['k']]);
    $bal = (float)$sp['opening_balance'];
    layout_start($sp['name'], 'suppliers', ['back' => 'suppliers']);
    ?>
    <div class="stats">
      <div class="stat"><small>Purchases (GRN)</small><b><?= money(array_sum(array_column($tx, 'cr'))) ?></b></div>
      <div class="stat"><small>Paid</small><b><?= money(array_sum(array_column($tx, 'dr'))) ?></b></div>
      <div class="stat"><small>Balance payable</small><b class="<?= supplier_balance($id) > 0 ? 'text-red' : '' ?>"><?= money(supplier_balance($id)) ?></b></div>
    </div>
    <div class="grid split">
      <div class="card"><div class="card-h"><h2>Supplier ledger</h2>
          <a class="btn sm" href="<?= e(url('grn/new?supplier=' . $id)) ?>"><?= icon('inbox', 16) ?> New GRN</a>
          <a class="btn primary sm" href="<?= e(url('suppliers/pay/' . $id)) ?>"><?= icon('money', 16) ?> Pay</a></div>
        <table class="tbl cards ledger">
          <thead><tr><th>Date</th><th>Type</th><th>Details</th><th class="num">Purchase</th><th class="num">Paid</th><th class="num">Balance</th><th></th></tr></thead>
          <tbody>
            <tr><td class="t-main"><b>Opening balance</b></td><td data-l="Type">-</td><td data-l="Details">-</td><td data-l="Purchase" class="num">-</td><td data-l="Paid" class="num">-</td><td data-l="Balance" class="num b"><?= money($bal, false) ?></td><td></td></tr>
            <?php foreach ($tx as $t): $bal += $t['cr'] - $t['dr']; ?>
            <tr>
              <td class="t-main"><b><?= fdate($t['d']) ?></b></td>
              <td data-l="Type"><span class="badge <?= $t['type'] === 'GRN' ? 'blue' : 'green' ?>"><?= $t['type'] ?></span></td>
              <td data-l="Details"><?= $t['url'] && $t['type'] === 'GRN' ? '<a href="' . e(url($t['url'])) . '">' . e($t['ref']) . '</a>' : e($t['ref']) ?> <small><?= e($t['note']) ?></small></td>
              <td data-l="Purchase" class="num"><?= $t['cr'] ? money($t['cr'], false) : '-' ?></td>
              <td data-l="Paid" class="num"><?= $t['dr'] ? money($t['dr'], false) : '-' ?></td>
              <td data-l="Balance" class="num b"><?= money($bal, false) ?></td>
              <td class="acts"><?= $t['pid'] && can_here('delete') ? delete_btn('suppliers/payment-delete/' . $t['pid'], '', 'Delete this payment?') : '' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?= $tx ? '' : '<div class="empty">No GRNs or payments yet.</div>' ?>
      </div>
      <div class="card"><div class="card-h"><h2>Supplier</h2><a class="btn sm" href="<?= e(url('suppliers/edit/' . $id)) ?>"><?= icon('edit', 16) ?></a><?= can_here('delete') ? delete_btn('suppliers/delete/' . $id) : '' ?></div>
        <div class="card-b"><dl class="kv">
          <dt>Contact</dt><dd><?= e($sp['contact_person'] ?: '-') ?></dd>
          <dt>Mobile</dt><dd><?= $sp['mobile'] ? '<a href="tel:' . e($sp['mobile']) . '">' . e($sp['mobile']) . '</a>' : '-' ?></dd>
          <dt>Email</dt><dd><?= e($sp['email'] ?: '-') ?></dd>
          <dt>Address</dt><dd><?= nl2br(e($sp['address'] ?: '-')) ?></dd>
          <dt>Opening</dt><dd><?= money($sp['opening_balance']) ?></dd>
          <dt>Status</dt><dd><?= $sp['is_active'] ? '<span class="badge green">Active</span>' : '<span class="badge grey">Inactive</span>' ?></dd>
          <dt>Notes</dt><dd><?= nl2br(e($sp['notes'] ?: '-')) ?></dd>
        </dl></div>
      </div>
    </div>
    <?php
    layout_end('suppliers');
    return;
}

/* ---------------- list with balances ---------------- */
$s = get('s');
$f = get('f');
$where = ['1=1']; $p = [];
if ($s !== '') { $where[] = '(s.name LIKE ? OR s.mobile LIKE ? OR s.contact_person LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
if ($f !== 'all') $where[] = 's.is_active=1';
$balSql = "(s.opening_balance + COALESCE((SELECT SUM(total) FROM grns g WHERE g.supplier_id=s.id),0) - COALESCE((SELECT SUM(amount) FROM supplier_payments sp WHERE sp.supplier_id=s.id),0))";
if ($f === 'due') $where[] = "$balSql > 0.009";
$w = implode(' AND ', $where);
$list = rows("SELECT s.*, $balSql bal, (SELECT MAX(grn_date) FROM grns g WHERE g.supplier_id=s.id) last_grn FROM suppliers s WHERE $w ORDER BY s.name", $p);
$totalDue = array_sum(array_map(fn($r) => max(0, (float)$r['bal']), $list));
layout_start('Suppliers', 'suppliers');
?>
<div class="stats">
  <div class="stat"><small>Suppliers</small><b><?= count($list) ?></b></div>
  <div class="stat"><small>Total payable</small><b class="<?= $totalDue > 0 ? 'text-red' : '' ?>"><?= money($totalDue) ?></b></div>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1">
      <div class="field grow"><input type="search" name="s" placeholder="Search supplier, mobile" value="<?= e($s) ?>"></div>
      <div class="field"><select name="f" onchange="this.form.submit()"><option value="">Active</option><option value="due" <?= $f === 'due' ? 'selected' : '' ?>>With balance</option><option value="all" <?= $f === 'all' ? 'selected' : '' ?>>All (incl. inactive)</option></select></div>
      <button class="btn"><?= icon('search', 16) ?></button>
    </form>
    <a class="btn primary" href="<?= e(url('suppliers/add')) ?>"><?= icon('plus', 16) ?> New supplier</a>
  </div>
  <table class="tbl cards">
    <thead><tr><th>Supplier</th><th>Mobile</th><th>Last GRN</th><th class="num">Balance</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('suppliers/view/' . $r['id'])) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['contact_person']) ?><?= $r['is_active'] ? '' : ' · inactive' ?></small></td>
        <td data-l="Mobile"><?= e($r['mobile'] ?: '-') ?></td>
        <td data-l="Last GRN"><?= fdate($r['last_grn']) ?></td>
        <td data-l="Balance" class="num <?= $r['bal'] > 0.009 ? 'text-red b' : '' ?>"><?= money($r['bal'], false) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('suppliers/pay/' . $r['id'])) ?>" title="Pay"><?= icon('money', 16) ?></a> <a class="btn sm" href="<?= e(url('suppliers/view/' . $r['id'])) ?>"><?= icon('eye', 16) ?></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? '' : '<div class="empty">' . icon('truck', 34) . 'No suppliers yet.</div>' ?>
</div>
<?php layout_end('suppliers');
