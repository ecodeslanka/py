<?php
// Grades / Subjects / Teachers — name only, with add / edit / delete.
$table = ROUTE; // grades | subjects | teachers
$meta = [
    'grades' => ['Grades', 'Grade', 'grade_id', 'layers', 'e.g. Grade 10'],
    'subjects' => ['Subjects', 'Subject', 'subject_id', 'grad', 'e.g. Mathematics'],
    'teachers' => ['Teachers', 'Teacher', 'teacher_id', 'teacher', 'e.g. Mr. Perera'],
][$table];
[$title, $single, $fk, $ic, $ph] = $meta;

$key = $table; // permission prefix
if (is_post()) {
    $action = post('action');
    $name = post('name');
    $id = (int)post('id');
    if ($action === 'delete' && $id) {
        require_perm("$key.delete");
        $row = own($table, $id);
        if ($row) {
            $used = (int)qv("SELECT COUNT(*) FROM classes WHERE $fk = ?", [$id]);
            q("DELETE FROM `$table` WHERE id = ? AND institute_id = ?", [$id, iid()]);
            audit('delete', strtolower($single), $id, "Deleted " . strtolower($single) . " {$row['name']}" . ($used ? " (was used by $used classes)" : ''));
            flash("$single deleted.");
        }
    } elseif ($name === '') {
        flash('Name is required.', 'danger');
    } elseif ($id) {
        require_perm("$key.edit");
        $row = own($table, $id);
        if ($row) {
            q("UPDATE `$table` SET name = ? WHERE id = ? AND institute_id = ?", [$name, $id, iid()]);
            if ($row['name'] !== $name) audit('update', strtolower($single), $id, "Renamed " . strtolower($single) . " {$row['name']} → $name", [['Name', $row['name'], $name]]);
            flash("$single updated.");
        }
    } else {
        require_perm("$key.create");
        q("INSERT INTO `$table` (institute_id, name) VALUES (?, ?)", [iid(), $name]);
        audit('create', strtolower($single), (int)db()->lastInsertId(), "Added " . strtolower($single) . " $name");
        flash("$single added.");
    }
    redirect($table);
}

$rows = q("SELECT t.id, t.name, (SELECT COUNT(*) FROM classes c WHERE c.$fk = t.id) classes FROM `$table` t WHERE t.institute_id = ? ORDER BY t.name", [iid()])->fetchAll();
layout_start($title, $table);
?>
<div class="page-head">
    <div><h2><?= e($title) ?></h2><p><?= count($rows) ?> <?= strtolower($title) ?></p></div>
</div>

<div class="grid g-3">
    <?php if (can("$key.create")): ?>
    <div class="card" style="align-self:start">
        <h3 class="mb"><?= icon('plus') ?> Add <?= strtolower($single) ?></h3>
        <form method="post">
            <?= csrf_field() ?>
            <div class="field mb"><label><?= e($single) ?> name <span class="req">*</span></label><input type="text" name="name" required placeholder="<?= e($ph) ?>"></div>
            <button class="btn btn-block" type="submit"><?= icon('plus') ?> Add <?= strtolower($single) ?></button>
        </form>
    </div>
    <?php endif; ?>
    <div class="card p0 <?= can("$key.create") ? 'span-2' : 'span-all' ?>">
        <?php if (!$rows): ?>
            <div class="empty"><div class="empty-ico">📂</div><h3>No <?= strtolower($title) ?> yet</h3><p>Add your first <?= strtolower($single) ?> using the form.</p></div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="table rtable">
            <thead><tr><th><?= e($single) ?></th><th>Classes</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="cell-main"><div class="who"><div class="avatar" style="width:36px;height:36px;font-size:13px"><?= e(initials($r['name'])) ?></div><strong><?= e($r['name']) ?></strong></div></td>
                    <td data-label="Classes"><span class="badge primary"><?= (int)$r['classes'] ?> classes</span></td>
                    <td class="actions">
                        <?php if (can("$key.edit")): ?><button type="button" class="btn btn-xs btn-light" data-edit='<?= e(json_encode(['id' => $r['id'], 'name' => $r['name']])) ?>'><?= icon('edit', 14) ?> Edit</button><?php endif; ?>
                        <?php if (can("$key.delete")): ?><form method="post" style="display:inline" data-confirm="Delete <?= e($r['name']) ?>?<?= $r['classes'] ? ' Classes using it will be kept without a ' . strtolower($single) . '.' : '' ?>">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button class="btn btn-xs btn-danger" type="submit"><?= icon('trash', 14) ?> Delete</button>
                        </form><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal" id="editModal" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3>Edit <?= strtolower($single) ?></h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id">
            <div class="field"><label>Name <span class="req">*</span></label><input type="text" name="name" required></div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn" type="submit">Save changes</button></div>
        </form>
    </div>
</div>
<script>
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-edit]'); if (!b) return;
    const d = JSON.parse(b.dataset.edit), f = document.querySelector('#editModal form');
    f.id.value = d.id; f.name.value = d.name; App.modal.open('editModal'); setTimeout(() => f.name.focus(), 100);
});
</script>
<?php layout_end();
