<?php
/* Generic add / edit / delete / reorder for the lists defined in inc/entities.php */
require __DIR__ . '/inc/bootstrap.php';

$t = $_GET['t'] ?? '';
if (!isset($ENTITIES[$t])) go('index.php');
$en = $ENTITIES[$t];
$table = $en['table'];
$hasActive = empty($en['no_active']);
$self = 'manage.php?t=' . urlencode($t);
$where = ''; $wp = [];
if (!empty($en['grp'])) { $where = ' WHERE grp = ?'; $wp = [$en['grp']]; }

function find_item($table, $id, $en) {
    $r = row("SELECT * FROM $table WHERE id = ?", [(int)$id]);
    if ($r && !empty($en['grp']) && $r['grp'] !== $en['grp']) return null;
    return $r;
}

if (post_guard()) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'reorder') {
        foreach ((array)($_POST['order'] ?? []) as $i => $rid) if (find_item($table, $rid, $en)) q("UPDATE $table SET sort = ? WHERE id = ?", [$i + 1, (int)$rid]);
        header('Content-Type: application/json'); echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'toggle' && $hasActive && ($it = find_item($table, $id, $en))) {
        q("UPDATE $table SET active = 1 - active WHERE id = ?", [$id]);
        flash($en['single'] . ($it['active'] ? ' hidden.' : ' is now visible.'));
        go($self);
    }
    if ($action === 'delete' || $action === 'bulk_delete') {
        $ids = $action === 'delete' ? [$id] : array_map('intval', (array)($_POST['ids'] ?? []));
        $n = 0;
        foreach ($ids as $did) if ($it = find_item($table, $did, $en)) {
            q("DELETE FROM $table WHERE id = ?", [$did]); $n++;
            if (!empty($it['image'])) delete_upload($it['image']);
            if ($table === 'categories') q('UPDATE projects SET category_id = NULL WHERE category_id = ?', [$did]);
        }
        flash($n . ' item' . ($n === 1 ? '' : 's') . ' deleted.');
        go($self);
    }
    if ($action === 'save') {
        $old = $id ? find_item($table, $id, $en) : null;
        if ($id && !$old) go($self);
        $data = []; $errors = [];
        foreach ($en['fields'] as $col => $def) {
            [$v, $err] = field_value($col, $def, $old[$col] ?? '');
            if ($err) $errors[] = $err;
            if (!empty($def['required']) && $v === '') $errors[] = $def[0] . ' is required.';
            $data[$col] = $v;
        }
        if ($hasActive) $data['active'] = ($_POST['f']['active'] ?? '1') === '1' ? 1 : 0;
        if (!empty($en['slug'])) {
            [$sc, $from] = $en['slug'];
            $base = slugify($data[$sc] !== '' ? $data[$sc] : $data[$from]); $slug = $base; $k = 2;
            while (val("SELECT COUNT(*) FROM $table WHERE $sc = ? AND id <> ?", [$slug, $id])) $slug = $base . '-' . $k++;
            $data[$sc] = $slug;
        }
        if ($table === 'categories') $data['slug'] = slugify($data['name']);
        if ($errors) {
            foreach ($errors as $er) flash($er, 'err');
            $_SESSION['old_form'] = $data;
            go($self . ($id ? '&edit=' . $id : '&add=1'));
        }
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
            q("UPDATE $table SET $set WHERE id = ?", array_merge(array_values($data), [$id]));
            foreach ($en['fields'] as $col => $def) if ($def[1] === 'image' && ($old[$col] ?? '') !== $data[$col]) delete_upload($old[$col]);
            flash($en['single'] . ' updated.');
        } else {
            if (!empty($en['grp'])) $data['grp'] = $en['grp'];
            $data['sort'] = (int)val("SELECT COALESCE(MAX(sort),0)+1 FROM $table" . $where, $wp);
            $cols = array_keys($data);
            q("INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
            flash($en['single'] . ' added.');
        }
        go(!empty($_POST['add_another']) ? $self . '&add=1' : $self);
    }
    go($self);
}

/* ---------- Add / edit form ---------- */
if (isset($_GET['add']) || isset($_GET['edit'])) {
    $item = isset($_GET['edit']) ? find_item($table, $_GET['edit'], $en) : null;
    if (isset($_GET['edit']) && !$item) go($self);
    if (!empty($_SESSION['old_form'])) { $item = array_merge($item ?? [], $_SESSION['old_form']); unset($_SESSION['old_form']); }
    admin_header(($item && !empty($item['id']) ? 'Edit ' : 'Add ') . $en['single'], $t);
    ?>
    <p><a href="<?= e($self) ?>" class="back"><i class="fa-solid fa-arrow-left"></i> Back to <?= e($en['title']) ?></a></p>
    <form method="post" enctype="multipart/form-data" class="card form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
      <div class="form-grid">
      <?php foreach ($en['fields'] as $col => $def) {
          $val = $item[$col] ?? ($def[2] ?? '');
          if ($col === 'location' && !$item && isset($_GET['location'])) $val = $_GET['location'];
          field($col, $def, $val);
      }
      if ($hasActive) field('active', ['Visible on website', 'toggle'], (string)($item['active'] ?? '1')); ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        <?php if (empty($item['id'])): ?><button class="btn btn-light" type="submit" name="add_another" value="1"><i class="fa-solid fa-plus"></i> Save &amp; add another</button><?php endif; ?>
        <a class="btn btn-light" href="<?= e($self) ?>">Cancel</a>
      </div>
    </form>
    <?php
    admin_footer(); exit;
}

/* ---------- List ---------- */
$filter = $en['filter'] ?? null;
$order = ' ORDER BY ' . ($filter ? "$filter, " : '') . 'sort, id';
$items = rows("SELECT * FROM $table" . $where . $order, $wp);
admin_header($en['title'], $t);
?>
<div class="toolbar">
  <?php if (!empty($en['intro'])): ?><p class="intro"><?= e($en['intro']) ?></p><?php endif; ?>
  <a href="<?= e($self) ?>&add=1" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add <?= e($en['single']) ?></a>
</div>

<?php
$groups = $filter ? [] : ['' => $items];
if ($filter) { foreach ($en['fields'][$filter]['options'] as $k => $lbl) $groups[$lbl] = array_values(array_filter($items, fn($r) => $r[$filter] === $k)); }
foreach ($groups as $glabel => $list): ?>
<form method="post" class="card list-card">
  <?= csrf_field() ?>
  <?php if ($glabel !== ''): ?><h2 class="card-title"><?= e($glabel) ?></h2><?php endif; ?>
  <?php if (!$list): ?>
    <p class="empty">Nothing here yet. <a href="<?= e($self) ?>&add=1">Add the first one</a>.</p>
  <?php else: ?>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th class="w1"><input type="checkbox" class="js-check-all"></th><th class="w1" title="Drag to reorder"></th>
      <?php foreach ($en['list'] as $c): ?><th><?= e(preg_replace('/\s*\(.*\)$/', '', $en['fields'][$c][0] ?? ucfirst($c))) ?></th><?php endforeach; ?>
      <?php if ($hasActive): ?><th class="w1">Visible</th><?php endif; ?><th class="w1"></th></tr></thead>
    <tbody class="js-sortable" data-url="<?= e($self) ?>">
    <?php foreach ($list as $r): ?>
      <tr data-id="<?= (int)$r['id'] ?>">
        <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>"></td>
        <td class="drag" title="Drag to reorder"><i class="fa-solid fa-grip-vertical"></i></td>
        <?php foreach ($en['list'] as $c): $type = $en['fields'][$c][1] ?? 'text'; ?>
          <td><?php
            if ($type === 'image') echo $r[$c] ? '<img class="thumb" src="' . e(url($r[$c], '../')) . '" alt="">' : '<span class="muted">—</span>';
            elseif ($type === 'icon') echo '<span class="icon-cell">' . fa($r[$c]) . '</span>';
            elseif ($type === 'select') echo '<span class="pill">' . e($en['fields'][$c]['options'][$r[$c]] ?? $r[$c]) . '</span>';
            else echo e(mb_strimwidth((string)$r[$c], 0, 90, '…'));
          ?></td>
        <?php endforeach; ?>
        <?php if ($hasActive): ?><td><button class="pill-btn <?= $r['active'] ? 'on' : '' ?>" name="action" value="toggle" onclick="this.form.elements['id'].value=<?= (int)$r['id'] ?>"><?= $r['active'] ? '<i class="fa-solid fa-eye"></i> Yes' : '<i class="fa-solid fa-eye-slash"></i> No' ?></button></td><?php endif; ?>
        <td class="actions">
          <a class="icon-btn" href="<?= e($self) ?>&edit=<?= (int)$r['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
          <button class="icon-btn danger" name="action" value="delete" onclick="this.form.elements['id'].value=<?= (int)$r['id'] ?>;return confirm('Delete this item?')" title="Delete"><i class="fa-solid fa-trash"></i></button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <input type="hidden" name="id" value="">
  <div class="list-foot">
    <button class="btn btn-sm btn-danger" name="action" value="bulk_delete" onclick="return confirm('Delete all selected items?')"><i class="fa-solid fa-trash"></i> Delete selected</button>
    <span class="help"><i class="fa-solid fa-grip-vertical"></i> Drag rows to change the order.</span>
  </div>
  <?php endif; ?>
</form>
<?php endforeach;
admin_footer();
