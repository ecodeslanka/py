<?php
require_admin();
$units = ['days' => 'Days', 'weeks' => 'Weeks', 'months' => 'Months', 'years' => 'Years'];

if ($action === 'delete' && is_post()) {
    check_csrf();
    q("DELETE FROM warranties WHERE id=?", [$id]);
    q("DELETE FROM item_warranties WHERE warranty_id=?", [$id]);
    flash('success', 'Warranty deleted.');
    redirect('warranties');
}

$edit = ($action === 'edit') ? row("SELECT * FROM warranties WHERE id=?", [$id]) : null;
if (is_post()) {
    check_csrf();
    $d = [post('name'), post('description'), array_key_exists(post('period_unit'), $units) ? post('period_unit') : 'months', max(1, (int)post('period_count'))];
    if ($d[0] === '') flash('error', 'Warranty name is required.');
    elseif ($edit) { q("UPDATE warranties SET name=?, description=?, period_unit=?, period_count=? WHERE id=?", [...$d, $id]); flash('success', 'Warranty updated.'); }
    else { q("INSERT INTO warranties (name, description, period_unit, period_count) VALUES (?,?,?,?)", $d); flash('success', 'Warranty created.'); }
    redirect('warranties');
}

$list = rows("SELECT w.*, (SELECT COUNT(*) FROM item_warranties iw WHERE iw.warranty_id=w.id) items FROM warranties w ORDER BY w.name");
$w = $edit ?: ['name' => '', 'description' => '', 'period_unit' => 'years', 'period_count' => 1];
layout_start('Warranty Types', 'warranties');
?>
<div class="grid split">
  <div class="card">
    <div class="card-h"><h2>Warranties (<?= count($list) ?>)</h2></div>
    <?php if (!$list): ?><div class="empty"><?= icon('shield', 34) ?>No warranty types yet. Create one using the form.</div><?php else: ?>
    <table class="tbl cards">
      <thead><tr><th>Warranty</th><th>Period</th><th>Items</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr>
          <td class="t-main"><b><?= e($r['name']) ?></b><small><?= e($r['description']) ?></small></td>
          <td data-l="Period"><span class="badge blue"><?= e(period_text((int)$r['period_count'], $r['period_unit'])) ?></span></td>
          <td data-l="Used by items"><?= (int)$r['items'] ?></td>
          <td class="acts"><a class="btn sm" href="<?= e(url('warranties/edit/' . $r['id'])) ?>"><?= icon('edit', 16) ?> Edit</a> <?= delete_btn('warranties/delete/' . $r['id']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
  <form class="card" method="post" action="<?= e(url($edit ? 'warranties/edit/' . $id : 'warranties/add')) ?>"><?= csrf_field() ?>
    <div class="card-h"><h2><?= $edit ? 'Edit warranty' : 'Create warranty' ?></h2><?php if ($edit): ?><a class="btn sm ghost" href="<?= e(url('warranties')) ?>">Cancel</a><?php endif; ?></div>
    <div class="card-b">
      <div class="field"><label>Warranty name *</label><input type="text" name="name" required placeholder="e.g. Compressor warranty" value="<?= e($w['name']) ?>"></div>
      <div class="field"><label>Description</label><textarea name="description" rows="3"><?= e($w['description']) ?></textarea></div>
      <div class="grid g2">
        <div class="field"><label>Period count</label><input type="number" name="period_count" min="1" required value="<?= (int)$w['period_count'] ?>"></div>
        <div class="field"><label>Period type</label><select name="period_unit"><?php foreach ($units as $k => $v): ?><option value="<?= $k ?>" <?= $w['period_unit'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      </div>
      <button class="btn primary block"><?= $edit ? 'Update' : 'Create' ?> warranty</button>
    </div>
  </form>
</div>
<?php layout_end('warranties');
