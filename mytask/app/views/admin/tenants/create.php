<div class="page-head"><h1>New tenant</h1><a class="btn" href="<?= url('/admin/tenants') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?><div class="form-grid">
  <label>Business name<input name="name" value="<?= e(old('name')) ?>" required></label>
  <label>Industry template<select name="template_id"><?php foreach ($templates as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['industry']) ?> – <?= e($t['name']) ?></option><?php endforeach; ?></select></label>
  <label>Owner name<input name="owner_name" value="<?= e(old('owner_name')) ?>"></label><label>Owner email<input type="email" name="owner_email" value="<?= e(old('owner_email')) ?>" required></label>
  <label>Phone<input name="phone" value="<?= e(old('phone')) ?>"></label><label>City<input name="city" value="<?= e(old('city')) ?>"></label>
  <label>Plan<select name="plan_id"><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
  <label>Timezone<input name="timezone" value="Asia/Colombo"></label>
  <label class="check span-2"><input type="checkbox" name="samples" value="1" checked> Create sample services (owner can edit/delete)</label></div>
  <p class="small muted">The owner receives an email to set their password.</p><button class="btn btn-primary">Create tenant</button></form>
