<div class="page-head"><h1>Team & roles</h1><span class="muted"><?= $usage ?><?= $limit !== null ? ' / ' . $limit : '' ?> logins</span></div>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
<div>
<?php foreach ($members as $m): $ov = jdec($m['permission_overrides']); ?>
  <form method="post" action="<?= url('/app/team/' . $m['id']) ?>" class="card"><?= csrf_field() ?>
    <div class="flex between"><div><strong><?= e($m['name']) ?></strong> <span class="small muted"><?= e($m['email']) ?></span><?= $m['status'] === 'disabled' ? ' <span class="badge">disabled</span>' : '' ?>
      <div class="small muted">Last login: <?= $m['last_login_at'] ? e(nice_dt($m['last_login_at'])) : 'never' ?></div></div>
      <span class="tag"><?= e(ROLE_LABELS[$m['role']]) ?></span></div>
    <details class="mt"><summary class="small">Edit access</summary>
      <div class="form-grid mt">
        <label>Role<select name="role"><?php foreach (ROLE_LABELS as $k => $l): if ($k === 'owner' && role() !== 'owner') continue; ?><option value="<?= $k ?>" <?= selected($m['role'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <label>Status<select name="status"><option value="active">Active</option><option value="disabled" <?= selected($m['status'], 'disabled') ?>>Disabled</option></select></label>
        <label>Linked staff profile<select name="staff_id"><option value="">–</option><?php if ($m['staff_id']): ?><option value="<?= $m['staff_id'] ?>" selected><?= e($m['staff_name']) ?></option><?php endif; ?><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
      </div>
      <table class="table small"><tr><th>Permission override</th><th>Role default</th><th>Allow</th><th>Deny</th></tr>
        <?php foreach (['bookings.delete' => 'Delete bookings', 'payments.refund' => 'Issue refunds', 'customers.export' => 'Export customer data', 'customers.sensitive' => 'See sensitive notes', 'reports.view' => 'View reports', 'settings' => 'Change settings'] as $p => $l): ?>
        <tr><td><?= $l ?></td><td><label class="check"><input type="radio" name="perm[<?= $p ?>]" value="" <?= checked(!array_key_exists($p, $ov)) ?>></label></td><td><input type="radio" name="perm[<?= $p ?>]" value="allow" <?= checked(($ov[$p] ?? null) === true) ?>></td><td><input type="radio" name="perm[<?= $p ?>]" value="deny" <?= checked(($ov[$p] ?? null) === false) ?>></td></tr><?php endforeach; ?></table>
      <div class="flex"><button class="btn btn-sm btn-primary">Save</button><button class="btn btn-sm btn-danger" name="action" value="remove" data-confirm="Remove access for <?= e($m['name']) ?>?">Remove access</button></div>
    </details>
  </form>
<?php endforeach; ?>
</div>
<div>
  <form method="post" class="card"><?= csrf_field() ?><h3>Invite someone</h3>
    <label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
    <label>Role<select name="role"><?php foreach (ROLE_LABELS as $k => $l): if ($k === 'owner' && role() !== 'owner') continue; ?><option value="<?= $k ?>" <?= selected('staff', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <?php if ($staff): ?><label>Link to staff profile (optional)<select name="staff_id"><option value="">–</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <button class="btn btn-primary">Send invitation</button></form>
  <div class="card small"><h3>What each role can do</h3><ul>
    <li><strong>Owner</strong> – everything, incl. billing & team</li><li><strong>Manager</strong> – bookings, customers, services, staff, reviews, reports</li>
    <li><strong>Receptionist</strong> – bookings, calendar, customers, payments</li><li><strong>Staff</strong> – own schedule and assigned jobs only</li><li><strong>Accountant</strong> – payments, reports, billing</li></ul></div>
</div></div>
