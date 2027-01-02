<?php
/* GRN — Goods Received Notes: receive stock from suppliers (updates stock, cost and supplier balance) */

/* ---------------- delete (admin) ---------------- */
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    $g = row("SELECT * FROM grns WHERE id=?", [$id]);
    if (!$g) redirect('grn');
    $lines = rows("SELECT gi.*, it.name FROM grn_items gi JOIN items it ON it.id=gi.item_id WHERE gi.grn_id=?", [$id]);
    foreach ($lines as $l) {
        foreach (parse_serials($l['serials']) as $s) {
            if (val("SELECT COUNT(*) FROM item_serials WHERE item_id=? AND serial_no=? AND status<>'in_stock'", [$l['item_id'], $s])) {
                flash('error', "Serial $s of {$l['name']} is already sold / removed, so this GRN cannot be deleted.");
                redirect('grn/view/' . $id);
            }
        }
    }
    db()->beginTransaction();
    foreach ($lines as $l) {
        $ser = parse_serials($l['serials']);
        foreach ($ser as $s) q("UPDATE item_serials SET status='removed' WHERE item_id=? AND serial_no=? AND status='in_stock'", [$l['item_id'], $s]);
        stock_change((int)$l['item_id'], 'grn_reverse', -(float)$l['qty'], $ser, null, 'GRN ' . $g['grn_no'] . ' deleted', $id, (float)$l['unit_cost']);
    }
    q("UPDATE supplier_payments SET grn_id=NULL, remark=CONCAT(COALESCE(remark,''), ' (GRN ', ?, ' deleted)') WHERE grn_id=?", [$g['grn_no'], $id]);
    q("UPDATE stock_log SET grn_id=NULL WHERE grn_id=?", [$id]);
    q("UPDATE stock_batches SET grn_id=NULL, ref=CONCAT(COALESCE(ref,''), ' (GRN deleted)') WHERE grn_id=?", [$id]);
    q("DELETE FROM grn_items WHERE grn_id=?", [$id]);
    q("DELETE FROM grns WHERE id=?", [$id]);
    db()->commit();
    flash('success', 'GRN ' . $g['grn_no'] . ' deleted and stock reversed. Payments made against it stay on the supplier account.');
    redirect('grn');
}

/* ---------------- new GRN ---------------- */
if ($action === 'new') {
    $err = '';
    if (is_post()) {
        check_csrf();
        try {
            db()->beginTransaction();
            $sid = post('supplier_id');
            if ($sid === 'new') {
                $nm = post('new_supplier_name');
                if ($nm === '') throw new RuntimeException('Enter the new supplier name.');
                q("INSERT INTO suppliers (name, mobile) VALUES (?,?)", [$nm, post('new_supplier_mobile')]);
                $sid = (int)db()->lastInsertId();
            }
            $sid = (int)$sid;
            if (!$sid || !val("SELECT COUNT(*) FROM suppliers WHERE id=?", [$sid])) throw new RuntimeException('Select a supplier.');
            $lines = [];
            foreach ($_POST['line'] ?? [] as $L) {
                $iid = (int)($L['item_id'] ?? 0);
                if (!$iid) continue;
                $it = row("SELECT * FROM items WHERE id=? AND is_service=0", [$iid]);
                if (!$it) throw new RuntimeException('Service items cannot be received to stock.');
                $ser = $it['track_serial'] ? parse_serials($L['serials'] ?? '') : [];
                $qty = $it['track_serial'] ? count($ser) : num($L['qty'] ?? 0);
                if ($qty <= 0) throw new RuntimeException($it['track_serial'] ? "Enter serial numbers for {$it['name']}." : "Enter a quantity for {$it['name']}.");
                $cost = num($L['unit_cost'] ?? 0);
                $sell = trim((string)($L['sell_price'] ?? '')) === '' ? null : max(0, num($L['sell_price']));
                $lines[] = ['it' => $it, 'qty' => $qty, 'cost' => $cost, 'sell' => $sell ?: null, 'ser' => $ser, 'total' => round($qty * $cost, 2)];
            }
            if (!$lines) throw new RuntimeException('Add at least one item.');
            $sub = array_sum(array_column($lines, 'total'));
            $disc = min(num(post('discount')), $sub);
            $total = round($sub - $disc, 2);
            $no = next_running_no('grn_prefix', 'GRN-', 'grns', 'grn_no');
            $date = post('grn_date') ?: date('Y-m-d');
            q("INSERT INTO grns (grn_no, grn_date, supplier_id, supplier_ref, subtotal, discount, total, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)",
                [$no, $date, $sid, post('supplier_ref'), $sub, $disc, $total, post('notes'), user()['id']]);
            $gid = (int)db()->lastInsertId();
            $sname = val("SELECT name FROM suppliers WHERE id=?", [$sid]);
            foreach ($lines as $l) {
                $iid = (int)$l['it']['id'];
                if ($l['ser']) {
                    [$added, $dups] = add_serials($iid, $l['ser']);
                    if ($dups) throw new RuntimeException("{$l['it']['name']}: serial numbers already in the system: " . implode(', ', $dups));
                }
                q("INSERT INTO grn_items (grn_id, item_id, qty, unit_cost, sell_price, line_total, serials) VALUES (?,?,?,?,?,?,?)", [$gid, $iid, $l['qty'], $l['cost'], $l['sell'], $l['total'], $l['ser'] ? implode("\n", $l['ser']) : null]);
                // new selling price: stock already on hand keeps the old price (FIFO), this batch sells at the new one
                fifo_new_price($iid, $l['sell']);
                stock_change($iid, 'grn', $l['qty'], $l['ser'], null, "$no · $sname", $gid, $l['cost'], true, $date, $l['sell']);
            }
            $pay = post('pay_now') ? min(num(post('pay_amount')), $total) : 0;
            if ($pay > 0) {
                q("INSERT INTO supplier_payments (supplier_id, grn_id, pay_date, method, amount, reference, remark, created_by) VALUES (?,?,?,?,?,?,?,?)",
                    [$sid, $gid, $date, array_key_exists(post('pay_method'), PAY_METHODS) ? post('pay_method') : 'cash', $pay, post('pay_ref'), 'Paid with ' . $no, user()['id']]);
            }
            db()->commit();
            flash('success', "GRN $no saved — stock updated.");
            redirect('grn/view/' . $gid);
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $err = $ex->getMessage();
        }
    }
    $pre = [];
    if (is_post()) {
        foreach ($_POST['line'] ?? [] as $L) if ((int)($L['item_id'] ?? 0)) $pre[] = ['item_id' => (int)$L['item_id'], 'qty' => num($L['qty'] ?? 0), 'rate' => num($L['unit_cost'] ?? 0), 'serials' => (string)($L['serials'] ?? '')];
    } elseif ((int)get('item')) {
        $it = row("SELECT id, cost_price FROM items WHERE id=? AND is_service=0", [(int)get('item')]);
        if ($it) $pre[] = ['item_id' => (int)$it['id'], 'qty' => 1, 'rate' => (float)$it['cost_price']];
    }
    $sups = suppliers_list();
    $selSup = post('supplier_id', get('supplier'));
    layout_start('New GRN', 'grn', ['back' => 'grn']);
    if ($err) echo '<div class="flash error">' . e($err) . '</div>';
    ?>
    <form method="post" class="erp-form"><?= csrf_field() ?>
      <div class="card"><div class="card-h"><h2>Supplier &amp; document</h2></div>
        <div class="card-b grid g3">
          <div class="field"><label>Supplier *</label>
            <select name="supplier_id" id="sup-sel" required data-search>
              <option value="">— Select supplier —</option>
              <?= options($sups, $selSup) ?>
              <option value="new" <?= $selSup === 'new' ? 'selected' : '' ?>>+ Add new supplier…</option>
            </select></div>
          <div class="field"><label>GRN date</label><input type="date" name="grn_date" value="<?= e(post('grn_date', date('Y-m-d'))) ?>"></div>
          <div class="field"><label>Supplier invoice / ref no</label><input type="text" name="supplier_ref" value="<?= e(post('supplier_ref')) ?>"></div>
          <div class="field" data-newsup><label>New supplier name *</label><input type="text" name="new_supplier_name" value="<?= e(post('new_supplier_name')) ?>"></div>
          <div class="field" data-newsup><label>New supplier mobile</label><input type="tel" name="new_supplier_mobile" value="<?= e(post('new_supplier_mobile')) ?>"></div>
        </div>
      </div>

      <div class="card" data-lines data-mode="grn" data-init="<?= e(json_encode($pre)) ?>">
        <div class="card-h"><h2>Items received</h2></div>
        <template>
          <div class="line-row">
            <div class="field li-item"><label>Item</label><select name="line[__i__][item_id]" data-item data-search data-placeholder="Search item by name or code…"><?= item_options_html(true) ?></select><small data-stockinfo class="muted"></small></div>
            <div class="field li-qty"><label>Qty <span data-unit class="muted"></span></label><input type="number" step="0.01" min="0" inputmode="decimal" name="line[__i__][qty]" value="1" data-qty></div>
            <div class="field li-rate"><label>Unit cost</label><input type="number" step="0.01" min="0" inputmode="decimal" name="line[__i__][unit_cost]" value="0" data-rate></div>
            <div class="li-amt"><label>Amount</label><b data-amount>0.00</b></div>
            <button type="button" class="btn sm ghost danger li-del" data-remove title="Remove"><?= icon('trash', 16) ?></button>
            <div class="field li-sell"><label>New selling price <span class="opt">(optional — old stock keeps its price)</span></label><input type="number" step="0.01" min="0" inputmode="decimal" name="line[__i__][sell_price]" placeholder="Leave blank = no change"></div>
            <div class="field li-serial" data-serial-wrap style="display:none"><label>Serial numbers (one per line — qty is counted)</label><textarea name="line[__i__][serials]" rows="2" data-serials></textarea></div>
          </div>
        </template>
        <div class="card-b"><div data-rows class="line-rows"></div>
          <div class="empty" data-empty-lines>No items added.</div>
          <button type="button" class="btn" data-add-line><?= icon('plus', 16) ?> Add item</button>
          <a class="btn ghost" href="<?= e(url('items/add')) ?>" target="_blank">New item ↗</a>
        </div>
      </div>

      <div class="grid g2">
        <div class="card"><div class="card-h"><h2>Payment</h2></div>
          <div class="card-b">
            <label class="check"><input type="checkbox" name="pay_now" value="1" data-paynow <?= post('pay_now') ? 'checked' : '' ?>> Pay the supplier now (full or part)</label>
            <div class="grid g3 mt" data-paynow-box>
              <div class="field"><label>Amount</label><input type="number" step="0.01" min="0" name="pay_amount" value="<?= e(post('pay_amount')) ?>"></div>
              <div class="field"><label>Method</label><select name="pay_method"><?php foreach (PAY_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div>
              <div class="field"><label>Reference</label><input type="text" name="pay_ref"></div>
            </div>
            <p class="muted small">Unpaid amount is added to the supplier balance. Pay later from <b>Suppliers</b>.</p>
            <p class="hint" style="margin:6px 0 0"><b>FIFO:</b> the item cost price is always the cost of the oldest batch in stock — it changes to this GRN's cost automatically when the older stock is sold out. Each line is saved as a batch at its unit cost; sales take the oldest batch first.</p>
            <div class="field mt"><label>Notes</label><textarea name="notes" rows="2"><?= e(post('notes')) ?></textarea></div>
          </div>
        </div>
        <div class="card"><div class="card-h"><h2>Total</h2></div>
          <div class="card-b"><dl class="kv">
            <dt>Sub total</dt><dd data-sub>0.00</dd>
            <dt>Discount</dt><dd><input type="number" step="0.01" min="0" name="discount" value="<?= e(post('discount', '0')) ?>" style="max-width:140px"></dd>
            <dt><b>GRN total</b></dt><dd><b data-total style="font-size:1.25em">0.00</b></dd>
          </dl></div>
        </div>
      </div>
      <div class="sticky-save"><div class="save-bar"><div><small style="color:#9fb3cc">GRN total</small><br><b data-total>0.00</b></div><button class="btn primary"><?= icon('check', 18) ?> Save GRN</button></div></div>
    </form>
    <script>
      (function () { const s = document.getElementById('sup-sel'); const t = () => document.querySelectorAll('[data-newsup]').forEach(x => x.style.display = s.value === 'new' ? '' : 'none'); s.addEventListener('change', t); t(); })();
    </script>
    <script src="<?= asset('assets/erp.js') ?>"></script>
    <?php
    layout_end('grn');
    return;
}

/* ---------------- view ---------------- */
/* ---------------- print (A4 / 80mm) ---------------- */
if ($action === 'print') {
    $g = row("SELECT g.*, s.name sname, s.mobile smobile, s.address saddress FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.id=?", [$id]);
    if (!$g) redirect('grn');
    $lines = rows("SELECT gi.*, it.name, it.item_code, it.unit_id FROM grn_items gi JOIN items it ON it.id=gi.item_id WHERE gi.grn_id=? ORDER BY gi.id", [$id]);
    $paid = (float)val("SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE grn_id=?", [$id]);
    $m = fn($v) => money($v, false);
    $size = print_req_size(); $style = print_req_style('grn', false);
    $d = [
        'title' => 'Goods Received Note', 'num_label' => 'GRN number', 'no' => $g['grn_no'], 'date' => date('d/m/Y', strtotime($g['grn_date'])),
        'meta' => $g['supplier_ref'] ? [['Supplier ref', $g['supplier_ref']]] : [],
        'party' => ['Supplier', $g['sname'], [$g['saddress'], $g['smobile']]],
        'cols' => ['qty' => 'Qty', 'price' => 'Unit cost', 'total' => 'Amount'],
        'rows' => array_map(fn($l) => [$l['name'], array_filter([$l['item_code'] ? 'Code: ' . e($l['item_code']) : '', $l['serials'] ? 'S/N: ' . e(str_replace("\n", ', ', $l['serials'])) : '']),
            print_qty((float)$l['qty'], unit_short((int)$l['unit_id'])), $m($l['unit_cost']), '', $m($l['line_total']), $l['serials'] ? ['S/N: ' . str_replace("\n", ', ', $l['serials'])] : []], $lines),
        'totals' => $g['discount'] > 0 ? [['Sub total', $m($g['subtotal'])], ['Discount', '-' . $m($g['discount'])]] : [],
        'grand' => ['Total', $m($g['total'])],
        'after' => [['Paid', $m($paid)], ['Due to supplier', $m($g['total'] - $paid), true]],
        'sections' => $g['notes'] ? [['Notes', '<div>' . nl2br(e($g['notes'])) . '</div>']] : [],
        'sign_right' => 'Received by', 'footer_text' => e(setting('shop_name')) . ' · Goods Received Note',
    ];
    print_page_start($g['grn_no'], $size, ['back' => url('grn/view/' . $id), 'styles' => ['modern', 'compact'], 'style' => $style]);
    $size === '80mm' ? print_doc_80($d) : print_doc_a4($d, $style);
    print_page_end();
    exit;
}

if ($action === 'view') {
    $g = row("SELECT g.*, s.name sname, s.mobile smobile, u.username FROM grns g JOIN suppliers s ON s.id=g.supplier_id LEFT JOIN users u ON u.id=g.created_by WHERE g.id=?", [$id]);
    if (!$g) redirect('grn');
    $lines = rows("SELECT gi.*, it.name, it.item_code, it.unit_id FROM grn_items gi JOIN items it ON it.id=gi.item_id WHERE gi.grn_id=? ORDER BY gi.id", [$id]);
    $pays = rows("SELECT * FROM supplier_payments WHERE grn_id=? ORDER BY pay_date, id", [$id]);
    $paid = array_sum(array_column($pays, 'amount'));
    $due = round($g['total'] - $paid, 2);
    layout_start('GRN ' . $g['grn_no'], 'grn', ['back' => 'grn']);
    ?>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Items received</h2><span class="badge <?= $due <= 0 ? 'green' : ($paid > 0 ? 'amber' : 'red') ?>"><?= $due <= 0 ? 'Paid' : ($paid > 0 ? 'Partly paid' : 'Unpaid') ?></span></div>
          <table class="tbl cards">
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit cost</th><th class="num">Amount</th></tr></thead>
            <tbody><?php foreach ($lines as $l): $bt = row("SELECT batch_no, qty_left FROM stock_batches WHERE grn_id=? AND item_id=? ORDER BY id LIMIT 1", [$id, $l['item_id']]); ?>
              <tr><td class="t-main"><a href="<?= e(url('items/view/' . $l['item_id'])) ?>"><b><?= e($l['name']) ?></b></a><small><?= e($l['item_code']) ?></small><?= $l['serials'] ? '<small>S/N: ' . e(str_replace("\n", ', ', $l['serials'])) . '</small>' : '' ?><?= $bt ? '<small>Batch <b>' . e($bt['batch_no']) . '</b> · ' . (float)$bt['qty_left'] . ' left' . ($l['sell_price'] !== null ? ' · sells at ' . money($l['sell_price'], false) : '') . '</small>' : '' ?></td>
                <td data-l="Qty" class="num"><?= e(qty_unit($l['qty'], unit_short((int)$l['unit_id']))) ?></td>
                <td data-l="Unit cost" class="num"><?= money($l['unit_cost'], false) ?></td>
                <td data-l="Amount" class="num b"><?= money($l['line_total'], false) ?></td></tr>
            <?php endforeach; ?></tbody>
          </table>
          <div class="card-b"><dl class="kv">
            <dt>Sub total</dt><dd><?= money($g['subtotal']) ?></dd>
            <?php if ($g['discount'] > 0): ?><dt>Discount</dt><dd>- <?= money($g['discount']) ?></dd><?php endif; ?>
            <dt><b>Total</b></dt><dd><b><?= money($g['total']) ?></b></dd>
            <dt>Paid</dt><dd><?= money($paid) ?></dd>
            <dt><b>Due</b></dt><dd class="<?= $due > 0 ? 'text-red b' : '' ?>"><?= money($due) ?></dd>
          </dl></div>
        </div>
        <div class="card"><div class="card-h"><h2>Payments</h2><?php if ($due > 0): ?><a class="btn primary sm" href="<?= e(url('suppliers/pay/' . $g['supplier_id'] . '?grn=' . $id)) ?>"><?= icon('money', 16) ?> Pay supplier</a><?php endif; ?></div>
          <ul class="list"><?php foreach ($pays as $p): ?>
            <li><div class="grow"><b><?= money($p['amount']) ?></b><small><?= fdate($p['pay_date']) ?> · <?= e(PAY_METHODS[$p['method']] ?? $p['method']) ?><?= $p['reference'] ? ' · ' . e($p['reference']) : '' ?></small></div></li>
          <?php endforeach; ?></ul>
          <?= $pays ? '' : '<div class="empty">No payment against this GRN.</div>' ?>
        </div>
      </div>
      <div class="card"><div class="card-h"><h2>GRN</h2><?= print_buttons('grn/print/' . $id, 'btn sm', true) ?><?= can_here('delete') ? delete_btn('grn/delete/' . $id, '', 'Delete this GRN? Stock added by it will be removed.') : '' ?></div>
        <div class="card-b"><dl class="kv">
          <dt>GRN no</dt><dd><b><?= e($g['grn_no']) ?></b></dd>
          <dt>Date</dt><dd><?= fdate($g['grn_date']) ?></dd>
          <dt>Supplier</dt><dd><a href="<?= e(url('suppliers/view/' . $g['supplier_id'])) ?>"><?= e($g['sname']) ?></a></dd>
          <dt>Supplier ref</dt><dd><?= e($g['supplier_ref'] ?: '-') ?></dd>
          <dt>Notes</dt><dd><?= nl2br(e($g['notes'] ?: '-')) ?></dd>
          <dt>Entered by</dt><dd><?= e($g['username']) ?> · <?= fdatetime($g['created_at']) ?></dd>
          <dt>Supplier balance</dt><dd><?= money(supplier_balance((int)$g['supplier_id'])) ?></dd>
        </dl></div>
      </div>
    </div>
    <?php
    layout_end('grn');
    return;
}

/* ---------------- list ---------------- */
$from = get('from', date('Y-m-01', strtotime('-2 months')));
$to = get('to', date('Y-m-d'));
$sup = (int)get('supplier');
$s = get('s');
$st = get('status');
$where = ['g.grn_date BETWEEN ? AND ?']; $p = [$from, $to];
if ($sup) { $where[] = 'g.supplier_id=?'; $p[] = $sup; }
if ($s !== '') { $where[] = '(g.grn_no LIKE ? OR g.supplier_ref LIKE ? OR EXISTS (SELECT 1 FROM grn_items gi JOIN items it ON it.id=gi.item_id WHERE gi.grn_id=g.id AND (it.name LIKE ? OR it.item_code LIKE ? OR gi.serials LIKE ?)))'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
$paidSql = "COALESCE((SELECT SUM(amount) FROM supplier_payments sp WHERE sp.grn_id=g.id),0)";
if ($st === 'due') $where[] = "g.total > $paidSql + 0.009";
if ($st === 'paid') $where[] = "g.total <= $paidSql + 0.009";
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM grns g WHERE $w", $p));
$list = rows("SELECT g.*, s.name sname, $paidSql paid, (SELECT COUNT(*) FROM grn_items gi WHERE gi.grn_id=g.id) n FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE $w ORDER BY g.grn_date DESC, g.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$sum = row("SELECT COALESCE(SUM(g.total),0) t, COALESCE(SUM($paidSql),0) pd FROM grns g WHERE $w", $p);
layout_start('GRN / Purchases', 'grn');
?>
<div class="stats">
  <div class="stat"><small>GRN total (filtered)</small><b><?= money($sum['t']) ?></b></div>
  <div class="stat"><small>Paid</small><b><?= money($sum['pd']) ?></b></div>
  <div class="stat"><small>Due</small><b class="<?= $sum['t'] - $sum['pd'] > 0 ? 'text-red' : '' ?>"><?= money($sum['t'] - $sum['pd']) ?></b></div>
</div>
<div class="card">
  <div class="card-h">
    <h2>Goods received notes</h2>
    <a class="btn primary" href="<?= e(url('grn/new')) ?>"><?= icon('plus', 16) ?> New GRN</a>
  </div>
  <form class="filters card-b">
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field"><label>Supplier</label><select name="supplier"><?= options(rows("SELECT id, name FROM suppliers ORDER BY name"), $sup, 'id', 'name', 'All suppliers') ?></select></div>
    <div class="field"><label>Payment</label><select name="status"><option value="">All</option><option value="due" <?= $st === 'due' ? 'selected' : '' ?>>Due</option><option value="paid" <?= $st === 'paid' ? 'selected' : '' ?>>Paid</option></select></div>
    <div class="field grow"><label>Search</label><input type="search" name="s" value="<?= e($s) ?>" placeholder="GRN no, ref, item, serial"></div>
    <button class="btn"><?= icon('search', 16) ?> Filter</button>
  </form>
  <table class="tbl cards">
    <thead><tr><th>GRN</th><th>Date</th><th>Supplier</th><th class="num">Items</th><th class="num">Total</th><th class="num">Due</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $g): $due = $g['total'] - $g['paid']; ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('grn/view/' . $g['id'])) ?>"><b><?= e($g['grn_no']) ?></b></a><small><?= e($g['supplier_ref']) ?></small></td>
        <td data-l="Date"><?= fdate($g['grn_date']) ?></td>
        <td data-l="Supplier"><a href="<?= e(url('suppliers/view/' . $g['supplier_id'])) ?>"><?= e($g['sname']) ?></a></td>
        <td data-l="Items" class="num"><?= (int)$g['n'] ?></td>
        <td data-l="Total" class="num b"><?= money($g['total'], false) ?></td>
        <td data-l="Due" class="num <?= $due > 0.009 ? 'text-red b' : '' ?>"><?= $due > 0.009 ? money($due, false) : '<span class="badge green">Paid</span>' ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('grn/view/' . $g['id'])) ?>"><?= icon('eye', 16) ?></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('inbox', 34) . 'No GRNs in this period.</div>' ?>
</div>
<?php layout_end('grn');
