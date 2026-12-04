<?php
$id = (int)get('id');
$r = $id ? own('roles', $id) : null;
if ($id && !$r) { flash('Role not found.', 'danger'); redirect('users?tab=roles'); }
$catalog = permission_catalog();
$perms = $r ? (json_decode($r['permissions'] ?: '[]', true) ?: []) : [];

if (is_post() && !($r['is_admin'] ?? false)) {
    $name = post('name');
    $desc = post('description');
    $sel = array_values(array_intersect(all_permissions(), (array)($_POST['perms'] ?? [])));
    if ($name === '') { flash('Role name is required.', 'danger'); }
    elseif (qv('SELECT id FROM roles WHERE institute_id = ? AND name = ? AND id <> ?', [iid(), $name, $id])) { flash('A role with this name already exists.', 'danger'); }
    else {
        $labels = [];
        foreach ($catalog as $g => $items) foreach ($items as $k => $l) $labels[$k] = "$g: $l";
        if ($r) {
            q('UPDATE roles SET name=?, description=?, permissions=? WHERE id=?', [$name, $desc, json_encode($sel), $id]);
            $added = array_diff($sel, $perms); $removed = array_diff($perms, $sel);
            $ch = audit_diff($r, ['name' => $name, 'description' => $desc], ['name' => 'Name', 'description' => 'Description']);
            foreach ($added as $p) $ch[] = [$labels[$p] ?? $p, 'Not allowed', 'Allowed'];
            foreach ($removed as $p) $ch[] = [$labels[$p] ?? $p, 'Allowed', 'Not allowed'];
            audit('update', 'role', $id, "Edited role $name: " . count($added) . ' permission(s) added, ' . count($removed) . ' removed' . ($ch ? ' · ' . changes_text($ch, 4) : ''), $ch);
        } else {
            q('INSERT INTO roles (institute_id, name, description, permissions) VALUES (?,?,?,?)', [iid(), $name, $desc, json_encode($sel)]);
            $id = (int)db()->lastInsertId();
            audit('create', 'role', $id, "Created role $name with " . count($sel) . ' permissions', array_map(fn($p) => [$labels[$p] ?? $p, '', 'Allowed'], $sel));
        }
        flash('Role saved.');
        redirect('users?tab=roles');
    }
    $r = array_merge($r ?: [], ['name' => $name, 'description' => $desc]);
    $perms = $sel;
}
$r = $r ?: ['name' => '', 'description' => '', 'is_admin' => 0];
$locked = (bool)$r['is_admin'];
layout_start($id ? 'Role: ' . $r['name'] : 'New role', 'users', ['back' => 'users?tab=roles']);
?>
<form method="post">
<?= csrf_field() ?>
<div class="card">
    <div class="card-head"><h3><?= icon('settings') ?> Role</h3><?php if ($locked): ?><span class="badge dark">Admin role always has full access</span><?php endif; ?></div>
    <div class="form-grid">
        <div class="field"><label>Role name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($r['name']) ?>" <?= $locked ? 'disabled' : '' ?> placeholder="e.g. Receptionist"></div>
        <div class="field"><label>Description</label><input type="text" name="description" value="<?= e($r['description']) ?>" <?= $locked ? 'disabled' : '' ?>></div>
    </div>
</div>
<div class="card">
    <div class="card-head"><h3><?= icon('check') ?> Permissions</h3>
        <?php if (!$locked): ?><div class="flex"><button type="button" class="btn btn-sm btn-light" data-all="1">Select all</button><button type="button" class="btn btn-sm btn-ghost" data-all="0">Clear all</button></div><?php endif; ?></div>
    <p class="small muted">Each page and button checks these permissions. Pages and buttons a user can't use are hidden.</p>
    <div class="perm-cols">
    <?php foreach ($catalog as $group => $items): ?>
        <div class="perm-group">
            <h4><?= e($group) ?><?php if (!$locked): ?><label class="check small"><input type="checkbox" data-group> All</label><?php endif; ?></h4>
            <?php foreach ($items as $k => $label): ?>
                <label class="check"><input type="checkbox" name="perms[]" value="<?= e($k) ?>" <?= $locked || in_array($k, $perms, true) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php if (!$locked): ?><div class="flex" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= url('users?tab=roles') ?>">Cancel</a><button class="btn" type="submit"><?= icon('check') ?> Save role</button></div><?php endif; ?>
</form>
<script>
document.querySelectorAll('.perm-group').forEach((g) => {
    const all = g.querySelector('[data-group]'), boxes = g.querySelectorAll('input[name="perms[]"]');
    if (!all) return;
    const sync = () => { all.checked = [...boxes].every((b) => b.checked); };
    all.addEventListener('change', () => boxes.forEach((b) => b.checked = all.checked));
    boxes.forEach((b) => b.addEventListener('change', sync)); sync();
});
document.querySelectorAll('[data-all]').forEach((b) => b.addEventListener('click', () => {
    document.querySelectorAll('.perm-group input[type=checkbox]').forEach((c) => c.checked = b.dataset.all === '1');
}));
</script>
<?php layout_end();
