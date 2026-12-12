<h1 class="center">Choose a new password</h1>
<form method="post"><?= csrf_field() ?>
  <label>New password<input type="password" name="password" required minlength="8"></label>
  <label>Confirm password<input type="password" name="password_confirm" required minlength="8"></label>
  <button class="btn btn-primary btn-block">Update password</button>
</form>
