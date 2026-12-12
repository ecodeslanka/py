<div class="page-head"><h1><?= e($t['name']) ?> <span class="badge"><?= e($t['status']) ?></span></h1>
  <div class="flex"><a class="btn" target="_blank" href="<?= url('/business/' . $t['slug']) ?>">Public page ↗</a></div></div>
<div class="grid grid-4">
  <div class="stat"><div class="label">Industry</div><div class="value" style="font-size:1.1rem"><?= e($t['industry']) ?></div><div class="sub">Template v<?= (int) val('SELECT version_no FROM template_versions WHERE id=?', [$t['template_version_id']]) ?></div></div>
  <div class="stat"><div class="label">Plan</div><div class="value" style="font-size:1.1rem"><?= e($sub['plan_name'] ?? '–') ?></div><div class="sub"><?= e($sub['status'] ?? '') ?> <?= $sub && $sub['trial_ends_at'] && $sub['status'] === 'trial' ? '· ends ' . e(nice_date($sub['trial_ends_at'])) : '' ?><?= $sub && $sub['current_period_end'] ? '· period ends ' . e(nice_date($sub['current_period_end'])) : '' ?></div></div>
  <div class="stat"><div class="label">Bookings / customers</div><div class="value"><?= (int) $counts['bookings'] ?> / <?= (int) $counts['customers'] ?></div></div>
  <div class="stat"><div class="label">Staff / services</div><div class="value"><?= (int) $counts['staff'] ?> / <?= (int) $counts['services'] ?></div></div>
</div>
<div class="grid grid-2 mt" style="align-items:start">
<div>
  <div class="card"><h3>Details</h3><p><?= icon('mail') ?> <?= e($t['email']) ?> · <?= icon('phone') ?> <?= e($t['phone']) ?><br><?= icon('map-pin') ?> <?= e($t['city']) ?> · <?= e($t['timezone']) ?> · <?= e($t['currency']) ?><br>Slug: /<?= e($t['slug']) ?><?= $t['custom_domain'] ? ' · ' . e($t['custom_domain']) : '' ?><br>Created <?= e(nice_dt($t['created_at'])) ?></p>
    <h4>Team</h4><ul class="list-plain small"><?php foreach ($members as $m): ?><li><?= e($m['name']) ?> (<?= e($m['email']) ?>) – <?= e($m['role']) ?><?= $m['status'] !== 'active' ? ' [disabled]' : '' ?></li><?php endforeach; ?></ul></div>
  <form method="post" action="<?= url('/admin/tenants/' . $t['id'] . '/impersonate') ?>" class="card"><?= csrf_field() ?><h3><?= icon('life-buoy') ?> Support access (audited)</h3>
    <label>Reason (required, recorded)<input name="reason" required minlength="5" placeholder="Ticket #123 – customer cannot edit services"></label>
    <label>Duration<select name="minutes"><option value="15">15 minutes</option><option value="30" selected>30 minutes</option><option value="60">60 minutes</option></select></label>
    <button class="btn btn-accent">Open tenant dashboard</button></form>
  <form method="post" action="<?= url('/admin/tenants/' . $t['id'] . '/status') ?>" class="card"><?= csrf_field() ?><h3>Account status</h3>
    <div class="form-grid"><label>Status<select name="status"><?php foreach (['trial', 'active', 'read_only', 'suspended', 'archived'] as $s): ?><option <?= selected($t['status'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></label>
      <label>Extend trial by (days)<input type="number" name="extend_trial_days" min="0" max="90" placeholder="0"></label>
      <label class="span-2">Reason / note<input name="reason"></label></div>
    <p class="small muted">Suspending or expiring never deletes data. Read-only lets the business view and export but not create bookings.</p><button class="btn">Update</button></form>
  <form method="post" action="<?= url('/admin/tenants/' . $t['id'] . '/migrate') ?>" class="card"><?= csrf_field() ?><h3>Template version</h3>
    <?php if (!$migration['version']): ?><p class="muted">On the latest published version.</p><?php else: ?>
      <p>A new template version is available. <strong><?= count($migration['changes']) ?></strong> untouched setting(s) will update automatically.
      <?php if ($migration['conflicts']): ?><br><strong><?= count($migration['conflicts']) ?></strong> customised setting(s): <?= e(implode(', ', array_keys($migration['conflicts']))) ?> – kept by default (new modules/fields merged in).<?php endif; ?></p>
      <label class="check"><input type="checkbox" name="include_conflicts" value="1"> Overwrite customised settings with template values</label><button class="btn btn-primary" data-confirm="Apply template migration?">Migrate</button><?php endif; ?></form>
</div>
<div>
  <form method="post" action="<?= url('/admin/tenants/' . $t['id'] . '/subscription') ?>" class="card"><?= csrf_field() ?><h3>Subscription</h3>
    <div class="form-grid"><label>Plan<select name="plan_id"><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" <?= selected($sub['plan_id'] ?? '', $p['id']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
      <label>Cycle<select name="cycle"><option value="monthly">Monthly</option><option value="annual">Annual</option><option value="onetime">One-time licence</option></select></label>
      <label>Custom price (optional)<input type="number" step="0.01" name="custom_price"></label><label class="check"><input type="checkbox" name="mark_active" value="1"> Mark active now (paid offline)</label></div>
    <details><summary class="small">Custom limits (enterprise / grandfathering)</summary><div class="form-grid mt"><?php foreach ($usage as $k => [$l, $used, $lim]): ?><label class="small"><?= e($l) ?> <span class="muted">(now <?= $lim === null ? '∞' : $lim ?>)</span><input name="limit[<?= $k ?>]" placeholder="number or 'unlimited'"></label><?php endforeach; ?></div></details>
    <button class="btn btn-primary mt" data-confirm="Change subscription? Invoices are raised automatically.">Apply</button></form>
  <div class="card"><h3>Usage</h3><table class="table small"><?php foreach ($usage as $k => [$l, $used, $lim]): ?><tr><td><?= e($l) ?></td><td class="right"><?= $used ?> / <?= $lim === null ? '∞' : $lim ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h3>Invoices</h3><table class="table small"><?php foreach ($invoices as $i): ?><tr><td><?= e($i['number']) ?><br><span class="muted"><?= e($i['type']) ?></span></td><td><span class="badge"><?= e($i['status']) ?></span></td><td class="right"><?= money($i['total'], $i['currency']) ?></td>
    <td><?php if (in_array($i['status'], ['open', 'overdue'], true)): ?><form method="post" action="<?= url('/admin/invoices/' . $i['id'] . '/pay') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm">Mark paid</button></form><?php endif; ?></td></tr><?php endforeach; ?></table>
    <form method="post" action="<?= url('/admin/tenants/' . $t['id'] . '/invoice') ?>" class="mt"><?= csrf_field() ?><h4>New invoice (add-on, customisation…)</h4><div class="form-grid">
      <label>Description<input name="description" required></label><label>Type<select name="type"><option value="addon">Add-on</option><option value="custom">Customisation / other</option><option value="setup_fee">Setup fee</option><option value="subscription">Subscription</option></select></label>
      <label>Amount<input type="number" step="0.01" name="amount" required></label><label>Due date<input type="date" name="due_date"></label></div><button class="btn btn-sm">Create invoice</button></form></div>
  <div class="card"><h3>Recent activity</h3><ul class="list-plain small"><?php foreach ($audit as $a): ?><li><?= e(nice_dt($a['created_at'])) ?> · <?= e($a['name'] ?: 'system') ?> · <code><?= e($a['action']) ?></code></li><?php endforeach; ?></ul></div>
</div></div>
