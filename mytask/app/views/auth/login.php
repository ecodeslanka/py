<h1 class="center">Welcome back</h1>
<form method="post">
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-primary btn-block">Log in</button>
</form>
<p class="center small mt"><a href="<?= url('/forgot-password') ?>">Forgot password?</a> · New here? <a href="<?= url('/register') ?>">Start a free trial</a></p>
