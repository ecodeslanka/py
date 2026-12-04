<?php
$id = (int)get('id');
$c = $id ? own('classes', $id) : null;
if ($id && !$c) { flash('Class not found.', 'danger'); redirect('classes'); }
require_perm($id ? 'classes.edit' : 'classes.create');
$schedules = $id ? q('SELECT * FROM class_schedules WHERE class_id = ? ORDER BY day, start_time', [$id])->fetchAll() : [];

/** Accept an existing id, or "__new__Name" from Select2 tags -> create it. */
function resolve_lookup(string $table, $val)
{
    $val = trim((string)$val);
    if ($val === '') return null;
    if (strpos($val, '__new__') === 0) {
        $name = trim(substr($val, 7));
        if ($name === '') return null;
        $ex = qv("SELECT id FROM `$table` WHERE name = ? AND institute_id = ?", [$name, iid()]);
        if ($ex) return (int)$ex;
        if (!can("$table.create")) return null;
        q("INSERT INTO `$table` (institute_id, name) VALUES (?, ?)", [iid(), $name]);
        $nid = (int)db()->lastInsertId();
        audit('create', rtrim($table, 's'), $nid, 'Added ' . rtrim($table, 's') . " $name (from class form)");
        return $nid;
    }
    return own($table, $val) ? (int)$val : null;
}

function sched_text(array $rows): string
{
    $d = day_names();
    return implode(', ', array_map(fn($r) => $d[$r['day']] . ' ' . substr($r['start_time'], 0, 5) . '-' . substr($r['end_time'], 0, 5) . ($r['description'] ? ' (' . $r['description'] . ')' : ''), $rows));
}

if (is_post()) {
    $oldClass = $c;
    $oldSched = sched_text($schedules);
    $name = post('name');
    $errors = [];
    if ($name === '') $errors[] = 'Class name is required.';
    $types = ['percent', 'amount'];
    $data = [
        'name' => $name,
        'grade_id' => resolve_lookup('grades', post('grade_id')),
        'subject_id' => resolve_lookup('subjects', post('subject_id')),
        'teacher_id' => resolve_lookup('teachers', post('teacher_id')),
        'fee' => max(0, (float)post('fee')),
        'teacher_comm_type' => in_array(post('teacher_comm_type'), $types) ? post('teacher_comm_type') : 'percent',
        'teacher_comm' => max(0, (float)post('teacher_comm')),
        'inst_comm_type' => in_array(post('inst_comm_type'), $types) ? post('inst_comm_type') : 'percent',
        'inst_comm' => max(0, (float)post('inst_comm')),
        'coord_comm_type' => in_array(post('coord_comm_type'), $types) ? post('coord_comm_type') : 'percent',
        'coord_comm' => max(0, (float)post('coord_comm')),
        'active' => post('active') ? 1 : 0,
    ];
    foreach (['teacher', 'inst', 'coord'] as $k) {
        if ($data[$k . '_comm_type'] === 'percent' && $data[$k . '_comm'] > 100) $errors[] = 'Commission percentage cannot be more than 100%.';
    }
    $pct = 0;
    foreach (['teacher', 'inst', 'coord'] as $k) if ($data[$k . '_comm_type'] === 'percent') $pct += $data[$k . '_comm'];
    if ($pct > 100) $errors[] = 'Total commission percentage is more than 100%.';

    // schedules (optional, many)
    $rows = [];
    foreach ((array)($_POST['sch_day'] ?? []) as $i => $day) {
        $st = $_POST['sch_start'][$i] ?? '';
        $en = $_POST['sch_end'][$i] ?? '';
        $desc = trim($_POST['sch_desc'][$i] ?? '');
        if ($day === '' && $st === '' && $en === '') continue;
        if ($day === '' || $st === '' || $en === '') { $errors[] = 'Each schedule needs a day, start time and end time.'; continue; }
        if ($en <= $st) { $errors[] = 'Schedule end time must be after start time.'; continue; }
        $rows[] = [(int)$day, $st, $en, $desc];
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $isNew = !$id;
        if ($id) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
            q("UPDATE classes SET $set WHERE id = ? AND institute_id = ?", array_merge(array_values($data), [$id, iid()]));
            q('DELETE FROM class_schedules WHERE class_id = ?', [$id]);
        } else {
            $data['institute_id'] = iid();
            $cols = implode(', ', array_keys($data));
            $qs = implode(', ', array_fill(0, count($data), '?'));
            q("INSERT INTO classes ($cols) VALUES ($qs)", array_values($data));
            $id = (int)$pdo->lastInsertId();
            unset($data['institute_id']);
        }
        foreach ($rows as $r) q('INSERT INTO class_schedules (class_id, day, start_time, end_time, description) VALUES (?,?,?,?,?)', array_merge([$id], $r));
        // keep enrolled students' fees in sync with the class fee (full / half)
        q("UPDATE student_classes SET fee = CASE fee_type WHEN 'full' THEN ? WHEN 'half' THEN ROUND(? / 2, 2) ELSE fee END WHERE class_id = ?", [$data['fee'], $data['fee'], $id]);
        $pdo->commit();
        $newSched = sched_text(array_map(fn($r) => ['day' => $r[0], 'start_time' => $r[1], 'end_time' => $r[2], 'description' => $r[3]], $rows));
        $view = function ($x, $sched) {
            $ct = fn($t, $v) => (float)$v ? ($t === 'percent' ? (float)$v . '%' : 'Rs. ' . (float)$v) : '0';
            return ['name' => $x['name'], 'teacher' => lookup_name('teachers', $x['teacher_id']), 'grade' => lookup_name('grades', $x['grade_id']), 'subject' => lookup_name('subjects', $x['subject_id']),
                'fee' => $x['fee'], 'tc' => $ct($x['teacher_comm_type'], $x['teacher_comm']), 'ic' => $ct($x['inst_comm_type'], $x['inst_comm']), 'cc' => $ct($x['coord_comm_type'], $x['coord_comm']),
                'active' => $x['active'] ? 'Active' : 'Inactive', 'sched' => $sched];
        };
        $labels = ['name' => 'Class name', 'teacher' => 'Teacher', 'grade' => 'Grade', 'subject' => 'Subject', 'fee' => 'Class fee', 'tc' => 'Teacher commission',
            'ic' => 'Institute commission', 'cc' => 'Coordinator commission', 'active' => 'Status', 'sched' => 'Schedule'];
        if ($isNew) {
            $ch = audit_diff([], $view($data, $newSched), $labels);
            audit('create', 'class', $id, "Created class {$data['name']} · fee " . money($data['fee']) . ($newSched ? " · $newSched" : ''), $ch);
        } else {
            $ch = audit_diff($view($oldClass, $oldSched), $view($data, $newSched), $labels);
            audit('update', 'class', $id, "Edited class {$data['name']}" . ($ch ? ': ' . changes_text($ch) : ' (no changes)'), $ch);
        }
        flash('Class saved.');
        redirect('classes');
    }
    foreach ($errors as $er) flash($er, 'danger');
    $c = array_merge($c ?: [], $data, ['grade_id' => $data['grade_id'], 'subject_id' => $data['subject_id'], 'teacher_id' => $data['teacher_id']]);
    $schedules = array_map(fn($r) => ['day' => $r[0], 'start_time' => $r[1], 'end_time' => $r[2], 'description' => $r[3]], $rows);
}

$c = $c ?: ['name' => '', 'grade_id' => null, 'subject_id' => null, 'teacher_id' => null, 'fee' => '', 'teacher_comm_type' => 'percent', 'teacher_comm' => '',
    'inst_comm_type' => 'percent', 'inst_comm' => '', 'coord_comm_type' => 'percent', 'coord_comm' => '', 'active' => 1];
$days = day_names();

function sched_row($s, $days)
{
    ob_start(); ?>
    <div class="row-card sched-row">
        <button type="button" class="btn btn-xs btn-ghost row-remove" data-remove aria-label="Remove"><?= icon('x', 14) ?></button>
        <div class="row-grid">
            <div class="field full-m"><label>Day</label>
                <select name="sch_day[]" data-search="false"><option value="">Select day</option>
                    <?php foreach ($days as $i => $d): ?><option value="<?= $i ?>" <?= (string)($s['day'] ?? '') === (string)$i ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label>Start time</label><input type="time" name="sch_start[]" value="<?= e(substr($s['start_time'] ?? '', 0, 5)) ?>"></div>
            <div class="field"><label>End time</label><input type="time" name="sch_end[]" value="<?= e(substr($s['end_time'] ?? '', 0, 5)) ?>"></div>
            <div class="field full-m"><label>Description <span class="muted">(optional)</span></label><input type="text" name="sch_desc[]" value="<?= e($s['description'] ?? '') ?>" placeholder="Hall A / Theory / Revision"></div>
        </div>
    </div>
    <?php return ob_get_clean();
}

function comm_box($key, $label, $c)
{
    $t = $c[$key . '_comm_type'];
    ob_start(); ?>
    <div class="comm-box">
        <div class="label"><span><?= $label ?></span></div>
        <div class="input-group">
            <select name="<?= $key ?>_comm_type" class="no-s2 comm-type"><option value="percent" <?= $t === 'percent' ? 'selected' : '' ?>>% Rate</option><option value="amount" <?= $t === 'amount' ? 'selected' : '' ?>>Rs. Amount</option></select>
            <input type="number" step="0.01" min="0" name="<?= $key ?>_comm" class="comm-val" value="<?= e($c[$key . '_comm']) ?>" placeholder="0" inputmode="decimal">
        </div>
        <div class="comm-preview" data-preview></div>
    </div>
    <?php return ob_get_clean();
}

layout_start($id ? 'Edit class' : 'New class', 'classes', ['back' => 'classes']);
?>
<form method="post" id="classForm">
<?= csrf_field() ?>
<div class="page-head m-hide-title">
    <div><h2><?= $id ? 'Edit class' : 'Create class' ?></h2><p>Teacher, grade and subject can be created right inside the boxes.</p></div>
    <div class="actions hide-m"><a class="btn btn-ghost" href="<?= url('classes') ?>">Cancel</a><button class="btn" type="submit">Save class</button></div>
</div>

<div class="card">
    <div class="card-head"><h3><?= icon('book') ?> Class details</h3>
        <label class="check"><input type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?>> Active</label></div>
    <div class="form-grid">
        <div class="field full"><label>Class name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($c['name']) ?>" placeholder="e.g. 2027 A/L Combined Maths - Theory"></div>
        <div class="field"><label>Teacher</label>
            <select name="teacher_id" <?= can('teachers.create') ? 'data-create="teacher"' : '' ?> data-clear="1" data-placeholder="Select or type to create teacher"><option value=""></option><?= lookup_options('teachers', $c['teacher_id']) ?></select>
            <span class="hint">Not in the list? Type the name and choose “Create”.</span></div>
        <div class="field"><label>Grade</label>
            <select name="grade_id" <?= can('grades.create') ? 'data-create="grade"' : '' ?> data-clear="1" data-placeholder="Select or type to create grade"><option value=""></option><?= lookup_options('grades', $c['grade_id']) ?></select></div>
        <div class="field"><label>Subject</label>
            <select name="subject_id" <?= can('subjects.create') ? 'data-create="subject"' : '' ?> data-clear="1" data-placeholder="Select or type to create subject"><option value=""></option><?= lookup_options('subjects', $c['subject_id']) ?></select></div>
        <div class="field"><label>Monthly class fee (Rs.)</label><input type="number" name="fee" id="fee" min="0" step="0.01" value="<?= e($c['fee']) ?>" placeholder="0.00" inputmode="decimal"></div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3><?= icon('money') ?> Commission</h3><span class="small muted">Choose a % rate or a fixed amount per student payment</span></div>
    <div class="comm-grid">
        <?= comm_box('teacher', 'Teacher commission', $c) ?>
        <?= comm_box('inst', 'Institute commission', $c) ?>
        <?= comm_box('coord', 'Coordinator commission', $c) ?>
    </div>
    <div class="alert alert-info mt mb0 small" id="commSummary"></div>
</div>

<div class="card">
    <div class="card-head"><h3><?= icon('calendar') ?> Class schedule <span class="muted small">(optional)</span></h3>
        <button type="button" class="btn btn-sm btn-light" id="addSched"><?= icon('plus', 16) ?> Add schedule</button></div>
    <div id="schedList">
        <?php foreach ($schedules as $s) echo sched_row($s, $days); ?>
    </div>
    <div class="empty small <?= $schedules ? 'hidden' : '' ?>" id="schedEmpty" style="padding:16px">No schedule yet. Add one or more days and times so attendance can auto-detect this class.</div>
    <template id="schedTpl"><?= sched_row([], $days) ?></template>
</div>

<div class="flex" style="justify-content:flex-end">
    <a class="btn btn-ghost" href="<?= url('classes') ?>">Cancel</a>
    <button class="btn" type="submit"><?= icon('check') ?> Save class</button>
</div>
</form>

<script>
(function () {
    const list = document.getElementById('schedList'), empty = document.getElementById('schedEmpty');
    const sync = () => empty.classList.toggle('hidden', list.children.length > 0);
    document.getElementById('addSched').addEventListener('click', () => {
        const node = document.getElementById('schedTpl').content.firstElementChild.cloneNode(true);
        list.appendChild(node); App.select2(node); sync();
    });
    list.addEventListener('click', (e) => { const b = e.target.closest('[data-remove]'); if (b) { b.closest('.sched-row').remove(); sync(); } });

    const fee = document.getElementById('fee');
    function preview() {
        const f = parseFloat(fee.value) || 0; let total = 0;
        document.querySelectorAll('.comm-box').forEach((box) => {
            const t = box.querySelector('.comm-type').value, v = parseFloat(box.querySelector('.comm-val').value) || 0;
            const amt = t === 'percent' ? f * v / 100 : Math.min(v, f);
            total += amt;
            box.querySelector('[data-preview]').textContent = f ? '= ' + App.money(amt) + ' per full-fee payment' : '';
        });
        const s = document.getElementById('commSummary');
        s.textContent = f ? `For a full fee of ${App.money(f)}: commissions ${App.money(total)} · balance ${App.money(f - total)}` : 'Enter a class fee to preview the commission split.';
        s.className = 'alert mt mb0 small ' + (total > f && f ? 'alert-danger' : 'alert-info');
    }
    document.getElementById('classForm').addEventListener('input', preview);
    document.getElementById('classForm').addEventListener('change', preview);
    preview();
})();
</script>
<?php layout_end();
