<div class="page-head"><h1>Platform staff</h1></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><table class="table"><tr><th>Name</th><th>Role</th><th>Last login</th><th></th></tr><?php foreach ($users as $u): ?><tr><td><?= e($u['name']) ?><br><span class="small muted"><?= e($u['email']) ?></span></td><td><?= e($u['platform_role'] ?: 'super_admin') ?></td><td class="small"><?= $u['last_login_at'] ? e(nice_dt($u['last_login_at'])) : '–' ?></td>
    <td><?php if ((int) $u['id'] !== (int) current_user()['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="remove" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Remove platform access?">Remove</button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>Add platform staff</h3><label>Name<input name="name"></label><label>Email<input type="email" name="email" required></label>
    <label>Role<select name="platform_role"><option value="support">Support (tenants, tickets, tutorials)</option><option value="billing">Billing (plans, invoices)</option><option value="content">Content (tutorials, templates)</option><option value="super_admin">Super admin (everything)</option></select></label><button class="btn btn-primary">Add</button></form>
</div>
