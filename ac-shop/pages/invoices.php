<?php
$docType = $docType ?? (get('type') === 'quotation' ? 'quotation' : 'invoice');
$mod = $docType === 'quotation' ? 'quotations' : 'invoices';
$methods = ['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];

function load_invoice(int $id): ?array
{
    $inv = row("SELECT i.*, c.name cname, c.mobile cmobile, c.address caddress, c.remark cremark, u.username created_name
        FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN users u ON u.id=i.created_by WHERE i.id=?", [$id]);
    if (!$inv) return null;
    $inv['lines'] = attach_line_warranties(rows("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order, id", [$id]));
    $inv['payments'] = rows("SELECT * FROM invoice_payments WHERE invoice_id=? ORDER BY id", [$id]);
    return $inv;
}

/** Validate + save the posted invoice form. Returns the invoice id. Throws on validation error. */
function save_invoice_from_post(?array $existing, string $docType): int
{
    $lines = [];
    $sort = 0;
    foreach ((array)($_POST['line'] ?? []) as $L) {
        $name = trim((string)($L['name'] ?? ''));
        $qty = num($L['qty'] ?? 0);
        if ($name === '' || $qty <= 0) continue;
        $itemId = (int)($L['item_id'] ?? 0);
        $item = $itemId ? row("SELECT * FROM items WHERE id=?", [$itemId]) : null;
        if (!$item) $itemId = 0;
        $price = num($L['unit_price'] ?? 0);
        $dt = ($L['discount_type'] ?? '') === 'percent' ? 'percent' : 'amount';
        $dv = max(0, num($L['discount_value'] ?? 0));
        $gross = round($qty * $price, 2);
        $da = $dt === 'percent' ? round($gross * min($dv, 100) / 100, 2) : min($dv, $gross);
        $serials = parse_serials($L['serials'] ?? []);
        $serials = array_merge($serials, parse_serials($L['serial_text'] ?? ''));
        $serials = array_values(array_unique($serials));
        if ($item && $item['track_serial'] && $docType === 'invoice') {
            $picked = parse_serials($L['serials'] ?? []);
            if ($picked && count($picked) != $qty) throw new RuntimeException("{$name}: qty is {$qty} but " . count($picked) . " serial number(s) are selected.");
        }
        $warr = parse_line_warranties($L['warr'] ?? '[]');
        $plan = json_decode((string)($L['plan'] ?? '[]'), true);
        $plan = is_array($plan) ? array_values(array_filter(array_map(fn($p) => ['label' => mb_substr(trim((string)($p['label'] ?? 'Service')), 0, 100) ?: 'Service', 'months' => (int)($p['months'] ?? 0), 'free' => !empty($p['free'])], $plan), fn($p) => $p['months'] > 0)) : [];
        $lines[] = [
            'item_id' => $itemId ?: null, 'item_code' => $item['item_code'] ?? trim((string)($L['item_code'] ?? '')), 'name' => mb_substr($name, 0, 200),
            'description' => trim((string)($L['description'] ?? '')), 'serial_nos' => $serials ? implode(', ', $serials) : null,
            'qty' => $qty, 'unit' => $item ? (unit_short((int)$item['unit_id']) ?: null) : (mb_substr(trim((string)($L['unit'] ?? '')), 0, 15) ?: null),
            'unit_price' => $price, 'cost_price' => $item ? (float)$item['cost_price'] : num($L['cost_price'] ?? 0),
            'discount_type' => $dt, 'discount_value' => $dv, 'discount_amount' => $da, 'line_total' => $gross - $da,
            'warranty_id' => $warr[0]['wid'] ?? null, 'warranty_text' => warranty_summary($warr) ?: null,
            '_warr' => $warr, 'service_plan' => $plan ? json_encode($plan) : null, 'sort_order' => $sort++,
        ];
    }
    if (!$lines) throw new RuntimeException('Add at least one item line with a name and quantity.');

    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('doc_date')) ? post('doc_date') : date('Y-m-d');
    $instDate = $docType === 'invoice' ? (post('install_mode') === 'pending' ? null : (post('install_mode') === 'same' ? $date : (post_install_date() ?? $date))) : null;
    $subtotal = array_sum(array_map(fn($l) => round($l['qty'] * $l['unit_price'], 2), $lines));
    $lineDisc = array_sum(array_column($lines, 'discount_amount'));
    $net = $subtotal - $lineDisc;
    $dt = post('discount_type') === 'percent' ? 'percent' : 'amount';
    $dv = max(0, num(post('discount_value')));
    $da = $dt === 'percent' ? round($net * min($dv, 100) / 100, 2) : min($dv, $net);
    $total = round($net - $da, 2);

    $pays = [];
    if ($docType === 'invoice') {
        foreach ((array)($_POST['pay'] ?? []) as $P) {
            $amt = num($P['amount'] ?? 0);
            if ($amt == 0) continue;
            $m = $P['method'] ?? 'cash';
            $pays[] = [
                'method' => in_array($m, ['cash', 'card', 'bank', 'cheque'], true) ? $m : 'cash', 'amount' => $amt,
                'reference' => trim((string)($P['reference'] ?? '')), 'cheque_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($P['cheque_date'] ?? '')) ? $P['cheque_date'] : null,
                'remark' => trim((string)($P['remark'] ?? '')), 'paid_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($P['paid_date'] ?? '')) ? $P['paid_date'] : $date,
            ];
        }
    }
    $paid = array_sum(array_column($pays, 'amount'));
    $kind = isset(doc_kinds($docType)[post('doc_kind')]) ? post('doc_kind') : doc_kind_default($docType);
    $terms = trim(str_replace("\r", '', (string)($_POST['doc_terms'] ?? '')));
    $valid = $docType === 'quotation' ? max(0, min(365, (int)post('valid_days'))) ?: null : null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $customerId = resolve_customer();
        if ($existing) {
            $id = (int)$existing['id'];
            invoice_reverse_stock($id, 'Invoice edited');
            q("DELETE FROM invoice_items WHERE invoice_id=?", [$id]);
            q("DELETE FROM invoice_item_warranties WHERE invoice_id=?", [$id]);
            q("DELETE FROM invoice_payments WHERE invoice_id=?", [$id]);
            q("UPDATE invoices SET doc_date=?, installation_date=?, customer_id=?, subtotal=?, line_discount=?, discount_type=?, discount_value=?, discount_amount=?, total=?, paid=?, balance=?, notes=?, doc_kind=?, doc_terms=?, valid_days=?, updated_at=NOW() WHERE id=?",
                [$date, $instDate, $customerId, $subtotal, $lineDisc, $dt, $dv, $da, $total, $paid, $total - $paid, post('notes'), $kind, $terms, $valid, $id]);
        } else {
            q("INSERT INTO invoices (doc_type, doc_no, doc_date, installation_date, customer_id, subtotal, line_discount, discount_type, discount_value, discount_amount, total, paid, balance, notes, created_by, doc_kind, doc_terms, valid_days) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$docType, next_doc_no($docType), $date, $instDate, $customerId, $subtotal, $lineDisc, $dt, $dv, $da, $total, $paid, $total - $paid, post('notes'), user()['id'], $kind, $terms, $valid]);
            $id = (int)$pdo->lastInsertId();
            q("UPDATE invoices SET public_token=? WHERE id=?", [new_public_token(), $id]);
        }
        foreach ($lines as $l) {
            // serial availability check for stock items
            if ($docType === 'invoice' && $l['item_id']) {
                foreach (parse_serials($l['serial_nos']) as $s) {
                    $st = val("SELECT status FROM item_serials WHERE item_id=? AND serial_no=?", [$l['item_id'], $s]);
                    if ($st && $st !== 'in_stock') throw new RuntimeException("Serial $s of {$l['name']} is not in stock (status: $st).");
                }
            }
            $exp = null;
            foreach ($l['_warr'] as $w) { $x = add_period($date, $w['count'], $w['unit']); if ($exp === null || $x > $exp) $exp = $x; }
            q("INSERT INTO invoice_items (invoice_id, item_id, item_code, name, description, serial_nos, qty, unit, unit_price, cost_price, discount_type, discount_value, discount_amount, line_total, warranty_id, warranty_text, warranty_expiry, service_plan, sort_order)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$id, $l['item_id'], $l['item_code'], $l['name'], $l['description'], $l['serial_nos'], $l['qty'], $l['unit'], $l['unit_price'], $l['cost_price'], $l['discount_type'], $l['discount_value'], $l['discount_amount'], $l['line_total'], $l['warranty_id'], $l['warranty_text'], $exp, $l['service_plan'], $l['sort_order']]);
            save_line_warranties($id, (int)$pdo->lastInsertId(), $date, $l['_warr']);
        }
        foreach ($pays as $p) {
            q("INSERT INTO invoice_payments (invoice_id, method, amount, reference, cheque_date, remark, paid_date) VALUES (?,?,?,?,?,?,?)", [$id, ...array_values($p)]);
        }
        invoice_apply_stock($id);
        invoice_build_schedules($id);
        if ((int)post('job_id')) link_job_document((int)post('job_id'), $id, $docType);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    // negative stock warning
    foreach ($lines as $l) {
        if ($docType === 'invoice' && $l['item_id'] && (float)val("SELECT stock_qty FROM items WHERE id=?", [$l['item_id']]) < 0) flash('info', "Note: stock of {$l['name']} is now negative. Add stock from the item page.");
    }
    return $id;
}

/* ================================================================ actions */
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_admin();
    $inv = row("SELECT * FROM invoices WHERE id=?", [$id]);
    if ($inv) {
        db()->beginTransaction();
        invoice_reverse_stock($id, 'Invoice deleted');
        q("DELETE FROM invoice_items WHERE invoice_id=?", [$id]);
        q("DELETE FROM invoice_payments WHERE invoice_id=?", [$id]);
        q("DELETE FROM service_schedules WHERE invoice_id=?", [$id]);
        q("DELETE FROM invoice_item_warranties WHERE invoice_id=?", [$id]);
        q("UPDATE warranty_claims SET invoice_id=NULL, invoice_item_id=NULL WHERE invoice_id=?", [$id]);
        // a job billed by this invoice goes back to the active list
        q("UPDATE jobs SET invoice_id=NULL, status='completed' WHERE invoice_id=?", [$id]);
        q("UPDATE jobs SET quotation_id=NULL WHERE quotation_id=?", [$id]);
        q("UPDATE invoices SET converted_from=NULL WHERE converted_from=?", [$id]);
        q("DELETE FROM invoices WHERE id=?", [$id]);
        db()->commit();
        flash('success', ucfirst($inv['doc_type']) . ' ' . $inv['doc_no'] . ' deleted.');
        redirect($inv['doc_type'] === 'quotation' ? 'quotations' : 'invoices');
    }
    redirect('invoices');
}

if ($action === 'sms' && is_post()) {
    check_csrf();
    [$mobile, $msg] = invoice_sms_text($id);
    $msg = post('message') !== '' ? post('message') : $msg;
    if (!$mobile) flash('error', 'Customer has no mobile number.');
    else { [$ok, $resp] = sms_send($mobile, $msg, 'invoice'); flash($ok ? 'success' : 'error', $ok ? 'SMS sent to ' . $mobile : 'SMS failed: ' . mb_substr($resp, 0, 200)); }
    redirect('invoices/view/' . $id);
}

if ($action === 'convert' && is_post()) {
    check_csrf();
    $qt = load_invoice($id);
    if (!$qt || $qt['doc_type'] !== 'quotation') redirect('quotations');
    db()->beginTransaction();
    q("INSERT INTO invoices (doc_type, doc_no, doc_date, installation_date, customer_id, subtotal, line_discount, discount_type, discount_value, discount_amount, total, paid, balance, notes, converted_from, created_by, job_id) VALUES ('invoice',?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?)",
        [next_doc_no('invoice'), date('Y-m-d'), date('Y-m-d'), $qt['customer_id'], $qt['subtotal'], $qt['line_discount'], $qt['discount_type'], $qt['discount_value'], $qt['discount_amount'], $qt['total'], $qt['total'], $qt['notes'], $id, user()['id'], $qt['job_id'] ?? null]);
    $nid = (int)db()->lastInsertId();
    $nk = doc_kind_convert($qt['doc_kind'] ?? null);
    q("UPDATE invoices SET public_token=?, doc_kind=?, doc_terms=? WHERE id=?", [new_public_token(), $nk, doc_terms_fill(doc_kind_terms_template('invoice', $nk)), $nid]);
    $today = date('Y-m-d');
    foreach ($qt['lines'] as $l) {
        $warr = array_map(fn($w) => ['wid' => $w['warranty_id'], 'name' => $w['name'], 'count' => (int)$w['period_count'], 'unit' => $w['period_unit']], $l['warranties']);
        $exp = null;
        foreach ($warr as $w) { $x = add_period($today, $w['count'], $w['unit']); if ($exp === null || $x > $exp) $exp = $x; }
        q("INSERT INTO invoice_items (invoice_id, item_id, item_code, name, description, serial_nos, qty, unit, unit_price, cost_price, discount_type, discount_value, discount_amount, line_total, warranty_id, warranty_text, warranty_expiry, service_plan, sort_order) VALUES (?,?,?,?,?,NULL,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [$nid, $l['item_id'], $l['item_code'], $l['name'], $l['description'], $l['qty'], $l['unit'], $l['unit_price'], $l['cost_price'], $l['discount_type'], $l['discount_value'], $l['discount_amount'], $l['line_total'], $l['warranty_id'], $l['warranty_text'], $exp, $l['service_plan'], $l['sort_order']]);
        save_line_warranties($nid, (int)db()->lastInsertId(), $today, $warr);
    }
    invoice_apply_stock($nid);
    invoice_build_schedules($nid);
    if (!empty($qt['job_id'])) link_job_document((int)$qt['job_id'], $nid, 'invoice');
    db()->commit();
    flash('success', 'Quotation converted to invoice. Select serial numbers and add payments, then save.');
    redirect('invoices/edit/' . $nid);
}

if ($action === 'install' && is_post()) {
    check_csrf();
    $inv = row("SELECT * FROM invoices WHERE id=? AND doc_type='invoice'", [$id]);
    if ($inv) {
        $new = post('clear') ? null : post_install_date();
        if (!post('clear') && !$new) { flash('error', 'Pick a valid installation date.'); redirect('invoices/view/' . $id); }
        $before = (int)val("SELECT COUNT(*) FROM service_schedules WHERE invoice_id=? AND status='pending'", [$id]);
        q("UPDATE invoices SET installation_date=?, updated_at=NOW() WHERE id=?", [$new, $id]);
        invoice_build_schedules($id);
        $after = (int)val("SELECT COUNT(*) FROM service_schedules WHERE invoice_id=? AND status='pending'", [$id]);
        flash('success', $new ? 'Installation date set to ' . fdate($new) . ". $after upcoming service(s) recalculated from this date (completed services are kept)."
            : 'Installation date cleared — marked as not installed yet. ' . ($before ? "$before pending service(s) removed until an installation date is set." : ''));
    }
    redirect(post('back') ?: 'invoices/view/' . $id);
}

if ($action === 'pay' && is_post()) {
    check_csrf();
    $inv = row("SELECT * FROM invoices WHERE id=? AND doc_type='invoice'", [$id]);
    $amt = num(post('amount'));
    if ($inv && $amt != 0) {
        $m = post('method');
        q("INSERT INTO invoice_payments (invoice_id, method, amount, reference, cheque_date, remark, paid_date) VALUES (?,?,?,?,?,?,?)",
            [$id, isset($methods[$m]) ? $m : 'cash', $amt, post('reference'), post('cheque_date') ?: null, post('remark'), post('paid_date') ?: date('Y-m-d')]);
        $paid = (float)val("SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE invoice_id=?", [$id]);
        q("UPDATE invoices SET paid=?, balance=total-? WHERE id=?", [$paid, $paid, $id]);
        flash('success', 'Payment of ' . money($amt) . ' added.');
    }
    redirect('invoices/view/' . $id);
}

if ($action === 'print') {
    $inv = load_invoice($id);
    if (!$inv) redirect('invoices');
    require __DIR__ . '/invoice_print.php';
    exit;
}

/* ---------------------------------------------------------------- form */
if (in_array($action, ['new', 'edit'], true)) {
    $existing = $action === 'edit' ? load_invoice($id) : null;
    if ($action === 'edit' && !$existing) redirect($mod);
    if ($existing) { $docType = $existing['doc_type']; $mod = $docType === 'quotation' ? 'quotations' : 'invoices'; }

    if (is_post()) {
        check_csrf();
        try {
            $newId = save_invoice_from_post($existing, $docType);
            $label = $docType === 'quotation' ? 'Quotation' : 'Invoice';
            flash('success', "$label saved.");
            if (post('send_sms') && sms_enabled()) {
                [$mobile, $msg] = invoice_sms_text($newId);
                if ($mobile) { [$ok, $resp] = sms_send($mobile, $msg, $docType); flash($ok ? 'success' : 'error', $ok ? "SMS sent to $mobile." : 'SMS failed: ' . mb_substr($resp, 0, 200)); }
                else flash('info', 'SMS not sent — customer has no mobile number.');
            }
            redirect(post('after') === 'print' ? 'invoices/print/' . $newId . '?auto=1' : 'invoices/view/' . $newId);
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            redirect($existing ? 'invoices/edit/' . $id : $mod . '/new');
        }
    }

    // ---- data for the editor
    $items = rows("SELECT id, item_code, name, description, cost_price, selling_price, stock_qty, track_serial, type_id, unit_id, is_service FROM items WHERE is_active=1 ORDER BY name");
    $ser = [];
    foreach (rows("SELECT item_id, serial_no FROM item_serials WHERE status='in_stock' ORDER BY serial_no") as $s) $ser[$s['item_id']][] = $s['serial_no'];
    if ($existing) foreach (rows("SELECT item_id, serial_no FROM item_serials WHERE invoice_id=? AND status='sold'", [$id]) as $s) $ser[$s['item_id']][] = $s['serial_no'];
    $iw = [];
    foreach (rows("SELECT * FROM item_warranties") as $r) $iw[$r['item_id']][] = (int)$r['warranty_id'];
    $isv = [];
    foreach (rows("SELECT * FROM item_services ORDER BY after_months") as $r) $isv[$r['item_id']][] = ['label' => $r['label'], 'months' => (int)$r['after_months'], 'free' => (bool)$r['is_free']];
    // include inactive items used on this invoice
    if ($existing) foreach ($existing['lines'] as $l) if ($l['item_id'] && !in_array($l['item_id'], array_column($items, 'id'))) {
        $x = row("SELECT id, item_code, name, description, cost_price, selling_price, stock_qty, track_serial, type_id, unit_id, is_service FROM items WHERE id=?", [$l['item_id']]);
        if ($x) $items[] = $x;
    }
    $jsItems = array_map(fn($i) => [
        'id' => (int)$i['id'], 'code' => $i['item_code'], 'name' => $i['name'], 'desc' => (string)$i['description'], 'price' => (float)$i['selling_price'], 'cost' => (float)$i['cost_price'],
        'stock' => (float)$i['stock_qty'], 'serial' => (bool)$i['track_serial'] && !$i['is_service'], 'service' => (bool)$i['is_service'], 'type' => (int)$i['type_id'], 'unit' => unit_short((int)$i['unit_id']), 'serials' => array_values(array_unique($ser[$i['id']] ?? [])), 'warranties' => $iw[$i['id']] ?? [], 'plan' => $isv[$i['id']] ?? [],
    ], $items);
    $jsWarr = array_map(fn($w) => ['id' => (int)$w['id'], 'name' => $w['name'], 'count' => (int)$w['period_count'], 'unit' => $w['period_unit'], 'desc' => (string)$w['description']], rows("SELECT * FROM warranties ORDER BY name"));
    $jsLines = $existing ? array_map(fn($l) => [
        'item_id' => (int)$l['item_id'], 'item_code' => (string)$l['item_code'], 'name' => $l['name'], 'description' => (string)$l['description'], 'qty' => (float)$l['qty'], 'unit' => (string)($l['unit'] ?? ''), 'unit_price' => (float)$l['unit_price'], 'cost_price' => (float)$l['cost_price'],
        'discount_type' => $l['discount_type'], 'discount_value' => (float)$l['discount_value'], 'serials' => parse_serials($l['serial_nos']), 'plan' => plan_decode($l['service_plan']),
        'warr' => array_map(fn($w) => ['wid' => (int)$w['warranty_id'], 'name' => $w['name'], 'count' => (int)$w['period_count'], 'unit' => $w['period_unit']], $l['warranties']),
    ], $existing['lines']) : [];
    $jsPays = $existing ? array_map(fn($p) => ['method' => $p['method'], 'amount' => (float)$p['amount'], 'reference' => (string)$p['reference'], 'cheque_date' => (string)$p['cheque_date'], 'remark' => (string)$p['remark'], 'paid_date' => (string)$p['paid_date']], $existing['payments']) : [];
    $cust = null;
    if ($existing && $existing['customer_id']) $cust = ['id' => (int)$existing['customer_id'], 'name' => $existing['cname'], 'mobile' => $existing['cmobile'], 'address' => $existing['caddress'], 'remark' => $existing['cremark']];
    elseif ((int)get('customer')) $cust = row("SELECT id, name, mobile, address, remark FROM customers WHERE id=?", [(int)get('customer')]);
    $isInvDoc = $docType === 'invoice';
    $curJob = (int)($existing['job_id'] ?? 0) ?: (int)get('job');
    $jsJobs = open_jobs_for_editor($curJob);

    $title = ($existing ? 'Edit ' : 'New ') . ($docType === 'quotation' ? 'Quotation' : 'Invoice');
    layout_start($title . ($existing ? ' ' . $existing['doc_no'] : ''), $existing ? $mod : 'invoices/new', ['back' => $existing ? 'invoices/view/' . $id : $mod]);
    ?>
    <form method="post" id="invform" class="inv-editor" autocomplete="off"><?= csrf_field() ?>
      <input type="hidden" name="after" id="after" value="">
      <input type="hidden" name="customer_id" id="customer_id">
      <input type="hidden" name="job_id" id="job_id" value="">
      <div id="hidden-lines"></div>
      <?php if (!$existing): ?>
      <div class="chips" style="margin-bottom:12px">
        <a href="<?= e(url('invoices/new' . ($curJob ? '?job=' . $curJob : ''))) ?>" class="<?= $isInvDoc ? 'on' : '' ?>">Invoice</a>
        <a href="<?= e(url('quotations/new' . ($curJob ? '?job=' . $curJob : ''))) ?>" class="<?= !$isInvDoc ? 'on' : '' ?>">Quotation</a>
      </div>
      <?php endif; ?>
      <div class="inv-grid">
          <div class="card ia-cust"><div class="card-h"><h2>Customer</h2>
              <button type="button" class="btn sm" data-cust-open="search"><?= icon('search', 15) ?> Select</button>
              <button type="button" class="btn sm" data-cust-open="new"><?= icon('plus', 15) ?> New</button></div>
            <div class="card-b" id="cust-box"></div>
          </div>
          <?php $curKind = $existing['doc_kind'] ?? (isset(doc_kinds($docType)[get('kind')]) ? get('kind') : doc_kind_default($docType)); ?>
          <div class="card ia-det"><div class="card-h"><h2><?= $isInvDoc ? 'Invoice' : 'Quotation' ?> details</h2></div>
            <div class="card-b det-grid">
              <div class="field kind-field"><label><?= $isInvDoc ? 'Invoice' : 'Quotation' ?> type</label>
                <div class="seg" id="doc-kind"><?php foreach (doc_kinds($docType) as $k => [$lbl]): ?><label><input type="radio" name="doc_kind" value="<?= $k ?>" <?= $curKind === $k ? 'checked' : '' ?>><span><?= e($lbl) ?></span></label><?php endforeach; ?></div>
                <div class="hint" id="kind-title"></div></div>
              <div class="field"><label>No</label><input type="text" value="<?= e($existing['doc_no'] ?? next_doc_no($docType) . ' (auto)') ?>" disabled></div>
              <div class="field"><label>Date</label><input type="date" name="doc_date" value="<?= e($existing['doc_date'] ?? date('Y-m-d')) ?>" required></div>
              <?php if ($isInvDoc):
                $inst = $existing ? $existing['installation_date'] : date('Y-m-d');
                $mode = !$inst ? 'pending' : ($existing && $inst !== $existing['doc_date'] ? 'date' : ($existing ? 'same' : 'same')); ?>
              <div class="field"><label>Installation</label>
                <select name="install_mode" id="install_mode">
                  <option value="same" <?= $mode === 'same' ? 'selected' : '' ?>>Installed on invoice date</option>
                  <option value="date" <?= $mode === 'date' ? 'selected' : '' ?>>Installation on another date (past or planned)</option>
                  <option value="pending" <?= $mode === 'pending' ? 'selected' : '' ?>>Not installed yet (date not fixed)</option>
                </select></div>
              <div class="field" data-show-when="install_mode:date"><label>Installation date</label><input type="date" name="installation_date" value="<?= e($inst ?: date('Y-m-d')) ?>"></div>
              <div class="hint inst-hint" id="install-hint">AC services are counted from the installation date. A planned installation date shows on the Calendar. If not installed yet, services start when you set the date.</div>
              <?php endif; ?>
              <?php if (!$isInvDoc): ?><div class="field"><label>Valid for (days)</label><input type="number" name="valid_days" min="1" max="365" value="<?= (int)($existing['valid_days'] ?? setting('quotation_valid_days', 14)) ?>"></div><?php endif; ?>
              <div class="field"><label>Notes <span class="opt">(printed)</span></label><textarea name="notes" rows="2"><?= e($existing['notes'] ?? '') ?></textarea></div>
              <div class="field mb0 terms-field"><label>Terms &amp; conditions <span class="opt">(printed · filled from the type, edit freely)</span></label><textarea name="doc_terms" id="doc_terms" rows="4"><?= e($existing ? (string)$existing['doc_terms'] : '') ?></textarea></div>
            </div>
          </div>
          <div class="card ia-items"><div class="card-h"><h2>Items <span class="muted" id="line-count" style="font-weight:500"></span></h2>
              <?php if ($jsJobs): ?><button type="button" class="btn sm" id="btn-from-job"><?= icon('briefcase', 15) ?> From job</button><?php endif; ?>
              <div class="qa only-d"><span class="qa-ic"><?= icon('search', 16) ?></span><input type="search" id="qa-q" placeholder="Quick add item — name, code or serial, then Enter" autocomplete="off"><ul id="qa-list" class="qa-list"></ul></div>
              <button type="button" class="btn primary sm" id="btn-add-item"><?= icon('plus', 15) ?> Add item</button></div>
            <div id="job-chip"></div>
            <div id="lines-box"></div>
          </div>
          <?php if ($isInvDoc): ?>
          <div class="card ia-pay"><div class="card-h"><h2>Payments</h2><button type="button" class="btn sm" id="btn-add-pay"><?= icon('plus', 15) ?> Add payment</button></div>
            <div id="pays-box"></div>
          </div>
          <?php endif; ?>
          <div class="card ia-sum"><div class="card-h"><h2>Summary</h2></div>
            <div class="card-b totals">
              <div class="r"><span>Sub total</span><b id="t-sub">0.00</b></div>
              <div class="r"><span>Item discounts</span><span id="t-ldisc">0.00</span></div>
              <div class="r"><span>Invoice discount</span>
                <div class="input-group" style="width:170px"><input type="number" step="0.01" min="0" name="discount_value" id="disc_value" inputmode="decimal" value="<?= e($existing['discount_value'] ?? 0) ?>"><select name="discount_type" id="disc_type"><option value="amount">Amt</option><option value="percent" <?= ($existing['discount_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option></select></div></div>
              <div class="r"><span></span><span id="t-disc" class="muted">-0.00</span></div>
              <div class="r big"><span>Total</span><span id="t-total">0.00</span></div>
              <?php if ($isInvDoc): ?>
              <div class="r"><span>Paid</span><b id="t-paid" class="text-green">0.00</b></div>
              <div class="r"><span>Balance</span><b id="t-bal">0.00</b></div>
              <?php endif; ?>
              <?php if (sms_enabled()): ?><label class="check mt"><input type="checkbox" name="send_sms" value="1" <?= $existing ? '' : 'checked' ?>> Send SMS with <?= $isInvDoc ? 'bill' : 'quotation' ?> link to customer</label><?php endif; ?>
            </div>
          </div>
      </div>
      <div class="sticky-save"><div class="save-bar"><div><small style="color:#9fb3cc">Total</small><br><b id="bar-total">0.00</b></div>
        <div class="btns"><button class="btn" type="submit" onclick="document.getElementById('after').value='print'"><?= icon('print', 16) ?> <span class="only-d">Save &amp; </span>Print</button><button class="btn primary" type="submit">Save</button></div></div></div>
    </form>

    <!-- ===== Modal: pick an item ===== -->
    <div class="modal" id="m-pick" aria-hidden="true"><div class="modal-box">
      <div class="modal-h"><h3>Add item</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-search"><input type="search" id="pick-q" placeholder="Search item code, name or scan serial no"><div class="chips" id="pick-types" style="margin-top:8px"></div></div>
      <div class="modal-b flush"><div id="pick-list" class="pick-list"></div></div>
      <div class="modal-f"><button type="button" class="btn" id="pick-custom"><?= icon('plus', 16) ?> Custom item (not in stock list)</button></div>
    </div></div>

    <!-- ===== Modal: item line details ===== -->
    <div class="modal" id="m-line" aria-hidden="true"><div class="modal-box wide">
      <div class="modal-h"><div><h3 id="ml-title">Item</h3><small id="ml-sub"></small></div><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-b">
        <div class="section-title">Item details</div>
        <div class="g2m">
          <div class="field span2"><label>Item name *</label><input type="text" id="ml-name"></div>
          <div class="field span2"><label>Description</label><input type="text" id="ml-desc"></div>
          <div class="field"><label>Qty</label><input type="number" step="any" min="0" id="ml-qty" inputmode="decimal"></div>
          <div class="field"><label>Unit price</label><input type="number" step="0.01" id="ml-price" inputmode="decimal"></div>
          <div class="field"><label>Item discount</label><div class="input-group"><input type="number" step="0.01" min="0" id="ml-dv" inputmode="decimal"><select id="ml-dt"><option value="amount">Amt</option><option value="percent">%</option></select></div></div>
          <div class="field"><label>Line amount</label><div class="ml-amount" id="ml-amount">0.00</div></div>
        </div>

        <div id="ml-serial-wrap">
          <div class="section-title">Serial numbers</div>
          <div id="ml-serials" class="serial-box" style="margin-bottom:8px"></div>
          <div class="field"><label id="ml-sertext-l">Serial nos <span class="opt">(comma separated)</span></label><input type="text" id="ml-sertext"></div>
        </div>

        <div class="section-title">Warranties <span class="opt" style="text-transform:none;letter-spacing:0;font-weight:500">— item warranties are added automatically, change them as you like</span></div>
        <div id="ml-wq" class="wq"></div>
        <div id="ml-warr" class="warr-rows"></div>
        <div class="btns" style="margin-bottom:16px">
          <select id="ml-warr-add" style="flex:1;min-width:180px"><option value="">+ Add warranty type…</option></select>
          <button type="button" class="btn sm" id="ml-warr-custom"><?= icon('plus', 15) ?> Custom warranty</button>
        </div>

        <div class="section-title">AC service plan</div>
        <div class="btns" style="margin-bottom:10px;font-size:13.5px">Every <input type="number" id="ml-g-every" value="3" min="1" style="width:68px;height:36px"> months × <input type="number" id="ml-g-count" value="4" min="1" style="width:68px;height:36px"> times
          <button type="button" class="btn sm" id="ml-g-go">Generate</button><button type="button" class="btn sm ghost" id="ml-p-clear">Clear</button></div>
        <div id="ml-plan" class="svc-rows"></div>
        <button type="button" class="btn sm" id="ml-p-add"><?= icon('plus', 15) ?> Add service manually</button>
      </div>
      <div class="modal-f"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn primary" id="ml-save">Add to <?= $isInvDoc ? 'invoice' : 'quotation' ?></button></div>
    </div></div>

    <!-- ===== Modal: add items from a job ===== -->
    <div class="modal" id="m-job" aria-hidden="true"><div class="modal-box">
      <div class="modal-h"><div><h3>Add items from a job</h3><small>The job is linked and closed as billed when the invoice is saved</small></div><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-search"><input type="search" id="job-q" placeholder="Search job no, title, customer"></div>
      <div class="modal-b flush"><div id="job-list" class="pick-list"></div></div>
    </div></div>

    <!-- ===== Modal: customer ===== -->
    <div class="modal" id="m-cust" aria-hidden="true"><div class="modal-box">
      <div class="modal-h"><h3>Customer</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="tabs" style="margin:0;padding:0 12px"><a href="#" data-ctab="search" class="on">Select existing</a><a href="#" data-ctab="new">New customer</a></div>
      <div class="modal-b" data-cpane="search">
        <input type="search" id="cust-q" placeholder="Search name or mobile…" style="margin-bottom:10px">
        <div id="cust-results" class="pick-list" style="margin:0 -16px"></div>
      </div>
      <div class="modal-b" data-cpane="new" hidden>
        <input type="hidden" id="cf-id">
        <div class="field"><label>Customer name *</label><input type="text" id="cf-name"></div>
        <div class="field"><label>Mobile no</label><input type="tel" id="cf-mobile" placeholder="07XXXXXXXX"></div>
        <div class="field"><label>Address</label><input type="text" id="cf-address"></div>
        <div class="field mb0"><label>Remark</label><input type="text" id="cf-remark"></div>
        <div class="hint" id="cf-err" style="color:var(--red)"></div>
      </div>
      <div class="modal-f" data-cpane="new" hidden><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn primary" id="cf-save">Save customer</button></div>
    </div></div>

    <?php if ($isInvDoc): ?>
    <!-- ===== Modal: payment ===== -->
    <div class="modal" id="m-pay" aria-hidden="true"><div class="modal-box">
      <div class="modal-h"><h3 id="mp-title">Add payment</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-b">
        <div class="pay-methods" id="mp-methods"><?php foreach ($methods as $k => $v): ?><label><input type="radio" name="mp_method" value="<?= $k ?>"> <span><?= $v ?></span></label><?php endforeach; ?></div>
        <div class="grid g2">
          <div class="field"><label>Amount *</label><input type="number" step="0.01" id="mp-amount" inputmode="decimal"><div class="hint" id="mp-bal"></div></div>
          <div class="field"><label>Payment date</label><input type="date" id="mp-date"></div>
          <div class="field"><label id="mp-ref-l">Reference</label><input type="text" id="mp-ref"></div>
          <div class="field" id="mp-chq-w"><label>Cheque date</label><input type="date" id="mp-chq"></div>
          <div class="field span2 mb0"><label>Remark</label><input type="text" id="mp-remark"></div>
        </div>
      </div>
      <div class="modal-f"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn primary" id="mp-save">Save payment</button></div>
    </div></div>
    <?php endif; ?>

    <script>
      window.INV = {
        type: <?= json_encode($docType) ?>,
        items: <?= json_encode($jsItems, JSON_HEX_TAG) ?>,
        warranties: <?= json_encode($jsWarr, JSON_HEX_TAG) ?>,
        lines: <?= json_encode($jsLines, JSON_HEX_TAG) ?>,
        pays: <?= json_encode($jsPays, JSON_HEX_TAG) ?>,
        customer: <?= json_encode($cust, JSON_HEX_TAG) ?>,
        today: <?= json_encode(date('Y-m-d')) ?>,
        methods: <?= json_encode($methods) ?>,
        types: <?= json_encode(array_map(fn($t) => ['id' => (int)$t['id'], 'name' => $t['name']], item_types()), JSON_HEX_TAG) ?>,
        jobs: <?= json_encode($jsJobs, JSON_HEX_TAG) ?>,
        startJob: <?= $curJob ?>,
        kinds: <?= json_encode(array_map(fn($k) => ['title' => doc_kind_title($docType, $k), 'terms' => doc_terms_fill(doc_kind_terms_template($docType, $k), 0, true)], array_combine(array_keys(doc_kinds($docType)), array_keys(doc_kinds($docType)))), JSON_HEX_TAG) ?>,
        termsEdited: <?= $existing ? 'true' : 'false' ?>
      };
    </script>
    <script src="<?= asset('assets/invoice.js') ?>"></script>
    <?php
    layout_end('invoices');
    return;
}

/* ---------------------------------------------------------------- view */
if ($action === 'view') {
    $inv = load_invoice($id);
    if (!$inv) redirect('invoices');
    $mod = $inv['doc_type'] === 'quotation' ? 'quotations' : 'invoices';
    $svcs = rows("SELECT * FROM service_schedules WHERE invoice_id=? ORDER BY due_date", [$id]);
    $claims = rows("SELECT * FROM warranty_claims WHERE invoice_id=? ORDER BY id DESC", [$id]);
    [$smsMobile, $smsMsg] = invoice_sms_text($id);
    $isInv = $inv['doc_type'] === 'invoice';
    layout_start(($isInv ? 'Invoice ' : 'Quotation ') . $inv['doc_no'], $mod, ['back' => $mod]);
    ?>
    <div class="kind-bar"><span class="badge blue"><?= e(doc_kind_label($inv['doc_type'], $inv['doc_kind'])) ?></span> <small class="muted">Printed as <b><?= e(doc_kind_title($inv['doc_type'], $inv['doc_kind'])) ?></b><?php if (!$isInv && $inv['valid_days']): ?> · valid until <b><?= fdate(date('Y-m-d', strtotime($inv['doc_date'] . ' +' . (int)$inv['valid_days'] . ' days'))) ?></b><?php endif; ?></small></div>
    <div class="btns" style="margin-bottom:14px">
      <a class="btn primary" href="<?= e(url('invoices/print/' . $id)) ?>" target="_blank"><?= icon('print', 16) ?> Print</a>
      <a class="btn" href="<?= e(url('invoices/edit/' . $id)) ?>"><?= icon('edit', 16) ?> Edit</a>
      <?php if (!$isInv): ?><form method="post" class="inline" action="<?= e(url('invoices/convert/' . $id)) ?>" data-confirm="Create an invoice from this quotation?"><?= csrf_field() ?><button class="btn green"><?= icon('file', 16) ?> Convert to invoice</button></form><?php endif; ?>
      <?= is_admin() ? delete_btn('invoices/delete/' . $id, 'Delete', 'Delete ' . $inv['doc_no'] . '? Stock will be returned.') : '' ?>
    </div>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Items</h2><?= pay_status($inv) ?></div>
          <table class="tbl cards">
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Disc.</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($inv['lines'] as $l): ?>
              <tr>
                <td class="t-main"><b><?= e($l['name']) ?></b>
                  <?php if ($l['description']): ?><small><?= e($l['description']) ?></small><?php endif; ?>
                  <?php if ($l['serial_nos']): ?><small>S/N: <?= e($l['serial_nos']) ?></small><?php endif; ?>
                  <?= warranty_lines_html($l['warranties'], $isInv) ?>
                  <?php if ($l['service_plan']): ?><small><?= icon('wrench', 12) ?> <?= e(plan_text(plan_decode($l['service_plan']))) ?></small><?php endif; ?></td>
                <td data-l="Qty" class="num"><?= e(qty_unit($l['qty'], $l['unit'] ?? null)) ?></td>
                <td data-l="Price" class="num"><?= money($l['unit_price'], false) ?></td>
                <td data-l="Discount" class="num"><?= $l['discount_amount'] > 0 ? '<span>' . money($l['discount_amount'], false) . ($l['discount_type'] === 'percent' ? ' <small>(' . (float)$l['discount_value'] . '%)</small>' : '') . '</span>' : '-' ?></td>
                <td data-l="Amount" class="num b"><?= money($l['line_total'], false) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <div class="card-b totals" style="border-top:1px solid var(--line-2)">
            <div class="r"><span>Sub total</span><span><?= money($inv['subtotal']) ?></span></div>
            <?php if ($inv['line_discount'] > 0): ?><div class="r"><span>Item discounts</span><span>-<?= money($inv['line_discount']) ?></span></div><?php endif; ?>
            <?php if ($inv['discount_amount'] > 0): ?><div class="r"><span>Discount <?= $inv['discount_type'] === 'percent' ? '(' . (float)$inv['discount_value'] . '%)' : '' ?></span><span>-<?= money($inv['discount_amount']) ?></span></div><?php endif; ?>
            <div class="r big"><span>Total</span><span><?= money($inv['total']) ?></span></div>
            <?php if ($isInv): ?>
            <div class="r"><span>Paid</span><b class="text-green"><?= money($inv['paid']) ?></b></div>
            <div class="r"><span>Balance</span><b class="<?= $inv['balance'] > 0 ? 'text-red' : '' ?>"><?= money($inv['balance']) ?></b></div>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($isInv): ?>
        <div class="card"><div class="card-h"><h2>Payments</h2></div>
          <table class="tbl cards">
            <thead><tr><th>Method</th><th>Date</th><th>Reference</th><th>Remark</th><th class="num">Amount</th></tr></thead>
            <tbody><?php foreach ($inv['payments'] as $p): ?>
              <tr><td class="t-main"><b><?= e($methods[$p['method']]) ?></b></td><td data-l="Date"><?= fdate($p['paid_date']) ?></td>
                <td data-l="Reference"><?= e($p['reference']) ?><?= $p['cheque_date'] ? ' <small>(chq date ' . fdate($p['cheque_date']) . ')</small>' : '' ?></td><td data-l="Remark"><?= e($p['remark']) ?></td><td data-l="Amount" class="num b"><?= money($p['amount'], false) ?></td></tr>
            <?php endforeach; ?></tbody>
          </table>
          <?= $inv['payments'] ? '' : '<div class="empty">No payments yet.</div>' ?>
          <?php if ($inv['balance'] > 0): ?>
          <form method="post" action="<?= e(url('invoices/pay/' . $id)) ?>" class="card-b" style="border-top:1px solid var(--line-2)"><?= csrf_field() ?>
            <div class="section-title">Receive payment</div>
            <div class="pay-row" style="background:none;border:0;padding:0">
              <div><label>Method</label><select name="method" id="pm"><?php foreach ($methods as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div>
              <div><label>Amount</label><input type="number" step="0.01" name="amount" inputmode="decimal" value="<?= e($inv['balance']) ?>" required></div>
              <div><label>Reference / cheque no</label><input type="text" name="reference"></div>
              <div><label>Date</label><input type="date" name="paid_date" value="<?= date('Y-m-d') ?>"></div>
              <div class="full"><label>Remark</label><input type="text" name="remark"></div>
              <div class="full" style="align-self:end"><button class="btn green" style="width:100%"><?= icon('check', 16) ?></button></div>
            </div>
          </form>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($svcs): ?>
        <div class="card"><div class="card-h"><h2>AC service schedule</h2></div>
          <ul class="list"><?php foreach ($svcs as $s): ?>
            <li><span class="dot-ic <?= $s['status'] === 'done' ? 'green' : ($s['due_date'] < date('Y-m-d') && $s['status'] === 'pending' ? 'red' : 'blue') ?>"><?= icon('wrench', 18) ?></span>
              <div class="grow"><b><?= e($s['label']) ?> — <?= e($s['item_name']) ?></b><small>Due <?= fdate($s['due_date']) ?><?= $s['done_date'] ? ' · done ' . fdate($s['done_date']) : '' ?></small></div>
              <?= status_badge($s['status']) ?><a class="btn sm" href="<?= e(url('services/edit/' . $s['id'])) ?>">Open</a></li>
          <?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
      </div>

      <div>
        <div class="card"><div class="card-h"><h2>Details</h2></div><div class="card-b">
          <dl class="kv">
            <dt>No</dt><dd><?= e($inv['doc_no']) ?></dd>
            <dt>Date</dt><dd><?= fdate($inv['doc_date']) ?></dd>
            <?php if ($isInv): ?><dt>Installed</dt><dd><?= $inv['installation_date'] ? fdate($inv['installation_date']) : '<span class="badge amber">Not installed yet</span>' ?></dd><?php endif; ?>
            <dt>Customer</dt><dd><?= $inv['customer_id'] ? '<a href="' . e(url('customers/view/' . $inv['customer_id'])) . '">' . e($inv['cname']) . '</a>' : 'Walk-in' ?></dd>
            <dt>Mobile</dt><dd><?= e($inv['cmobile'] ?: '-') ?></dd>
            <dt>Address</dt><dd><?= e($inv['caddress'] ?: '-') ?></dd>
            <dt>Created by</dt><dd><?= e($inv['created_name']) ?> · <?= fdatetime($inv['created_at']) ?></dd>
            <?php if (!empty($inv['agreement_id']) && ($ag = row("SELECT id, agr_no, start_date, end_date FROM agreements WHERE id=?", [$inv['agreement_id']]))): ?><dt>Agreement</dt><dd><a href="<?= e(url('agreements/view/' . $ag['id'])) ?>"><?= e($ag['agr_no']) ?></a> · <?= fdate($ag['start_date']) ?> – <?= fdate($ag['end_date']) ?></dd><?php endif; ?>
            <?php if (!empty($inv['job_id']) && ($jb = row("SELECT id, job_no, title FROM jobs WHERE id=?", [$inv['job_id']]))): ?><dt>Job</dt><dd><a href="<?= e(url('jobs/view/' . $jb['id'])) ?>"><?= e($jb['job_no']) ?></a> · <?= e($jb['title']) ?></dd><?php endif; ?>
            <?php if ($inv['converted_from']): ?><dt>From quotation</dt><dd><a href="<?= e(url('invoices/view/' . $inv['converted_from'])) ?>">View</a></dd><?php endif; ?>
          </dl>
          <?php if ($inv['notes']): ?><hr><p class="mb0"><?= nl2br(e($inv['notes'])) ?></p><?php endif; ?>
        </div></div>

        <?php if ($isInv): $hasPlan = (bool)array_filter($inv['lines'], fn($l) => plan_decode($l['service_plan'])); ?>
        <form class="card" method="post" action="<?= e(url('invoices/install/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>Installation</h2><?= $inv['installation_date'] ? '<span class="badge green">Installed</span>' : '<span class="badge amber">Pending</span>' ?></div>
          <div class="card-b">
            <div class="field"><label>Installation date</label><input type="date" name="installation_date" value="<?= e($inv['installation_date'] ?: date('Y-m-d')) ?>" required></div>
            <p class="hint" style="margin-top:-6px"><?= $hasPlan ? 'Upcoming AC services are recalculated from this date when you save. Completed services are kept.' : 'No service plan on this invoice.' ?></p>
            <div class="btns"><button class="btn primary"><?= icon('check', 16) ?> <?= $inv['installation_date'] ? 'Update date' : 'Mark as installed' ?></button>
              <?php if ($inv['installation_date']): ?><button class="btn ghost" name="clear" value="1" formnovalidate onclick="return confirm('Mark as not installed yet? Pending services will be removed until a date is set.')">Not installed yet</button><?php endif; ?></div>
          </div>
        </form>
        <?php endif; ?>

        <?php $link = bill_link($inv); $wa = preg_replace('/\D/', '', (string)$inv['cmobile']); if (strlen($wa) === 10 && $wa[0] === '0') $wa = '94' . substr($wa, 1); ?>
        <div class="card"><div class="card-h"><h2>Customer link</h2></div><div class="card-b">
          <p class="muted" style="margin-top:0">Customer can open this <?= $isInv ? 'bill' : 'quotation' ?> on the phone without logging in.</p>
          <div class="input-group" style="margin-bottom:10px"><input type="text" id="pub-link" value="<?= e($link) ?>" readonly onclick="this.select()"><button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('pub-link').value).then(()=>{this.textContent='Copied'})">Copy</button></div>
          <div class="btns"><a class="btn sm" href="<?= e($link) ?>" target="_blank"><?= icon('eye', 15) ?> Open</a>
            <a class="btn sm" target="_blank" href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode($smsMsg) ?>"><?= icon('sms', 15) ?> WhatsApp</a></div>
        </div></div>

        <form class="card" method="post" action="<?= e(url('invoices/sms/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>SMS to customer</h2></div>
          <div class="card-b">
            <?php if (!sms_enabled()): ?><p class="muted mb0" style="margin-top:0">SMS is turned off. <?= is_admin() ? '<a href="' . e(url('sms')) . '">Set up SMS</a>' : '' ?></p>
            <?php elseif (!$smsMobile): ?><p class="muted mb0" style="margin-top:0">Customer has no mobile number.</p>
            <?php else: ?>
              <div class="field"><label>To <?= e($smsMobile) ?></label><textarea name="message" rows="5"><?= e($smsMsg) ?></textarea><div class="hint"><?= mb_strlen($smsMsg) ?> characters · <?= sms_parts($smsMsg) ?> SMS · includes the <?= $isInv ? 'bill' : 'quotation' ?> link</div></div>
              <button class="btn primary block"><?= icon('send', 16) ?> Send SMS</button>
            <?php endif; ?>
          </div>
        </form>

        <?php if ($isInv): ?>
        <div class="card"><div class="card-h"><h2>Warranty claims</h2><a class="btn sm" href="<?= e(url('claims/add?invoice=' . $id)) ?>"><?= icon('plus', 16) ?> New claim</a></div>
          <ul class="list"><?php foreach ($claims as $c): ?>
            <li><div class="grow"><b><?= e($c['claim_no']) ?> · <?= e($c['item_name']) ?></b><small><?= fdate($c['claim_date']) ?></small></div><?= status_badge($c['status']) ?><a class="btn sm" href="<?= e(url('claims/edit/' . $c['id'])) ?>">Open</a></li>
          <?php endforeach; ?></ul>
          <?= $claims ? '' : '<div class="empty" style="padding:16px">No claims.</div>' ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
    layout_end($mod);
    return;
}

/* ---------------------------------------------------------------- list */
$s = get('s');
$from = get('from');
$to = get('to');
$st = get('status');
$where = ['i.doc_type=?']; $p = [$docType];
if ($s !== '') { $where[] = '(i.doc_no LIKE ? OR c.name LIKE ? OR c.mobile LIKE ? OR i.id IN (SELECT invoice_id FROM invoice_items WHERE serial_nos LIKE ? OR name LIKE ?))'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
if ($from !== '') { $where[] = 'i.doc_date >= ?'; $p[] = $from; }
if ($to !== '') { $where[] = 'i.doc_date <= ?'; $p[] = $to; }
if ($st === 'unpaid') $where[] = 'i.balance > 0.001';
if ($st === 'paid') $where[] = 'i.balance <= 0.001';
$kf = get('kind');
if (isset(doc_kinds($docType)[$kf])) { $where[] = ($kf === doc_kind_default($docType) ? '(i.doc_kind=? OR i.doc_kind IS NULL)' : 'i.doc_kind=?'); $p[] = $kf; } else $kf = '';
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE $w", $p));
$sum = row("SELECT COALESCE(SUM(i.total),0) t, COALESCE(SUM(i.balance),0) b FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE $w", $p);
$list = rows("SELECT i.*, c.name cname, c.mobile cmobile FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE $w ORDER BY i.doc_date DESC, i.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$isInv = $docType === 'invoice';
layout_start($isInv ? 'Invoices' : 'Quotations', $mod);
$kq = fn($k) => url($mod . '?' . http_build_query(array_filter(['kind' => $k, 's' => $s, 'from' => $from, 'to' => $to, 'status' => $st])));
?>
<div class="chips" style="margin-bottom:10px"><a href="<?= e($kq(null)) ?>" class="<?= !$kf ? 'on' : '' ?>">All types</a><?php foreach (doc_kinds($docType) as $k => [$lbl]): ?><a href="<?= e($kq($k)) ?>" class="<?= $kf === $k ? 'on' : '' ?>"><?= e($lbl) ?></a><?php endforeach; ?></div>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1">
      <div class="field grow"><input type="search" name="s" placeholder="No, customer, mobile, item or serial" value="<?= e($s) ?>"></div>
      <div class="field"><input type="date" name="from" value="<?= e($from) ?>" title="From"></div>
      <div class="field"><input type="date" name="to" value="<?= e($to) ?>" title="To"></div>
      <?php if ($isInv): ?><div class="field" style="flex:0 1 130px"><select name="status"><option value="">All</option><option value="unpaid" <?= $st === 'unpaid' ? 'selected' : '' ?>>With balance</option><option value="paid" <?= $st === 'paid' ? 'selected' : '' ?>>Fully paid</option></select></div><?php endif; ?>
      <button class="btn"><?= icon('search', 16) ?></button>
    </form>
    <a class="btn primary" href="<?= e(url($mod . '/new' . ($kf ? '?kind=' . $kf : ''))) ?>"><?= icon('plus', 16) ?> New <?= $isInv ? 'invoice' : 'quotation' ?></a>
  </div>
  <table class="tbl cards">
    <thead><tr><th>No</th><th>Date</th><th>Customer</th><th class="num">Total</th><?php if ($isInv): ?><th class="num">Balance</th><?php endif; ?><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $i): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('invoices/view/' . $i['id'])) ?>"><b><?= e($i['doc_no']) ?></b></a><small><?= e(doc_kind_label($docType, $i['doc_kind'])) ?></small><small class="only-m-inline"><?= e($i['cname'] ?: 'Walk-in') ?></small></td>
        <td data-l="Date"><?= fdate($i['doc_date']) ?></td>
        <td data-l="Customer"><?= e($i['cname'] ?: 'Walk-in') ?> <small><?= e($i['cmobile']) ?></small></td>
        <td data-l="Total" class="num b"><?= money($i['total'], false) ?></td>
        <?php if ($isInv): ?><td data-l="Balance" class="num <?= $i['balance'] > 0 ? 'text-red' : '' ?>"><?= money($i['balance'], false) ?></td><?php endif; ?>
        <td data-l="Status"><?= pay_status($i) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('invoices/view/' . $i['id'])) ?>"><?= icon('eye', 16) ?></a> <a class="btn sm ghost" href="<?= e(url('invoices/print/' . $i['id'])) ?>" target="_blank"><?= icon('print', 16) ?></a> <a class="btn sm ghost" href="<?= e(url('invoices/edit/' . $i['id'])) ?>"><?= icon('edit', 16) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($list): ?><tfoot><tr><td data-l="Records"><?= $pg['total'] ?> records</td><td></td><td></td><td data-l="Total" class="num"><?= money($sum['t'], false) ?></td><?php if ($isInv): ?><td data-l="Balance" class="num"><?= money($sum['b'], false) ?></td><?php endif; ?><td></td><td></td></tr></tfoot><?php endif; ?>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('file', 34) . 'Nothing found.</div>' ?>
</div>
<?php layout_end($mod);
