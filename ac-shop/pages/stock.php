<?php
$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));
$type = get('type');
$s = get('s');
$where = ['DATE(l.created_at) BETWEEN ? AND ?']; $p = [$from, $to];
if ($type !== '') { $where[] = 'l.log_type=?'; $p[] = $type; }
if ($s !== '') { $where[] = '(it.name LIKE ? OR it.item_code LIKE ? OR l.serials LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM stock_log l JOIN items it ON it.id=l.item_id WHERE $w", $p), 40);
$list = rows("SELECT l.*, it.name, it.item_code, u.username, i.doc_no FROM stock_log l JOIN items it ON it.id=l.item_id LEFT JOIN users u ON u.id=l.user_id LEFT JOIN invoices i ON i.id=l.invoice_id WHERE $w ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$types = ['opening' => 'Opening', 'in' => 'Stock in', 'out' => 'Stock out', 'sale' => 'Sale', 'sale_reverse' => 'Sale reversed', 'adjust' => 'Adjustment'];
layout_start('Inventory Log', 'stock');
?>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1">
      <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
      <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
      <div class="field"><label>Type</label><select name="type"><option value="">All</option><?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div class="field grow"><label>Item / serial</label><input type="search" name="s" value="<?= e($s) ?>"></div>
      <button class="btn primary">Filter</button>
    </form>
  </div>
  <table class="tbl cards">
    <thead><tr><th>Item</th><th>Date</th><th>Type</th><th class="num">Qty</th><th class="num">Balance</th><th>Details</th><th>By</th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): ?>
      <tr>
        <td class="t-main"><a href="<?= e(url('items/view/' . $l['item_id'])) ?>"><b><?= e($l['name']) ?></b></a><small><?= e($l['item_code']) ?></small></td>
        <td data-l="Date" class="nowrap"><?= fdatetime($l['created_at']) ?></td>
        <td data-l="Type"><span class="badge <?= $l['qty'] >= 0 ? 'green' : 'red' ?>"><?= e($types[$l['log_type']] ?? $l['log_type']) ?></span></td>
        <td data-l="Qty" class="num b"><?= ($l['qty'] > 0 ? '+' : '') . (float)$l['qty'] ?></td>
        <td data-l="Balance" class="num"><?= (float)$l['balance_after'] ?></td>
        <td data-l="Details"><?= e($l['remark']) ?><?= $l['doc_no'] ? ' <a href="' . e(url('invoices/view/' . $l['invoice_id'])) . '">' . e($l['doc_no']) . '</a>' : '' ?><?= $l['serials'] ? '<br><small>' . e($l['serials']) . '</small>' : '' ?></td>
        <td data-l="By"><?= e($l['username']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= $list ? pager_links($pg) : '<div class="empty">No inventory movement in this period.</div>' ?>
</div>
<?php layout_end('stock');
