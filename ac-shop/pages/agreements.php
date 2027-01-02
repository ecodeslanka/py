<?php
/* Service / maintenance agreements — AC units with regular + chemical service visits per year,
 * an annual total, an automatic visit schedule, printing, renewals and one-click invoicing. */

agr_auto_expire();
$today = date('Y-m-d');
$remDays = (int)setting('service_reminder_days', 3);

/** load one agreement with customer, units and visits */
function agr_load(int $id): ?array
{
    $a = row("SELECT a.*, c.name cname, c.mobile cmobile, c.address caddress, u.username
        FROM agreements a LEFT JOIN customers c ON c.id=a.customer_id LEFT JOIN users u ON u.id=a.created_by WHERE a.id=?", [$id]);
    if (!$a) return null;
    $a['units'] = rows("SELECT * FROM agreement_units WHERE agreement_id=? ORDER BY sort_order, id", [$id]);
    $a['visits'] = rows("SELECT * FROM agreement_visits WHERE agreement_id=? ORDER BY due_date, visit_no", [$id]);
    return $a;
}

/* ---------------- print ---------------- */
if ($action === 'print') {
    $a = agr_load($id);
    if (!$a) redirect('agreements');
    require APP_ROOT . '/pages/agreement_print.php';
    exit;
}

/* ---------------- visit: done / undo / move / cancel ---------------- */
if ($action === 'visit' && is_post()) {
    check_csrf();
    $v = row("SELECT * FROM agreement_visits WHERE id=? AND agreement_id=?", [(int)post('visit_id'), $id]);
    $back = post('back') === 'list' ? 'agreements?v=due' : 'agreements/view/' . $id;
    if ($v) {
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) ? post('date') : $today;
        switch (post('do')) {
            case 'done':
                q("UPDATE agreement_visits SET status='done', done_date=?, technician=?, remarks=? WHERE id=?", [$d, mb_substr(post('technician'), 0, 100), mb_substr(post('remarks'), 0, 255), $v['id']]);
                flash('success', 'Visit ' . $v['visit_no'] . ' marked as done.'); break;
            case 'undo': q("UPDATE agreement_visits SET status='pending', done_date=NULL WHERE id=?", [$v['id']]); flash('info', 'Visit set back to pending.'); break;
            case 'move': q("UPDATE agreement_visits SET due_date=? WHERE id=?", [$d, $v['id']]); flash('success', 'Visit moved to ' . fdate($d) . '.'); break;
            case 'cancel': q("UPDATE agreement_visits SET status='cancelled' WHERE id=?", [$v['id']]); flash('info', 'Visit cancelled.'); break;
        }
        q("UPDATE agreements SET updated_at=NOW() WHERE id=?", [$id]);
    }
    redirect($back);
}

/* ---------------- status ---------------- */
if ($action === 'status' && is_post()) {
    check_csrf();
    $st = post('status');
    $a = row("SELECT * FROM agreements WHERE id=?", [$id]);
    if ($a && isset(AGR_STATUSES[$st])) {
        if ($st === 'active' && $a['end_date'] < $today) flash('error', 'The end date has passed — renew the agreement instead.');
        else { q("UPDATE agreements SET status=?, updated_at=NOW() WHERE id=?", [$st, $id]); flash('success', 'Agreement ' . strtolower(AGR_STATUSES[$st]) . '.'); }
    }
    redirect('agreements/view/' . $id);
}

/* ---------------- delete ---------------- */
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    if ($a = row("SELECT agr_no FROM agreements WHERE id=?", [$id])) {
        q("UPDATE invoices SET agreement_id=NULL WHERE agreement_id=?", [$id]);
        q("UPDATE agreements SET renewed_from=NULL WHERE renewed_from=?", [$id]);
        q("DELETE FROM agreement_visits WHERE agreement_id=?", [$id]);
        q("DELETE FROM agreement_units WHERE agreement_id=?", [$id]);
        q("DELETE FROM agreements WHERE id=?", [$id]);
        flash('success', 'Agreement ' . $a['agr_no'] . ' deleted.');
    }
    redirect('agreements');
}

/* ---------------- renew: same units for the next period ---------------- */
if ($action === 'renew' && is_post()) {
    check_csrf();
    $a = agr_load($id);
    if (!$a) redirect('agreements');
    $months = max(1, (int)round((strtotime($a['end_date']) - strtotime($a['start_date'])) / 86400 / 30.44));
    $start = $a['end_date'] >= $today ? $a['end_date'] : $today;
    $end = date('Y-m-d', strtotime($start . " +$months months"));
    db()->beginTransaction();
    q("INSERT INTO agreements (agr_no, customer_id, start_date, end_date, status, total, site, contact, notes, terms, renewed_from, created_by) VALUES (?,?,?,?, 'active', ?,?,?,?,?,?,?)",
        [next_running_no('agreement_prefix', 'AGR-', 'agreements', 'agr_no'), $a['customer_id'], $start, $end, $a['total'], $a['site'], $a['contact'], $a['notes'], $a['terms'], $id, user()['id']]);
    $nid = (int)db()->lastInsertId();
    foreach ($a['units'] as $k => $u) q("INSERT INTO agreement_units (agreement_id, model_no, serial_no, location, qty, reg_freq, chem_freq, reg_rate, chem_rate, unit_total, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
        [$nid, $u['model_no'], $u['serial_no'], $u['location'], $u['qty'], $u['reg_freq'], $u['chem_freq'], $u['reg_rate'], $u['chem_rate'], $u['unit_total'], $k]);
    foreach (agr_plan($start, $end, $a['units']) as $v) q("INSERT INTO agreement_visits (agreement_id, visit_no, due_date, kind) VALUES (?,?,?,?)", [$nid, $v['visit_no'], $v['due_date'], $v['kind']]);
    if ($a['status'] === 'active' && $a['end_date'] <= $start) q("UPDATE agreements SET status='expired' WHERE id=? AND end_date<=?", [$id, $today]);
    db()->commit();
    flash('success', 'Renewed for ' . fdate($start) . ' – ' . fdate($end) . '. Check the rates and visits, then save.');
    redirect('agreements/edit/' . $nid);
}

/* ---------------- create invoice for the agreement ---------------- */
if ($action === 'invoice' && is_post()) {
    check_csrf();
    $a = agr_load($id);
    if (!$a) redirect('agreements');
    if (!$a['units']) { flash('error', 'Add AC units to the agreement first.'); redirect('agreements/view/' . $id); }
    db()->beginTransaction();
    $total = array_sum(array_map('agr_unit_total', $a['units']));
    q("INSERT INTO invoices (doc_type, doc_no, doc_date, installation_date, customer_id, subtotal, line_discount, discount_type, discount_value, discount_amount, total, paid, balance, notes, created_by, agreement_id, doc_kind, doc_terms, public_token)
        VALUES ('invoice',?,?,?,?,?,0,'amount',0,0,?,0,?,?,?,?, 'service_only', ?, ?)",
        [next_doc_no('invoice'), $today, $today, $a['customer_id'], $total, $total, $total, 'Maintenance agreement ' . $a['agr_no'] . ' (' . fdate($a['start_date']) . ' – ' . fdate($a['end_date']) . ')',
         user()['id'], $id, doc_terms_fill(doc_kind_terms_template('invoice', 'service_only')), new_public_token()]);
    $nid = (int)db()->lastInsertId();
    foreach ($a['units'] as $k => $u) {
        $per = (int)$u['reg_freq'] * (float)$u['reg_rate'] + (int)$u['chem_freq'] * (float)$u['chem_rate'];
        $desc = trim(($u['serial_no'] ? 'SN ' . $u['serial_no'] . ' · ' : '') . ($u['location'] ? $u['location'] . ' · ' : '')
            . implode(' + ', array_filter([(int)$u['reg_freq'] ? $u['reg_freq'] . ' regular service(s)' : '', (int)$u['chem_freq'] ? $u['chem_freq'] . ' chemical service(s)' : ''])) . ' per unit');
        q("INSERT INTO invoice_items (invoice_id, item_id, item_code, name, description, serial_nos, qty, unit, unit_price, cost_price, discount_type, discount_value, discount_amount, line_total, sort_order) VALUES (?,NULL,?,?,?,NULL,?,NULL,?,0,'amount',0,0,?,?)",
            [$nid, $a['agr_no'], mb_substr('AC maintenance agreement — ' . $u['model_no'], 0, 200), $desc, (int)$u['qty'], $per, agr_unit_total($u), $k]);
    }
    db()->commit();
    flash('success', 'Invoice created for agreement ' . $a['agr_no'] . '. Add the payment and save.');
    redirect('invoices/edit/' . $nid);
}

/* ---------------- add / edit ---------------- */
if (in_array($action, ['add', 'edit'], true)) {
    $a = $action === 'edit' ? agr_load($id) : [
        'customer_id' => (int)get('customer') ?: null, 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+1 year')),
        'site' => '', 'contact' => '', 'notes' => '', 'terms' => '', 'status' => 'active', 'units' => [], 'visits' => [],
    ];
    if (!$a) redirect('agreements');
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
            if (!(int)$cid) throw new RuntimeException('Select the customer.');
            $start = post('start_date'); $end = post('end_date');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $end <= $start) throw new RuntimeException('Check the start and end dates (the end must be after the start).');
            $units = [];
            foreach ($_POST['unit'] ?? [] as $u) {
                $u = ['model_no' => mb_substr(trim((string)($u['model_no'] ?? '')), 0, 120), 'serial_no' => mb_substr(trim((string)($u['serial_no'] ?? '')), 0, 120), 'location' => mb_substr(trim((string)($u['location'] ?? '')), 0, 120),
                      'qty' => max(1, (int)($u['qty'] ?? 1)), 'reg_freq' => max(0, min(52, (int)($u['reg_freq'] ?? 0))), 'chem_freq' => max(0, min(52, (int)($u['chem_freq'] ?? 0))),
                      'reg_rate' => max(0, num($u['reg_rate'] ?? 0)), 'chem_rate' => max(0, num($u['chem_rate'] ?? 0))];
                if ($u['model_no'] === '') continue;
                $u['unit_total'] = agr_unit_total($u);
                $units[] = $u;
            }
            if (!$units) throw new RuntimeException('Add at least one AC unit (model no).');
            $total = array_sum(array_column($units, 'unit_total'));
            $terms = trim(str_replace("\r", '', (string)($_POST['terms'] ?? '')));
            if ($terms === trim(agr_text('terms'))) $terms = '';
            $v = [(int)$cid, $start, $end, $total, mb_substr(post('site'), 0, 255), mb_substr(post('contact'), 0, 120), post('notes'), $terms];
            if ($action === 'edit') {
                q("UPDATE agreements SET customer_id=?, start_date=?, end_date=?, total=?, site=?, contact=?, notes=?, terms=?, updated_at=NOW() WHERE id=?", [...$v, $id]);
                if ($a['status'] === 'expired' && $end >= $today) q("UPDATE agreements SET status='active' WHERE id=?", [$id]);
            } else {
                q("INSERT INTO agreements (customer_id, start_date, end_date, total, site, contact, notes, terms, agr_no, status, created_by) VALUES (?,?,?,?,?,?,?,?,?, 'active', ?)",
                    [...$v, next_running_no('agreement_prefix', 'AGR-', 'agreements', 'agr_no'), user()['id']]);
                $id = (int)db()->lastInsertId();
            }
            q("DELETE FROM agreement_units WHERE agreement_id=?", [$id]);
            foreach ($units as $k => $u) q("INSERT INTO agreement_units (agreement_id, model_no, serial_no, location, qty, reg_freq, chem_freq, reg_rate, chem_rate, unit_total, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                [$id, $u['model_no'], $u['serial_no'], $u['location'], $u['qty'], $u['reg_freq'], $u['chem_freq'], $u['reg_rate'], $u['chem_rate'], $u['unit_total'], $k]);
            // visits: done / cancelled ones stay, pending ones are replaced by the planner rows
            q("DELETE FROM agreement_visits WHERE agreement_id=? AND status='pending'", [$id]);
            $kept = (int)val("SELECT COUNT(*) FROM agreement_visits WHERE agreement_id=?", [$id]);
            $plan = [];
            foreach ($_POST['visit'] ?? [] as $pv) {
                $d = (string)($pv['date'] ?? '');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $plan[] = ['due_date' => $d, 'kind' => ($pv['kind'] ?? '') === 'chemical' ? 'chemical' : 'regular'];
            }
            if (!$plan && !$kept && post('visits_touched') !== '1') $plan = agr_plan($start, $end, $units);
            usort($plan, fn($x, $y) => strcmp($x['due_date'], $y['due_date']));
            foreach ($plan as $k => $pv) q("INSERT INTO agreement_visits (agreement_id, visit_no, due_date, kind) VALUES (?,?,?,?)", [$id, $kept + $k + 1, $pv['due_date'], $pv['kind']]);
            // keep visit numbers in date order
            $n = 0;
            foreach (rows("SELECT id FROM agreement_visits WHERE agreement_id=? ORDER BY due_date, id", [$id]) as $r) q("UPDATE agreement_visits SET visit_no=? WHERE id=?", [++$n, $r['id']]);
            db()->commit();
            flash('success', 'Agreement saved.');
            redirect('agreements/view/' . $id);
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $err = $ex->getMessage();
            $a = array_merge($a, ['customer_id' => post('customer_id'), 'start_date' => post('start_date'), 'end_date' => post('end_date'), 'site' => post('site'), 'contact' => post('contact'), 'notes' => post('notes'), 'terms' => (string)($_POST['terms'] ?? '')]);
            $a['units'] = array_values($_POST['unit'] ?? []);
        }
    }
    $custs = rows("SELECT id, CONCAT(name, IF(mobile IS NULL OR mobile='', '', CONCAT(' · ', mobile))) name FROM customers ORDER BY name");
    // ACs the customers bought from us (to add as units with one tap)
    $bought = [];
    foreach (rows("SELECT i.customer_id cid, ii.name, ii.serial_nos, ii.qty, i.doc_date FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id
        LEFT JOIN items it ON it.id=ii.item_id WHERE i.doc_type='invoice' AND i.customer_id IS NOT NULL AND ((ii.serial_nos IS NOT NULL AND ii.serial_nos<>'') OR it.track_serial=1)
        ORDER BY i.doc_date DESC LIMIT 3000") as $r) {
        $sns = array_filter(array_map('trim', explode(',', (string)$r['serial_nos'])));
        if ($sns) foreach ($sns as $sn) $bought[$r['cid']][] = ['m' => $r['name'], 's' => $sn, 'q' => 1, 'd' => fdate($r['doc_date'])];
        else $bought[$r['cid']][] = ['m' => $r['name'], 's' => '', 'q' => (int)$r['qty'] ?: 1, 'd' => fdate($r['doc_date'])];
    }
    $units = array_map(fn($u) => ['model_no' => (string)($u['model_no'] ?? ''), 'serial_no' => (string)($u['serial_no'] ?? ''), 'location' => (string)($u['location'] ?? ''), 'qty' => (int)($u['qty'] ?? 1) ?: 1,
        'reg_freq' => (int)($u['reg_freq'] ?? 0), 'chem_freq' => (int)($u['chem_freq'] ?? 0), 'reg_rate' => (float)($u['reg_rate'] ?? 0), 'chem_rate' => (float)($u['chem_rate'] ?? 0)], $a['units']);
    $fixed = array_values(array_filter($a['visits'], fn($v) => $v['status'] !== 'pending'));
    $pending = array_values(array_map(fn($v) => ['date' => $v['due_date'], 'kind' => $v['kind']], array_filter($a['visits'], fn($v) => $v['status'] === 'pending')));
    if (is_post() && isset($_POST['visit'])) $pending = array_values(array_map(fn($v) => ['date' => (string)($v['date'] ?? ''), 'kind' => (string)($v['kind'] ?? 'regular')], $_POST['visit']));
    $cfg = ['units' => $units, 'pending' => $pending, 'fixed' => count($fixed), 'auto' => $action === 'add' && !is_post(), 'bought' => $bought,
        'reg' => (float)setting('agr_reg_rate', '3500'), 'chem' => (float)setting('agr_chem_rate', '6500'), 'regF' => (int)setting('agr_reg_freq', '3'), 'chemF' => (int)setting('agr_chem_freq', '1')];
    layout_start($action === 'add' ? 'New Agreement' : 'Edit Agreement ' . $a['agr_no'], 'agreements', ['back' => $action === 'edit' ? 'agreements/view/' . $id : 'agreements']);
    if ($err) echo '<div class="flash error">' . e($err) . '</div>';
    ?>
    <form method="post" id="agr-form" class="agr-form"><?= csrf_field() ?><input type="hidden" name="visits_touched" id="visits_touched" value="">
      <div class="card"><div class="card-h"><h2>Customer &amp; period</h2></div>
        <div class="card-b grid g3">
          <div class="field span2"><label>Customer *</label>
            <select name="customer_id" id="cust-sel" data-search required><option value="">— Select customer —</option><?= options($custs, $a['customer_id']) ?><option value="new" <?= ($a['customer_id'] ?? '') === 'new' ? 'selected' : '' ?>>+ New customer…</option></select></div>
          <div class="field"><label>Contact person <span class="opt">(optional)</span></label><input type="text" name="contact" value="<?= e((string)$a['contact']) ?>" placeholder="e.g. Office manager"></div>
          <div class="field" data-newcust><label>New customer name *</label><input type="text" name="new_customer_name" value="<?= e(post('new_customer_name')) ?>"></div>
          <div class="field" data-newcust><label>Mobile</label><input type="tel" name="new_customer_mobile" value="<?= e(post('new_customer_mobile')) ?>"></div>
          <div class="field" data-newcust><label>Address</label><input type="text" name="new_customer_address" value="<?= e(post('new_customer_address')) ?>"></div>
          <div class="field"><label>Start date *</label><input type="date" name="start_date" id="a-start" required value="<?= e($a['start_date']) ?>"></div>
          <div class="field"><label>End date *</label><input type="date" name="end_date" id="a-end" required value="<?= e($a['end_date']) ?>">
            <div class="mini-chips" id="a-len"><button type="button" data-m="6">6 months</button><button type="button" data-m="12">1 year</button><button type="button" data-m="24">2 years</button></div></div>
          <div class="field"><label>Site / location <span class="opt">(optional)</span></label><input type="text" name="site" value="<?= e((string)$a['site']) ?>" placeholder="Where the units are installed"></div>
        </div>
      </div>

      <div class="card"><div class="card-h"><h2>AC units &amp; rates</h2><button type="button" class="btn sm" id="u-bought" hidden><?= icon('box', 15) ?> From customer's purchases</button></div>
        <div class="card-b">
          <div class="agr-units" id="u-rows"></div>
          <div class="agr-foot">
            <button type="button" class="btn" id="u-add"><?= icon('plus', 16) ?> Add AC unit</button>
            <div class="agr-total">Annual total <b id="u-total">0.00</b></div>
          </div>
          <p class="hint" style="margin:8px 0 0">Unit total = qty × (regular visits × regular rate + chemical visits × chemical rate). Frequencies are visits per agreement period.</p>
        </div>
      </div>

      <div class="card"><div class="card-h"><h2>Service visits</h2><span class="muted" id="v-count"></span><button type="button" class="btn sm" id="v-auto"><?= icon('calendar', 15) ?> Auto-schedule</button><button type="button" class="btn sm ghost" id="v-add"><?= icon('plus', 15) ?> Visit</button></div>
        <div class="card-b">
          <?php if ($fixed): ?><ul class="list compact agr-fixed"><?php foreach ($fixed as $v): ?>
            <li><span class="badge <?= $v['status'] === 'done' ? 'green' : 'grey' ?>"><?= $v['status'] === 'done' ? '✓ Done' : 'Cancelled' ?></span><div class="grow">Visit <?= (int)$v['visit_no'] ?> · <?= fdate($v['due_date']) ?> · <?= ucfirst($v['kind']) ?><?= $v['done_date'] ? ' · done ' . fdate($v['done_date']) : '' ?></div></li>
          <?php endforeach; ?></ul><?php endif; ?>
          <div id="v-rows" class="agr-visits"></div>
          <div class="empty" id="v-empty">No pending visits. Tap <b>Auto-schedule</b> to spread the visits over the period.</div>
        </div>
      </div>

      <div class="card"><div class="card-h"><h2>Notes &amp; terms</h2></div>
        <div class="card-b grid g2">
          <div class="field"><label>Internal notes</label><textarea name="notes" rows="4"><?= e((string)$a['notes']) ?></textarea></div>
          <div class="field"><label>Terms &amp; conditions (one per line, printed)</label><textarea name="terms" rows="4"><?= e((string)($a['terms'] ?: agr_text('terms'))) ?></textarea><small class="muted">Default text is in Shop Settings → Maintenance agreements.</small></div>
        </div>
      </div>
      <div class="sticky-save"><div class="save-bar"><span><?= $action === 'edit' ? e($a['agr_no']) : 'New agreement' ?> · <b id="u-total2">0.00</b></span><button class="btn primary"><?= icon('check', 16) ?> Save agreement</button></div></div>
    </form>

    <div class="modal" id="m-bought" aria-hidden="true"><div class="modal-box">
      <div class="modal-h"><div><h3>Customer's AC units</h3><small>Bought from you — tap to add to the agreement</small></div><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-b flush"><div id="bought-list" class="pick-list"></div></div>
    </div></div>

    <template id="t-unit">
      <div class="agr-unit">
        <div class="field u-model"><label>Model / item *</label><input type="text" data-k="model_no" placeholder="e.g. Inverter 12000 BTU"></div>
        <div class="field u-sn"><label>Serial no</label><input type="text" data-k="serial_no"></div>
        <div class="field u-loc"><label>Location</label><input type="text" data-k="location" placeholder="e.g. Office room"></div>
        <div class="field u-qty"><label>Qty</label><input type="number" min="1" step="1" data-k="qty" inputmode="numeric"></div>
        <div class="field u-f"><label>Regular / yr</label><input type="number" min="0" max="52" step="1" data-k="reg_freq" inputmode="numeric"></div>
        <div class="field u-r"><label>Regular rate</label><input type="number" min="0" step="0.01" data-k="reg_rate" inputmode="decimal"></div>
        <div class="field u-f"><label>Chemical / yr</label><input type="number" min="0" max="52" step="1" data-k="chem_freq" inputmode="numeric"></div>
        <div class="field u-r"><label>Chemical rate</label><input type="number" min="0" step="0.01" data-k="chem_rate" inputmode="decimal"></div>
        <div class="u-tot"><label>Unit total</label><b data-tot>0.00</b></div>
        <button type="button" class="btn sm ghost danger u-del" title="Remove"><?= icon('trash', 16) ?></button>
      </div>
    </template>
    <script>
    (function () {
      const C = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      const $ = id => document.getElementById(id), fmt = n => (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const rows = $('u-rows'), tpl = $('t-unit'), vrows = $('v-rows');
      let auto = C.auto, ui = 0, vi = 0;
      // new customer fields
      const cs = $('cust-sel'), nc = () => document.querySelectorAll('[data-newcust]').forEach(x => x.style.display = cs.value === 'new' ? '' : 'none');
      cs.addEventListener('change', () => { nc(); boughtBtn(); }); nc();

      function addUnit(u) {
        u = Object.assign({ model_no: '', serial_no: '', location: '', qty: 1, reg_freq: C.regF, chem_freq: C.chemF, reg_rate: C.reg, chem_rate: C.chem }, u || {});
        const el = tpl.content.firstElementChild.cloneNode(true), i = ui++;
        el.querySelectorAll('[data-k]').forEach(inp => { inp.name = 'unit[' + i + '][' + inp.dataset.k + ']'; inp.value = u[inp.dataset.k]; inp.addEventListener('input', () => { calc(); if (/freq/.test(inp.dataset.k)) replan(); }); });
        el.querySelector('.u-del').onclick = () => { el.remove(); calc(); replan(); };
        rows.appendChild(el); calc();
        return el;
      }
      function units() {
        return [...rows.children].map(el => { const o = {}; el.querySelectorAll('[data-k]').forEach(i => o[i.dataset.k] = i.type === 'number' ? (+i.value || 0) : i.value); return o; });
      }
      function calc() {
        let t = 0;
        [...rows.children].forEach(el => { const g = k => +el.querySelector('[data-k=' + k + ']').value || 0;
          const s = Math.max(1, g('qty')) * (g('reg_freq') * g('reg_rate') + g('chem_freq') * g('chem_rate')); el.querySelector('[data-tot]').textContent = fmt(s); t += s; });
        $('u-total').textContent = $('u-total2').textContent = fmt(t);
      }
      // visits
      function addVisit(v) {
        const i = vi++, el = document.createElement('div'); el.className = 'agr-visit';
        el.innerHTML = '<span class="vn"></span><input type="date" name="visit[' + i + '][date]" required><select name="visit[' + i + '][kind]"><option value="regular">Regular service</option><option value="chemical">Chemical service</option></select><button type="button" class="btn sm ghost danger" title="Remove">✕</button>';
        el.querySelector('input').value = v.date || ''; el.querySelector('select').value = v.kind === 'chemical' ? 'chemical' : 'regular';
        el.querySelector('button').onclick = () => { el.remove(); touched(); vcount(); };
        el.querySelectorAll('input,select').forEach(x => x.addEventListener('change', touched));
        vrows.appendChild(el); vcount();
      }
      function touched() { auto = false; $('visits_touched').value = '1'; }
      function vcount() {
        const n = vrows.children.length; [...vrows.children].forEach((el, k) => el.querySelector('.vn').textContent = 'Visit ' + (C.fixed + k + 1));
        $('v-empty').hidden = n > 0; $('v-count').textContent = (C.fixed + n) + ' visit(s)';
      }
      function plan() {
        const s = $('a-start').value, e = $('a-end').value; if (!s || !e || e <= s) return [];
        let n = 0, c = 0; units().forEach(u => { n = Math.max(n, (u.reg_freq | 0) + (u.chem_freq | 0)); c = Math.max(c, u.chem_freq | 0); });
        c = Math.min(c, n); const chem = {}; for (let j = 0; j < c; j++) chem[Math.floor((j + 1) * n / c) - 1] = 1;
        const t0 = new Date(s + 'T00:00:00Z').getTime(), days = Math.max(1, Math.round((new Date(e + 'T00:00:00Z') - t0) / 864e5)), out = [];
        for (let i = 0; i < n; i++) out.push({ date: new Date(t0 + Math.round((i + 0.5) * days / n) * 864e5).toISOString().slice(0, 10), kind: chem[i] ? 'chemical' : 'regular' });
        return out.slice(C.fixed);
      }
      function replan(force) {
        if (!auto && !force) return;
        vrows.innerHTML = ''; plan().forEach(addVisit); vcount();
        if (force) { auto = true; $('visits_touched').value = '1'; }
      }
      $('v-auto').onclick = () => { if (vrows.children.length && !confirm('Replace the pending visits with an automatic schedule?')) return; replan(true); };
      $('u-add').onclick = () => { const el = addUnit(); replan(); el.querySelector('[data-k=model_no]').focus(); };
      $('v-add').onclick = () => { touched(); addVisit({ date: $('a-end').value, kind: 'regular' }); };
      // period
      const addMonths = (d, m) => { const x = new Date(d + 'T00:00:00Z'); x.setUTCMonth(x.getUTCMonth() + m); return x.toISOString().slice(0, 10); };
      $('a-len').querySelectorAll('button').forEach(b => b.onclick = () => { if ($('a-start').value) { $('a-end').value = addMonths($('a-start').value, +b.dataset.m); replan(); } });
      let lenM = 12; $('a-start').addEventListener('change', () => { if ($('a-start').value) $('a-end').value = addMonths($('a-start').value, lenM); replan(); });
      $('a-end').addEventListener('change', () => replan());
      if ($('a-start').value && $('a-end').value) { const s = new Date($('a-start').value), e = new Date($('a-end').value); lenM = Math.max(1, Math.round((e - s) / 864e5 / 30.44)); }
      // units bought from us
      const bb = $('u-bought'), bl = $('bought-list');
      function boughtBtn() { const l = C.bought[cs.value] || []; bb.hidden = !l.length; bb.style.display = l.length ? '' : 'none'; bb.lastChild.textContent = ' From customer\'s purchases (' + l.length + ')'; }
      bb.onclick = () => {
        const have = new Set(units().map(u => (u.serial_no || '').toLowerCase()).filter(Boolean));
        bl.innerHTML = '';
        (C.bought[cs.value] || []).forEach(b => {
          const a = document.createElement('button'); a.type = 'button'; a.className = 'pick';
          const dup = b.s && have.has(b.s.toLowerCase());
          a.innerHTML = '<div class="grow"><b></b><small></small></div><span class="badge ' + (dup ? 'grey">Added' : 'blue">+ Add') + '</span>';
          a.querySelector('b').textContent = b.m; a.querySelector('small').textContent = (b.s ? 'SN ' + b.s + ' · ' : 'qty ' + b.q + ' · ') + 'bought ' + b.d;
          a.onclick = () => { if (dup) return; const first = rows.children.length === 1 && !units()[0].model_no; if (first) rows.innerHTML = ''; addUnit({ model_no: b.m, serial_no: b.s, qty: b.q }); replan(); a.querySelector('.badge').className = 'badge grey'; a.querySelector('.badge').textContent = 'Added'; };
          bl.appendChild(a);
        });
        const m = $('m-bought'); m.classList.add('open'); m.setAttribute('aria-hidden', 'false'); document.body.classList.add('modal-open');
      };
      const mb = $('m-bought'), closeM = () => { mb.classList.remove('open'); mb.setAttribute('aria-hidden', 'true'); document.body.classList.remove('modal-open'); };
      mb.querySelectorAll('[data-close]').forEach(b => b.onclick = closeM); mb.addEventListener('click', e => { if (e.target === mb) closeM(); });
      // start
      (C.units.length ? C.units : [{}]).forEach(addUnit);
      if (C.pending.length) { C.pending.forEach(addVisit); } else if (C.auto) replan(true); else vcount();
      if (C.auto) { auto = true; $('visits_touched').value = ''; }
      boughtBtn(); calc();
    })();
    </script>
    <?php
    layout_end('agreements');
    return;
}

/* ---------------- view ---------------- */
if ($action === 'view') {
    $a = agr_load($id);
    if (!$a) redirect('agreements');
    $invs = rows("SELECT id, doc_no, doc_date, total, paid, balance FROM invoices WHERE agreement_id=? AND doc_type='invoice' ORDER BY id DESC", [$id]);
    $done = count(array_filter($a['visits'], fn($v) => $v['status'] === 'done'));
    $all = count(array_filter($a['visits'], fn($v) => $v['status'] !== 'cancelled'));
    $next = null; foreach ($a['visits'] as $v) if ($v['status'] === 'pending') { $next = $v; break; }
    $paid = array_sum(array_column($invs, 'paid'));
    $renewal = val("SELECT agr_no FROM agreements WHERE renewed_from=? ORDER BY id DESC LIMIT 1", [$id]);
    $techs = array_column(rows("SELECT DISTINCT technician t FROM agreement_visits WHERE technician<>'' UNION SELECT DISTINCT technician FROM jobs WHERE technician<>'' ORDER BY 1"), 't');
    layout_start('Agreement ' . $a['agr_no'], 'agreements', ['back' => 'agreements']);
    ?>
    <div class="card"><div class="card-b agr-top">
      <div class="grow" style="min-width:220px"><b style="font-size:17px"><?= e($a['cname'] ?: 'No customer') ?></b> <?= agr_badge($a) ?><br>
        <small><?= e($a['agr_no']) ?> · <?= fdate($a['start_date']) ?> – <?= fdate($a['end_date']) ?><?= $a['site'] ? ' · ' . e($a['site']) : '' ?></small></div>
      <a class="btn" href="<?= e(url('agreements/print/' . $id)) ?>"><?= icon('print', 16) ?> Print</a>
      <?php if ($a['status'] !== 'cancelled'): ?>
        <form method="post" class="inline" action="<?= e(url('agreements/invoice/' . $id)) ?>" data-confirm="Create an invoice of <?= e(money($a['total'])) ?> for this agreement?"><?= csrf_field() ?><button class="btn primary"><?= icon('file', 16) ?> Create invoice</button></form>
      <?php endif; ?>
      <form method="post" class="inline" action="<?= e(url('agreements/renew/' . $id)) ?>" data-confirm="Create a renewal for the next period with the same units?"><?= csrf_field() ?><button class="btn green"><?= icon('refresh', 16) ?> Renew</button></form>
      <a class="btn" href="<?= e(url('agreements/edit/' . $id)) ?>"><?= icon('edit', 16) ?> Edit</a>
    </div></div>
    <?php if ($renewal): ?><div class="flash info">Renewed as <b><?= e($renewal) ?></b>.</div><?php endif; ?>
    <div class="stats">
      <div class="stat"><small>Annual total</small><b><?= money($a['total']) ?></b></div>
      <div class="stat"><small>Visits done</small><b><?= $done ?> / <?= $all ?></b></div>
      <div class="stat"><small>Next visit</small><b class="<?= $next && $next['due_date'] < $today ? 'text-red' : '' ?>"><?= $next ? fdate($next['due_date']) : '—' ?></b></div>
      <div class="stat"><small>Invoiced / paid</small><b><?= money(array_sum(array_column($invs, 'total')), false) ?> / <?= money($paid, false) ?></b></div>
    </div>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>AC units (<?= array_sum(array_column($a['units'], 'qty')) ?>)</h2></div>
          <table class="tbl cards">
            <thead><tr><th>Model</th><th>Serial / location</th><th class="num">Qty</th><th class="num">Regular</th><th class="num">Chemical</th><th class="num">Total</th></tr></thead>
            <tbody><?php foreach ($a['units'] as $u): ?>
              <tr><td class="t-main"><b><?= e($u['model_no']) ?></b></td>
                <td data-l="Serial"><?= e($u['serial_no'] ?: '-') ?><?= $u['location'] ? '<br><small>' . e($u['location']) . '</small>' : '' ?></td>
                <td data-l="Qty" class="num"><?= (int)$u['qty'] ?></td>
                <td data-l="Regular" class="num"><?= (int)$u['reg_freq'] ?> × <?= money($u['reg_rate'], false) ?></td>
                <td data-l="Chemical" class="num"><?= (int)$u['chem_freq'] ?> × <?= money($u['chem_rate'], false) ?></td>
                <td data-l="Total" class="num b"><?= money($u['unit_total'], false) ?></td></tr>
            <?php endforeach; ?></tbody>
            <tfoot><tr><td colspan="5" class="num b">Annual total</td><td class="num b"><?= money($a['total'], false) ?></td></tr></tfoot>
          </table>
        </div>
        <div class="card"><div class="card-h"><h2>Service visits</h2><span class="muted"><?= $done ?> done</span></div>
          <ul class="list agr-vlist"><?php foreach ($a['visits'] as $v): $late = $v['status'] === 'pending' && $v['due_date'] < $today; ?>
            <li class="<?= $v['status'] ?>">
              <span class="dot-ic <?= $v['status'] === 'done' ? 'green' : ($late ? 'red' : ($v['status'] === 'cancelled' ? 'grey' : ($v['kind'] === 'chemical' ? 'purple' : 'blue'))) ?>"><?= icon($v['status'] === 'done' ? 'check' : 'wrench', 18) ?></span>
              <div class="grow"><b>Visit <?= (int)$v['visit_no'] ?> · <?= $v['kind'] === 'chemical' ? 'Chemical service' : 'Regular service' ?></b>
                <small><?= $v['status'] === 'done' ? 'Done ' . fdate($v['done_date']) . ($v['technician'] ? ' · ' . e($v['technician']) : '') . ($v['remarks'] ? ' · ' . e($v['remarks']) : '') . ' (due ' . fdate($v['due_date']) . ')'
                  : ($v['status'] === 'cancelled' ? 'Cancelled · was due ' . fdate($v['due_date']) : ($late ? '<span class="text-red b">Overdue since ' . fdate($v['due_date']) . '</span>' : 'Due ' . fdate($v['due_date']))) ?></small></div>
              <?php if ($v['status'] === 'pending'): ?>
                <details class="vact"><summary class="btn sm primary"><?= icon('check', 15) ?> Done</summary>
                  <form method="post" action="<?= e(url('agreements/visit/' . $id)) ?>" class="vform"><?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>">
                    <input type="date" name="date" value="<?= e($today) ?>"><input type="text" name="technician" list="techs" placeholder="Technician"><input type="text" name="remarks" placeholder="Remarks (optional)">
                    <button class="btn sm primary" name="do" value="done">Save</button></form></details>
                <details class="vact"><summary class="btn sm"><?= icon('calendar', 15) ?></summary>
                  <form method="post" action="<?= e(url('agreements/visit/' . $id)) ?>" class="vform"><?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>">
                    <input type="date" name="date" value="<?= e($v['due_date']) ?>"><button class="btn sm" name="do" value="move">Move</button><button class="btn sm ghost danger" name="do" value="cancel">Cancel visit</button></form></details>
              <?php else: ?>
                <form method="post" action="<?= e(url('agreements/visit/' . $id)) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>"><button class="btn sm ghost" name="do" value="undo" title="Set back to pending">↺</button></form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?></ul>
          <?= $a['visits'] ? '' : '<div class="empty">No visits scheduled. <a href="' . e(url('agreements/edit/' . $id)) . '">Edit</a> → Auto-schedule.</div>' ?>
          <datalist id="techs"><?php foreach ($techs as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
        </div>
      </div>
      <div>
        <div class="card"><div class="card-h"><h2>Details</h2><?= can_here('delete') ? delete_btn('agreements/delete/' . $id, '', 'Delete this agreement and its visits? Invoices stay.') : '' ?></div>
          <div class="card-b"><dl class="kv">
            <dt>Customer</dt><dd><?= $a['customer_id'] ? '<a href="' . e(url('customers/view/' . $a['customer_id'])) . '">' . e($a['cname']) . '</a>' . ($a['cmobile'] ? '<br><a href="tel:' . e($a['cmobile']) . '">' . e($a['cmobile']) . '</a>' : '') : '-' ?></dd>
            <?php if ($a['contact']): ?><dt>Contact</dt><dd><?= e($a['contact']) ?></dd><?php endif; ?>
            <dt>Site</dt><dd><?= e($a['site'] ?: ($a['caddress'] ?: '-')) ?></dd>
            <dt>Period</dt><dd><?= fdate($a['start_date']) ?> – <?= fdate($a['end_date']) ?></dd>
            <?php if ($a['renewed_from'] && ($pf = row("SELECT id, agr_no FROM agreements WHERE id=?", [$a['renewed_from']]))): ?><dt>Renewal of</dt><dd><a href="<?= e(url('agreements/view/' . $pf['id'])) ?>"><?= e($pf['agr_no']) ?></a></dd><?php endif; ?>
            <dt>Notes</dt><dd><?= nl2br(e($a['notes'] ?: '-')) ?></dd>
            <dt>Created</dt><dd><?= e((string)$a['username']) ?> · <?= fdatetime($a['created_at']) ?></dd>
          </dl></div>
        </div>
        <div class="card"><div class="card-h"><h2>Invoices</h2></div>
          <ul class="list"><?php foreach ($invs as $d): ?>
            <li><div class="grow"><b><a href="<?= e(url('invoices/view/' . $d['id'])) ?>"><?= e($d['doc_no']) ?></a></b><small><?= fdate($d['doc_date']) ?><?= $d['balance'] > 0 ? ' · <span class="text-red">due ' . money($d['balance']) . '</span>' : ' · paid' ?></small></div><b><?= money($d['total'], false) ?></b></li>
          <?php endforeach; ?></ul>
          <?= $invs ? '' : '<div class="empty">Not invoiced yet.</div>' ?>
        </div>
        <form class="card" method="post" action="<?= e(url('agreements/status/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>Status</h2></div>
          <div class="card-b chips wrap"><?php foreach (AGR_STATUSES as $k => $v): ?>
            <button class="chip-btn <?= $a['status'] === $k ? 'on' : '' ?>" name="status" value="<?= $k ?>"><?= $v ?></button>
          <?php endforeach; ?></div>
        </form>
      </div>
    </div>
    <?php
    layout_end('agreements');
    return;
}

/* ---------------- visits due (all agreements) ---------------- */
$counts = ['active' => 0, 'expiring' => 0, 'expired' => 0, 'cancelled' => 0];
foreach (rows("SELECT status, COUNT(*) n FROM agreements GROUP BY status") as $r) $counts[$r['status']] = (int)$r['n'];
$counts['expiring'] = (int)val("SELECT COUNT(*) FROM agreements WHERE status='active' AND end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$value = (float)val("SELECT COALESCE(SUM(total),0) FROM agreements WHERE status='active'");
$dueN = (int)val("SELECT COUNT(*) FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id WHERE a.status='active' AND v.status='pending' AND v.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$remDays]);
$monthN = (int)val("SELECT COUNT(*) FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id WHERE a.status='active' AND v.status='pending' AND v.due_date <= LAST_DAY(CURDATE())");
$vmode = get('v');

layout_start('Agreements', 'agreements');
?>
<div class="stats">
  <div class="stat"><small>Active agreements</small><b><?= $counts['active'] ?></b></div>
  <div class="stat"><small>Annual value (active)</small><b><?= money($value) ?></b></div>
  <a class="stat" href="<?= e(url('agreements?v=due')) ?>"><small>Visits due (<?= $remDays ?> days)</small><b class="<?= $dueN ? 'text-red' : '' ?>"><?= $dueN ?></b></a>
  <a class="stat" href="<?= e(url('agreements?status=expiring')) ?>"><small>Expiring in 30 days</small><b class="<?= $counts['expiring'] ? 'text-amber' : '' ?>"><?= $counts['expiring'] ?></b></a>
</div>
<?php
$status = get('status', 'active');
$s = get('s');
$qs = fn(array $o) => url('agreements?' . http_build_query(array_filter(array_merge(['status' => $status, 's' => $s ?: null], $o), fn($v) => $v !== null && $v !== '')));
?>
<div class="chips" style="margin-bottom:12px">
  <a href="<?= e(url('agreements?v=due')) ?>" class="<?= $vmode === 'due' ? 'on' : '' ?>">Visits this month (<?= $monthN ?>)</a>
  <a href="<?= e($qs(['status' => 'active', 'v' => null])) ?>" class="<?= !$vmode && $status === 'active' ? 'on' : '' ?>">Active (<?= $counts['active'] ?>)</a>
  <a href="<?= e($qs(['status' => 'expiring'])) ?>" class="<?= !$vmode && $status === 'expiring' ? 'on' : '' ?>">Expiring (<?= $counts['expiring'] ?>)</a>
  <a href="<?= e($qs(['status' => 'expired'])) ?>" class="<?= !$vmode && $status === 'expired' ? 'on' : '' ?>">Expired (<?= $counts['expired'] ?>)</a>
  <a href="<?= e($qs(['status' => 'cancelled'])) ?>" class="<?= !$vmode && $status === 'cancelled' ? 'on' : '' ?>">Cancelled (<?= $counts['cancelled'] ?>)</a>
  <a href="<?= e($qs(['status' => 'all'])) ?>" class="<?= !$vmode && $status === 'all' ? 'on' : '' ?>">All</a>
</div>
<?php if ($vmode === 'due'):
    $vis = rows("SELECT v.*, a.agr_no, a.site, a.customer_id, c.name cname, c.mobile cmobile, (SELECT SUM(qty) FROM agreement_units u WHERE u.agreement_id=a.id) nunits
        FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id LEFT JOIN customers c ON c.id=a.customer_id
        WHERE a.status='active' AND v.status='pending' AND v.due_date <= LAST_DAY(DATE_ADD(CURDATE(), INTERVAL 1 MONTH)) ORDER BY v.due_date, a.agr_no");
    $techs = array_column(rows("SELECT DISTINCT technician t FROM agreement_visits WHERE technician<>'' UNION SELECT DISTINCT technician FROM jobs WHERE technician<>'' ORDER BY 1"), 't');
?>
<div class="card"><div class="card-h"><h2>Agreement visits — overdue, this month &amp; next month</h2><a class="btn sm ghost" href="<?= e(url('calendar')) ?>"><?= icon('calendar', 15) ?> Calendar</a></div>
  <ul class="list agr-vlist"><?php foreach ($vis as $v): $late = $v['due_date'] < $today; ?>
    <li><span class="dot-ic <?= $late ? 'red' : ($v['due_date'] === $today ? 'blue' : ($v['kind'] === 'chemical' ? 'purple' : 'amber')) ?>"><?= icon('wrench', 18) ?></span>
      <div class="grow"><b><a href="<?= e(url('agreements/view/' . $v['agreement_id'])) ?>"><?= e($v['cname'] ?: $v['agr_no']) ?></a> · <?= $v['kind'] === 'chemical' ? 'Chemical' : 'Regular' ?> service</b>
        <small><?= e($v['agr_no']) ?> · visit <?= (int)$v['visit_no'] ?> · <?= (int)$v['nunits'] ?> unit(s)<?= $v['site'] ? ' · ' . e($v['site']) : '' ?> · <?= $late ? '<span class="text-red b">overdue since ' . fdate($v['due_date']) . '</span>' : ($v['due_date'] === $today ? '<b>due today</b>' : 'due ' . fdate($v['due_date'])) ?>
        <?= $v['cmobile'] ? ' · <a href="tel:' . e($v['cmobile']) . '">' . e($v['cmobile']) . '</a>' : '' ?></small></div>
      <details class="vact"><summary class="btn sm primary"><?= icon('check', 15) ?> Done</summary>
        <form method="post" action="<?= e(url('agreements/visit/' . $v['agreement_id'])) ?>" class="vform"><?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>"><input type="hidden" name="back" value="list">
          <input type="date" name="date" value="<?= e($today) ?>"><input type="text" name="technician" list="techs" placeholder="Technician"><input type="text" name="remarks" placeholder="Remarks (optional)">
          <button class="btn sm primary" name="do" value="done">Save</button></form></details>
    </li>
  <?php endforeach; ?></ul>
  <datalist id="techs"><?php foreach ($techs as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
  <?= $vis ? '' : '<div class="empty">' . icon('check', 34) . 'No agreement visits due.</div>' ?>
</div>
<?php
layout_end('agreements');
return;
endif;

$where = ['1=1']; $p = [];
if ($status === 'expiring') $where[] = "a.status='active' AND a.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
elseif ($status !== 'all' && isset(AGR_STATUSES[$status])) { $where[] = 'a.status=?'; $p[] = $status; }
if ((int)get('customer')) { $where[] = 'a.customer_id=?'; $p[] = (int)get('customer'); }
if ($s !== '') { $where[] = '(a.agr_no LIKE ? OR c.name LIKE ? OR c.mobile LIKE ? OR a.site LIKE ? OR EXISTS (SELECT 1 FROM agreement_units u WHERE u.agreement_id=a.id AND (u.serial_no LIKE ? OR u.model_no LIKE ?)))'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM agreements a LEFT JOIN customers c ON c.id=a.customer_id WHERE $w", $p));
$list = rows("SELECT a.*, c.name cname, c.mobile cmobile,
    (SELECT SUM(qty) FROM agreement_units u WHERE u.agreement_id=a.id) nunits,
    (SELECT MIN(due_date) FROM agreement_visits v WHERE v.agreement_id=a.id AND v.status='pending') next_visit,
    (SELECT COUNT(*) FROM agreement_visits v WHERE v.agreement_id=a.id AND v.status='done') vdone,
    (SELECT COUNT(*) FROM agreement_visits v WHERE v.agreement_id=a.id AND v.status<>'cancelled') vall
    FROM agreements a LEFT JOIN customers c ON c.id=a.customer_id WHERE $w ORDER BY a.status='active' DESC, a.end_date, a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
?>
<div class="card">
  <div class="card-h"><h2>Service agreements</h2><a class="btn primary" href="<?= e(url('agreements/add')) ?>"><?= icon('plus', 16) ?> New agreement</a></div>
  <form class="filters card-b"><input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="field grow"><label>Search</label><input type="search" name="s" value="<?= e($s) ?>" placeholder="Agreement no, customer, mobile, site, model or serial no"></div>
    <button class="btn"><?= icon('search', 16) ?> Search</button>
  </form>
  <table class="tbl cards">
    <thead><tr><th>Customer</th><th>Period</th><th class="num">Units</th><th>Visits</th><th>Next visit</th><th class="num">Annual total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): $late = $r['next_visit'] && $r['next_visit'] < $today && $r['status'] === 'active'; ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('agreements/view/' . $r['id'])) ?>"><b><?= e($r['cname'] ?: '-') ?></b></a><small><?= e($r['agr_no']) ?><?= $r['cmobile'] ? ' · ' . e($r['cmobile']) : '' ?><?= $r['site'] ? ' · ' . e($r['site']) : '' ?></small></td>
        <td data-l="Period"><?= fdate($r['start_date']) ?><br><small>to <?= fdate($r['end_date']) ?></small></td>
        <td data-l="Units" class="num"><?= (int)$r['nunits'] ?></td>
        <td data-l="Visits"><div class="agr-prog" title="<?= (int)$r['vdone'] ?> of <?= (int)$r['vall'] ?> done"><i style="width:<?= $r['vall'] ? round($r['vdone'] / $r['vall'] * 100) : 0 ?>%"></i></div><small><?= (int)$r['vdone'] ?> / <?= (int)$r['vall'] ?> done</small></td>
        <td data-l="Next visit"><?= $r['next_visit'] ? '<span class="' . ($late ? 'text-red b' : '') . '">' . fdate($r['next_visit']) . '</span>' : '—' ?></td>
        <td data-l="Total" class="num b"><?= money($r['total'], false) ?></td>
        <td data-l="Status"><?= agr_badge($r) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('agreements/print/' . $r['id'])) ?>" title="Print"><?= icon('print', 16) ?></a> <a class="btn sm" href="<?= e(url('agreements/view/' . $r['id'])) ?>"><?= icon('eye', 16) ?></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('contract', 34) . 'No agreements found. <a href="' . e(url('agreements/add')) . '">Create the first one</a>.</div>' ?>
</div>
<?php layout_end('agreements');
