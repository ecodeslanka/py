<div class="page-head"><div><h1><?= e($title) ?></h1><div class="sub">Mobile and NIC are validated; birthday is filled automatically from the NIC.</div></div>
  <div class="actions"><a class="btn" href="<?= url('customers') ?>"><?= icon('chevron-left') ?>Back</a></div></div>
<form method="post" action="<?= url('customers/save') ?>" class="card" style="max-width:860px">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
  <div class="card-body">
    <div class="form-grid">
      <div class="field col-6"><label class="req">Full name</label><input name="name" value="<?= e($c['name'] ?? '') ?>" required maxlength="150"></div>
      <div class="field col-3"><label>Mobile</label><input name="mobile" value="<?= e($c['mobile'] ?? '') ?>" placeholder="07XXXXXXXX"></div>
      <div class="field col-3"><label>NIC</label><input name="nic" value="<?= e($c['nic'] ?? '') ?>" data-nic placeholder="199012345678"></div>
      <div class="field col-4"><label>Email</label><input type="email" name="email" value="<?= e($c['email'] ?? '') ?>"></div>
      <div class="field col-4"><label>Birthday</label><input type="date" name="birthday" value="<?= e($c['birthday'] ?? '') ?>" data-birthday></div>
      <div class="field col-4"><label>Address</label><input name="address" value="<?= e($c['address'] ?? '') ?>"></div>
      <div class="field col-12"><label>Notes</label><textarea name="notes"><?= e($c['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="form-actions"><a class="btn" href="<?= url('customers') ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?>Save customer</button></div>
  </div>
</form>
