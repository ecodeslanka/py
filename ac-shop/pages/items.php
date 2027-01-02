<?php
$warrantyList = rows("SELECT * FROM warranties ORDER BY name");

/* ---------------- item types & units (admin) ---------------- */
if (in_array($action, ['types', 'units'], true)) {
    require_admin();
    $isT = $action === 'types';
    $tbl = $isT ? 'item_types' : 'units';
    if (is_post()) {
        check_csrf();
        $eid = (int)post('id');
        if (post('do') === 'delete') {
            $used = (int)val("SELECT COUNT(*) FROM items WHERE " . ($isT ? 'type_id' : 'unit_id') . "=?", [$eid]);
            if ($used) flash('error', "It is used by $used item(s) and cannot be deleted.");
            else { q("DELETE FROM $tbl WHERE id=?", [$eid]); flash('success', 'Deleted.'); }
        } else {
            $name = post('name');
            if ($name === '') flash('error', 'Name is required.');
            elseif ($isT) {
                if (val("SELECT COUNT(*) FROM item_types WHERE name=? AND id<>?", [$name, $eid])) flash('error', 'That type already exists.');
                else {
                    $v = [$name, post('is_service') ? 1 : 0, post('track_serial') && !post('is_service') ? 1 : 0, (int)post('sort_order'), post('is_spare') && !post('is_service') ? 1 : 0];
                    if ($eid) {
                        q("UPDATE item_types SET name=?, is_service=?, track_serial=?, sort_order=?, is_spare=? WHERE id=?", [...$v, $eid]);
                        q("UPDATE items SET is_service=? WHERE type_id=?", [$v[1], $eid]);
                    } else q("INSERT INTO item_types (name, is_service, track_serial, sort_order, is_spare) VALUES (?,?,?,?,?)", $v);
                    flash('success', 'Item type saved.');
                }
            } else {
                $short = post('short_name') ?: $name;
                if (val("SELECT COUNT(*) FROM units WHERE short_name=? AND id<>?", [$short, $eid])) flash('error', 'That unit already exists.');
                else {
                    $v = [$name, $short, post('allow_decimal') ? 1 : 0];
                    if ($eid) q("UPDATE units SET name=?, short_name=?, allow_decimal=? WHERE id=?", [...$v, $eid]);
                    else q("INSERT INTO units (name, short_name, allow_decimal) VALUES (?,?,?)", $v);
                    flash('success', 'Unit saved.');
                }
            }
        }
        redirect('items/' . $action);
    }
    $list = $isT ? rows("SELECT t.*, (SELECT COUNT(*) FROM items i WHERE i.type_id=t.id) n FROM item_types t ORDER BY sort_order, name")
                 : rows("SELECT u.*, (SELECT COUNT(*) FROM items i WHERE i.unit_id=u.id) n FROM units u ORDER BY id");
    $ed = $id ? row("SELECT * FROM $tbl WHERE id=?", [$id]) : null;
    layout_start($isT ? 'Item Types' : 'Units', 'item-masters', ['back' => 'items']);
    ?>
    <div class="chips" style="margin-bottom:12px"><a href="<?= e(url('items/types')) ?>" class="<?= $isT ? 'on' : '' ?>">Item types</a><a href="<?= e(url('items/units')) ?>" class="<?= !$isT ? 'on' : '' ?>">Units</a></div>
    <div class="grid split">
      <div class="card"><div class="card-h"><h2><?= $isT ? 'Item types' : 'Units' ?> (<?= count($list) ?>)</h2></div>
        <ul class="list"><?php foreach ($list as $r): ?>
          <li><div class="grow"><b><?= e($r['name']) ?><?= $isT ? '' : ' (' . e($r['short_name']) . ')' ?></b>
            <small><?= (int)$r['n'] ?> item(s)<?= $isT && !empty($r['is_spare']) ? ' · <b>Spare Parts section</b>' : '' ?><?= $isT ? ($r['is_service'] ? ' · <b>service — no stock</b>' : ($r['track_serial'] ? ' · serial numbers' : ' · stock item')) : ($r['allow_decimal'] ? ' · decimals allowed (e.g. 2.5)' : ' · whole numbers') ?></small></div>
            <a class="btn sm" href="<?= e(url("items/$action/" . $r['id'])) ?>"><?= icon('edit', 15) ?></a>
            <form method="post" class="inline" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm ghost danger"><?= icon('trash', 15) ?></button></form></li>
        <?php endforeach; ?></ul>
      </div>
      <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($ed['id'] ?? 0) ?>">
        <div class="card-h"><h2><?= $ed ? 'Edit' : 'Add' ?> <?= $isT ? 'item type' : 'unit' ?></h2><?php if ($ed): ?><a class="btn sm ghost" href="<?= e(url('items/' . $action)) ?>">New</a><?php endif; ?></div>
        <div class="card-b">
          <div class="field"><label>Name *</label><input type="text" name="name" required value="<?= e($ed['name'] ?? '') ?>" placeholder="<?= $isT ? 'e.g. Copper pipes, Installation' : 'e.g. Feet, Rolls, Kg' ?>"></div>
          <?php if ($isT): ?>
            <div class="field"><label class="check"><input type="checkbox" name="is_service" value="1" <?= !empty($ed['is_service']) ? 'checked' : '' ?>> Service type — no stock (labour, installation, repair…)</label></div>
            <div class="field"><label class="check"><input type="checkbox" name="track_serial" value="1" <?= !empty($ed['track_serial']) ? 'checked' : '' ?>> New items of this type track serial numbers</label></div>
            <div class="field"><label class="check"><input type="checkbox" name="is_spare" value="1" <?= !empty($ed['is_spare']) ? 'checked' : '' ?>> Show in the <b>Spare Parts</b> section</label></div>
            <div class="field"><label>Sort order</label><input type="number" name="sort_order" value="<?= (int)($ed['sort_order'] ?? 0) ?>"></div>
          <?php else: ?>
            <div class="field"><label>Short name (shown with qty) *</label><input type="text" name="short_name" maxlength="15" value="<?= e($ed['short_name'] ?? '') ?>" placeholder="e.g. ft"></div>
            <div class="field"><label class="check"><input type="checkbox" name="allow_decimal" value="1" <?= !empty($ed['allow_decimal']) ? 'checked' : '' ?>> Allow decimal quantities (e.g. 2.5 m)</label></div>
          <?php endif; ?>
          <button class="btn primary">Save</button>
        </div>
      </form>
    </div>
    <?php
    layout_end('item-masters');
    return;
}

/* ---------------- delete ---------------- */
if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    if (val("SELECT COUNT(*) FROM invoice_items WHERE item_id=?", [$id]) || val("SELECT COUNT(*) FROM grn_items WHERE item_id=?", [$id]) || val("SELECT COUNT(*) FROM job_items WHERE item_id=?", [$id])) {
        q("UPDATE items SET is_active=0 WHERE id=?", [$id]);
        flash('info', 'This item is used in invoices / GRNs / jobs, so it was deactivated instead of deleted.');
    } else {
        foreach (['item_warranties', 'item_services', 'item_serials', 'stock_log'] as $t) q("DELETE FROM $t WHERE item_id=?", [$id]);
        q("DELETE FROM items WHERE id=?", [$id]);
        flash('success', 'Item deleted.');
    }
    redirect('items');
}

/* ---------------- stock in / out ---------------- */
if ($action === 'stock' && is_post()) {
    check_csrf();
    $it = row("SELECT * FROM items WHERE id=?", [$id]);
    if (!$it) redirect('items');
    if ($it['is_service']) { flash('error', 'Service items have no stock.'); redirect('items/view/' . $id); }
    $type = post('type');
    $remark = post('remark');
    db()->beginTransaction();
    try {
        if ($type === 'in') {
            $serials = $it['track_serial'] ? parse_serials(post('serials_in')) : [];
            $qty = $it['track_serial'] ? count($serials) : num(post('qty'));
            if ($qty <= 0) throw new RuntimeException($it['track_serial'] ? 'Enter at least one serial number.' : 'Enter a quantity.');
            [$added, $dups] = add_serials($id, $serials);
            if ($dups) throw new RuntimeException('These serial numbers already exist: ' . implode(', ', $dups));
            $uc = post('unit_cost') === '' ? (float)$it['cost_price'] : max(0, num(post('unit_cost')));
            $sp = post('sell_price') === '' ? null : max(0, num(post('sell_price')));
            fifo_new_price($id, $sp);
            stock_change($id, 'in', $qty, $added, null, $remark ?: 'Stock in', null, $uc, true, null, $sp);
            flash('success', "Added $qty to stock.");
        } elseif ($type === 'out') {
            $serials = $it['track_serial'] ? parse_serials($_POST['serials_out'] ?? []) : [];
            $qty = $it['track_serial'] ? count($serials) : num(post('qty'));
            if ($qty <= 0) throw new RuntimeException($it['track_serial'] ? 'Select the serial numbers to remove.' : 'Enter a quantity.');
            foreach ($serials as $s) q("UPDATE item_serials SET status='removed' WHERE item_id=? AND serial_no=? AND status='in_stock'", [$id, $s]);
            stock_change($id, 'out', -$qty, $serials, null, $remark ?: 'Stock out');
            flash('success', "Removed $qty from stock.");
        } elseif ($type === 'adjust') {
            $new = num(post('qty'));
            $diff = $new - (float)$it['stock_qty'];
            if (abs($diff) < 0.001) throw new RuntimeException('Stock is already ' . $new);
            stock_change($id, 'adjust', $diff, [], null, $remark ?: 'Stock count adjustment');
            flash('success', 'Stock adjusted to ' . $new);
        }
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        flash('error', $ex->getMessage());
    }
    redirect('items/view/' . $id);
}

if ($action === 'serial-delete' && is_post()) {
    check_csrf();
    $s = row("SELECT * FROM item_serials WHERE id=?", [$id]);
    if ($s && $s['status'] === 'in_stock') {
        q("UPDATE item_serials SET status='removed' WHERE id=?", [$id]);
        stock_change((int)$s['item_id'], 'out', -1, [$s['serial_no']], null, 'Serial removed');
        flash('success', 'Serial removed from stock.');
    }
    redirect('items/view/' . ($s['item_id'] ?? ''));
}

/* ---------------- add / edit ---------------- */
if (in_array($action, ['add', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $spare = get('from') === 'spare';
    $types = item_types();
    $defType = (int)get('type') ?: ($spare ? (int)(val("SELECT id FROM item_types WHERE is_spare=1 ORDER BY name LIKE 'Spare%' DESC, sort_order, name LIMIT 1") ?: 0) : 0) ?: (int)($types[0]['id'] ?? 0);
    $defTypeRow = array_values(array_filter($types, fn($t) => (int)$t['id'] === $defType))[0] ?? ['track_serial' => 0, 'is_service' => 0];
    $it = $isEdit ? row("SELECT * FROM items WHERE id=?", [$id]) : ['item_code' => '', 'name' => '', 'description' => '', 'cost_price' => '', 'selling_price' => '', 'track_serial' => (int)$defTypeRow['track_serial'], 'is_active' => 1, 'stock_qty' => 0,
        'type_id' => $defType, 'unit_id' => (int)(units()[0]['id'] ?? 0), 'is_service' => (int)$defTypeRow['is_service'], 'reorder_level' => null];
    if (!$it) redirect('items');
    $selW = $isEdit ? array_column(rows("SELECT warranty_id FROM item_warranties WHERE item_id=?", [$id]), 'warranty_id') : [];
    $svc = $isEdit ? rows("SELECT * FROM item_services WHERE item_id=? ORDER BY after_months", [$id]) : [];

    if (is_post()) {
        check_csrf();
        $d = [
            'item_code' => post('item_code'), 'name' => post('name'), 'description' => post('description'),
            'cost_price' => num(post('cost_price')), 'selling_price' => num(post('selling_price')),
            'track_serial' => post('track_serial') ? 1 : 0, 'is_active' => post('is_active', $isEdit ? '' : '1') ? 1 : 0,
            'type_id' => (int)post('type_id') ?: null, 'unit_id' => (int)post('unit_id') ?: null, 'is_service' => 0,
            'reorder_level' => post('reorder_level') === '' ? null : max(0, num(post('reorder_level'))),
        ];
        $d['is_service'] = (int)val("SELECT is_service FROM item_types WHERE id=?", [$d['type_id']]);
        if ($d['is_service']) { $d['track_serial'] = 0; $d['reorder_level'] = null; }
        $err = '';
        if ($d['item_code'] === '' || $d['name'] === '') $err = 'Item code and item name are required.';
        elseif (val("SELECT COUNT(*) FROM items WHERE item_code=? AND id<>?", [$d['item_code'], $id])) $err = 'Item code already exists.';
        $openQty = $d['is_service'] ? 0 : num(post('opening_qty'));
        $openSerials = parse_serials(post('opening_serials'));
        if (!$err && !$isEdit && $d['track_serial'] && $openSerials && count($openSerials) != $openQty) {
            $err = 'Opening stock is ' . $openQty . ' but ' . count($openSerials) . ' serial numbers were entered. They must match (or leave serials blank).';
        }
        if ($err) {
            flash('error', $err);
            $it = array_merge($it, $d);
        } else {
            db()->beginTransaction();
            $hasBatches = $isEdit && val("SELECT COUNT(*) FROM stock_batches WHERE item_id=?", [$id]);
            if ($hasBatches) {
                $d['cost_price'] = (float)$it['cost_price'];   // FIFO cost — set by the batches
                if (abs($d['selling_price'] - (float)$it['selling_price']) > 0.001) q("UPDATE stock_batches SET sell_price=? WHERE item_id=? AND qty_left>0", [$d['selling_price'], $id]);
            }
            if ($isEdit) {
                q("UPDATE items SET item_code=?, name=?, description=?, cost_price=?, selling_price=?, track_serial=?, is_active=?, type_id=?, unit_id=?, is_service=?, reorder_level=?, updated_at=NOW() WHERE id=?", [...array_values($d), $id]);
                $itemId = $id;
            } else {
                q("INSERT INTO items (item_code, name, description, cost_price, selling_price, track_serial, is_active, type_id, unit_id, is_service, reorder_level) VALUES (?,?,?,?,?,?,?,?,?,?,?)", array_values($d));
                $itemId = (int)db()->lastInsertId();
                if ($openQty > 0) {
                    if ($d['track_serial'] && $openSerials) add_serials($itemId, $openSerials);
                    stock_change($itemId, 'opening', $openQty, $openSerials, null, 'Opening stock');
                }
            }
            q("DELETE FROM item_warranties WHERE item_id=?", [$itemId]);
            foreach ((array)($_POST['warranties'] ?? []) as $wid) q("INSERT IGNORE INTO item_warranties (item_id, warranty_id) VALUES (?,?)", [$itemId, (int)$wid]);
            q("DELETE FROM item_services WHERE item_id=?", [$itemId]);
            $labels = (array)($_POST['svc_label'] ?? []);
            foreach ($labels as $i => $lbl) {
                $m = (int)($_POST['svc_months'][$i] ?? 0);
                if ($m <= 0) continue;
                q("INSERT INTO item_services (item_id, label, after_months, is_free) VALUES (?,?,?,?)", [$itemId, trim((string)$lbl) ?: ('Service ' . ($i + 1)), $m, !empty($_POST['svc_free'][$i]) ? 1 : 0]);
            }
            db()->commit();
            flash('success', $isEdit ? 'Item updated.' : 'Item created.');
            redirect('items/view/' . $itemId . ($spare ? '?from=spare' : ''));
        }
    }
    layout_start($isEdit ? 'Edit Item' : ($spare ? 'New Spare Part' : 'New Item'), $spare ? 'spareparts' : 'items', ['back' => $spare ? 'spareparts' : 'items']);
    ?>
    <form method="post"><?= csrf_field() ?>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Item details</h2></div><div class="card-b grid g2">
          <div class="field"><label>Item code *</label><input type="text" name="item_code" required value="<?= e($it['item_code']) ?>"></div>
          <div class="field"><label>Item name *</label><input type="text" name="name" required value="<?= e($it['name']) ?>"></div>
          <div class="field"><label>Item type *</label><select name="type_id" id="type_id" required>
            <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>" data-service="<?= (int)$t['is_service'] ?>" data-serial="<?= (int)$t['track_serial'] ?>" <?= (int)$it['type_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?><?= $t['is_service'] ? ' (service)' : '' ?></option><?php endforeach; ?>
          </select><?= is_admin() ? '<div class="hint"><a href="' . e(url('items/types')) . '">Add / edit types</a></div>' : '' ?></div>
          <div class="field"><label>Unit</label><select name="unit_id"><?= options(units(), $it['unit_id'], 'id', 'name') ?></select><?= is_admin() ? '<div class="hint"><a href="' . e(url('items/units')) . '">Add / edit units</a></div>' : '' ?></div>
          <div class="field span2"><label>Description</label><textarea name="description" rows="2"><?= e($it['description']) ?></textarea></div>
          <?php $fifoB = $isEdit ? (int)val("SELECT COUNT(*) FROM stock_batches WHERE item_id=?", [$id]) : 0; ?>
          <div class="field"><label>Cost price<?= $fifoB ? ' <span class="opt">(FIFO)</span>' : '' ?></label><input type="number" step="0.01" min="0" name="cost_price" inputmode="decimal" value="<?= e($it['cost_price']) ?>" <?= $fifoB ? 'readonly class="ro"' : '' ?>>
            <div class="hint"><?= $fifoB ? 'Automatic — cost of the oldest batch in stock. Changes with GRN / Stock in.' : 'Cost of the opening stock. After that it follows the FIFO batches.' ?></div></div>
          <div class="field"><label>Selling price</label><input type="number" step="0.01" min="0" name="selling_price" inputmode="decimal" value="<?= e($it['selling_price']) ?>">
            <?= $fifoB ? '<div class="hint">Changing it here sets the price of all stock on hand.</div>' : '' ?></div>
          <div class="field" data-stock-only><label>Alert qty (low stock) <span class="opt">blank = shop default (<?= (float)low_stock_default() ?>)</span></label><input type="number" step="0.01" min="0" name="reorder_level" inputmode="decimal" value="<?= e($it['reorder_level'] ?? '') ?>" placeholder="<?= (float)low_stock_default() ?>"><div class="hint">You get an alert when stock falls to this qty or below.</div></div>
          <div class="field" data-stock-only><label class="check"><input type="checkbox" name="track_serial" id="track_serial" value="1" <?= $it['track_serial'] ? 'checked' : '' ?>> Track serial numbers</label></div>
          <div class="field span2" id="svc-note" hidden><div class="flash info mb0" style="padding-right:14px"><?= icon('wrench', 16) ?> Service item — no stock is kept. Add it to invoices, quotations and jobs like any item.</div></div>
          <?php if ($isEdit): ?><div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $it['is_active'] ? 'checked' : '' ?>> Active</label></div><?php endif; ?>
        </div></div>

        <?php if (!$isEdit): ?>
        <div class="card" data-stock-only><div class="card-h"><h2>Opening stock</h2></div><div class="card-b">
          <div class="field"><label>Stock qty</label><input type="number" step="1" min="0" name="opening_qty" id="opening_qty" value="<?= e(post('opening_qty', '0')) ?>"></div>
          <div class="field mb0" id="serial-wrap"><label>Serial numbers <span class="opt">(one per line — count must match the qty)</span></label>
            <textarea name="opening_serials" id="opening_serials" rows="5" placeholder="SN0001&#10;SN0002"><?= e(post('opening_serials')) ?></textarea>
            <div class="hint" id="serial-count"></div></div>
        </div></div>
        <?php else: ?>
        <div class="card" data-stock-only><div class="card-b"><b>Current stock: <?= (float)$it['stock_qty'] ?></b><div class="hint">Use <i>Stock in / out</i> on the item page to change stock and serials.</div></div></div>
        <?php endif; ?>
      </div>

      <div>
        <div class="card"><div class="card-h"><h2>Warranties</h2><a class="btn sm ghost" href="<?= e(url('warranties')) ?>" target="_blank">Manage</a></div><div class="card-b">
          <?php if (!$warrantyList): ?><p class="muted mb0">No warranty types yet. <?= is_admin() ? '<a href="' . e(url('warranties')) . '">Create one</a>.' : '' ?></p><?php endif; ?>
          <?php foreach ($warrantyList as $w): ?>
            <label class="check" style="margin-bottom:8px"><input type="checkbox" name="warranties[]" value="<?= $w['id'] ?>" <?= in_array($w['id'], $selW) ? 'checked' : '' ?>> <?= e($w['name']) ?> <small>(<?= e(period_text((int)$w['period_count'], $w['period_unit'])) ?>)</small></label>
          <?php endforeach; ?>
        </div></div>

        <div class="card"><div class="card-h"><h2>AC service plan</h2></div><div class="card-b">
          <div class="section-title">Quick setup</div>
          <div class="btns" style="margin-bottom:12px">
            <span>Every</span><input type="number" id="g_every" value="3" min="1" style="width:70px"><span>months ×</span><input type="number" id="g_count" value="4" min="1" style="width:70px"><span>times</span>
            <button type="button" class="btn sm" id="g_go">Generate</button>
          </div>
          <div class="section-title">Services (months after sale)</div>
          <div class="svc-rows" id="svc-rows">
            <?php foreach ($svc as $s): ?>
              <div class="svc"><input type="text" name="svc_label[]" value="<?= e($s['label']) ?>" placeholder="Label"><input type="number" name="svc_months[]" min="1" value="<?= (int)$s['after_months'] ?>" placeholder="Months"><label class="check"><input type="checkbox" name="svc_free[<?= '' ?>]" value="1" <?= $s['is_free'] ? 'checked' : '' ?>> Free</label><button type="button" class="btn sm ghost danger" data-rm>×</button></div>
            <?php endforeach; ?>
          </div>
          <button type="button" class="btn sm" id="svc-add"><?= icon('plus', 16) ?> Add service manually</button>
          <div class="hint">These become the default service schedule when this item is sold. You can still change it on each invoice.</div>
        </div></div>
      </div>
    </div>
    <div class="sticky-save"><div class="save-bar"><span><?= $isEdit ? e($it['name']) : 'New item' ?></span><button class="btn primary">Save item</button></div></div>
    </form>
    <template id="svc-tpl"><div class="svc"><input type="text" name="svc_label[]" placeholder="Label"><input type="number" name="svc_months[]" min="1" placeholder="Months"><label class="check"><input type="checkbox" name="svc_free[]" value="1" checked> Free</label><button type="button" class="btn sm ghost danger" data-rm>×</button></div></template>
    <script>
    (function(){
      const rows = document.getElementById('svc-rows'), tpl = document.getElementById('svc-tpl');
      function reindex(){ rows.querySelectorAll('.svc').forEach((r,i)=>{ r.querySelector('input[type=checkbox]').name = 'svc_free['+i+']'; }); }
      function add(label, months, free){ const n = tpl.content.firstElementChild.cloneNode(true); n.querySelector('[name="svc_label[]"]').value = label||''; n.querySelector('[name="svc_months[]"]').value = months||''; n.querySelector('input[type=checkbox]').checked = free!==false; rows.appendChild(n); reindex(); }
      document.getElementById('svc-add').onclick = () => add('Service ' + (rows.children.length+1), '', true);
      rows.addEventListener('click', e => { if (e.target.closest('[data-rm]')) { e.target.closest('.svc').remove(); reindex(); } });
      document.getElementById('g_go').onclick = () => {
        const every = +document.getElementById('g_every').value||0, cnt = +document.getElementById('g_count').value||0;
        if (!every || !cnt) return;
        if (rows.children.length && !confirm('Replace the current service list?')) return;
        rows.innerHTML = '';
        for (let i=1;i<=cnt;i++) add('Service ' + i, every*i, true);
      };
      reindex();
      // service types have no stock / serials; picking a type sets its serial default for new items
      const tsel = document.getElementById('type_id'), isNew = <?= $isEdit ? 'false' : 'true' ?>;
      const typeUpd = (fromUser) => {
        const o = tsel.selectedOptions[0], svc = o && o.dataset.service === '1';
        document.querySelectorAll('[data-stock-only]').forEach(el => el.hidden = svc);
        document.getElementById('svc-note').hidden = !svc;
        if (fromUser && isNew && !svc) { document.getElementById('track_serial').checked = o.dataset.serial === '1'; document.getElementById('track_serial').dispatchEvent(new Event('change')); }
      };
      tsel.addEventListener('change', () => typeUpd(true)); typeUpd(false);
      const ts = document.getElementById('track_serial'), sw = document.getElementById('serial-wrap');
      if (sw) {
        const ta = document.getElementById('opening_serials'), qty = document.getElementById('opening_qty'), cnt = document.getElementById('serial-count');
        const upd = () => { sw.style.display = ts.checked ? '' : 'none'; const n = ta.value.split(/[\n,;]+/).map(s=>s.trim()).filter(Boolean).length; cnt.textContent = n + ' serial(s) entered / qty ' + (qty.value||0); cnt.className = 'hint ' + (n && n != +qty.value ? 'text-red' : ''); };
        ts.onchange = upd; ta.oninput = upd; qty.oninput = upd; upd();
      }
    })();
    </script>
    <?php
    layout_end('items');
    return;
}

/* ---------------- view ---------------- */
if ($action === 'view') {
    $it = row("SELECT * FROM items WHERE id=?", [$id]);
    if (!$it) redirect('items');
    $ws = rows("SELECT w.* FROM warranties w JOIN item_warranties iw ON iw.warranty_id=w.id WHERE iw.item_id=?", [$id]);
    $svc = rows("SELECT * FROM item_services WHERE item_id=? ORDER BY after_months", [$id]);
    $serials = rows("SELECT s.*, i.doc_no FROM item_serials s LEFT JOIN invoices i ON i.id=s.invoice_id WHERE s.item_id=? ORDER BY s.status='in_stock' DESC, s.id DESC", [$id]);
    $inStock = array_filter($serials, fn($s) => $s['status'] === 'in_stock');
    $log = rows("SELECT l.*, u.username, i.doc_no FROM stock_log l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN invoices i ON i.id=l.invoice_id WHERE l.item_id=? ORDER BY l.id DESC LIMIT 100", [$id]);
    $batches = $it['is_service'] ? [] : rows("SELECT b.*, g.grn_no, s.name sname, DATEDIFF(CURDATE(), b.received_date) age FROM stock_batches b LEFT JOIN grns g ON g.id=b.grn_id LEFT JOIN suppliers s ON s.id=g.supplier_id
        WHERE b.item_id=? ORDER BY b.qty_left > 0 DESC, b.received_date, b.id LIMIT 60", [$id]);
    $openB = array_values(array_filter($batches, fn($b) => $b['qty_left'] > 0));
    $fifoVal = array_sum(array_map(fn($b) => $b['qty_left'] * $b['unit_cost'], $openB));
    $nextCost = $openB ? (float)$openB[0]['unit_cost'] : (float)$it['cost_price'];
    $nextSell = fifo_sell_price($id, (float)$it['selling_price']);
    $serBatch = [];
    foreach (rows("SELECT s.serial_no, CONCAT(b.batch_no, ' @ ', FORMAT(b.unit_cost, 2)) bn FROM item_serials s JOIN stock_batches b ON b.id=s.batch_id WHERE s.item_id=? AND s.status='in_stock'", [$id]) as $r) $serBatch[$r['serial_no']] = $r['bn'];
    $grnHist = rows("SELECT g.id, g.grn_no, g.grn_date, s.name sname, gi.qty, gi.unit_cost FROM grn_items gi JOIN grns g ON g.id=gi.grn_id LEFT JOIN suppliers s ON s.id=g.supplier_id WHERE gi.item_id=? ORDER BY g.grn_date DESC, g.id DESC LIMIT 20", [$id]);
    $unit = unit_short((int)$it['unit_id']);
    $spare = get('from') === 'spare';
    $lvl = alert_level($it);
    $isLow = !$it['is_service'] && $it['is_active'] && (float)$it['stock_qty'] <= $lvl;
    layout_start($it['name'], $spare ? 'spareparts' : 'items', ['back' => $spare ? 'spareparts' : 'items']);
    ?>
    <?php if ($isLow): ?><div class="flash <?= $it['stock_qty'] <= 0 ? 'error' : 'warn' ?>"><?= icon('alert', 16) ?> <b><?= $it['stock_qty'] <= 0 ? 'Out of stock' : 'Low stock' ?></b> — <?= e(qty_unit($it['stock_qty'], $unit)) ?> left, alert qty is <?= e(qty_unit($lvl, $unit)) ?>. <a href="<?= e(url('grn/new')) ?>">Re-order with a GRN</a></div><?php endif; ?>
    <div class="stats">
      <?php if ($it['is_service']): ?>
      <div class="stat blue"><div class="k"><?= icon('wrench', 16) ?> Service item</div><div class="v">No stock</div><div class="s"><?= e(item_type_name((int)$it['type_id'])) ?></div></div>
      <?php else: ?>
      <div class="stat blue"><div class="k"><?= icon('box', 16) ?> In stock</div><div class="v"><?= e(qty_unit($it['stock_qty'], $unit)) ?></div><div class="s"><?= $it['track_serial'] ? count($inStock) . ' serials available' : 'No serial tracking' ?> · alert at <?= e(qty_unit($lvl, $unit)) ?></div></div>
      <?php endif; ?>
      <?php if ($it['is_service']): ?>
      <div class="stat"><div class="k">Selling price</div><div class="v"><?= money($it['selling_price']) ?></div></div>
      <div class="stat"><div class="k">Cost price</div><div class="v"><?= money($it['cost_price']) ?></div></div>
      <div class="stat green"><div class="k">Margin</div><div class="v"><?= money($it['selling_price'] - $it['cost_price']) ?></div></div>
      <?php else: ?>
      <?php $latestB = $batches ? array_reduce($batches, fn($c, $b) => !$c || $b['received_date'] . str_pad($b['id'], 9, '0', STR_PAD_LEFT) > $c['received_date'] . str_pad($c['id'], 9, '0', STR_PAD_LEFT) ? $b : $c) : null; ?>
      <div class="stat"><div class="k">Selling price (FIFO)</div><div class="v"><?= money($nextSell) ?></div><div class="s"><?= $latestB && $latestB['sell_price'] !== null && abs($latestB['sell_price'] - $nextSell) > 0.001 ? 'New stock sells at ' . money($latestB['sell_price'], false) : 'Price of the batch selling now' ?></div></div>
      <div class="stat"><div class="k">Cost price (FIFO)</div><div class="v"><?= money($nextCost) ?></div><div class="s"><?= $latestB && abs($latestB['unit_cost'] - $nextCost) > 0.001 ? 'Latest purchase ' . money($latestB['unit_cost'], false) : 'Cost of the batch selling now' ?></div></div>
      <div class="stat green"><div class="k">Stock value (FIFO)</div><div class="v"><?= money($fifoVal) ?></div><div class="s"><?= count($openB) ?> open batch(es) · margin <?= money($nextSell - $nextCost, false) ?></div></div>
      <?php endif; ?>
    </div>
    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2><?= e($it['item_code']) ?> · <?= e($it['name']) ?></h2>
          <a class="btn sm" href="<?= e(url('items/edit/' . $id)) ?>"><?= icon('edit', 16) ?> Edit</a>
          <?= can_here('delete') ? delete_btn('items/delete/' . $id, 'Delete') : '' ?></div>
          <div class="card-b">
            <p style="margin-top:0"><span class="badge blue"><?= e(item_type_name((int)$it['type_id']) ?: 'No type') ?></span> <span class="badge grey">Unit: <?= e($unit ?: '-') ?></span> <?= !$it['is_active'] ? '<span class="badge grey">Inactive</span>' : '' ?></p>
            <p class="mb0" style="margin-top:0"><?= nl2br(e($it['description'] ?: 'No description')) ?></p>
            <hr>
            <div class="grid g2">
              <div><div class="section-title">Warranties</div>
                <?php foreach ($ws as $w): ?><div><?= e($w['name']) ?> — <b><?= e(period_text((int)$w['period_count'], $w['period_unit'])) ?></b></div><?php endforeach; ?>
                <?= $ws ? '' : '<span class="muted">None</span>' ?></div>
              <div><div class="section-title">Service plan</div>
                <?php foreach ($svc as $s): ?><div><?= e($s['label']) ?> — after <b><?= (int)$s['after_months'] ?> months</b> <?= $s['is_free'] ? '' : '<small>(paid)</small>' ?></div><?php endforeach; ?>
                <?= $svc ? '' : '<span class="muted">None</span>' ?></div>
            </div>
          </div>
        </div>

        <?php if (!$it['is_service']): ?>
        <div class="card"><div class="card-h"><h2>Stock batches (FIFO)</h2><span class="muted"><?= count($openB) ?> open · oldest sells first</span></div>
          <table class="tbl cards fifo-tbl">
            <thead><tr><th>Batch</th><th>Received</th><th class="num">Cost</th><th class="num">Sell price</th><th class="num">In</th><th class="num">Left</th><th class="num">Value</th></tr></thead>
            <tbody><?php $first = true; foreach ($batches as $b): $open = $b['qty_left'] > 0; ?>
              <tr class="<?= $open ? '' : 'used' ?>">
                <td class="t-main"><b><?= e($b['batch_no']) ?></b><?= $open && $first ? ' <span class="badge blue">Next</span>' : '' ?><?= $open ? '' : ' <span class="badge grey">Used</span>' ?>
                  <small><?= e(BATCH_SOURCES[$b['source']] ?? ucfirst($b['source'])) ?><?= $b['grn_no'] ? ' · <a href="' . e(url('grn/view/' . $b['grn_id'])) . '">' . e($b['grn_no']) . '</a>' : '' ?><?= $b['sname'] ? ' · ' . e($b['sname']) : '' ?><?= !$b['grn_no'] && $b['ref'] ? ' · ' . e($b['ref']) : '' ?></small></td>
                <td data-l="Received"><?= fdate($b['received_date']) ?><?= $open ? '<br><small>' . (int)$b['age'] . ' days</small>' : '' ?></td>
                <td data-l="Cost" class="num b"><?= money($b['unit_cost'], false) ?></td>
                <td data-l="Sell price" class="num"><?= $b['sell_price'] !== null ? money($b['sell_price'], false) : '<span class="muted">' . money($it['selling_price'], false) . '</span>' ?></td>
                <td data-l="In" class="num"><?= (float)$b['qty_in'] ?></td>
                <td data-l="Left" class="num b <?= $open ? 'text-green' : '' ?>"><?= (float)$b['qty_left'] ?></td>
                <td data-l="Value" class="num"><?= money($b['qty_left'] * $b['unit_cost'], false) ?></td></tr>
            <?php if ($open) $first = false; endforeach; ?></tbody>
            <?php if ($openB): ?><tfoot><tr><td colspan="5" class="num b">On hand</td><td class="num b"><?= (float)array_sum(array_column($openB, 'qty_left')) ?></td><td class="num b"><?= money($fifoVal, false) ?></td></tr></tfoot><?php endif; ?>
          </table>
          <?= $batches ? '' : '<div class="empty">No batches yet — receive stock with a GRN or Stock in.</div>' ?>
          <?php if ($openB && abs(array_sum(array_column($openB, 'qty_left')) - (float)$it['stock_qty']) > 0.001): ?><div class="card-b"><small class="text-amber">Stock count (<?= (float)$it['stock_qty'] ?>) differs from the batches — stock sold below zero takes its cost from the next batch received.</small></div><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="card"><div class="card-h"><h2>Inventory log</h2><a class="btn sm ghost" href="<?= e(url('stock?item=' . $id . '&from=2000-01-01')) ?>">Full details</a></div>
          <table class="tbl cards">
            <thead><tr><th>Date</th><th>Type</th><th class="num">Qty</th><th class="num">Balance</th><th>Serials / Remark</th><th>By</th></tr></thead>
            <tbody>
            <?php foreach ($log as $l): ?>
              <tr>
                <td data-l="Date" class="nowrap"><?= fdatetime($l['created_at']) ?></td>
                <td data-l="Type"><span class="badge <?= $l['qty'] >= 0 ? 'green' : 'red' ?>"><?= e(ucwords(str_replace('_', ' ', $l['log_type']))) ?></span></td>
                <td data-l="Qty" class="num b <?= $l['qty'] >= 0 ? 'text-green' : 'text-red' ?>"><?= ($l['qty'] > 0 ? '+' : '') . (float)$l['qty'] ?></td>
                <td data-l="Balance" class="num"><?= (float)$l['balance_after'] ?></td>
                <td data-l="Details"><?= e($l['remark']) ?><?= $l['doc_no'] ? ' <a href="' . e(url('invoices/view/' . $l['invoice_id'])) . '">' . e($l['doc_no']) . '</a>' : '' ?><?= $l['grn_id'] ? ' <a href="' . e(url('grn/view/' . $l['grn_id'])) . '">GRN</a>' : '' ?><?= $l['unit_cost'] !== null ? ' <small>@ ' . money($l['unit_cost'], false) . '</small>' : '' ?><?= $l['serials'] ? '<br><small>' . e($l['serials']) . '</small>' : '' ?></td>
                <td data-l="By"><?= e($l['username']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?= $log ? '' : '<div class="empty">No stock movement yet.</div>' ?>
        </div>
      </div>

      <div>
        <?php if (!$it['is_service']): ?>
        <a class="btn primary block" style="margin-bottom:14px" href="<?= e(url('grn/new?item=' . $id)) ?>"><?= icon('in', 16) ?> Receive stock (GRN)</a>
        <?php if ($grnHist): ?>
        <div class="card"><div class="card-h"><h2>Purchases (GRN)</h2></div><ul class="list">
          <?php foreach ($grnHist as $g): ?><li><div class="grow"><b><a href="<?= e(url('grn/view/' . $g['id'])) ?>"><?= e($g['grn_no']) ?></a> · <?= e($g['sname']) ?></b><small><?= fdate($g['grn_date']) ?> · <?= e(qty_unit($g['qty'], $unit)) ?> @ <?= money($g['unit_cost'], false) ?></small></div></li><?php endforeach; ?>
        </ul></div>
        <?php endif; ?>
        <form class="card" method="post" action="<?= e(url('items/stock/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>Stock in / out</h2></div>
          <div class="card-b">
            <div class="field"><label>Movement</label><select name="type" id="mv">
              <option value="in">Stock in (+)</option><option value="out">Stock out (−)</option><?php if (!$it['track_serial']): ?><option value="adjust">Set stock count</option><?php endif; ?></select></div>
            <?php if ($it['track_serial']): ?>
              <div class="field" data-show-when="mv:in"><label>New serial numbers (one per line)</label><textarea name="serials_in" rows="4"></textarea><div class="hint">Qty is counted from the serials.</div></div>
              <div class="field" data-show-when="mv:out"><label>Select serials to remove</label>
                <div class="serial-box"><?php foreach ($inStock as $s): ?><label><input type="checkbox" name="serials_out[]" value="<?= e($s['serial_no']) ?>" data-batch="<?= e((string)($serBatch[$s['serial_no']] ?? '')) ?>"> <?= e($s['serial_no']) ?><?= isset($serBatch[$s['serial_no']]) ? ' <small class="muted">' . e($serBatch[$s['serial_no']]) . '</small>' : '' ?></label><?php endforeach; ?><?= $inStock ? '' : '<span class="muted">No serials in stock</span>' ?></div></div>
            <?php else: ?>
              <div class="field"><label>Qty</label><input type="number" step="1" name="qty" min="0" required></div>
            <?php endif; ?>
            <div class="grid g2" data-show-when="mv:in">
              <div class="field"><label>Unit cost (this batch)</label><input type="number" step="0.01" min="0" name="unit_cost" placeholder="<?= e((float)$it['cost_price']) ?>" inputmode="decimal"></div>
              <div class="field"><label>New selling price <span class="opt">(optional)</span></label><input type="number" step="0.01" min="0" name="sell_price" placeholder="no change" inputmode="decimal"></div>
            </div>
            <div class="fifo-preview" id="fifo-prev" data-batches="<?= e(json_encode(array_map(fn($b) => ['n' => $b['batch_no'], 'q' => (float)$b['qty_left'], 'c' => (float)$b['unit_cost']], $openB))) ?>" data-stock="<?= (float)$it['stock_qty'] ?>" data-serial="<?= (int)$it['track_serial'] ?>"></div>
            <div class="field"><label>Remark</label><input type="text" name="remark" placeholder="e.g. GRN 123 / damaged"></div>
            <button class="btn primary block">Save movement</button>
          </div>
        </form>
        <?php endif; ?>

        <?php if ($it['track_serial']): ?>
        <div class="card"><div class="card-h"><h2>Serial numbers (<?= count($serials) ?>)</h2></div>
          <ul class="list">
          <?php foreach ($serials as $s): ?>
            <li><div class="grow"><b><?= e($s['serial_no']) ?></b><small><?= $s['doc_no'] ? 'Invoice <a href="' . e(url('invoices/view/' . $s['invoice_id'])) . '">' . e($s['doc_no']) . '</a>' : fdate($s['created_at']) ?></small></div>
              <?= status_badge($s['status']) ?>
              <?php if ($s['status'] === 'in_stock'): ?><form method="post" class="inline" action="<?= e(url('items/serial-delete/' . $s['id'])) ?>" data-confirm="Remove serial <?= e($s['serial_no']) ?> from stock?"><?= csrf_field() ?><button class="btn sm ghost danger"><?= icon('trash', 15) ?></button></form><?php endif; ?></li>
          <?php endforeach; ?>
          </ul>
          <?= $serials ? '' : '<div class="empty">No serial numbers.</div>' ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
    layout_end('items');
    return;
}

/* ---------------- list ---------------- */
$s = get('s');
$f = get('f');
$where = ['1=1']; $p = [];
if ($s !== '') { $where[] = '(i.item_code LIKE ? OR i.name LIKE ? OR i.id IN (SELECT item_id FROM item_serials WHERE serial_no LIKE ?))'; array_push($p, "%$s%", "%$s%", "%$s%"); }
$tf = (int)get('type');
if ($tf) { $where[] = 'i.type_id=?'; $p[] = $tf; }
if ($f === 'low') $where[] = low_stock_where('i');
elseif ($f === 'inactive') $where[] = 'i.is_active=0';
else $where[] = 'i.is_active=1';
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM items i WHERE $w", $p));
$list = rows("SELECT i.*, t.name tname, u.short_name ushort, (SELECT GROUP_CONCAT(w.name SEPARATOR ', ') FROM item_warranties iw JOIN warranties w ON w.id=iw.warranty_id WHERE iw.item_id=i.id) wnames,
  (SELECT COUNT(*) FROM item_services s WHERE s.item_id=i.id) svc FROM items i LEFT JOIN item_types t ON t.id=i.type_id LEFT JOIN units u ON u.id=i.unit_id WHERE $w ORDER BY i.name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$listB = fifo_open_batches(array_column($list, 'id'));
$qsT = function (int $t) use ($s, $f) { return url('items?' . http_build_query(array_filter(['type' => $t ?: null, 's' => $s ?: null, 'f' => $f ?: null]))); };
layout_start('Items & Stock', 'items');
?>
<div class="chips" style="margin-bottom:10px">
  <a href="<?= e($qsT(0)) ?>" class="<?= !$tf ? 'on' : '' ?>">All items</a>
  <?php foreach (item_types() as $t): ?><a href="<?= e($qsT((int)$t['id'])) ?>" class="<?= $tf === (int)$t['id'] ? 'on' : '' ?>"><?= e($t['name']) ?></a><?php endforeach; ?>
  <?php if (is_admin()): ?><a href="<?= e(url('items/types')) ?>"><?= icon('settings', 14) ?> Types &amp; units</a><?php endif; ?>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1">
      <?php if ($tf): ?><input type="hidden" name="type" value="<?= $tf ?>"><?php endif; ?>
      <div class="field grow"><input type="search" name="s" placeholder="Search code, name or serial no" value="<?= e($s) ?>"></div>
      <div class="field" style="flex:0 1 150px"><select name="f" data-autosubmit><option value="">Active items</option><option value="low" <?= $f === 'low' ? 'selected' : '' ?>>Low stock (alert qty)</option><option value="inactive" <?= $f === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
      <button class="btn"><?= icon('search', 16) ?></button>
    </form>
    <a class="btn primary" href="<?= e(url('items/add' . ($tf ? '?type=' . $tf : ''))) ?>"><?= icon('plus', 16) ?> New item</a>
  </div>
  <table class="tbl cards">
    <thead><tr><th>Item</th><th>Type</th><th class="num">Cost (FIFO)</th><th class="num">Selling</th><th class="num">Stock</th><th>Warranty</th><th>Services</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('items/view/' . $r['id'])) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['item_code']) ?></small>
          <?php $lb = $listB[(int)$r['id']] ?? []; if (count($lb) > 1): ?><div class="batch-chips"><?php foreach ($lb as $k => $b): ?><span class="<?= $k ? '' : 'next' ?>" title="<?= e($b['batch_no']) ?> · received <?= e(fdate($b['received_date'])) ?>"><?= (float)$b['qty_left'] ?> @ <?= money($b['unit_cost'], false) ?></span><?php endforeach; ?></div><?php endif; ?></td>
        <td data-l="Type"><small><?= e($r['tname'] ?: '-') ?></small></td>
        <td data-l="Cost (FIFO)" class="num"><?= money($r['cost_price'], false) ?><?= count($lb) > 1 ? '<br><small class="muted">' . count($lb) . ' batches</small>' : '' ?></td>
        <td data-l="Selling" class="num b"><?= money($r['selling_price'], false) ?></td>
        <td data-l="Stock" class="num"><?= stock_badge($r) ?></td>
        <td data-l="Warranty"><small><?= e($r['wnames'] ?: '-') ?></small></td>
        <td data-l="Services"><?= $r['svc'] ? (int)$r['svc'] . ' visits' : '-' ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('items/view/' . $r['id'])) ?>"><?= icon('eye', 16) ?> Open</a> <a class="btn sm ghost" href="<?= e(url('items/edit/' . $r['id'])) ?>"><?= icon('edit', 16) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('box', 34) . 'No items found.</div>' ?>
</div>
<?php layout_end('items');
