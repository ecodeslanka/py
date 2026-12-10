<h1 class="h6 text-center text-navy">Choose a new password</h1>
<form method="post" action="<?= url('password/reset') ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <input class="form-control mb-2" type="password" name="password" required minlength="8" placeholder="New password" autocomplete="new-password">
  <input class="form-control mb-3" type="password" name="password2" required minlength="8" placeholder="Repeat new password" autocomplete="new-password">
  <button class="btn btn-primary w-100">Update password</button>
</form>
