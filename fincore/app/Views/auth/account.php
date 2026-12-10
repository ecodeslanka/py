<?php use App\Core\Totp; ?>
<div class="fc-page-head"><h1><?= e(t('my_account')) ?></h1><span class="fc-sub">@<?= e($u['username']) ?></span></div>
<?php if ($u['must_change_password']): ?><div class="alert alert-warning py-2">You must set a new password before using the system.</div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card"><div class="card-header">Profile</div><div class="card-body">
      <form method="post" action="<?= url('account') ?>"><?= csrf_field() ?>
        <label class="form-label">Full name</label><input class="form-control mb-2" name="full_name" value="<?= e($u['full_name']) ?>" required>
        <label class="form-label">Email</label><input class="form-control mb-2" type="email" name="email" value="<?= e($u['email']) ?>">
        <label class="form-label">Mobile</label><input class="form-control mb-2" name="phone" value="<?= e($u['phone']) ?>">
        <label class="form-label"><?= e(t('common.language')) ?></label>
        <select class="form-select mb-3" name="language"><?= options(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'], $u['language']) ?></select>
        <button class="btn btn-primary btn-sm"><?= e(t('common.save')) ?></button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card"><div class="card-header">Change password</div><div class="card-body">
      <form method="post" action="<?= url('account/password') ?>"><?= csrf_field() ?>
        <label class="form-label">Current password</label><input class="form-control mb-2" type="password" name="current" required autocomplete="current-password">
        <label class="form-label">New password</label><input class="form-control mb-2" type="password" name="password" required minlength="8" autocomplete="new-password">
        <label class="form-label">Repeat new password</label><input class="form-control mb-3" type="password" name="password2" required minlength="8" autocomplete="new-password">
        <button class="btn btn-primary btn-sm">Change password</button>
        <div class="form-text">At least 8 characters with letters and numbers.</div>
      </form>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card"><div class="card-header">Two-step verification (MFA)</div><div class="card-body">
      <?php if ($totp['totp_enabled']): ?>
        <p class="text-success"><i class="bi bi-shield-lock"></i> Enabled.</p>
        <form method="post" action="<?= url('account/totp') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="disable">
          <input class="form-control mb-2" type="password" name="current" placeholder="Current password" required>
          <button class="btn btn-outline-danger btn-sm">Disable</button></form>
      <?php else: ?>
        <p class="small">Recommended for administrators. Add this key to Google/Microsoft Authenticator (manual entry, time based):</p>
        <code class="d-block p-2 bg-light mb-2 user-select-all"><?= e(chunk_split($totp['totp_secret'], 4, ' ')) ?></code>
        <p class="small text-muted text-break">URI: <?= e(Totp::uri($totp['totp_secret'], $u['username'])) ?></p>
        <form method="post" action="<?= url('account/totp') ?>" class="d-flex gap-2"><?= csrf_field() ?>
          <input class="form-control" name="code" inputmode="numeric" maxlength="7" placeholder="6-digit code" required>
          <button class="btn btn-violet btn-sm">Enable</button></form>
      <?php endif; ?>
    </div></div>
  </div>
</div>
