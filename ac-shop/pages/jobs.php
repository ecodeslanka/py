<?php
/* Jobs — work orders with a customer and (optionally) a third-party company, job items,
 * and one-click invoice / quotation creation. A billed job leaves the active list. */

/* ---------------- third-party companies ---------------- */
if ($action === 'companies') {
    if (is_post()) {
        check_csrf();
        $eid = (int)post('id');
        if (post('do') === 'delete') {
            require_admin();
            if (val("SELECT COUNT(*) FROM jobs WHERE third_party_id=?", [$eid]) || val("SELECT COUNT(*) FROM expenses WHERE third_party_id=?", [$eid])) {
                q("UPDATE third_parties SET is_active=0 WHERE id=?", [$eid]);
                flash('info', 'This company is used in jobs, so it was deactivated.');
            } else { q("DELETE FROM third_parties WHERE id=?", [$eid]); flash('success', 'Company deleted.'); }
        } else {
            $d = [post('name'), post('contact_person'), post('mobile'), post('email'), post('address'), post('notes'), post('is_active', $eid ? '' : '1') ? 1 : 0];
            if ($d[0] === '') flash('error', 'Company name is required.');
            else {
                if ($eid) q("UPDATE third_parties SET name=?, contact_person=?, mobile=?, email=?, address=?, notes=?, is_active=? WHERE id=?", [...$d, $eid]);
                else q("INSERT INTO third_parties (name, contact_person, mobile, email, address, notes, is_active) VALUES (?,?,?,?,?,?,?)", $d);
                flash('success', 'Company saved.');
            }
        }
        redirect('jobs/companies');
    }
    $list = rows("SELECT t.*, (SELECT COUNT(*) FROM jobs j WHERE j.third_party_id=t.id) n,
        (SELECT COUNT(*) FROM jobs j WHERE j.third_party_id=t.id AND j.status NOT IN ('billed','cancelled')) act FROM third_parties t ORDER BY t.is_active DESC, t.name");
    $ed = $id ? row("SELECT * FROM third_parties WHERE id=?", [$id]) : null;
    layout_start('Third-party Companies', 'third-parties', ['back' => 'jobs']);
    ?>
    <div class="grid split">
      <div class="card"><div class="card-h"><h2>Companies (<?= count($list) ?>)</h2></div>
        <ul class="list"><?php foreach ($list as $r): ?>
          <li><div class="grow"><b><?= e($r['name']) ?></b><?= $r['is_active'] ? '' : ' <span class="badge grey">inactive</span>' ?>
            <small><?= e(trim($r['contact_person'] . ' ' . $r['mobile'])) ?: 'No contact' ?> · <a href="<?= e(url('jobs?tp=' . $r['id'] . '&status=all')) ?>"><?= (int)$r['n'] ?> job(s)</a>, <?= (int)$r['act'] ?> active</small></div>
            <a class="btn sm" href="<?= e(url('thirdparty/view/' . $r['id'])) ?>" title="Outstanding &amp; payments"><?= icon('wallet', 15) ?></a>
            <a class="btn sm" href="<?= e(url('jobs/companies/' . $r['id'])) ?>"><?= icon('edit', 15) ?></a>
            <?php if (is_admin()): ?><form method="post" class="inline" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm ghost danger"><?= icon('trash', 15) ?></button></form><?php endif; ?></li>
        <?php endforeach; ?></ul>
        <?= $list ? '' : '<div class="empty">' . icon('building', 34) . 'No third-party companies yet.</div>' ?>
      </div>
      <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($ed['id'] ?? 0) ?>">
        <div class="card-h"><h2><?= $ed ? 'Edit company' : 'Add company' ?></h2><?php if ($ed): ?><a class="btn sm ghost" href="<?= e(url('jobs/companies')) ?>">New</a><?php endif; ?></div>
        <div class="card-b">
          <div class="field"><label>Company name *</label><input type="text" name="name" required value="<?= e($ed['name'] ?? '') ?>" placeholder="e.g. ABC Engineering (Pvt) Ltd"></div>
          <div class="field"><label>Contact person</label><input type="text" name="contact_person" value="<?= e($ed['contact_person'] ?? '') ?>"></div>
          <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($ed['mobile'] ?? '') ?>"></div>
          <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($ed['email'] ?? '') ?>"></div>
          <div class="field"><label>Address</label><input type="text" name="address" value="<?= e($ed['address'] ?? '') ?>"></div>
          <div class="field"><label>Notes</label><textarea name="notes" rows="2"><?= e($ed['notes'] ?? '') ?></textarea></div>
          <?php if ($ed): ?><div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $ed['is_active'] ? 'checked' : '' ?>> Active</label></div><?php endif; ?>
          <button class="btn primary">Save company</button>
        </div>
      </form>
    </div>
    <?php
    layout_end('third-parties');
    return;
}

/* ---------------- status change ---------------- */
if ($action === 'status' && is_post()) {
    check_csrf();
    $st = post('status');
    if (array_key_exists($st, JOB_STATUSES)) {
        q("UPDATE jobs SET status=?, updated_at=NOW() WHERE id=?", [$st, $id]);
        flash('success', 'Job status: ' . JOB_STATUSES[$st]);
    }
    redirect('jobs/view/' . $id);
}

/* ---------------- delete ---------------- */
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    $j = row("SELECT * FROM jobs WHERE id=?", [$id]);
    if ($j) {
        q("UPDATE invoices SET job_id=NULL WHERE job_id=?", [$id]);
        q("UPDATE expenses SET job_id=NULL WHERE job_id=?", [$id]);
        q("DELETE FROM job_items WHERE job_id=?", [$id]);
        q("DELETE FROM jobs WHERE id=?", [$id]);
        flash('success', 'Job ' . $j['job_no'] . ' deleted.');
    }
    redirect('jobs');
}

/* ---------------- add / edit ---------------- */
if (in_array($action, ['add', 'edit'], true)) {
    $j = $action === 'edit' ? row("SELECT * FROM jobs WHERE id=?", [$id]) : [
        'job_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', get('date')) ? get('date') : date('Y-m-d'), 'due_date' => '', 'customer_id' => (int)get('customer') ?: null, 'third_party_id' => (int)get('tp') ?: null,
        'title' => '', 'description' => '', 'location' => '', 'technician' => '', 'status' => 'open', 'notes' => '',
    ];
    if (!$j) redirect('jobs');
    $err = '';
    if (is_post()) {
        check_csrf();
        try {
            db()->beginTransaction();
            $cid = post('customer_id');
            if ($cid === 'new') {
                if (post('new_customer_name') === '') throw new RuntimeException('Enter the new customer name.');
                q("INSERT INTO customers (name, mobile, address) VALUES (?,?,?)", [post('new_customer_name'), post('new_customer_mobile'), post('new_customer_address')]);
                $cid = (int)db()->lastInsertId();
            }
            $tp = post('third_party_id');
            if ($tp === 'new') {
                if (post('new_tp_name') === '') throw new RuntimeException('Enter the new company name.');
                q("INSERT INTO third_parties (name, mobile) VALUES (?,?)", [post('new_tp_name'), post('new_tp_mobile')]);
                $tp = (int)db()->lastInsertId();
            }
            if (post('title') === '') throw new RuntimeException('Enter a job title.');
            $st = array_key_exists(post('status'), JOB_STATUSES) ? post('status') : 'open';
            $v = [post('job_date') ?: date('Y-m-d'), post('due_date') ?: null, (int)$cid ?: null, (int)$tp ?: null, post('title'), post('description'), post('location'), post('technician'), $st, post('notes')];
            if ($action === 'edit') q("UPDATE jobs SET job_date=?, due_date=?, customer_id=?, third_party_id=?, title=?, description=?, location=?, technician=?, status=?, notes=?, updated_at=NOW() WHERE id=?", [...$v, $id]);
            else {
                q("INSERT INTO jobs (job_date, due_date, customer_id, third_party_id, title, description, location, technician, status, notes, job_no, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                    [...$v, next_running_no('job_prefix', 'JOB-', 'jobs', 'job_no'), user()['id']]);
                $id = (int)db()->lastInsertId();
            }
            q("DELETE FROM job_items WHERE job_id=?", [$id]);
            $k = 0;
            foreach ($_POST['line'] ?? [] as $L) {
                $iid = (int)($L['item_id'] ?? 0);
                $name = trim((string)($L['name'] ?? ''));
                if ($iid && $name === '') $name = (string)val("SELECT name FROM items WHERE id=?", [$iid]);
                if ($name === '') continue;
                q("INSERT INTO job_items (job_id, item_id, name, description, qty, unit_price, sort_order) VALUES (?,?,?,?,?,?,?)",
                    [$id, $iid ?: null, mb_substr($name, 0, 200), trim((string)($L['description'] ?? '')), num($L['qty'] ?? 1) ?: 1, num($L['unit_price'] ?? 0), $k++]);
            }
            db()->commit();
            flash('success', 'Job saved.');
            redirect('jobs/view/' . $id);
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $err = $ex->getMessage();
            $j = array_merge($j, $_POST);
        }
    }
    $pre = [];
    if (is_post()) {
        foreach ($_POST['line'] ?? [] as $L) $pre[] = ['item_id' => (int)($L['item_id'] ?? 0), 'name' => (string)($L['name'] ?? ''), 'description' => (string)($L['description'] ?? ''), 'qty' => num($L['qty'] ?? 1), 'rate' => num($L['unit_price'] ?? 0)];
    } elseif ($action === 'edit') {
        foreach (rows("SELECT * FROM job_items WHERE job_id=? ORDER BY sort_order, id", [$id]) as $L) $pre[] = ['item_id' => (int)$L['item_id'], 'name' => $L['name'], 'description' => (string)$L['description'], 'qty' => (float)$L['qty'], 'rate' => (float)$L['unit_price']];
    }
    $custs = rows("SELECT id, CONCAT(name, IF(mobile IS NULL OR mobile='', '', CONCAT(' · ', mobile))) name FROM customers ORDER BY name");
    $tps = third_parties_list();
    layout_start($action === 'add' ? 'New Job' : 'Edit Job ' . $j['job_no'], 'jobs', ['back' => $action === 'edit' ? 'jobs/view/' . $id : 'jobs']);
    if ($err) echo '<div class="flash error">' . e($err) . '</div>';
    ?>
    <form method="post"><?= csrf_field() ?>
      <div class="card"><div class="card-h"><h2>Job details</h2></div>
        <div class="card-b grid g3">
          <div class="field span2"><label>Job title *</label><input type="text" name="title" required value="<?= e($j['title']) ?>" placeholder="e.g. 2 × 12000 BTU installation"></div>
          <div class="field"><label>Status</label><select name="status"><?php foreach (JOB_STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $j['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Customer</label>
            <select name="customer_id" id="cust-sel" data-search><option value="">— No customer / walk-in —</option><?= options($custs, $j['customer_id']) ?><option value="new" <?= ($j['customer_id'] ?? '') === 'new' ? 'selected' : '' ?>>+ New customer…</option></select></div>
          <div class="field"><label>Third-party company</label>
            <select name="third_party_id" id="tp-sel" data-search><option value="">— None (own job) —</option><?= options($tps, $j['third_party_id']) ?><option value="new" <?= ($j['third_party_id'] ?? '') === 'new' ? 'selected' : '' ?>>+ New company…</option></select></div>
          <div class="field"><label>Technician</label><input type="text" name="technician" value="<?= e($j['technician']) ?>"></div>
          <div class="field" data-newcust><label>New customer name *</label><input type="text" name="new_customer_name" value="<?= e(post('new_customer_name')) ?>"></div>
          <div class="field" data-newcust><label>Mobile</label><input type="tel" name="new_customer_mobile" value="<?= e(post('new_customer_mobile')) ?>"></div>
          <div class="field" data-newcust><label>Address</label><input type="text" name="new_customer_address" value="<?= e(post('new_customer_address')) ?>"></div>
          <div class="field" data-newtp><label>New company name *</label><input type="text" name="new_tp_name" value="<?= e(post('new_tp_name')) ?>"></div>
          <div class="field" data-newtp><label>Company mobile</label><input type="tel" name="new_tp_mobile" value="<?= e(post('new_tp_mobile')) ?>"></div>
          <div class="field"><label>Job date</label><input type="date" name="job_date" value="<?= e($j['job_date']) ?>"></div>
          <div class="field"><label>Due date</label><input type="date" name="due_date" value="<?= e((string)$j['due_date']) ?>"></div>
          <div class="field"><label>Location / site</label><input type="text" name="location" value="<?= e($j['location']) ?>"></div>
          <div class="field span3"><label>Description</label><textarea name="description" rows="3"><?= e($j['description']) ?></textarea></div>
        </div>
      </div>

      <div class="card" data-lines data-mode="job" data-start="0" data-init="<?= e(json_encode($pre)) ?>">
        <div class="card-h"><h2>Job items &amp; services</h2></div>
        <template>
          <div class="line-row">
            <div class="field li-item"><label>Item (stock / service)</label><select name="line[__i__][item_id]" data-item data-search data-placeholder="Search item by name or code…"><?= item_options_html(false) ?></select><small data-stockinfo class="muted"></small></div>
            <div class="field li-name"><label>Name on bill</label><input type="text" name="line[__i__][name]" data-name placeholder="Item or work description"></div>
            <div class="field li-qty"><label>Qty <span data-unit class="muted"></span></label><input type="number" step="0.01" min="0" inputmode="decimal" name="line[__i__][qty]" value="1" data-qty></div>
            <div class="field li-rate"><label>Unit price</label><input type="number" step="0.01" min="0" inputmode="decimal" name="line[__i__][unit_price]" value="0" data-rate></div>
            <div class="li-amt"><label>Amount</label><b data-amount>0.00</b></div>
            <button type="button" class="btn sm ghost danger li-del" data-remove title="Remove"><?= icon('trash', 16) ?></button>
            <div class="field li-desc"><label>Note</label><input type="text" name="line[__i__][description]" data-desc></div>
          </div>
        </template>
        <div class="card-b"><div data-rows class="line-rows"></div>
          <div class="empty" data-empty-lines>No items yet — items here are copied to the invoice / quotation.</div>
          <button type="button" class="btn" data-add-line><?= icon('plus', 16) ?> Add item / service</button>
          <span class="muted small" style="margin-left:8px">Estimated value: <b data-total>0.00</b></span>
        </div>
      </div>
      <div class="card"><div class="card-b"><div class="field"><label>Internal notes</label><textarea name="notes" rows="2"><?= e($j['notes']) ?></textarea></div></div></div>
      <div class="sticky-save"><div class="save-bar"><span><?= $action === 'edit' ? e($j['job_no']) : 'New job' ?></span><button class="btn primary"><?= icon('check', 16) ?> Save job</button></div></div>
    </form>
    <script>
      (function () {
        const t = (sel, attr) => { const s = document.getElementById(sel); const f = () => document.querySelectorAll('[' + attr + ']').forEach(x => x.style.display = s.value === 'new' ? '' : 'none'); s.addEventListener('change', f); f(); };
        t('cust-sel', 'data-newcust'); t('tp-sel', 'data-newtp');
      })();
    </script>
    <script src="<?= asset('assets/erp.js') ?>"></script>
    <?php
    layout_end('jobs');
    return;
}

/* ---------------- job card print (A4 / 80mm) ---------------- */
if ($action === 'print') {
    $j = row("SELECT j.*, c.name cname, c.mobile cmobile, c.address caddress, t.name tpname, t.mobile tpmobile FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id LEFT JOIN third_parties t ON t.id=j.third_party_id WHERE j.id=?", [$id]);
    if (!$j) redirect('jobs');
    $items = rows("SELECT ji.*, it.unit_id FROM job_items ji LEFT JOIN items it ON it.id=ji.item_id WHERE ji.job_id=? ORDER BY ji.sort_order, ji.id", [$id]);
    $m = fn($v) => money($v, false);
    $est = array_sum(array_map(fn($l) => $l['qty'] * $l['unit_price'], $items));
    $size = print_req_size(); $style = print_req_style('job', false);
    $meta = [['Status', JOB_STATUSES[$j['status']] ?? $j['status']]];
    if ($j['due_date']) $meta[] = ['Due', date('d/m/Y', strtotime($j['due_date']))];
    $det = array_filter([
        'Job' => e($j['title']),
        'Location' => e((string)$j['location']),
        'Technician' => e((string)$j['technician']),
        'Third party' => $j['tpname'] ? e($j['tpname'] . ($j['tpmobile'] ? ' · ' . $j['tpmobile'] : '')) : '',
        'Work to do' => nl2br(e((string)$j['description'])),
    ]);
    $d = [
        'title' => 'Job Card', 'num_label' => 'Job number', 'no' => $j['job_no'], 'date' => date('d/m/Y', strtotime($j['job_date'])), 'meta' => $meta,
        'party' => ['Customer', $j['cname'] ?: '-', [$j['caddress'], $j['cmobile']]],
        'party2' => $j['tpname'] ? ['Third-party company', $j['tpname'], [$j['tpmobile']]] : null,
        'party2_80' => $j['tpname'] ? [['Third party', $j['tpname']]] : [],
        'sections' => [['Job details', '<table class="mini">' . implode('', array_map(fn($k, $v) => '<tr><th style="width:130px">' . e($k) . '</th><td>' . $v . '</td></tr>', array_keys($det), $det)) . '</table>']],
        'rows' => array_map(fn($l) => [$l['name'], array_filter([$l['description'] ? e($l['description']) : '']), print_qty((float)$l['qty'], $l['unit_id'] ? unit_short((int)$l['unit_id']) : null), $m($l['unit_price']), '', $m($l['qty'] * $l['unit_price']), []], $items),
        'grand' => $items ? ['Estimated total', $m($est)] : null,
        'r80' => [['Job', array_map(fn($k, $v) => [$k, strip_tags(str_replace('<br />', ' ', $v))], array_keys($det), $det)]],
        'note' => $j['notes'] ? '<b>Notes:</b> ' . nl2br(e($j['notes'])) : '',
        'sign_right' => 'Customer signature', 'footer_text' => e(setting('shop_name')) . ' · Job card',
    ];
    if ($items) { $dd = $d['sections']; $d['sections'] = []; $d['sections_before'] = $dd; }
    print_page_start($j['job_no'], $size, ['back' => url('jobs/view/' . $id), 'styles' => ['modern', 'compact'], 'style' => $style]);
    $size === '80mm' ? print_doc_80($d) : print_doc_a4($d, $style);
    print_page_end();
    exit;
}

/* ---------------- view ---------------- */
if ($action === 'view') {
    $j = row("SELECT j.*, c.name cname, c.mobile cmobile, c.address caddress, t.name tpname, t.mobile tpmobile, u.username
        FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id LEFT JOIN third_parties t ON t.id=j.third_party_id LEFT JOIN users u ON u.id=j.created_by WHERE j.id=?", [$id]);
    if (!$j) redirect('jobs');
    $items = rows("SELECT ji.*, it.unit_id, it.is_service FROM job_items ji LEFT JOIN items it ON it.id=ji.item_id WHERE ji.job_id=? ORDER BY ji.sort_order, ji.id", [$id]);
    $docs = rows("SELECT id, doc_type, doc_no, doc_date, total, balance FROM invoices WHERE job_id=? ORDER BY id", [$id]);
    $exps = rows("SELECT e.*, c.name cat FROM expenses e LEFT JOIN expense_categories c ON c.id=e.category_id WHERE e.job_id=? ORDER BY e.exp_date", [$id]);
    $est = array_sum(array_map(fn($l) => $l['qty'] * $l['unit_price'], $items));
    $billed = array_sum(array_map(fn($d) => $d['doc_type'] === 'invoice' ? (float)$d['total'] : 0, $docs));
    $expT = array_sum(array_column($exps, 'amount'));
    $cost = (float)val("SELECT COALESCE(SUM(ii.qty*ii.cost_price),0) FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.job_id=? AND i.doc_type='invoice'", [$id]);
    layout_start('Job ' . $j['job_no'], 'jobs', ['back' => 'jobs']);
    ?>
    <div class="card"><div class="card-b" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
      <div class="grow" style="min-width:200px"><b style="font-size:17px"><?= e($j['title']) ?></b><br><small><?= e($j['job_no']) ?> · <?= fdate($j['job_date']) ?></small></div>
      <?= job_badge($j['status']) ?>
      <?php if ($j['status'] !== 'billed' && $j['status'] !== 'cancelled'): ?>
        <a class="btn primary" href="<?= e(url('invoices/new?job=' . $id)) ?>"><?= icon('file', 16) ?> Create invoice</a>
        <a class="btn" href="<?= e(url('quotations/new?job=' . $id)) ?>"><?= icon('quote', 16) ?> Create quotation</a>
      <?php endif; ?>
      <a class="btn" href="<?= e(url('jobs/edit/' . $id)) ?>"><?= icon('edit', 16) ?> Edit</a>
    </div></div>
    <div class="stats">
      <div class="stat"><small>Job value (items)</small><b><?= money($est) ?></b></div>
      <div class="stat"><small>Invoiced</small><b><?= money($billed) ?></b></div>
      <div class="stat"><small>Job expenses</small><b><?= money($expT) ?></b></div>
      <div class="stat"><small>Profit (inv − cost − exp)</small><b class="<?= $billed - $cost - $expT < 0 ? 'text-red' : '' ?>"><?= money($billed - $cost - $expT) ?></b></div>
    </div>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Job items</h2><span class="muted"><?= count($items) ?></span></div>
          <table class="tbl cards">
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
            <tbody><?php foreach ($items as $l): ?>
              <tr><td class="t-main"><b><?= e($l['name']) ?></b><?= $l['is_service'] ? ' <span class="badge blue">Service</span>' : '' ?><?= $l['description'] ? '<small>' . e($l['description']) . '</small>' : '' ?></td>
                <td data-l="Qty" class="num"><?= e(qty_unit($l['qty'], $l['unit_id'] ? unit_short((int)$l['unit_id']) : null)) ?></td>
                <td data-l="Price" class="num"><?= money($l['unit_price'], false) ?></td>
                <td data-l="Amount" class="num b"><?= money($l['qty'] * $l['unit_price'], false) ?></td></tr>
            <?php endforeach; ?></tbody>
          </table>
          <?= $items ? '' : '<div class="empty">No items. <a href="' . e(url('jobs/edit/' . $id)) . '">Add items</a> or add them in the invoice.</div>' ?>
        </div>
        <div class="card"><div class="card-h"><h2>Invoices &amp; quotations</h2></div>
          <ul class="list"><?php foreach ($docs as $d): ?>
            <li><div class="grow"><b><a href="<?= e(url('invoices/view/' . $d['id'])) ?>"><?= e($d['doc_no']) ?></a></b><small><?= ucfirst($d['doc_type']) ?> · <?= fdate($d['doc_date']) ?><?= $d['doc_type'] === 'invoice' && $d['balance'] > 0 ? ' · due ' . money($d['balance']) : '' ?></small></div><b><?= money($d['total'], false) ?></b></li>
          <?php endforeach; ?></ul>
          <?= $docs ? '' : '<div class="empty">Not billed yet.</div>' ?>
        </div>
        <div class="card"><div class="card-h"><h2>Job expenses</h2><a class="btn sm" href="<?= e(url('accounts/expense-add?job=' . $id . ($j['third_party_id'] ? '&tp=' . $j['third_party_id'] : ''))) ?>"><?= icon('plus', 15) ?> Expense</a></div>
          <ul class="list"><?php foreach ($exps as $x): ?>
            <li><div class="grow"><b><?= e($x['description']) ?></b><small><?= fdate($x['exp_date']) ?> · <?= e($x['cat'] ?: 'Uncategorised') ?> · <?= e(EXP_METHODS[$x['method']] ?? $x['method']) ?></small></div><b><?= money($x['amount'], false) ?></b></li>
          <?php endforeach; ?></ul>
          <?= $exps ? '' : '<div class="empty">No expenses recorded for this job.</div>' ?>
        </div>
      </div>
      <div>
        <div class="card"><div class="card-h"><h2>Details</h2><?= print_buttons('jobs/print/' . $id, 'btn sm', true) ?><?= can_here('delete') ? delete_btn('jobs/delete/' . $id, '', 'Delete this job? Linked invoices stay.') : '' ?></div>
          <div class="card-b"><dl class="kv">
            <dt>Customer</dt><dd><?= $j['customer_id'] ? '<a href="' . e(url('customers/view/' . $j['customer_id'])) . '">' . e($j['cname']) . '</a>' . ($j['cmobile'] ? '<br><a href="tel:' . e($j['cmobile']) . '">' . e($j['cmobile']) . '</a>' : '') : '-' ?></dd>
            <dt>Third party</dt><dd><?= $j['third_party_id'] ? e($j['tpname']) . ($j['tpmobile'] ? '<br><a href="tel:' . e($j['tpmobile']) . '">' . e($j['tpmobile']) . '</a>' : '') : 'Own job' ?></dd>
            <dt>Location</dt><dd><?= e($j['location'] ?: ($j['caddress'] ?: '-')) ?></dd>
            <dt>Technician</dt><dd><?= e($j['technician'] ?: '-') ?></dd>
            <dt>Due date</dt><dd><?= fdate($j['due_date']) ?></dd>
            <dt>Description</dt><dd><?= nl2br(e($j['description'] ?: '-')) ?></dd>
            <dt>Notes</dt><dd><?= nl2br(e($j['notes'] ?: '-')) ?></dd>
            <dt>Created</dt><dd><?= e($j['username']) ?> · <?= fdatetime($j['created_at']) ?></dd>
          </dl></div>
        </div>
        <form class="card" method="post" action="<?= e(url('jobs/status/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>Change status</h2></div>
          <div class="card-b chips wrap"><?php foreach (JOB_STATUSES as $k => $v): ?>
            <button class="chip-btn <?= $j['status'] === $k ? 'on' : '' ?>" name="status" value="<?= $k ?>"><?= $v ?></button>
          <?php endforeach; ?></div>
        </form>
      </div>
    </div>
    <?php
    layout_end('jobs');
    return;
}

/* ---------------- list + filters ---------------- */
$status = get('status', 'active');
$tp = (int)get('tp');
$s = get('s');
$from = get('from');
$to = get('to');
$where = ['1=1']; $p = [];
if ($status === 'active') $where[] = "j.status NOT IN ('billed','cancelled')";
elseif ($status !== 'all' && array_key_exists($status, JOB_STATUSES)) { $where[] = 'j.status=?'; $p[] = $status; }
if ($tp === -1) $where[] = 'j.third_party_id IS NULL';
elseif ($tp) { $where[] = 'j.third_party_id=?'; $p[] = $tp; }
if ((int)get('customer')) { $where[] = 'j.customer_id=?'; $p[] = (int)get('customer'); }
if ($from) { $where[] = 'j.job_date>=?'; $p[] = $from; }
if ($to) { $where[] = 'j.job_date<=?'; $p[] = $to; }
if ($s !== '') { $where[] = '(j.job_no LIKE ? OR j.title LIKE ? OR j.location LIKE ? OR j.technician LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id WHERE $w", $p));
$list = rows("SELECT j.*, c.name cname, c.mobile cmobile, t.name tpname, i.doc_no inv_no,
    (SELECT COALESCE(SUM(qty*unit_price),0) FROM job_items ji WHERE ji.job_id=j.id) est
    FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id LEFT JOIN third_parties t ON t.id=j.third_party_id LEFT JOIN invoices i ON i.id=j.invoice_id
    WHERE $w ORDER BY (j.status IN ('billed','cancelled')), COALESCE(j.due_date, j.job_date), j.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$counts = [];
foreach (rows("SELECT status, COUNT(*) n FROM jobs GROUP BY status") as $r) $counts[$r['status']] = (int)$r['n'];
$active = array_sum(array_map(fn($k) => $counts[$k] ?? 0, ['open', 'in_progress', 'completed', 'quoted']));
$qs = fn(array $o) => url('jobs?' . http_build_query(array_filter(array_merge(['status' => $status, 'tp' => $tp ?: null, 's' => $s ?: null, 'from' => $from ?: null, 'to' => $to ?: null], $o), fn($v) => $v !== null && $v !== '')));
layout_start('Jobs', 'jobs');
?>
<div class="chips" style="margin-bottom:12px">
  <a href="<?= e($qs(['status' => 'active'])) ?>" class="<?= $status === 'active' ? 'on' : '' ?>">Active (<?= $active ?>)</a>
  <?php foreach (JOB_STATUSES as $k => $v): ?><a href="<?= e($qs(['status' => $k])) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= $v ?> (<?= $counts[$k] ?? 0 ?>)</a><?php endforeach; ?>
  <a href="<?= e($qs(['status' => 'all'])) ?>" class="<?= $status === 'all' ? 'on' : '' ?>">All</a>
</div>
<div class="card">
  <div class="card-h">
    <h2>Jobs</h2>
    <a class="btn ghost" href="<?= e(url('jobs/companies')) ?>"><?= icon('building', 16) ?> Companies</a>
    <a class="btn primary" href="<?= e(url('jobs/add')) ?>"><?= icon('plus', 16) ?> New job</a>
  </div>
  <form class="filters card-b">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="field"><label>Third party</label><select name="tp"><option value="">All</option><option value="-1" <?= $tp === -1 ? 'selected' : '' ?>>Own jobs (no third party)</option><?= options(rows("SELECT id, name FROM third_parties ORDER BY name"), $tp) ?></select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field grow"><label>Search</label><input type="search" name="s" value="<?= e($s) ?>" placeholder="Job no, title, customer, mobile, location"></div>
    <button class="btn"><?= icon('search', 16) ?> Filter</button>
  </form>
  <table class="tbl cards">
    <thead><tr><th>Job</th><th>Customer</th><th>Third party</th><th>Date / due</th><th>Status</th><th class="num">Value</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): $late = $r['due_date'] && $r['due_date'] < date('Y-m-d') && !in_array($r['status'], ['billed', 'cancelled', 'completed'], true); ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('jobs/view/' . $r['id'])) ?>"><b><?= e($r['title']) ?></b></a><small><?= e($r['job_no']) ?><?= $r['location'] ? ' · ' . e($r['location']) : '' ?></small></td>
        <td data-l="Customer"><?= e($r['cname'] ?: '-') ?><?= $r['cmobile'] ? '<br><small>' . e($r['cmobile']) . '</small>' : '' ?></td>
        <td data-l="Third party"><?= e($r['tpname'] ?: '-') ?></td>
        <td data-l="Date"><?= fdate($r['job_date']) ?><?= $r['due_date'] ? '<br><small class="' . ($late ? 'text-red b' : '') . '">Due ' . fdate($r['due_date']) . '</small>' : '' ?></td>
        <td data-l="Status"><?= job_badge($r['status']) ?><?= $r['inv_no'] ? '<br><small>' . e($r['inv_no']) . '</small>' : '' ?></td>
        <td data-l="Value" class="num"><?= money($r['est'], false) ?></td>
        <td class="acts"><?php if (!in_array($r['status'], ['billed', 'cancelled'], true)): ?><a class="btn sm primary" href="<?= e(url('invoices/new?job=' . $r['id'])) ?>" title="Create invoice"><?= icon('file', 16) ?></a> <?php endif; ?><a class="btn sm" href="<?= e(url('jobs/view/' . $r['id'])) ?>"><?= icon('eye', 16) ?></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('briefcase', 34) . 'No jobs found.</div>' ?>
</div>
<?php layout_end('jobs');
