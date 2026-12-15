<?php
/**
 * Sample entry, old system method: pick a category, click items to add them (clicking again adds
 * one more), choose the plan, name the sample, or copy the items of an existing sample.
 * @var array $s, $lines, $cats, $items, $plans, $copyFrom
 */
partial('page_head', ['title' => $title, 'crumbs' => ['Samples' => url('samples'), ($s['id'] ? $s['sample_code'] : 'New') => null]]);
$initial = array_map(fn($l) => ['id' => (int)$l['item_id'], 'qty' => (int)$l['qty'], 'price' => (float)$l['price']], $lines);
$oldLines = old('lines');
if (is_array($oldLines)) {
    $initial = array_values(array_filter(array_map(fn($l) => ['id' => (int)($l['item_id'] ?? 0), 'qty' => max(1, (int)($l['qty'] ?? 1)), 'price' => (float)($l['price'] ?? 0)], $oldLines), fn($l) => $l['id'] > 0));
}
?>
<form method="post" action="<?= e(url('samples/save')) ?>" id="smp-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
<div class="smp-grid">
  <!-- 1. Categories -->
  <div class="card smp-col">
    <div class="card-head"><h3>Categories</h3></div>
    <ul class="pick-list" id="smp-cats">
      <li class="active" data-cat="0"><span>All items</span><span class="muted small"><?= count($items) ?></span></li>
      <?php foreach ($cats as $c): ?><li data-cat="<?= (int)$c['id'] ?>"><span><?= e($c['name']) ?></span><span class="muted small"><?= (int)$c['n'] ?></span></li><?php endforeach; ?>
    </ul>
  </div>
  <!-- 2. Items -->
  <div class="card smp-col">
    <div class="card-head"><h3>Items</h3><span class="muted small">Click to add</span></div>
    <div class="pad-sm"><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" id="smp-search" placeholder="Search code or name, Enter adds the first" autocomplete="off"></div></div>
    <ul class="pick-list pick-items" id="smp-items"></ul>
  </div>
  <!-- 3. Selected items + sample details -->
  <div class="card smp-col">
    <div class="card-head"><h3>Selected items</h3><span class="muted small" id="smp-count">0 items</span></div>
    <div class="card-body"><div class="form-grid smp-fields">
      <div class="field col-3"><label class="req">Plan</label><select class="input" name="plan_id" id="smp-plan" data-search required><option value="">Select plan</option><?php foreach ($plans as $pl): ?><option value="<?= (int)$pl['id'] ?>" data-total="<?= e((string)(float)$pl['total_amount']) ?>" data-next="<?= e($pl['next']) ?>"<?= (string)old('plan_id', $s['plan_id']) === (string)$pl['id'] ? ' selected' : '' ?>><?= e($pl['plan_code']) ?> (<?= money($pl['total_amount']) ?>)</option><?php endforeach; ?></select></div>
      <div class="field col-3"><label>Plan total</label><input class="input num" id="smp-plan-total" readonly tabindex="-1"></div>
      <div class="field col-3"><label>Sample code</label><input class="input" id="smp-code" value="<?= e($s['sample_code']) ?>" readonly tabindex="-1" placeholder="Made from the plan when saved"></div>
      <div class="field col-3"><label class="req">Sample name</label><input class="input" name="sample_name" maxlength="200" value="<?= e(old('sample_name', $s['sample_name'])) ?>" placeholder="Enter sample name" required></div>
      <div class="field col-4"><label>Copy items from existing sample</label><select class="input" id="smp-copy" data-search><option value="">— Select sample —</option><?= select_options($copyFrom, null, 'id', 'name', false) ?></select></div>
      <div class="field col-2"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= old('is_active', $s['is_active']) ? 'checked' : '' ?>> Active</label></div>
    </div></div>
    <div class="table-wrap smp-sel"><table class="tbl">
      <thead><tr><th class="num" style="width:34px">#</th><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th><th style="width:40px"></th></tr></thead>
      <tbody id="smp-lines"></tbody>
      <tfoot>
        <tr><td colspan="2" class="right">Sample total</td><td class="num" id="smp-qty">0</td><td></td><td class="num strong" id="smp-total">0.00</td><td></td></tr>
        <tr><td colspan="4" class="right muted">Plan total</td><td class="num muted" id="smp-ptotal">–</td><td></td></tr>
        <tr><td colspan="4" class="right muted">Difference</td><td class="num" id="smp-diff">–</td><td></td></tr>
      </tfoot>
    </table></div>
    <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save sample</button><a class="btn btn-ghost" href="<?= e(url('samples')) ?>">Cancel</a></div>
  </div>
</div>
</form>
<script>
(() => {
  const ITEMS = <?= json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const byId = Object.fromEntries(ITEMS.map(i => [i.id, i]));
  let sel = <?= json_encode($initial) ?>.filter(l => byId[l.id]);
  let cat = 0;
  const isNew = <?= $s['id'] ? 'false' : 'true' ?>;
  const $ = (q) => document.querySelector(q);
  const esc = (t) => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = Yelo.fmt;

  function drawItems() {
    const q = $('#smp-search').value.trim().toLowerCase();
    const inSel = new Set(sel.map(l => l.id));
    const list = ITEMS.filter(i => (!cat || i.cat === cat) && (!q || (i.code + ' ' + i.name + ' ' + (i.ref || '')).toLowerCase().includes(q)));
    $('#smp-items').innerHTML = list.length ? list.slice(0, 400).map(i =>
      `<li data-id="${i.id}" class="${inSel.has(i.id) ? 'picked' : ''}"><span><b>${esc(i.code)}</b> <span class="muted">${esc(i.name)}</span>${i.ref ? ' <span class="ref-si">' + esc(i.ref) + '</span>' : ''}</span>
        <span class="pick-meta"><span class="num">${fmt(i.price)}</span><span class="badge ${i.stock > 0 ? 'badge-green' : 'badge-gray'}" title="Warehouse stock">${i.stock}</span></span></li>`).join('')
      : '<li class="muted empty-li">No items found</li>';
  }
  function drawLines() {
    const tb = $('#smp-lines');
    if (!sel.length) { tb.innerHTML = '<tr><td colspan="6" class="empty">No items selected. Click items on the left.</td></tr>'; }
    else tb.innerHTML = sel.map((l, n) => { const i = byId[l.id]; return `<tr data-n="${n}">
      <td class="num muted">${n + 1}</td>
      <td><input type="hidden" name="lines[${n}][item_id]" value="${l.id}"><b>${esc(i.code)}</b> <span class="muted">${esc(i.name)}</span>${i.ref ? ' <span class="ref-si">' + esc(i.ref) + '</span>' : ''}</td>
      <td class="num"><input class="input input-sm num" type="number" min="1" name="lines[${n}][qty]" value="${l.qty}" style="width:70px" data-q></td>
      <td class="num"><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[${n}][price]" value="${l.price}" style="width:96px" data-p></td>
      <td class="num" data-a>${fmt(l.qty * l.price)}</td>
      <td class="center"><button type="button" class="icon-btn danger" title="Remove" data-rm><?= icon('trash') ?></button></td></tr>`; }).join('');
    totals(); drawItems();
  }
  function totals() {
    let t = 0, q = 0; sel.forEach(l => { t += l.qty * l.price; q += l.qty; });
    $('#smp-total').textContent = fmt(t); $('#smp-qty').textContent = q;
    $('#smp-count').textContent = sel.length + (sel.length === 1 ? ' item' : ' items');
    const o = $('#smp-plan').selectedOptions[0], pt = o && o.value ? +o.dataset.total : null;
    $('#smp-plan-total').value = pt === null ? '' : fmt(pt);
    $('#smp-ptotal').textContent = pt === null ? '–' : fmt(pt);
    const d = $('#smp-diff');
    if (pt === null) { d.textContent = '–'; d.className = 'num'; }
    else { const x = t - pt; d.textContent = (x > 0 ? '+' : '') + fmt(x); d.className = 'num strong ' + (Math.abs(x) < 0.005 ? 'text-green' : 'text-red'); }
    if (isNew) $('#smp-code').value = o && o.value ? o.dataset.next : '';
  }
  function add(id, qty = 1, price = null) {
    const i = byId[id]; if (!i) return false;
    const ex = sel.find(l => l.id === id);
    if (ex) ex.qty += qty; else sel.push({ id, qty, price: price ?? i.price });
    return true;
  }

  $('#smp-cats').addEventListener('click', (e) => {
    const li = e.target.closest('li[data-cat]'); if (!li) return;
    document.querySelectorAll('#smp-cats li').forEach(x => x.classList.toggle('active', x === li));
    cat = +li.dataset.cat; drawItems();
  });
  $('#smp-items').addEventListener('click', (e) => {
    const li = e.target.closest('li[data-id]'); if (!li) return;
    add(+li.dataset.id); drawLines();
  });
  $('#smp-search').addEventListener('input', drawItems);
  $('#smp-search').addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return; e.preventDefault();
    const li = document.querySelector('#smp-items li[data-id]'); if (li) { add(+li.dataset.id); drawLines(); e.target.select(); }
  });
  $('#smp-lines').addEventListener('input', (e) => {
    const tr = e.target.closest('tr[data-n]'); if (!tr) return; const l = sel[+tr.dataset.n];
    if (e.target.matches('[data-q]')) l.qty = Math.max(1, parseInt(e.target.value) || 1);
    if (e.target.matches('[data-p]')) l.price = Math.max(0, parseFloat(e.target.value) || 0);
    tr.querySelector('[data-a]').textContent = fmt(l.qty * l.price); totals();
  });
  $('#smp-lines').addEventListener('click', (e) => {
    const b = e.target.closest('[data-rm]'); if (!b) return;
    sel.splice(+b.closest('tr').dataset.n, 1); drawLines();
  });
  $('#smp-plan').addEventListener('change', totals);
  $('#smp-copy').addEventListener('change', async (e) => {
    const id = e.target.value; if (!id) return;
    const j = await Yelo.api(<?= json_encode(url('api/sample-items')) ?> + '&route_id=0&sample_id=' + id);
    let n = 0; (j.items || []).forEach(it => { if (add(+it.item_id, +it.qty || 1, +it.price || null)) n++; });
    drawLines(); Yelo.setValue(e.target, '');
    const msg = document.createElement('div'); msg.className = 'alert ' + (n ? 'alert-success' : 'alert-error');
    msg.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:99'; msg.innerHTML = '<span>' + (n ? n + ' item(s) copied from the sample.' : 'No items found in that sample.') + '</span>';
    document.body.appendChild(msg); setTimeout(() => msg.remove(), 3000);
  });
  $('#smp-form').addEventListener('submit', (e) => {
    if (!sel.length) { e.preventDefault(); e.stopImmediatePropagation(); Yelo.modal({ title: 'No items selected', text: 'Please add at least one item to the sample.', okText: 'OK', danger: false }); }
  }, true);
  drawLines();
})();
</script>
