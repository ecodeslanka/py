<div class="page-head"><div><h1>Platform Settings</h1><div class="sub">SaaS sign-up and support details.</div></div></div>
<form method="post" class="card" style="max-width:760px">
  <?= csrf_field() ?>
  <div class="card-body"><div class="form-grid">
    <div class="col-12"><label class="check"><input type="checkbox" name="allow_registration" value="1"<?= checked(setting('allow_registration', '1') === '1') ?>> Allow new shops to sign up from the login page</label></div>
    <div class="field col-4"><label>Free trial (days)</label><input type="number" name="trial_days" min="0" max="365" value="<?= e(setting('trial_days', '14')) ?>"></div>
    <div class="field col-4"><label>Support name</label><input name="support_name" value="<?= e(setting('support_name', POWERED_BY)) ?>"></div>
    <div class="field col-4"><label>Support phone</label><input name="support_phone" value="<?= e(setting('support_phone', '0769778608')) ?>"></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('check') ?>Save</button></div></div>
</form>
<div class="card" style="max-width:760px"><div class="card-head"><h2>System</h2></div><div class="card-body">
  <dl class="kv">
    <dt>Version</dt><dd><?= e(APP_VERSION) ?></dd>
    <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
    <dt>Database</dt><dd><?= e(DB::value('SELECT VERSION()')) ?></dd>
    <dt>Timezone</dt><dd><?= e(date_default_timezone_get()) ?></dd>
    <dt>Max upload</dt><dd><?= e(ini_get('upload_max_filesize')) ?> (post <?= e(ini_get('post_max_size')) ?>)</dd>
    <dt>Storage writable</dt><dd><?= is_writable(STORAGE_PATH) ? 'Yes' : '<b style="color:var(--danger)">No</b>' ?></dd>
  </dl>
</div></div>
