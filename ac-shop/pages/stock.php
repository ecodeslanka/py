<?php
/* Inventory log — every stock movement with its source document (GRN / supplier, invoice / customer), cost and running balance */
$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));
$type = get('type');
$itype = (int)get('itype');
$item = (int)get('item');
$s = get('s');
$where = ['DATE(l.created_at) BETWEEN ? AND ?']; $p = [$from, $to];
if ($type === 'in_all') $where[] = 'l.qty > 0';
elseif ($type === 'out_all') $where[] = 'l.qty < 0';
elseif ($type !== '') { $where[] = 'l.log_type=?'; $p[] = $type; }
if ($itype) { $where[] = 'it.type_id=?'; $p[] = $itype; }
if ($item) { $where[] = 'l.item_id=?'; $p[] = $item; }
if ($s !== '') { $where[] = '(it.name LIKE ? OR it.item_code LIKE ? OR l.serials LIKE ? OR l.remark LIKE ? OR g.grn_no LIKE ? OR i.doc_no LIKE ? OR sp.name LIKE ? OR c.name LIKE ?)'; array_push($p, ...array_fill(0, 8, "%$s%")); }
$w = implode(' AND ', $where);
$joins = "FROM stock_log l JOIN items it ON it.id=l.item_id LEFT JOIN users u ON u.id=l.user_id LEFT JOIN invoices i ON i.id=l.invoice_id LEFT JOIN customers c ON c.id=i.customer_id
          LEFT JOIN grns g ON g.id=l.grn_id LEFT JOIN suppliers sp ON sp.id=g.supplier_id";
$pg = paginate((int)val("SELECT COUNT(*) $joins WHERE $w", $p), 40);
$list = rows("SELECT l.*, it.name, it.item_code, it.unit_id, it.type_id, u.username, i.doc_no, c.name cname, g.grn_no, g.supplier_ref, sp.name sname, sp.id sid
    $joins WHERE $w ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$sum = row("SELECT COALESCE(SUM(CASE WHEN l.qty>0 THEN l.qty END),0) qin, COALESCE(SUM(CASE WHEN l.qty<0 THEN -l.qty END),0) qout,
    COALESCE(SUM(CASE WHEN l.qty>0 THEN l.qty*COALESCE(l.unit_cost,0) END),0) vin, COALESCE(SUM(CASE WHEN l.qty<0 THEN -l.qty*COALESCE(l.unit_cost,0) END),0) vout, COUNT(*) n $joins WHERE $w", $p);
$types = ['opening' => 'Opening', 'grn' => 'GRN (purchase)', 'grn_reverse' => 'GRN reversed', 'in' => 'Stock in', 'out' => 'Stock out', 'sale' => 'Sale', 'sale_reverse' => 'Sale reversed', 'adjust' => 'Adjustment'];
$itemRow = $item ? row("SELECT id, name, stock_qty, unit_id FROM items WHERE id=?", [$item]) : null;
$qs = $_GET; unset($qs['route'], $qs['page']);
layout_start('Inventory Log', 'stock');
?>
<div class="chips" style="margin-bottom:12px">
  <?php foreach (['' => 'All movements', 'in_all' => 'Stock in', 'out_all' => 'Stock out', 'grn' => 'GRN', 'sale' => 'Sales', 'adjust' => 'Adjustments'] as $k => $v): ?>
    <a href="<?= e(url('stock?' . http_build_query(array_merge($qs, ['type' => $k])))) ?>" class="<?= $type === (string)$k ? 'on' : '' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>
<div class="stats">
  <div class="stat"><small>Movements</small><b><?= (int)$sum['n'] ?></b></div>
  <div class="stat"><small>Qty in</small><b class="text-green">+<?= (float)$sum['qin'] ?></b></div>
  <div class="stat"><small>Qty out</small><b>-<?= (float)$sum['qout'] ?></b></div>
  <div class="stat"><small>Value in / out (cost)</small><b><?= money($sum['vin'], false) ?> / <?= money($sum['vout'], false) ?></b></div>
</div>
<div class="card">
  <div class="card-h"><h2><?= $itemRow ? e($itemRow['name']) . ' — in stock ' . e(qty_unit($itemRow['stock_qty'], unit_short((int)$itemRow['unit_id']))) : 'Stock movements' ?></h2>
    <?php if ($itemRow): ?><a class="btn sm ghost" href="<?= e(url('stock?' . http_build_query(array_diff_key($qs, ['item' => 1])))) ?>">All items</a><?php endif; ?></div>
  <form class="filters card-b">
    <?php if ($item): ?><input type="hidden" name="item" value="<?= $item ?>"><?php endif; ?>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field"><label>Movement</label><select name="type"><option value="">All</option><option value="in_all" <?= $type === 'in_all' ? 'selected' : '' ?>>All stock in</option><option value="out_all" <?= $type === 'out_all' ? 'selected' : '' ?>>All stock out</option><?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Item type</label><select name="itype"><?= options(array_filter(item_types(), fn($t) => !$t['is_service']), $itype, 'id', 'name', 'All types') ?></select></div>
    <div class="field grow"><label>Search</label><input type="search" name="s" value="<?= e($s) ?>" placeholder="Item, serial, GRN, invoice, supplier, customer"></div>
    <button class="btn primary"><?= icon('search', 16) ?> Filter</button>
  </form>
  <table class="tbl cards">
    <thead><tr><th>Item</th><th>Date</th><th>Type</th><th class="num">Qty</th><th class="num">Unit cost</th><th class="num">Balance</th><th>Source / details</th><th>By</th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): $u = unit_short((int)$l['unit_id']); ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('items/view/' . $l['item_id'])) ?>"><b><?= e($l['name']) ?></b></a><small><?= e($l['item_code']) ?> · <?= e(item_type_name((int)$l['type_id'])) ?> · <a href="<?= e(url('stock?' . http_build_query(array_merge($qs, ['item' => $l['item_id']])))) ?>">history</a></small></td>
        <td data-l="Date" class="nowrap"><?= fdatetime($l['created_at']) ?></td>
        <td data-l="Type"><span class="badge <?= $l['qty'] >= 0 ? 'green' : 'red' ?>"><?= e($types[$l['log_type']] ?? $l['log_type']) ?></span></td>
        <td data-l="Qty" class="num b"><?= ($l['qty'] > 0 ? '+' : '') . e(qty_unit($l['qty'], $u)) ?></td>
        <td data-l="Unit cost" class="num"><?= $l['unit_cost'] !== null ? money($l['unit_cost'], false) : '-' ?></td>
        <td data-l="Balance" class="num"><?= e(qty_unit($l['balance_after'], $u)) ?></td>
        <td data-l="Details">
          <?php if ($l['grn_id']): ?><a href="<?= e(url('grn/view/' . $l['grn_id'])) ?>"><b><?= e($l['grn_no']) ?></b></a> · <a href="<?= e(url('suppliers/view/' . $l['sid'])) ?>"><?= e($l['sname']) ?></a><?= $l['supplier_ref'] ? ' <small>ref ' . e($l['supplier_ref']) . '</small>' : '' ?>
          <?php elseif ($l['invoice_id'] && $l['doc_no']): ?><a href="<?= e(url('invoices/view/' . $l['invoice_id'])) ?>"><b><?= e($l['doc_no']) ?></b></a> · <?= e($l['cname'] ?: 'Walk-in') ?>
          <?php else: ?><?= e($l['remark']) ?><?php endif; ?>
          <?= ($l['grn_id'] || $l['doc_no']) && $l['remark'] && !str_contains((string)$l['remark'], (string)($l['grn_no'] ?: $l['doc_no'])) ? '<br><small>' . e($l['remark']) . '</small>' : '' ?>
          <?= $l['serials'] ? '<br><small>S/N: ' . e($l['serials']) . '</small>' : '' ?></td>
        <td data-l="By"><?= e($l['username']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">No inventory movement for this filter.</div>' ?>
</div>
<?php layout_end('stock');
