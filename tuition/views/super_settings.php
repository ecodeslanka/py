<?php
if (is_post()) {
    $old = ['platform_name' => setting('platform_name'), 'platform_tagline' => setting('platform_tagline')];
    $new = ['platform_name' => post('platform_name') ?: 'Tuition Cloud', 'platform_tagline' => post('platform_tagline')];
    foreach ($new as $k => $v) set_setting($k, $v, 0);
    $ch = audit_diff($old, $new, ['platform_name' => 'Platform name', 'platform_tagline' => 'Tagline']);
    if ($ch) audit('update', 'settings', null, 'Changed platform settings: ' . changes_text($ch), $ch, null);
    flash('Platform settings saved.');
    redirect('super-settings');
}
layout_start('Platform settings', 'super-settings');
?>
<form method="post" class="card" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="card-head"><h3><?= icon('settings') ?> Platform</h3></div>
    <div class="field mb"><label>Platform name</label><input type="text" name="platform_name" value="<?= e(setting('platform_name')) ?>"><span class="hint">Shown on the login page.</span></div>
    <div class="field mb"><label>Tagline</label><input type="text" name="platform_tagline" value="<?= e(setting('platform_tagline')) ?>"></div>
    <button class="btn" type="submit">Save</button>
    <p class="small muted mt">Change your own super admin password in <a href="<?= url('account') ?>">My account</a>.</p>
</form>
<?php layout_end();
