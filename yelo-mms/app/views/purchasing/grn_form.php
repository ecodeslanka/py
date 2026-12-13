<?php
$isNew = !$g['id'];
partial('page_head', ['title' => $title, 'crumbs' => ['GRN' => url('grn'), $isNew ? 'New' : $g['grn_no'] => null]]);
$canPrice = Auth::can('items.price');
$alert = PriceService::alertPct();
$itemOpts = '';
foreach ($items as $iid => $it) $itemOpts .= '<option value="' . (int)$iid . '">' . e($it['c'] . ' - ' . $it['n']) . '</option>';
$row = function ($i, $l) use ($items, $canPrice) {
    $sel = '';
    foreach ($items as $iid => $it) $sel .= '<option value="' . (int)$iid . '"' . ((string)($l['item_id'] ?? '') === (string)$iid ? ' selected' : '') . '>' . e($it['c'] . ' - ' . $it['n']) . '</option>';
    ob_start(); ?>
  <tr data-line>
    <td style="min-width:260px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-search data-item required><option value=""></option><?= $sel ?></select></td>
    <td><input class="input input-sm num" type="number" min="0" step="1" name="lines[<?= $i ?>][qty]" value="<?= e($l['qty'] ?? '') ?>" data-qty style="width:80px"></td>
    <td><input class="input input-sm num" type="number" min="0" step="1" name="lines[<?= $i ?>][free_qty]" value="<?= e($l['free_qty'] ?? 0) ?>" data-free style="width:70px"></td>
    <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][purchase_price]" value="<?= e($l['purchase_price'] ?? '') ?>" data-price style="width:110px"></td>
    <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][discount]" value="<?= e($l['discount'] ?? 0) ?>" data-disc style="width:90px"></td>
    <td class="num" data-total>0.00</td>
    <td class="num muted" data-last></td>
    <td class="num" data-diff></td>
    <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][assortment_price]" value="<?= e($l['assortment_price'] ?? '') ?>" data-ap style="width:110px" <?= $canPrice ? '' : 'readonly title="Needs items.price permission"' ?>></td>
    <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][ready_cash_price]" value="<?= e($l['ready_cash_price'] ?? '') ?>" data-rp style="width:110px" <?= $canPrice ? '' : 'readonly title="Needs items.price permission"' ?>></td>
    <td><button type="button" class="icon-btn danger" data-remove-line title="Remove line"><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); };
?>
<form method="post" action="<?= e(url('grn/save')) ?>" enctype="multipart/form-data" id="grn-form" novalidate>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><input type="hidden" name="po_id" value="<?= e($g['po_id']) ?>">
  <div class="card">
    <div class="card-head"><h2>Supplier invoice</h2><span class="muted small" style="margin-left:auto">GRN no <b><?= e($g['grn_no']) ?></b></span></div>
    <div class="card-body"><div class="form-grid">
      <div class="field col-2"><label class="req">Supplier</label><select class="input" name="supplier_id" data-search required><?= select_options(lookup('suppliers'), $g['supplier_id']) ?></select></div>
      <div class="field"><label class="req">Supplier invoice no</label><input class="input" name="supplier_invoice_no" value="<?= e($g['supplier_invoice_no']) ?>" required maxlength="60"></div>
      <div class="field"><label class="req">Invoice date</label><input class="input" type="date" name="supplier_invoice_date" value="<?= e($g['supplier_invoice_date']) ?>" required></div>
      <div class="field"><label class="req">Invoice total (as printed)</label><input class="input num" type="number" step="0.01" min="0" name="supplier_invoice_total" id="inv-total" value="<?= e($g['supplier_invoice_total']) ?>" required></div>
      <div class="field"><label class="req">GRN date</label><input class="input" type="date" name="grn_date" value="<?= e($g['grn_date']) ?>" required></div>
      <div class="field"><label>Received by</label><input class="input" name="received_by" value="<?= e($g['received_by']) ?>"></div>
      <div class="field"><label>Purchase order ref</label><input class="input" name="po_ref" value="<?= e($g['po_ref']) ?>"></div>
      <div class="field col-2"><label>Remarks</label><input class="input" name="remarks" value="<?= e($g['remarks']) ?>"></div>
      <div class="field col-2"><label>Invoice photo / PDF (max 5 MB)</label><input class="input" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" style="padding-top:5px"><?php if (!empty($g['attachment_path'])): ?><div class="help">Attached: <a target="_blank" href="<?= e(url('grn/attachment', ['id' => $g['id']])) ?>">view</a> (upload again to replace)</div><?php endif; ?></div>
    </div></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Items received</h2><span class="muted small">Each line becomes its own batch with its own prices. Price change above <?= e($alert) ?>% is shown in red.</span></div>
    <div class="table-wrap"><table class="tbl">
      <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Free</th><th class="num">Purchase price</th><th class="num">Discount</th><th class="num">Line total</th><th class="num">Last price</th><th class="num">Change</th><th class="num">Assortment</th><th class="num">Ready cash</th><th></th></tr></thead>
      <tbody id="lines"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody>
    </table></div>
    <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#lines"><?= icon('plus') ?>Add line</button></div>
    <template data-line-tpl><?= $row('__i__', []) ?></template>
    <div class="card-body" style="border-top:1px solid var(--line)">
      <div class="grid" style="grid-template-columns: 1fr 340px">
        <div></div>
        <table class="tbl tbl-compact">
          <tr><td>Gross (sum of lines)</td><td class="num" id="t-gross">0.00</td></tr>
          <tr><td>Invoice discount</td><td class="num"><input class="input input-sm num" type="number" step="0.01" min="0" name="discount_amount" value="<?= e($g['discount_amount']) ?>" data-hdr style="width:120px"></td></tr>
          <tr><td>Tax (VAT %) <input class="input input-sm num" type="number" step="0.01" min="0" name="tax_pct" value="<?= e($g['tax_pct']) ?>" data-hdr style="width:70px;display:inline-block"></td><td class="num" id="t-tax">0.00</td></tr>
          <tr><td>Other charges (transport)</td><td class="num"><input class="input input-sm num" type="number" step="0.01" min="0" name="other_charges" value="<?= e($g['other_charges']) ?>" data-hdr style="width:120px"></td></tr>
          <tr><td class="strong">Net amount</td><td class="num strong" id="t-net">0.00</td></tr>
          <tr><td>Supplier invoice total</td><td class="num" id="t-inv">0.00</td></tr>
          <tr><td>Difference</td><td class="num strong" id="t-diff">0.00</td></tr>
        </table>
      </div>
    </div>
    <div class="sticky-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?>Save draft</button>
      <?php if (Auth::can('grn.approve')): ?><button class="btn btn-success" type="submit" name="post_after" value="1" id="btn-post" title="Net must equal the invoice total"><?= icon('send') ?>Save &amp; post</button><?php endif; ?>
      <a class="btn btn-ghost" href="<?= e(url($g['id'] ? 'grn/show' : 'grn', $g['id'] ? ['id' => $g['id']] : [])) ?>">Cancel</a>
      <span class="spacer"></span><span class="muted small" id="match-note"></span>
    </div>
  </div>
</form>
<script>
(function(){
  const ITEMS = <?= json_encode($items, JSON_HEX_TAG) ?>, ALERT = <?= json_encode($alert) ?>;
  const f = document.getElementById('grn-form'), tb = document.getElementById('lines');
  const n = (el) => parseFloat(el && el.value) || 0;
  function suggest(tr, force) {
    const it = ITEMS[tr.querySelector('[data-item]').value]; if (!it) return;
    const p = n(tr.querySelector('[data-price]'));
    const ap = tr.querySelector('[data-ap]'), rp = tr.querySelector('[data-rp]');
    if (force || !ap.value) ap.value = (it.am !== null && p ? p * (1 + it.am / 100) : it.ap).toFixed(2);
    if (force || !rp.value) rp.value = (it.rm !== null && p ? p * (1 + it.rm / 100) : it.rp).toFixed(2);
  }
  function calc() {
    let gross = 0;
    tb.querySelectorAll('tr[data-line]').forEach(tr => {
      const it = ITEMS[tr.querySelector('[data-item]').value];
      const q = n(tr.querySelector('[data-qty]')), p = n(tr.querySelector('[data-price]')), d = n(tr.querySelector('[data-disc]'));
      const t = q * p - d; gross += t;
      tr.querySelector('[data-total]').textContent = Yelo.fmt(t);
      const last = it ? it.lp : 0;
      tr.querySelector('[data-last]').textContent = it ? Yelo.fmt(last) : '';
      const diff = last > 0 && p > 0 ? (p - last) / last * 100 : 0;
      const dc = tr.querySelector('[data-diff]');
      dc.textContent = last > 0 && p > 0 ? diff.toFixed(1) + '%' : '';
      dc.className = 'num ' + (Math.abs(diff) > ALERT ? 'text-red strong' : 'muted');
    });
    const disc = n(f.discount_amount), tax = (gross - disc) * n(f.tax_pct) / 100, net = gross - disc + tax + n(f.other_charges), inv = n(document.getElementById('inv-total'));
    document.getElementById('t-gross').textContent = Yelo.fmt(gross);
    document.getElementById('t-tax').textContent = Yelo.fmt(tax);
    document.getElementById('t-net').textContent = Yelo.fmt(net);
    document.getElementById('t-inv').textContent = Yelo.fmt(inv);
    const diff = Math.round((net - inv) * 100) / 100, de = document.getElementById('t-diff');
    de.textContent = Yelo.fmt(diff); de.className = 'num strong ' + (diff === 0 ? 'text-green' : 'text-red');
    const bp = document.getElementById('btn-post'); if (bp) bp.disabled = diff !== 0 || gross <= 0;
    document.getElementById('match-note').textContent = diff === 0 ? 'Net matches the supplier invoice ✓' : 'Net must match the invoice total before posting';
  }
  f.addEventListener('input', calc);
  f.addEventListener('change', e => { if (e.target.matches('[data-item]')) suggest(e.target.closest('tr'), true); if (e.target.matches('[data-price]')) suggest(e.target.closest('tr'), true); calc(); });
  tb.addEventListener('lines:changed', calc);
  calc();
})();
</script>
