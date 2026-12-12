<h1 class="center">Forgot password</h1>
<form method="post"><?= csrf_field() ?>
  <label>Email<input type="email" name="email" required></label>
  <button class="btn btn-primary btn-block">Send reset link</button>
</form>
<p class="center small mt"><a href="<?= url('/login') ?>">Back to login</a></p>
