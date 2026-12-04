<?php
$id = (int)get('id');
$s = q1('SELECT * FROM students WHERE id = ?', [$id]);
if (!$s) { flash('Student not found.', 'danger'); redirect('students'); }

if (is_post()) {
    $a = post('action');
    if ($a === 'send_card') {
        [$ok, $msg] = sms_student($s, 'idcard');
        flash($ok ? 'Student ID SMS sent.' : 'SMS not sent: ' . $msg, $ok ? 'success' : 'warning');
    } elseif ($a === 'del_payment') {
        q('DELETE FROM payments WHERE id = ? AND student_id = ?', [(int)post('pid'), $id]);
        flash('Payment deleted.');
    } elseif ($a === 'del_att') {
        q('DELETE FROM attendance WHERE id = ? AND student_id = ?', [(int)post('aid'), $id]);
        flash('Attendance removed.');
    } elseif ($a === 'remove_qr') {
        q('UPDATE students SET qr_code = NULL WHERE id = ?', [$id]);
        flash('QR card unassigned.');
    }
    redirect('student?id=' . $id);
}

$payments = q("SELECT p.*, c.name class_name FROM payments p LEFT JOIN classes c ON c.id = p.class_id WHERE p.student_id = ? ORDER BY p.paid_at DESC LIMIT 100", [$id])->fetchAll();
$att = q("SELECT a.*, c.name class_name FROM attendance a JOIN classes c ON c.id = a.class_id WHERE a.student_id = ? ORDER BY a.att_date DESC, a.att_time DESC LIMIT 60", [$id])->fetchAll();
$totalPaid = (float)qv('SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ?', [$id]);
$attCount = (int)qv('SELECT COUNT(*) FROM attendance WHERE student_id = ?', [$id]);
$status = student_status($id);
$due = array_sum(array_column($status['classes'], 'due')) + $status['admission']['balance'];
$tab = get('tab', 'status');

layout_start($s['name'], 'students', ['back' => 'students']);
?>
<?php if (get('new')): ?>
<div class="card" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-align:center">
    <div style="font-size:13px;opacity:.85;text-transform:uppercase;letter-spacing:.08em">Student registered · Student ID</div>
    <div style="font-size:56px;font-weight:800;line-height:1.1"><?= e(student_code($s)) ?></div>
    <div class="flex" style="justify-content:center;margin-top:10px">
        <a class="btn btn-light" href="<?= url('card?t=' . $s['token']) ?>" target="_blank"><?= icon('card') ?> View ID card</a>
        <a class="btn btn-light" href="<?= url('student-form') ?>"><?= icon('plus') ?> Add another</a>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="flex" style="align-items:flex-start;gap:16px">
        <div class="avatar lg"><?= e(initials($s['name'])) ?></div>
        <div class="flex-1">
            <div class="flex" style="gap:8px"><h2 style="margin:0"><?= e($s['name']) ?></h2><span class="badge dark">ID #<?= e(student_code($s)) ?></span>
                <?php if ($s['custom_id']): ?><span class="badge">No. <?= (int)$s['student_no'] ?></span><?php endif; ?>
                <?php if ($s['qr_code']): ?><span class="badge primary"><?= icon('qr', 12) ?> QR card linked</span><?php endif; ?></div>
            <div class="flex small muted" style="margin-top:6px;gap:14px">
                <span><?= icon('phone', 14) ?> <a href="tel:<?= e($s['mobile']) ?>"><?= e($s['mobile']) ?></a></span>
                <?php if ($s['whatsapp']): ?><span><?= icon('whatsapp', 14) ?> <a href="https://wa.me/94<?= e(sms_mobile($s['whatsapp'])) ?>" target="_blank"><?= e($s['whatsapp']) ?></a></span><?php endif; ?>
                <?php if ($s['birthday']): ?><span>🎂 <?= fmt_date($s['birthday']) ?></span><?php endif; ?>
                <?php if ($s['parent_name'] || $s['parent_mobile']): ?><span><?= icon('user', 14) ?> <?= e($s['parent_name']) ?> <?= e($s['parent_mobile']) ?></span><?php endif; ?>
            </div>
            <?php if ($s['address']): ?><div class="small muted" style="margin-top:4px">📍 <?= e($s['address']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="flex mt">
        <a class="btn btn-sm" href="<?= url('card?t=' . $s['token']) ?>" target="_blank"><?= icon('card', 16) ?> ID card</a>
        <a class="btn btn-sm btn-light" href="<?= url('student-form?id=' . $id) ?>"><?= icon('edit', 16) ?> Edit</a>
        <a class="btn btn-sm btn-light" href="<?= url('assign-qr?student_id=' . $id) ?>"><?= icon('qr', 16) ?> <?= $s['qr_code'] ? 'Change' : 'Assign' ?> QR</a>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="send_card"><button class="btn btn-sm btn-light" type="submit"><?= icon('sms', 16) ?> Send ID SMS</button></form>
        <?php if ($s['qr_code']): ?><form method="post" style="display:inline" data-confirm="Unassign the QR card from this student?"><?= csrf_field() ?><input type="hidden" name="action" value="remove_qr"><button class="btn btn-sm btn-ghost" type="submit">Unassign QR</button></form><?php endif; ?>
    </div>
</div>

<div class="grid g-3 mb kpi-row">
    <div class="kpi"><div class="k-label">Total paid</div><div class="k-value"><?= money0($totalPaid) ?></div></div>
    <div class="kpi"><div class="k-label">Outstanding</div><div class="k-value" style="color:<?= $due > 0 ? 'var(--bad)' : 'var(--good)' ?>"><?= money0($due) ?></div></div>
    <div class="kpi"><div class="k-label">Attendance</div><div class="k-value"><?= $attCount ?></div></div>
</div>

<div class="tabs">
    <a href="?id=<?= $id ?>&tab=status" class="<?= $tab === 'status' ? 'active' : '' ?>">Months & payments</a>
    <a href="?id=<?= $id ?>&tab=payments" class="<?= $tab === 'payments' ? 'active' : '' ?>">Payment history</a>
    <a href="?id=<?= $id ?>&tab=attendance" class="<?= $tab === 'attendance' ? 'active' : '' ?>">Attendance history</a>
</div>

<?php if ($tab === 'status'): ?>
    <div class="card"><div id="statusBox"></div></div>
<?php elseif ($tab === 'payments'): ?>
    <div class="card p0">
        <?php if (!$payments): ?><div class="empty"><p>No payments yet.</p></div><?php else: ?>
        <table class="table rtable">
            <thead><tr><th>Date</th><th>For</th><th>Month</th><th class="right">Amount</th><th></th></tr></thead>
            <tbody><?php foreach ($payments as $p): ?>
                <tr><td class="cell-main"><strong><?= date('d M Y, g:i A', strtotime($p['paid_at'])) ?></strong></td>
                    <td data-label="For"><?= $p['pay_type'] === 'admission' ? '<span class="badge warn">Admission</span>' : e($p['class_name'] ?? '—') ?><?= $p['note'] ? '<div class="small muted">' . e($p['note']) . '</div>' : '' ?></td>
                    <td data-label="Month"><?= $p['month'] ? month_label($p['month']) : '—' ?></td>
                    <td data-label="Amount" class="right"><strong><?= money($p['amount']) ?></strong></td>
                    <td class="actions"><form method="post" data-confirm="Delete this payment?"><?= csrf_field() ?><input type="hidden" name="action" value="del_payment"><input type="hidden" name="pid" value="<?= $p['id'] ?>"><button class="btn btn-xs btn-ghost" type="submit"><?= icon('trash', 14) ?></button></form></td></tr>
            <?php endforeach; ?></tbody>
        </table>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card p0">
        <?php if (!$att): ?><div class="empty"><p>No attendance yet.</p></div><?php else: ?>
        <table class="table rtable">
            <thead><tr><th>Date</th><th>Class</th><th>Time</th><th>Method</th><th></th></tr></thead>
            <tbody><?php foreach ($att as $a): ?>
                <tr><td class="cell-main"><strong><?= date('D, d M Y', strtotime($a['att_date'])) ?></strong></td>
                    <td data-label="Class"><?= e($a['class_name']) ?></td>
                    <td data-label="Time"><?= fmt_time($a['att_time']) ?></td>
                    <td data-label="Method"><span class="badge"><?= e($a['method']) ?></span></td>
                    <td class="actions"><form method="post" data-confirm="Remove this attendance?"><?= csrf_field() ?><input type="hidden" name="action" value="del_att"><input type="hidden" name="aid" value="<?= $a['id'] ?>"><button class="btn btn-xs btn-ghost" type="submit"><?= icon('trash', 14) ?></button></form></td></tr>
            <?php endforeach; ?></tbody>
        </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?= pay_modal() ?>
<?php
layout_end(['<script>(function(){const box=document.getElementById("statusBox");if(!box)return;
async function load(){const r=await App.api("status",{student_id:' . $id . '},"GET");if(r.ok)box.innerHTML=App.renderStatus(r.data,{canMark:true});}
App.bindPayments(box,load);load();})();</script>']);
