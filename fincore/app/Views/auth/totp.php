<h1 class="h6 text-center text-navy">Two-step verification</h1>
<p class="text-center text-muted small">Enter the 6-digit code from your authenticator app.</p>
<form method="post" action="<?= url('login/totp') ?>">
  <?= csrf_field() ?>
  <input class="form-control form-control-lg text-center mb-3" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus autocomplete="one-time-code" placeholder="000000">
  <button class="btn btn-primary w-100">Verify</button>
</form>
