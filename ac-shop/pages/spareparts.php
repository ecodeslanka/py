<?php
/* Spare Parts section — the same items / stock / GRN / inventory log, filtered to item types
   flagged "Show in the Spare Parts section". Items are created with the normal item form. */
$types = array_values(array_filter(item_types(), fn($t) => !empty($t['is_spare'])));
$ids = array_map(fn($t) => (int)$t['id'], $types);

/* save alert qtys from the "Set alert qty" mode */
if ($action === 'levels' && is_post()) {
    check_csrf();
    $n = 0;
    foreach ((array)($_POST['lvl'] ?? []) as $iid => $v) {
        $v = trim((string)$v);
        q("UPDATE items SET reorder_level=? WHERE id=? AND is_service=0", [$v === '' ? null : max(0, num($v)), (int)$iid]);
        $n++;
    }
    flash('success', "Alert qty saved for $n spare part(s).");
    redirect('spareparts' . (get('f') ? '?f=' . urlencode(get('f')) : ''));
}

layout_start('Spare Parts', 'spareparts');
if (!$ids) { ?>
  <div class="card"><div class="empty"><?= icon('tool', 34) ?>No item type is shown in the Spare Parts section yet.<br>
    <?= is_admin() ? '<a class="btn primary" style="margin-top:10px" href="' . e(url('items/types')) . '">Open Item Types</a> and tick <b>Show in the Spare Parts section</b>.' : 'Ask an admin to set it up in Item Types.' ?></div></div>
<?php layout_end('spareparts'); return; }

$in = implode(',', $ids);
$s = get('s');
$f = get('f');
$tf = (int)get('type');
$edit = get('mode') === 'levels';
$where = ["i.type_id IN ($in)"]; $p = [];
if ($tf && in_array($tf, $ids, true)) { $where[] = 'i.type_id=?'; $p[] = $tf; }
if ($s !== '') { $where[] = '(i.item_code LIKE ? OR i.name LIKE ?)'; array_push($p, "%$s%", "%$s%"); }
if ($f === 'low') $where[] = low_stock_where('i');
elseif ($f === 'out') $where[] = 'i.is_active=1 AND i.stock_qty <= 0';
elseif ($f === 'inactive') $where[] = 'i.is_active=0';
else $where[] = 'i.is_active=1';
$w = implode(' AND ', $where);

$st = row("SELECT COUNT(*) n, COALESCE(SUM((SELECT COALESCE(SUM(b.qty_left*b.unit_cost),0) FROM stock_batches b WHERE b.item_id=i.id AND b.qty_left>0)),0) cv, COALESCE(SUM(GREATEST(stock_qty,0)*selling_price),0) sv,
    SUM(stock_qty<=0) outq FROM items i WHERE i.is_active=1 AND i.type_id IN ($in)");
$lowN = (int)val("SELECT COUNT(*) FROM items i WHERE i.type_id IN ($in) AND " . low_stock_where('i'));
$pg = paginate((int)val("SELECT COUNT(*) FROM items i WHERE $w", $p), $edit ? 200 : 30);
$list = rows("SELECT i.*, t.name tname, u.short_name ushort,
    (SELECT MAX(g.grn_date) FROM grn_items gi JOIN grns g ON g.id=gi.grn_id WHERE gi.item_id=i.id) last_grn,
    (SELECT COALESCE(SUM(ii.qty),0) FROM invoice_items ii JOIN invoices x ON x.id=ii.invoice_id WHERE ii.item_id=i.id AND x.doc_type='invoice' AND x.doc_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) sold30
    FROM items i LEFT JOIN item_types t ON t.id=i.type_id LEFT JOIN units u ON u.id=i.unit_id
    WHERE $w ORDER BY (i.stock_qty <= COALESCE(i.reorder_level, " . low_stock_default() . ")) DESC, i.name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$qs = fn(array $x) => url('spareparts?' . http_build_query(array_filter(array_merge(['type' => $tf ?: null, 's' => $s ?: null, 'f' => $f ?: null], $x))));
?>
<div class="stats">
  <a class="stat blue" href="<?= e($qs(['f' => null])) ?>"><div class="k"><?= icon('tool', 16) ?> Spare parts</div><div class="v"><?= (int)$st['n'] ?></div><div class="s"><?= e(implode(', ', array_column($types, 'name'))) ?></div></a>
  <?php if (is_admin()): ?><div class="stat green"><div class="k"><?= icon('money', 16) ?> Stock value (cost)</div><div class="v"><?= money($st['cv']) ?></div><div class="s">selling value <?= money($st['sv'], false) ?></div></div><?php endif; ?>
  <a class="stat amber" href="<?= e($qs(['f' => 'low'])) ?>"><div class="k"><?= icon('alert', 16) ?> Low stock</div><div class="v"><?= $lowN ?></div><div class="s">at or below alert qty</div></a>
  <a class="stat red" href="<?= e($qs(['f' => 'out'])) ?>"><div class="k"><?= icon('box', 16) ?> Out of stock</div><div class="v"><?= (int)$st['outq'] ?></div><div class="s">tap to see them</div></a>
</div>

<div class="chips" style="margin-bottom:10px">
  <a href="<?= e($qs(['type' => null])) ?>" class="<?= !$tf ? 'on' : '' ?>">All spare parts</a>
  <?php if (count($types) > 1) foreach ($types as $t): ?><a href="<?= e($qs(['type' => (int)$t['id']])) ?>" class="<?= $tf === (int)$t['id'] ? 'on' : '' ?>"><?= e($t['name']) ?></a><?php endforeach; ?>
  <a href="<?= e($qs(['f' => $f === 'low' ? null : 'low'])) ?>" class="<?= $f === 'low' ? 'on' : '' ?>">⚠ Low stock (<?= $lowN ?>)</a>
  <a href="<?= e(url('stock')) ?>"><?= icon('layers', 14) ?> Inventory log</a>
  <a href="<?= e(url('reports/low')) ?>"><?= icon('chart', 14) ?> Re-order report</a>
</div>

<div class="card">
  <div class="card-h sp-head">
    <form class="filters" style="flex:1">
      <?php if ($tf): ?><input type="hidden" name="type" value="<?= $tf ?>"><?php endif; ?>
      <div class="field grow"><input type="search" name="s" placeholder="Search spare part code or name" value="<?= e($s) ?>"></div>
      <div class="field" style="flex:0 1 150px"><select name="f" data-autosubmit><option value="">Active</option><option value="low" <?= $f === 'low' ? 'selected' : '' ?>>Low stock</option><option value="out" <?= $f === 'out' ? 'selected' : '' ?>>Out of stock</option><option value="inactive" <?= $f === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
      <button class="btn"><?= icon('search', 16) ?></button>
    </form>
    <?php if ($edit): ?><a class="btn ghost" href="<?= e($qs(['mode' => null])) ?>">Cancel</a>
    <?php else: ?><a class="btn" href="<?= e($qs(['mode' => 'levels'])) ?>"><?= icon('alert', 16) ?> Set alert qty</a><?php endif; ?>
    <a class="btn" href="<?= e(url('grn/new')) ?>"><?= icon('inbox', 16) ?> New GRN</a>
    <a class="btn primary" href="<?= e(url('items/add?from=spare' . ($tf ? '&type=' . $tf : ''))) ?>"><?= icon('plus', 16) ?> New spare part</a>
  </div>
  <?php if ($edit): ?><form method="post" action="<?= e(url('spareparts/levels') . ($f ? '?f=' . urlencode($f) : '')) ?>"><?= csrf_field() ?>
    <div class="flash info" style="margin:0 14px 10px"><?= icon('alert', 16) ?> Enter the stock qty at which you want an alert. Leave blank to use the shop default (<?= (float)low_stock_default() ?>).</div><?php endif; ?>
  <table class="tbl cards">
    <thead><tr><th>Spare part</th><th>Type</th><th class="num">Cost</th><th class="num">Selling</th><th class="num">Stock</th><th class="num">Alert qty</th><th class="num">Sold 30d</th><th>Last GRN</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): $lvl = alert_level($r); ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('items/view/' . $r['id'] . '?from=spare')) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['item_code']) ?></small></td>
        <td data-l="Type"><small><?= e($r['tname']) ?></small></td>
        <td data-l="Cost" class="num"><?= money($r['cost_price'], false) ?></td>
        <td data-l="Selling" class="num b"><?= money($r['selling_price'], false) ?></td>
        <td data-l="Stock" class="num"><?= stock_badge($r) ?></td>
        <td data-l="Alert qty" class="num"><?php if ($edit): ?><input type="number" step="0.01" min="0" name="lvl[<?= (int)$r['id'] ?>]" value="<?= e($r['reorder_level'] ?? '') ?>" placeholder="<?= (float)low_stock_default() ?>" style="width:90px;text-align:right" inputmode="decimal">
          <?php else: ?><?= e(qty_unit($lvl, $r['ushort'])) ?><?= $r['reorder_level'] === null ? ' <small class="muted">(default)</small>' : '' ?><?php endif; ?></td>
        <td data-l="Sold 30d" class="num"><?= (float)$r['sold30'] ?: '-' ?></td>
        <td data-l="Last GRN"><small><?= $r['last_grn'] ? fdate($r['last_grn']) : '-' ?></small></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('items/view/' . $r['id'] . '?from=spare')) ?>"><?= icon('eye', 16) ?> Open</a> <a class="btn sm ghost" href="<?= e(url('items/edit/' . $r['id'] . '?from=spare')) ?>"><?= icon('edit', 16) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($edit): ?><div class="card-b" style="text-align:right"><button class="btn primary"><?= icon('check', 16) ?> Save alert qty</button></div></form><?php endif; ?>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('tool', 34) . ($f === 'low' ? 'No low-stock spare parts. 👍' : 'No spare parts found.') . '</div>' ?>
</div>
<?php layout_end('spareparts');
