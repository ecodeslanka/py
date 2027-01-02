<?php
/* Third-party outstanding — companies that give us jobs, the invoices billed through them,
 * and payments that settle many invoices at once (with WHT / commission deductions). */

$tp = $id ? row("SELECT * FROM third_parties WHERE id=?", [$id]) : null;

/* ---------------- save a payment ---------------- */
if ($action === 'pay' && is_post()) {
    check_csrf();
    if (!$tp) redirect('thirdparty');
    $ids = array_map('intval', (array)($_POST['inv'] ?? []));
    $amount = max(0, num(post('amount')));
    $dType = in_array(post('ded_type'), ['percent', 'amount'], true) ? post('ded_type') : '';
    $dVal = max(0, num(post('ded_value')));
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('pay_date')) ? post('pay_date') : date('Y-m-d');
    $method = isset(PAY_METHODS[post('method')]) ? post('method') : 'bank';
    $invs = $ids ? rows("SELECT i.id, i.doc_no, i.balance FROM invoices i WHERE i.id IN (" . implode(',', $ids) . ") AND i.balance > 0.001 AND " . tp_invoice_where() . " ORDER BY i.doc_date, i.id", [$id, $id]) : [];
    $al = $invs ? tp_allocate($invs, $amount, $dType, $dVal) : null;
    if (!$invs) flash('error', 'Select at least one outstanding invoice.');
    elseif ($amount <= 0 && $al['D'] <= 0) flash('error', 'Enter the amount received (or a deduction).');
    elseif ($al['extra'] > 0.009) flash('error', 'The amount is ' . money($al['extra']) . ' more than the selected invoices need (' . money($al['need']) . '). Select more invoices or lower the amount.');
    else {
        try {
            [$pid, $no, $n] = tp_save_payment($tp, $invs, $al, ['date' => $date, 'method' => $method, 'amount' => $amount, 'ded_type' => $dType, 'ded_value' => $dVal,
                'ded_note' => post('ded_note'), 'reference' => post('reference'), 'cheque_date' => post('cheque_date'), 'remark' => post('remark')]);
            flash('success', "Payment $no saved — " . money($amount) . ' received' . ($al['D'] > 0 ? ' + ' . money($al['D']) . ' deduction' : '') . " settled $n invoice(s).");
            redirect('thirdparty/view/' . $id . '?paid=' . $pid . '#payments');
        } catch (Throwable $ex) { flash('error', $ex->getMessage()); }
    }
    redirect('thirdparty/view/' . $id . '#pay');
}

/* ---------------- delete a payment (puts the invoice balances back) ---------------- */
if ($action === 'payment-delete' && is_post()) {
    check_csrf();
    require_delete();
    $p = row("SELECT * FROM tp_payments WHERE id=?", [$id]);
    if ($p) {
        db()->beginTransaction();
        foreach (rows("SELECT * FROM tp_payment_lines WHERE tp_payment_id=?", [$id]) as $l) {
            q("DELETE FROM invoice_payments WHERE invoice_id=? AND remark LIKE ?", [$l['invoice_id'], 'Third-party payment ' . $p['pay_no'] . ' %']);
            tp_recalc_invoice((int)$l['invoice_id']);
        }
        q("DELETE FROM tp_payment_lines WHERE tp_payment_id=?", [$id]);
        q("DELETE FROM tp_payments WHERE id=?", [$id]);
        db()->commit();
        flash('success', 'Payment ' . $p['pay_no'] . ' deleted — the invoice balances are back.');
        redirect('thirdparty/view/' . $p['third_party_id'] . '#payments');
    }
    redirect('thirdparty');
}

/* ---------------- payment receipt (A4 / 80mm) ---------------- */
if ($action === 'receipt') {
    $p = row("SELECT p.*, t.name tname, t.address taddress, t.mobile tmobile, t.contact_person tcp FROM tp_payments p JOIN third_parties t ON t.id=p.third_party_id WHERE p.id=?", [$id]);
    if (!$p) redirect('thirdparty');
    $ls = rows("SELECT l.*, i.doc_no, i.doc_date, i.total, i.balance, c.name cname FROM tp_payment_lines l JOIN invoices i ON i.id=l.invoice_id LEFT JOIN customers c ON c.id=i.customer_id WHERE l.tp_payment_id=? ORDER BY i.doc_date, i.id", [$id]);
    $m = fn($v) => money($v, false);
    $size = print_req_size(); $style = print_req_style('receipt', false);
    $d = [
        'title' => 'Payment Receipt', 'num_label' => 'Receipt number', 'no' => $p['pay_no'], 'date' => date('d/m/Y', strtotime($p['pay_date'])),
        'meta' => [['Method', PAY_METHODS[$p['method']] ?? $p['method']]],
        'party' => ['Received from', $p['tname'], [$p['tcp'], $p['taddress'], $p['tmobile']]],
        'party2' => $p['reference'] ? ['Reference', $p['reference'], [$p['cheque_date'] ? 'Cheque date ' . fdate($p['cheque_date']) : '']] : null,
        'party2_80' => $p['reference'] ? [['Ref', $p['reference']]] : [],
        'cols' => ['qty' => 'Deduction', 'price' => 'Paid', 'total' => 'Settled'],
        'rows' => array_map(fn($l) => ['Invoice ' . $l['doc_no'], [e(fdate($l['doc_date']) . ($l['cname'] ? ' · ' . $l['cname'] : '') . ' · balance now ' . $m($l['balance']))],
            $l['deduction'] > 0 ? $m($l['deduction']) : '-', $m($l['amount']), '', $m($l['amount'] + $l['deduction']), [fdate($l['doc_date']) . ($l['deduction'] > 0 ? ' · ded. ' . $m($l['deduction']) : '')]], $ls),
        'totals' => $p['deduction'] > 0 ? [['Invoices settled', $m($p['amount'] + $p['deduction'])], ['Deduction' . ($p['ded_note'] ? ' (' . $p['ded_note'] . ')' : ''), '-' . $m($p['deduction'])]] : [],
        'grand' => ['Amount received', ($size === 'a4' ? setting('currency', 'Rs.') . ' ' : '') . $m($p['amount'])],
        'note' => $p['remark'] ? e($p['remark']) : '', 'note80' => $p['remark'] ? e($p['remark']) : '',
        'sign_right' => null, 'footer_text' => 'Thank you for your payment · ' . e(setting('shop_name')),
    ];
    print_page_start($p['pay_no'], $size, ['back' => url('thirdparty/view/' . $p['third_party_id'] . '#payments'), 'styles' => ['modern', 'compact'], 'style' => $style]);
    $size === '80mm' ? print_doc_80($d) : print_doc_a4($d, $style);
    print_page_end();
    exit;
}

/* ---------------- one company ---------------- */
if ($action === 'view' && $tp) {
    $w = tp_invoice_where();
    $st = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) billed, COALESCE(SUM(balance),0) bal, SUM(balance>0.001) nout FROM invoices i WHERE $w", [$id, $id]);
    $recv = row("SELECT COALESCE(SUM(amount),0) a, COALESCE(SUM(deduction),0) d FROM tp_payments WHERE third_party_id=?", [$id]);
    $out = rows("SELECT i.*, c.name cname, j.job_no, j.id jid, j.title jtitle, DATEDIFF(CURDATE(), i.doc_date) age FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN jobs j ON j.id=i.job_id
        WHERE i.balance > 0.001 AND $w ORDER BY i.doc_date, i.id", [$id, $id]);
    $all = rows("SELECT i.*, c.name cname, j.job_no FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN jobs j ON j.id=i.job_id WHERE $w ORDER BY i.doc_date DESC, i.id DESC LIMIT 100", [$id, $id]);
    $pays = rows("SELECT p.*, u.username FROM tp_payments p LEFT JOIN users u ON u.id=p.created_by WHERE p.third_party_id=? ORDER BY p.pay_date DESC, p.id DESC", [$id]);
    $jobs = rows("SELECT j.*, c.name cname FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id WHERE j.third_party_id=? ORDER BY j.job_date DESC LIMIT 30", [$id]);
    $act = count(array_filter($jobs, fn($j) => !in_array($j['status'], ['billed', 'cancelled'], true)));
    $unbilled = array_filter($jobs, fn($j) => in_array($j['status'], ['open', 'in_progress', 'completed'], true) && !$j['invoice_id']);
    layout_start($tp['name'], 'thirdparty', ['back' => 'thirdparty']);
    ?>
    <div class="tp-head card"><div class="card-b">
      <div class="tp-id"><span class="dot-ic purple"><?= icon('building', 22) ?></span>
        <div><h2><?= e($tp['name']) ?><?= $tp['is_active'] ? '' : ' <span class="badge grey">inactive</span>' ?></h2>
          <small><?= e(implode(' · ', array_filter([$tp['contact_person'], $tp['mobile'], $tp['email'], $tp['address']]))) ?: 'No contact details' ?></small></div></div>
      <div class="btns"><?php if ($tp['mobile']): ?><a class="btn sm" href="tel:<?= e($tp['mobile']) ?>">Call</a><?php endif; ?><a class="btn sm" href="<?= e(url('jobs/add?tp=' . $id)) ?>"><?= icon('plus', 15) ?> New job</a><a class="btn sm ghost" href="<?= e(url('jobs/companies/' . $id)) ?>"><?= icon('edit', 15) ?> Edit</a></div>
    </div></div>
    <div class="stats">
      <div class="stat"><div class="k">Billed (<?= (int)$st['n'] ?> invoices)</div><div class="v"><?= money($st['billed']) ?></div></div>
      <div class="stat green"><div class="k">Received</div><div class="v"><?= money($st['billed'] - $st['bal'] - $recv['d']) ?></div><div class="s">Deductions <?= money($recv['d'], false) ?></div></div>
      <div class="stat red"><div class="k">Outstanding</div><div class="v"><?= money($st['bal']) ?></div><div class="s"><?= (int)$st['nout'] ?> unpaid invoice(s)</div></div>
      <div class="stat amber"><div class="k">Jobs</div><div class="v"><?= $act ?> active</div><div class="s"><?= count($unbilled) ?> not invoiced yet</div></div>
    </div>
    <div class="chips" style="margin-bottom:12px"><a href="#pay" class="on">Outstanding &amp; pay</a><a href="#payments">Payments (<?= count($pays) ?>)</a><a href="#invoices">All invoices</a><a href="#jobs">Jobs</a></div>

    <form method="post" action="<?= e(url('thirdparty/pay/' . $id)) ?>" id="pay" class="card tp-pay" data-confirm="Save this payment?"><?= csrf_field() ?>
      <div class="card-h"><h2>Outstanding invoices <span class="muted" style="font-weight:500"><?= count($out) ?> · <?= money($st['bal']) ?></span></h2><?php if ($out): ?><label class="check tp-allbox"><input type="checkbox" id="tp-all"> Select all</label><?php endif; ?></div>
      <?php if ($out): ?>
      <table class="tbl cards tp-tbl">
        <thead><tr><th class="ck"></th><th>Invoice</th><th>Customer / job</th><th class="num">Total</th><th class="num">Balance</th><th class="num">Deduction</th><th class="num">Pay now</th><th class="num">Left</th></tr></thead>
        <tbody><?php foreach ($out as $r): ?>
          <tr data-id="<?= (int)$r['id'] ?>" data-bal="<?= (float)$r['balance'] ?>">
            <td class="ck"><input type="checkbox" name="inv[]" value="<?= (int)$r['id'] ?>" aria-label="Select <?= e($r['doc_no']) ?>"></td>
            <td class="t-main"><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><b><?= e($r['doc_no']) ?></b></a><small><?= fdate($r['doc_date']) ?> · <span class="<?= $r['age'] > 60 ? 'text-red b' : ($r['age'] > 30 ? 'text-amber' : '') ?>"><?= (int)$r['age'] ?> days</span></small></td>
            <td data-l="Customer / job"><?= e($r['cname'] ?: '-') ?><?= $r['job_no'] ? '<br><small><a href="' . e(url('jobs/view/' . $r['jid'])) . '">' . e($r['job_no']) . '</a> · ' . e($r['jtitle']) . '</small>' : '' ?></td>
            <td data-l="Total" class="num"><?= money($r['total'], false) ?></td>
            <td data-l="Balance" class="num b"><?= money($r['balance'], false) ?></td>
            <td data-l="Deduction" class="num c-ded">-</td>
            <td data-l="Pay now" class="num c-pay b">-</td>
            <td data-l="Left" class="num c-left">-</td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
      <div class="card-b tp-form">
        <div class="grid g3">
          <div class="field"><label>Payment date</label><input type="date" name="pay_date" value="<?= date('Y-m-d') ?>" required></div>
          <div class="field"><label>Method</label><select name="method" id="tp-method"><?php foreach (PAY_METHODS as $k => $v): ?><option value="<?= $k ?>" <?= $k === 'bank' ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Reference <span class="opt">(cheque / transfer no)</span></label><input type="text" name="reference"></div>
          <div class="field" data-show-when="tp-method:cheque"><label>Cheque date</label><input type="date" name="cheque_date"></div>
        </div>
        <div class="tp-ded">
          <div class="field"><label>Deduction <span class="opt">(WHT / commission kept by the company)</span></label>
            <div class="seg"><?php foreach (['' => 'None', 'percent' => '% of selected', 'amount' => 'Fixed amount'] as $k => $v): ?><label><input type="radio" name="ded_type" value="<?= $k ?>" <?= $k === '' ? 'checked' : '' ?>><span><?= $v ?></span></label><?php endforeach; ?></div></div>
          <div class="field tp-dv"><label>Value</label><input type="number" step="0.01" min="0" name="ded_value" id="tp-dval" inputmode="decimal" placeholder="e.g. 5"></div>
          <div class="field tp-dv"><label>Deduction note</label><input type="text" name="ded_note" placeholder="e.g. WHT 5%"></div>
        </div>
        <div class="tp-sum">
          <div><small>Selected</small><b id="s-n">0 invoices</b><span id="s-bal">0.00</span></div>
          <div><small>− Deduction</small><b id="s-ded">0.00</b></div>
          <div><small>= To receive</small><b id="s-need">0.00</b></div>
          <div class="amt"><label>Amount received *</label><div class="row"><input type="number" step="0.01" min="0" name="amount" id="tp-amt" inputmode="decimal" required><button type="button" class="btn sm" id="tp-full">Full</button></div><small id="s-left"></small></div>
        </div>
        <div class="field"><label>Remark</label><input type="text" name="remark" placeholder="optional"></div>
        <button class="btn primary block" id="tp-save" disabled><?= icon('check', 16) ?> Save payment</button>
        <p class="hint" style="margin:8px 0 0">The deduction is shared across the selected invoices by their balance; the money received settles the oldest invoice first. A part payment leaves the rest on the last invoice.</p>
      </div>
      <?php else: ?><div class="empty"><?= icon('check', 30) ?>No outstanding invoices for this company.</div><?php endif; ?>
    </form>

    <div class="card" id="payments"><div class="card-h"><h2>Payments received</h2><span class="muted"><?= money($recv['a']) ?><?= $recv['d'] > 0 ? ' + ' . money($recv['d'], false) . ' deductions' : '' ?></span></div>
      <table class="tbl cards">
        <thead><tr><th>Receipt</th><th>Date</th><th>Method / ref</th><th class="num">Invoices</th><th class="num">Deduction</th><th class="num">Received</th><th></th></tr></thead>
        <tbody><?php foreach ($pays as $p): ?>
          <tr class="<?= (int)get('paid') === (int)$p['id'] ? 'hl' : '' ?>">
            <td class="t-main"><b><?= e($p['pay_no']) ?></b><small><?= e($p['username'] ?? '') ?><?= $p['remark'] ? ' · ' . e($p['remark']) : '' ?></small></td>
            <td data-l="Date"><?= fdate($p['pay_date']) ?></td>
            <td data-l="Method / ref"><?= e(PAY_METHODS[$p['method']] ?? $p['method']) ?><?= $p['reference'] ? '<br><small>' . e($p['reference']) . '</small>' : '' ?></td>
            <td data-l="Invoices" class="num"><?= (int)$p['n_invoices'] ?></td>
            <td data-l="Deduction" class="num"><?= $p['deduction'] > 0 ? money($p['deduction'], false) . ($p['ded_note'] ? '<br><small>' . e($p['ded_note']) . '</small>' : '') : '-' ?></td>
            <td data-l="Received" class="num b"><?= money($p['amount'], false) ?></td>
            <td class="acts"><?= print_buttons('thirdparty/receipt/' . $p['id'], 'btn sm', true) ?>
              <?php if (can('thirdparty', 'delete')): ?><form method="post" class="inline" action="<?= e(url('thirdparty/payment-delete/' . $p['id'])) ?>" data-confirm="Delete payment <?= e($p['pay_no']) ?>? The invoice balances will go back up."><?= csrf_field() ?><button class="btn sm ghost danger" title="Delete"><?= icon('trash', 15) ?></button></form><?php endif; ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
      <?= $pays ? '' : '<div class="empty" style="padding:18px">No payments yet.</div>' ?>
    </div>

    <div class="grid g2">
      <div class="card" id="invoices"><div class="card-h"><h2>All invoices</h2></div>
        <ul class="list"><?php foreach ($all as $r): ?>
          <li><div class="grow"><b><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><?= e($r['doc_no']) ?></a> · <?= e($r['cname'] ?: '-') ?></b><small><?= fdate($r['doc_date']) ?><?= $r['job_no'] ? ' · ' . e($r['job_no']) : '' ?></small></div><div class="tr"><b><?= money($r['total'], false) ?></b><br><?= pay_status($r) ?></div></li>
        <?php endforeach; ?></ul>
        <?= $all ? '' : '<div class="empty" style="padding:18px">No invoices yet. Invoices made from this company\'s jobs appear here.</div>' ?>
      </div>
      <div class="card" id="jobs"><div class="card-h"><h2>Jobs</h2><a class="btn sm ghost" href="<?= e(url('jobs?tp=' . $id . '&status=all')) ?>">All</a></div>
        <ul class="list"><?php foreach ($jobs as $j): ?>
          <li><div class="grow"><a href="<?= e(url('jobs/view/' . $j['id'])) ?>"><b><?= e($j['title']) ?></b></a><small><?= e($j['job_no']) ?> · <?= e($j['cname'] ?: '-') ?> · <?= fdate($j['job_date']) ?></small></div><?= job_badge($j['status']) ?></li>
        <?php endforeach; ?></ul>
        <?= $jobs ? '' : '<div class="empty" style="padding:18px">No jobs yet.</div>' ?>
      </div>
    </div>
    <script>
    (function () {
      var f = document.getElementById('pay'); if (!f || !f.querySelector('tbody')) return;
      var rows = [].slice.call(f.querySelectorAll('tbody tr')), all = document.getElementById('tp-all'), amt = document.getElementById('tp-amt'), touched = false;
      var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      var r2 = function (n) { return Math.round(n * 100) / 100; };
      function calc() {
        var sel = rows.filter(function (r) { return r.querySelector('input').checked; });
        var B = sel.reduce(function (s, r) { return s + +r.dataset.bal; }, 0);
        var t = (f.querySelector('[name=ded_type]:checked') || {}).value || '', v = +document.getElementById('tp-dval').value || 0;
        f.classList.toggle('has-ded', !!t);
        var D = t === 'percent' ? r2(B * Math.min(100, v) / 100) : (t === 'amount' ? Math.min(v, B) : 0);
        var need = r2(B - D);
        if (!touched) amt.value = sel.length ? need.toFixed(2) : '';
        var A = +amt.value || 0, left = A, dLeft = D;
        rows.forEach(function (r) { r.classList.toggle('on', r.querySelector('input').checked); ['.c-ded', '.c-pay', '.c-left'].forEach(function (c) { r.querySelector(c).textContent = '-'; }); });
        sel.forEach(function (r, k) {
          var bal = +r.dataset.bal, d = k === sel.length - 1 ? dLeft : (B > 0 ? r2(bal * D / B) : 0); d = Math.min(d, bal); dLeft = r2(dLeft - d);
          var p = Math.min(Math.max(0, bal - d), Math.max(0, left)); p = r2(p); left = r2(left - p);
          r.querySelector('.c-ded').textContent = d > 0 ? fmt(d) : '-'; r.querySelector('.c-pay').textContent = fmt(p);
          var lf = r2(bal - d - p); var c = r.querySelector('.c-left'); c.textContent = lf > 0 ? fmt(lf) : 'Paid'; c.className = 'num c-left ' + (lf > 0 ? 'text-amber' : 'text-green b');
        });
        document.getElementById('s-n').textContent = sel.length + ' invoice' + (sel.length === 1 ? '' : 's');
        document.getElementById('s-bal').textContent = fmt(B); document.getElementById('s-ded').textContent = fmt(D); document.getElementById('s-need').textContent = fmt(need);
        var sl = document.getElementById('s-left');
        if (A > need + 0.005) { sl.textContent = 'More than needed by ' + fmt(A - need); sl.className = 'text-red b'; }
        else if (A < need - 0.005 && sel.length) { sl.textContent = fmt(need - A) + ' will stay unpaid'; sl.className = 'text-amber'; }
        else { sl.textContent = sel.length ? 'Settles all selected invoices' : ''; sl.className = 'text-green'; }
        document.getElementById('tp-save').disabled = !sel.length || (A <= 0 && D <= 0) || A > need + 0.005;
        all.checked = sel.length === rows.length; all.indeterminate = sel.length > 0 && sel.length < rows.length;
      }
      all.addEventListener('change', function () { rows.forEach(function (r) { r.querySelector('input').checked = all.checked; }); touched = false; calc(); });
      rows.forEach(function (r) { r.addEventListener('click', function (e) { if (e.target.closest('a,input')) return; var c = r.querySelector('input'); c.checked = !c.checked; touched = false; calc(); }); });
      f.addEventListener('change', function (e) { if (e.target.name === 'inv[]' || e.target.name === 'ded_type') touched = false; calc(); });
      document.getElementById('tp-dval').addEventListener('input', function () { touched = false; calc(); });
      amt.addEventListener('input', function () { touched = true; calc(); });
      document.getElementById('tp-full').addEventListener('click', function () { touched = false; calc(); });
      calc();
    })();
    </script>
    <?php
    layout_end('thirdparty');
    return;
}

/* ---------------- list of companies ---------------- */
$list = rows("SELECT t.*,
    (SELECT COUNT(*) FROM jobs j WHERE j.third_party_id=t.id AND j.status NOT IN ('billed','cancelled')) act,
    (SELECT COUNT(*) FROM invoices i WHERE " . str_replace('?', 't.id', tp_invoice_where()) . ") ninv,
    (SELECT COALESCE(SUM(total),0) FROM invoices i WHERE " . str_replace('?', 't.id', tp_invoice_where()) . ") billed,
    (SELECT COALESCE(SUM(balance),0) FROM invoices i WHERE i.balance>0.001 AND " . str_replace('?', 't.id', tp_invoice_where()) . ") bal,
    (SELECT COUNT(*) FROM invoices i WHERE i.balance>0.001 AND " . str_replace('?', 't.id', tp_invoice_where()) . ") nout,
    (SELECT MIN(i.doc_date) FROM invoices i WHERE i.balance>0.001 AND " . str_replace('?', 't.id', tp_invoice_where()) . ") oldest,
    (SELECT MAX(pay_date) FROM tp_payments p WHERE p.third_party_id=t.id) lastpay
    FROM third_parties t WHERE t.is_active=1 OR EXISTS (SELECT 1 FROM invoices i WHERE i.balance>0.001 AND " . str_replace('?', 't.id', tp_invoice_where()) . ")
    ORDER BY bal DESC, t.name");
$totOut = array_sum(array_column($list, 'bal'));
$mRecv = (float)val("SELECT COALESCE(SUM(amount),0) FROM tp_payments WHERE pay_date >= ?", [date('Y-m-01')]);
layout_start('Third-party Outstanding', 'thirdparty');
?>
<div class="stats">
  <div class="stat"><div class="k"><?= icon('building', 16) ?> Companies</div><div class="v"><?= count($list) ?></div></div>
  <div class="stat red"><div class="k"><?= icon('money', 16) ?> Total outstanding</div><div class="v"><?= money($totOut) ?></div><div class="s"><?= array_sum(array_column($list, 'nout')) ?> unpaid invoices</div></div>
  <div class="stat green"><div class="k"><?= icon('wallet', 16) ?> Received this month</div><div class="v"><?= money($mRecv) ?></div></div>
  <div class="stat amber"><div class="k"><?= icon('briefcase', 16) ?> Active jobs</div><div class="v"><?= array_sum(array_column($list, 'act')) ?></div></div>
</div>
<div class="card">
  <div class="card-h"><h2>Companies &amp; outstanding</h2><a class="btn primary sm" href="<?= e(url('jobs/companies')) ?>"><?= icon('plus', 15) ?> Add company</a></div>
  <table class="tbl cards">
    <thead><tr><th>Company</th><th class="num">Jobs</th><th class="num">Invoices</th><th class="num">Billed</th><th class="num">Outstanding</th><th>Oldest unpaid</th><th>Last payment</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('thirdparty/view/' . $r['id'])) ?>"><b><?= e($r['name']) ?></b></a><small><?= e(trim($r['contact_person'] . ' ' . $r['mobile'])) ?: '—' ?></small></td>
        <td data-l="Jobs" class="num"><?= (int)$r['act'] ?> active</td>
        <td data-l="Invoices" class="num"><?= (int)$r['ninv'] ?><?= $r['nout'] ? '<br><small class="text-red">' . (int)$r['nout'] . ' unpaid</small>' : '' ?></td>
        <td data-l="Billed" class="num"><?= money($r['billed'], false) ?></td>
        <td data-l="Outstanding" class="num b <?= $r['bal'] > 0 ? 'text-red' : 'text-green' ?>"><?= $r['bal'] > 0 ? money($r['bal'], false) : 'Nil' ?></td>
        <td data-l="Oldest unpaid"><?= $r['oldest'] ? fdate($r['oldest']) . '<br><small>' . (int)((time() - strtotime($r['oldest'])) / 86400) . ' days</small>' : '-' ?></td>
        <td data-l="Last payment"><?= $r['lastpay'] ? fdate($r['lastpay']) : '-' ?></td>
        <td class="acts"><a class="btn sm <?= $r['bal'] > 0 ? 'primary' : '' ?>" href="<?= e(url('thirdparty/view/' . $r['id'] . ($r['bal'] > 0 ? '#pay' : ''))) ?>"><?= $r['bal'] > 0 ? icon('wallet', 15) . ' Receive' : icon('eye', 15) . ' Open' ?></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table>
  <?= $list ? '' : '<div class="empty">' . icon('building', 34) . 'No third-party companies yet. <a href="' . e(url('jobs/companies')) . '">Add one</a>.</div>' ?>
</div>
<?php layout_end('thirdparty');
