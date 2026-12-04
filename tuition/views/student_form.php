<?php
$id = (int)get('id');
$s = $id ? own('students', $id) : null;
require_perm($id ? 'students.edit' : 'students.create');
if ($id && !$s) { flash('Student not found.', 'danger'); redirect('students'); }
$admEnabled = setting('admission_enabled') === '1';
$smsOn = setting('sms_enabled') === '1';
$enrol = $id ? q('SELECT * FROM student_classes WHERE student_id = ? AND active = 1', [$id])->fetchAll() : [];
$admPaid = $id && $s ? (float)qv("SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ? AND pay_type='admission'", [$id]) : 0;

if (is_post()) {
    $oldStudent = $s;
    $oldEnrolRows = $enrol;
    $errors = [];
    $wa = post('wa_same') ? post('mobile') : post('whatsapp');
    $d = [
        'name' => post('name'),
        'address' => post('address') ?: null,
        'mobile' => post('mobile'),
        'whatsapp' => $wa ?: null,
        'birthday' => post('birthday') ?: null,
        'parent_name' => post('parent_name') ?: null,
        'parent_mobile' => post('parent_mobile') ?: null,
        'custom_id' => post('custom_id') !== '' ? post('custom_id') : null,
        'sms_attendance' => post('sms_attendance') ? 1 : 0,
        'sms_payment' => post('sms_payment') ? 1 : 0,
        'sms_idcard' => post('sms_idcard') ? 1 : 0,
    ];
    if ($d['name'] === '') $errors[] = 'Student name is required.';
    if ($d['mobile'] === '') $errors[] = 'Mobile number is required.';
    elseif (!preg_match('~^[0-9+\s\-]{9,15}$~', $d['mobile'])) $errors[] = 'Enter a valid mobile number.';
    if ($d['custom_id'] !== null) {
        if (qv('SELECT id FROM students WHERE institute_id = ? AND (custom_id = ? OR qr_code = ?) AND id <> ?', [iid(), $d['custom_id'], $d['custom_id'], $id])) $errors[] = 'That custom student ID is already used.';
        if (ctype_digit($d['custom_id']) && qv('SELECT id FROM students WHERE institute_id = ? AND student_no = ? AND id <> ?', [iid(), (int)$d['custom_id'], $id])) $errors[] = 'Custom ID matches another student\'s ID number. Use a different one.';
    }
    $showAdm = $admEnabled || ($s && (float)$s['admission_fee'] > 0);
    if ($showAdm) $d['admission_fee'] = max(0, (float)post('admission_fee'));

    // class assignments
    $assign = [];
    foreach ((array)($_POST['cls_id'] ?? []) as $i => $cid) {
        $cid = (int)$cid;
        if (!$cid) continue;
        $cls = own('classes', $cid);
        if (!$cls) continue;
        $type = $_POST['cls_type'][$i] ?? 'full';
        if (!in_array($type, ['full', 'half', 'free', 'custom'], true)) $type = 'full';
        $custom = $_POST['cls_custom'][$i] ?? 0;
        $jm = $_POST['cls_join'][$i] ?? '';
        $jm = preg_match('~^\d{4}-\d{2}$~', $jm) ? $jm . '-01' : month_start();
        $assign[$cid] = ['type' => $type, 'fee' => class_fee_for((float)$cls['fee'], $type, $custom), 'join' => $jm];
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $isNew = !$id;
        if ($id) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($d)));
            q("UPDATE students SET $set WHERE id = ? AND institute_id = ?", array_merge(array_values($d), [$id, iid()]));
        } else {
            $d['student_no'] = next_student_no();
            $d['token'] = new_token();
            $d['institute_id'] = iid();
            $cols = implode(', ', array_keys($d));
            q("INSERT INTO students ($cols) VALUES (" . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
            $id = (int)$pdo->lastInsertId();
        }
        q('UPDATE student_classes SET active = 0 WHERE student_id = ?', [$id]);
        foreach ($assign as $cid => $a) {
            q('INSERT INTO student_classes (student_id, class_id, fee_type, fee, join_month, active) VALUES (?,?,?,?,?,1)
               ON DUPLICATE KEY UPDATE fee_type = VALUES(fee_type), fee = VALUES(fee), join_month = VALUES(join_month), active = 1',
                [$id, $cid, $a['type'], $a['fee'], $a['join']]);
        }
        $pdo->commit();

        $saved = own('students', $id);
        // ---- audit with detailed changes
        $enrolText = function (array $list) {
            $out = [];
            foreach ($list as $cid => $a) $out[] = lookup_name('classes', $cid) . ' (' . fee_type_label($a['type']) . ' ' . money0($a['fee']) . ', from ' . month_label($a['join']) . ')';
            sort($out);
            return implode('; ', $out);
        };
        $oldEnrol = [];
        foreach ($oldEnrolRows as $e) $oldEnrol[$e['class_id']] = ['type' => $e['fee_type'], 'fee' => $e['fee'], 'join' => $e['join_month']];
        $labels = ['name' => 'Name', 'mobile' => 'Mobile', 'whatsapp' => 'WhatsApp', 'address' => 'Address', 'birthday' => 'Birthday', 'parent_name' => 'Parent name',
            'parent_mobile' => 'Parent mobile', 'custom_id' => 'Custom ID', 'admission_fee' => 'Admission fee', 'sms_attendance' => 'Attendance SMS', 'sms_payment' => 'Payment SMS', 'sms_idcard' => 'ID SMS', 'classes' => 'Classes'];
        $newView = $d + ['classes' => $enrolText($assign)];
        foreach (['sms_attendance', 'sms_payment', 'sms_idcard'] as $k) $newView[$k] = yesno($d[$k]);
        if ($isNew) {
            audit('create', 'student', $id, "Registered student {$saved['name']} (#" . student_code($saved) . ", mobile {$saved['mobile']})" . ($assign ? ' · Classes: ' . $enrolText($assign) : ''), audit_diff([], $newView, $labels));
        } else {
            $oldView = $oldStudent + ['classes' => $enrolText($oldEnrol)];
            foreach (['sms_attendance', 'sms_payment', 'sms_idcard'] as $k) $oldView[$k] = yesno($oldStudent[$k]);
            $ch = audit_diff($oldView, $newView, $labels);
            audit('update', 'student', $id, "Edited student {$saved['name']} (#" . student_code($saved) . ')' . ($ch ? ': ' . changes_text($ch) : ' (no changes)'), $ch);
        }
        // admission fee paid now
        if ($showAdm && post('adm_pay_now') && can('payments.collect') && (float)$saved['admission_fee'] > $admPaid) {
            record_payment($id, null, 'admission', null, (float)$saved['admission_fee'] - $admPaid, 'At registration');
        }
        $msg = $isNew ? 'Student registered. Student ID: ' . student_code($saved) : 'Student updated.';
        if ($isNew || post('send_sms')) {
            [$ok, $res] = sms_student($saved, 'idcard');
            if ($smsOn && $saved['sms_idcard'] && setting('sms_idcard') === '1') $msg .= $ok ? ' · ID SMS sent.' : ' · SMS not sent: ' . $res;
            if ($ok) audit('sms', 'student', $id, "Sent student ID SMS to {$saved['name']} ({$saved['mobile']})");
        }
        flash($msg, 'success');
        redirect('student?id=' . $id . ($isNew ? '&new=1' : ''));
    }
    foreach ($errors as $er) flash($er, 'danger');
    $s = array_merge($s ?: ['admission_fee' => setting('admission_fee')], $d);
    $enrol = [];
    foreach ($assign as $cid => $a) $enrol[] = ['class_id' => $cid, 'fee_type' => $a['type'], 'fee' => $a['fee'], 'join_month' => $a['join']];
}

$s = $s ?: ['name' => '', 'address' => '', 'mobile' => '', 'whatsapp' => '', 'birthday' => '', 'parent_name' => '', 'parent_mobile' => '', 'custom_id' => '',
    'admission_fee' => setting('admission_fee'), 'sms_attendance' => 1, 'sms_payment' => 1, 'sms_idcard' => 1];
$showAdm = $admEnabled || ($id && (float)$s['admission_fee'] > 0);
$waSame = $s['whatsapp'] !== '' && $s['whatsapp'] === $s['mobile'];
$classOpts = class_options();

function enrol_row($e)
{
    $t = $e['fee_type'] ?? 'full';
    $uid = 'r' . bin2hex(random_bytes(3));
    ob_start(); ?>
    <div class="row-card enrol-row">
        <button type="button" class="btn btn-xs btn-ghost row-remove" data-remove aria-label="Remove"><?= icon('x', 14) ?></button>
        <div class="row-grid enroll">
            <div class="field full-m"><label>Class</label>
                <select name="cls_id[]" class="cls-select" data-placeholder="Select class"><option value=""></option><?= class_options($e['class_id'] ?? null) ?></select></div>
            <div class="field full-m"><label>Fee type</label>
                <div class="seg">
                    <?php foreach (['full' => 'Full', 'half' => 'Half', 'free' => 'Free', 'custom' => 'Custom'] as $k => $l): ?>
                        <label><input type="radio" name="<?= $uid ?>" value="<?= $k ?>" <?= $t === $k ? 'checked' : '' ?> class="fee-radio"><span><?= $l ?></span></label>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="cls_type[]" class="fee-type" value="<?= e($t) ?>">
            </div>
            <div class="field"><label>Monthly fee</label>
                <input type="number" step="0.01" min="0" name="cls_custom[]" class="fee-custom" value="<?= e($e['fee'] ?? '') ?>" inputmode="decimal">
                <span class="hint fee-show"></span></div>
            <div class="field"><label>Join month</label><input type="month" name="cls_join[]" value="<?= e(substr($e['join_month'] ?? date('Y-m-01'), 0, 7)) ?>"></div>
        </div>
    </div>
    <?php return ob_get_clean();
}

layout_start($id ? 'Edit student' : 'New student', 'students', ['back' => $id ? 'student?id=' . $id : 'students']);
?>
<form method="post" id="studentForm" autocomplete="off">
<?= csrf_field() ?>
<div class="page-head m-hide-title">
    <div><h2><?= $id ? 'Edit student · #' . e(student_code($s + ['student_no' => qv('SELECT student_no FROM students WHERE id = ? AND institute_id = ?', [$id, iid()])])) : 'Register student' ?></h2>
        <p><?= $id ? '' : 'Next Student ID will be <b>' . next_student_no() . '</b>' ?></p></div>
    <div class="actions hide-m"><a class="btn btn-ghost" href="<?= url($id ? 'student?id=' . $id : 'students') ?>">Cancel</a><button class="btn" type="submit">Save student</button></div>
</div>

<div class="grid g-3">
<div class="span-2">
    <div class="card">
        <div class="card-head"><h3><?= icon('user') ?> Student details</h3></div>
        <div class="form-grid">
            <div class="field full"><label>Student name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($s['name']) ?>" placeholder="Full name"></div>
            <div class="field"><label>Mobile no <span class="req">*</span></label><input type="tel" name="mobile" id="mobile" required value="<?= e($s['mobile']) ?>" placeholder="07X XXX XXXX" inputmode="tel"></div>
            <div class="field"><label class="flex between"><span>WhatsApp no</span>
                <span class="check small"><input type="checkbox" name="wa_same" id="waSame" value="1" <?= $waSame ? 'checked' : '' ?>> Same as mobile</span></label>
                <input type="tel" name="whatsapp" id="whatsapp" value="<?= e($s['whatsapp']) ?>" placeholder="07X XXX XXXX" inputmode="tel"></div>
            <div class="field"><label>Birthday</label><input type="date" name="birthday" value="<?= e($s['birthday']) ?>"></div>
            <div class="field"><label>Custom student ID <span class="muted">(optional)</span></label><input type="text" name="custom_id" value="<?= e($s['custom_id']) ?>" placeholder="e.g. AL27-015"></div>
            <div class="field full"><label>Address</label><input type="text" name="address" value="<?= e($s['address']) ?>" placeholder="No, street, city"></div>
            <div class="field"><label>Parent / guardian name</label><input type="text" name="parent_name" value="<?= e($s['parent_name']) ?>"></div>
            <div class="field"><label>Parent mobile</label><input type="tel" name="parent_mobile" value="<?= e($s['parent_mobile']) ?>" inputmode="tel"></div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3><?= icon('book') ?> Assign classes</h3><button type="button" class="btn btn-sm btn-light" id="addClass"><?= icon('plus', 16) ?> Add class</button></div>
        <div id="enrolList">
            <?php foreach ($enrol as $e) echo enrol_row($e); ?>
            <?php if (!$enrol && !$id) echo enrol_row([]); ?>
        </div>
        <div class="flex between mt small"><span class="muted">Full / Half follow the class fee · Free card = no fee · Custom = your amount</span><strong id="enrolTotal"></strong></div>
        <template id="enrolTpl"><?= enrol_row([]) ?></template>
    </div>
</div>

<div>
    <?php if ($showAdm): ?>
    <div class="card">
        <div class="card-head"><h3><?= icon('money') ?> Admission fee</h3>
            <?php if ($id): ?><?= (float)$s['admission_fee'] > $admPaid ? '<span class="badge warn">Pending</span>' : '<span class="badge good">Paid</span>' ?><?php endif; ?></div>
        <div class="field mb"><label>Amount (Rs.)</label><input type="number" name="admission_fee" step="0.01" min="0" value="<?= e($s['admission_fee']) ?>" inputmode="decimal"><span class="hint">Set 0 for no admission fee.</span></div>
        <?php if ($id && $admPaid > 0): ?><p class="small muted">Paid so far: <?= money($admPaid) ?></p><?php endif; ?>
        <?php if ((!$id || (float)$s['admission_fee'] > $admPaid) && can('payments.collect')): ?>
        <label class="switch"><span class="s-text"><strong>Paid now</strong><small>If not paid it shows as pending</small></span><input type="checkbox" name="adm_pay_now" value="1"><span class="slider"></span></label>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head"><h3><?= icon('sms') ?> SMS for this student</h3></div>
        <?php if (!$smsOn): ?><div class="alert alert-warning small">SMS is disabled in <a href="<?= url('settings') ?>">Settings</a>. These switches apply once it is enabled.</div><?php endif; ?>
        <?php foreach (['sms_attendance' => ['Attendance SMS', 'When attendance is marked'], 'sms_payment' => ['Payment SMS', 'When a payment is recorded'], 'sms_idcard' => ['Student ID SMS', 'ID number with card link']] as $k => [$t, $sub]): $global = setting($k) === '1'; ?>
            <label class="switch"><span class="s-text"><strong><?= $t ?></strong><small><?= $global ? $sub : 'Disabled in main settings' ?></small></span>
                <input type="checkbox" name="<?= $k ?>" value="1" <?= $s[$k] ? 'checked' : '' ?>><span class="slider"></span></label>
        <?php endforeach; ?>
        <?php if ($id): ?>
            <label class="check mt small"><input type="checkbox" name="send_sms" value="1"> Re-send student ID SMS after saving</label>
        <?php endif; ?>
    </div>
</div>
</div>

<div class="flex" style="justify-content:flex-end">
    <a class="btn btn-ghost" href="<?= url($id ? 'student?id=' . $id : 'students') ?>">Cancel</a>
    <button class="btn" type="submit"><?= icon('check') ?> Save student</button>
</div>
</form>

<script>
(function () {
    const mob = document.getElementById('mobile'), wa = document.getElementById('whatsapp'), same = document.getElementById('waSame');
    const syncWa = () => { if (same.checked) { wa.value = mob.value; wa.readOnly = true; } else wa.readOnly = false; };
    same.addEventListener('change', syncWa); mob.addEventListener('input', syncWa); syncWa();

    const list = document.getElementById('enrolList');
    function refresh(row) {
        const sel = row.querySelector('.cls-select');
        const fee = parseFloat(sel.selectedOptions[0]?.dataset.fee || 0);
        const type = row.querySelector('.fee-radio:checked')?.value || 'full';
        row.querySelector('.fee-type').value = type;
        const inp = row.querySelector('.fee-custom'), show = row.querySelector('.fee-show');
        if (type === 'custom') { inp.readOnly = false; inp.style.display = ''; }
        else {
            inp.readOnly = true;
            inp.value = type === 'full' ? fee : type === 'half' ? (fee / 2).toFixed(2) : 0;
        }
        show.textContent = sel.value ? 'Class fee ' + App.money(fee) : '';
        total();
    }
    function total() {
        let t = 0; list.querySelectorAll('.fee-custom').forEach((i) => t += parseFloat(i.value) || 0);
        document.getElementById('enrolTotal').textContent = 'Monthly total: ' + App.money(t);
    }
    list.addEventListener('change', (e) => { const r = e.target.closest('.enrol-row'); if (r) refresh(r); });
    list.addEventListener('input', total);
    if (window.jQuery) jQuery(list).on('select2:select', '.cls-select', function () { refresh(this.closest('.enrol-row')); });
    list.addEventListener('click', (e) => { const b = e.target.closest('[data-remove]'); if (b) { b.closest('.enrol-row').remove(); total(); } });
    document.getElementById('addClass').addEventListener('click', () => {
        const n = document.getElementById('enrolTpl').content.firstElementChild.cloneNode(true);
        const uid = 'r' + Math.random().toString(36).slice(2, 8);
        n.querySelectorAll('.fee-radio').forEach((r) => r.name = uid);
        list.appendChild(n); App.select2(n); refresh(n);
    });
    list.querySelectorAll('.enrol-row').forEach((r) => {
        // keep saved custom fee; only recompute for non-custom
        const type = r.querySelector('.fee-radio:checked')?.value;
        if (type === 'custom') { r.querySelector('.fee-type').value = 'custom'; } else refresh(r);
    });
    total();
    document.getElementById('studentForm').addEventListener('submit', (e) => {
        const ids = [...list.querySelectorAll('.cls-select')].map((s) => s.value).filter(Boolean);
        if (new Set(ids).size !== ids.length) { e.preventDefault(); App.toast('The same class is selected twice', 'bad'); }
    });
})();
</script>
<?php layout_end();
