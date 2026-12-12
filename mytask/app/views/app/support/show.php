<div class="page-head"><h1><?= e($tk['subject']) ?> <span class="badge"><?= e($tk['status']) ?></span></h1><a class="btn" href="<?= url($admin ? '/admin/support' : '/app/support') ?>">Back</a></div>
<?php if ($admin): ?><p>Tenant: <a href="<?= url('/admin/tenants/' . $tk['tenant_id']) ?>"><?= e($tk['tenant_name']) ?></a> · priority <?= e($tk['priority']) ?></p><?php endif; ?>
<?php foreach ($messages as $m): ?><div class="card" style="<?= $m['is_super_admin'] ? 'border-left:4px solid var(--green)' : '' ?><?= $m['is_internal'] ? ';background:#fffbea' : '' ?>">
  <div class="small muted"><strong><?= e($m['name']) ?></strong><?= $m['is_super_admin'] ? ' · MyTask support' : '' ?><?= $m['is_internal'] ? ' · internal note' : '' ?> · <?= e(nice_dt($m['created_at'])) ?></div><p><?= nl2br(e($m['body'])) ?></p></div><?php endforeach; ?>
<form method="post" class="card"><?= csrf_field() ?><label>Reply<textarea name="body" rows="4"></textarea></label>
  <?php if ($admin): ?><div class="form-grid">
    <label>Status<select name="status"><?php foreach (['open', 'pending', 'resolved', 'closed'] as $s): ?><option <?= selected($tk['status'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></label>
    <label>Priority<select name="priority"><?php foreach (['low', 'normal', 'high', 'urgent'] as $s): ?><option <?= selected($tk['priority'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></label>
    <label>Assigned to<select name="assigned_to"><option value="">–</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected($tk['assigned_to'], $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <label class="check"><input type="checkbox" name="is_internal" value="1"> Internal note (not visible to customer)</label></div>
  <?php endif; ?>
  <div class="flex"><button class="btn btn-primary">Send</button><?php if (!$admin && $tk['status'] !== 'resolved'): ?><button class="btn" name="close" value="1">Send & mark resolved</button><?php endif; ?></div></form>
