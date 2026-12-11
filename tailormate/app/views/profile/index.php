<div class="page-head"><div><h1>My Profile</h1><div class="sub">Update your name, mobile and password.</div></div></div>
<form method="post" class="card" style="max-width:720px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-grid">
      <div class="field col-6"><label class="req">Name</label><input name="name" value="<?= e($user['name']) ?>" required></div>
      <div class="field col-6"><label>Mobile</label><input name="mobile" value="<?= e($user['mobile']) ?>"></div>
      <div class="field col-12"><label>Email (sign-in)</label><input value="<?= e($user['email']) ?>" disabled></div>
    </div>
    <hr>
    <h3 style="margin-bottom:10px">Change password</h3>
    <div class="form-grid">
      <div class="field col-4"><label>Current password</label><input type="password" name="current_password" autocomplete="current-password"></div>
      <div class="field col-4"><label>New password</label><input type="password" name="new_password" minlength="8" autocomplete="new-password"></div>
      <div class="field col-4"><label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary"><?= icon('check') ?>Save changes</button></div>
  </div>
</form>
