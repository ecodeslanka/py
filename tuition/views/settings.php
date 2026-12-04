<?php
$tab = get('tab', 'institute');

if (is_post()) {
    $a = post('action');
    try {
        if ($a === 'institute') {
            foreach (['inst_name', 'inst_address', 'inst_email', 'inst_mobile', 'inst_landline', 'admin_mobile', 'inst_website'] as $k) set_setting($k, post($k));
            if (post('inst_name') === '') set_setting('inst_name', 'My Tuition Institute');
            $cc = post('card_color');
            if (preg_match('~^#[0-9a-fA-F]{6}$~', $cc)) set_setting('card_color', $cc);
            $logo = upload_image('logo', 'logo');
            if ($logo) {
                $old = setting('inst_logo');
                if ($old && is_file(ROOT . '/uploads/' . $old)) @unlink(ROOT . '/uploads/' . $old);
                set_setting('inst_logo', $logo);
            }
            if (post('remove_logo')) set_setting('inst_logo', '');
            flash('Institute settings saved.');
        } elseif ($a === 'admission') {
            set_setting('admission_enabled', post('admission_enabled') ? '1' : '0');
            set_setting('admission_fee', max(0, (float)post('admission_fee')));
            set_setting('grace_before', max(0, (int)post('grace_before')));
            set_setting('grace_after', max(0, (int)post('grace_after')));
            flash('Fee & attendance settings saved.');
        } elseif ($a === 'sms') {
            set_setting('sms_enabled', post('sms_enabled') ? '1' : '0');
            set_setting('sms_method', post('sms_method') === 'url' ? 'url' : 'api');
            set_setting('sms_username', post('sms_username'));
            if (post('sms_password') !== '') set_setting('sms_password', post('sms_password'));
            set_setting('sms_mask', mb_substr(post('sms_mask'), 0, 11));
            if (post('sms_url_key') !== '') set_setting('sms_url_key', post('sms_url_key'));
            foreach (['sms_attendance', 'sms_payment', 'sms_idcard'] as $k) set_setting($k, post($k) ? '1' : '0');
            foreach (['tpl_idcard', 'tpl_attendance', 'tpl_payment', 'tpl_admission'] as $k) if (post($k) !== '') set_setting($k, post($k));
            set_setting('sms_token', ''); // force new login with new credentials
            set_setting('sms_token_exp', '0');
            flash('SMS settings saved.');
        } elseif ($a === 'sms_test') {
            setting('__reload');
            $to = post('test_mobile') ?: setting('admin_mobile');
            [$ok, $msg] = sms_send($to, 'Test SMS from ' . setting('inst_name') . ' - ' . date('Y-m-d H:i'), 'test');
            flash($ok ? 'Test SMS sent to ' . $to : 'Test failed: ' . $msg, $ok ? 'success' : 'danger');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('settings?tab=' . ($a === 'sms_test' ? 'sms' : $a));
}

$v = fn($k) => e(setting($k));
$chk = fn($k) => setting($k) === '1' ? 'checked' : '';
layout_start('Settings', 'settings');
?>
<div class="page-head m-hide-title"><div><h2>Settings</h2><p>Institute details, admission fee and Dialog eSMS.</p></div></div>
<div class="tabs">
    <a href="?tab=institute" class="<?= $tab === 'institute' ? 'active' : '' ?>"><?= icon('home', 16) ?> Institute</a>
    <a href="?tab=admission" class="<?= $tab === 'admission' ? 'active' : '' ?>"><?= icon('money', 16) ?> Fees & attendance</a>
    <a href="?tab=sms" class="<?= $tab === 'sms' ? 'active' : '' ?>"><?= icon('sms', 16) ?> Dialog eSMS</a>
</div>

<?php if ($tab === 'institute'): ?>
<form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="institute">
    <div class="card-head"><h3>Institute setting</h3></div>
    <div class="form-grid">
        <div class="field full"><label>Institute name <span class="req">*</span></label><input type="text" name="inst_name" required value="<?= $v('inst_name') ?>"></div>
        <div class="field full"><label>Address</label><input type="text" name="inst_address" value="<?= $v('inst_address') ?>"></div>
        <div class="field"><label>Email</label><input type="email" name="inst_email" value="<?= $v('inst_email') ?>"></div>
        <div class="field"><label>Website</label><input type="text" name="inst_website" value="<?= $v('inst_website') ?>" placeholder="www.example.lk"></div>
        <div class="field"><label>Mobile</label><input type="tel" name="inst_mobile" value="<?= $v('inst_mobile') ?>"></div>
        <div class="field"><label>Landline</label><input type="tel" name="inst_landline" value="<?= $v('inst_landline') ?>"></div>
        <div class="field"><label>Admin mobile no</label><input type="tel" name="admin_mobile" value="<?= $v('admin_mobile') ?>"><span class="hint">Used for test SMS.</span></div>
        <div class="field"><label>ID card colour</label><input type="color" name="card_color" value="<?= $v('card_color') ?>" style="height:44px;padding:4px;width:100%;border:1.5px solid var(--line);border-radius:10px"></div>
        <div class="field full"><label>Logo upload</label>
            <div class="flex">
                <?php if (logo_url()): ?><img src="<?= e(logo_url()) ?>" alt="Logo" style="width:64px;height:64px;object-fit:contain;border-radius:12px;border:1px solid var(--line);background:#fff;padding:4px"><?php endif; ?>
                <input type="file" name="logo" accept="image/*" style="flex:1">
                <?php if (logo_url()): ?><label class="check small"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label><?php endif; ?>
            </div><span class="hint">PNG with transparent background looks best on the ID card. Max 3MB.</span></div>
    </div>
    <div class="flex mt" style="justify-content:flex-end"><button class="btn" type="submit">Save institute</button></div>
</form>

<?php elseif ($tab === 'admission'): ?>
<form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="admission">
    <div class="card-head"><h3>Admission fee</h3></div>
    <label class="switch"><span class="s-text"><strong>Admission fee enable</strong><small>Show the admission fee when registering a student. Unpaid fees show as pending.</small></span>
        <input type="checkbox" name="admission_enabled" value="1" <?= $chk('admission_enabled') ?>><span class="slider"></span></label>
    <div class="field mt" style="max-width:320px"><label>Default admission fee (Rs.)</label><input type="number" name="admission_fee" min="0" step="0.01" value="<?= $v('admission_fee') ?>"></div>
    <div class="card-head mt"><h3>Auto attendance time window</h3></div>
    <p class="small muted">Quick attendance detects a class as “running” from this many minutes before its start time until this many minutes after its end time.</p>
    <div class="form-grid" style="max-width:520px">
        <div class="field"><label>Minutes before start</label><input type="number" name="grace_before" min="0" max="240" value="<?= $v('grace_before') ?>"></div>
        <div class="field"><label>Minutes after end</label><input type="number" name="grace_after" min="0" max="240" value="<?= $v('grace_after') ?>"></div>
    </div>
    <div class="flex mt" style="justify-content:flex-end"><button class="btn" type="submit">Save</button></div>
</form>

<?php else: ?>
<form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="sms">
    <div class="card-head"><h3>Dialog eSMS settings</h3><a class="btn btn-sm btn-light" href="<?= url('sms-log') ?>">SMS log</a></div>
    <label class="switch"><span class="s-text"><strong>Enable SMS</strong><small>Main switch. When off, no SMS is sent at all.</small></span>
        <input type="checkbox" name="sms_enabled" value="1" <?= $chk('sms_enabled') ?>><span class="slider"></span></label>
    <div class="form-grid mt">
        <div class="field full"><label>Connection method</label>
            <div class="seg">
                <label><input type="radio" name="sms_method" value="api" <?= setting('sms_method') !== 'url' ? 'checked' : '' ?>><span>Username & password (API)</span></label>
                <label><input type="radio" name="sms_method" value="url" <?= setting('sms_method') === 'url' ? 'checked' : '' ?>><span>URL message key (GET)</span></label>
            </div></div>
        <div class="field m-api"><label>eSMS username</label><input type="text" name="sms_username" value="<?= $v('sms_username') ?>" autocomplete="off"></div>
        <div class="field m-api"><label>eSMS password</label><input type="password" name="sms_password" placeholder="<?= setting('sms_password') ? '•••••••• (saved)' : '' ?>" autocomplete="new-password"></div>
        <div class="field full m-url"><label>URL message key (esmsqk)</label><input type="password" name="sms_url_key" placeholder="<?= setting('sms_url_key') ? '•••••••• (saved)' : 'Generate in the eSMS portal' ?>" autocomplete="off"></div>
        <div class="field"><label>Sender mask (source address)</label><input type="text" name="sms_mask" maxlength="11" value="<?= $v('sms_mask') ?>" placeholder="Leave empty for default mask"></div>
    </div>

    <div class="card-head mt"><h3>Send SMS for</h3></div>
    <label class="switch"><span class="s-text"><strong>Send student attendance SMS</strong><small>When attendance is marked</small></span><input type="checkbox" name="sms_attendance" value="1" <?= $chk('sms_attendance') ?>><span class="slider"></span></label>
    <label class="switch"><span class="s-text"><strong>Send student payment SMS</strong><small>Class fees and admission fee</small></span><input type="checkbox" name="sms_payment" value="1" <?= $chk('sms_payment') ?>><span class="slider"></span></label>
    <label class="switch"><span class="s-text"><strong>Send student ID with card details SMS</strong><small>On registration, with the ID card link</small></span><input type="checkbox" name="sms_idcard" value="1" <?= $chk('sms_idcard') ?>><span class="slider"></span></label>

    <div class="card-head mt"><h3>Message templates</h3><span class="small muted">{institute} {name} {id} {link} {class} {month} {amount} {date} {time}</span></div>
    <div class="form-grid">
        <div class="field"><label>Student ID SMS</label><textarea name="tpl_idcard"><?= $v('tpl_idcard') ?></textarea></div>
        <div class="field"><label>Attendance SMS</label><textarea name="tpl_attendance"><?= $v('tpl_attendance') ?></textarea></div>
        <div class="field"><label>Payment SMS</label><textarea name="tpl_payment"><?= $v('tpl_payment') ?></textarea></div>
        <div class="field"><label>Admission fee SMS</label><textarea name="tpl_admission"><?= $v('tpl_admission') ?></textarea></div>
    </div>
    <div class="flex mt" style="justify-content:flex-end"><button class="btn" type="submit">Save SMS settings</button></div>
</form>

<form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="sms_test">
    <div class="card-head"><h3>Send a test SMS</h3><?= setting('sms_enabled') === '1' ? '<span class="badge good">SMS enabled</span>' : '<span class="badge warn">SMS disabled</span>' ?></div>
    <div class="flex"><input type="tel" name="test_mobile" placeholder="<?= $v('admin_mobile') ?: '07X XXX XXXX' ?>" style="flex:1;min-width:180px"><button class="btn" type="submit"><?= icon('sms') ?> Send test</button></div>
</form>
<script>
(function () {
    const sync = () => {
        const url = document.querySelector('input[name=sms_method]:checked').value === 'url';
        document.querySelectorAll('.m-api').forEach((e) => e.style.display = url ? 'none' : '');
        document.querySelectorAll('.m-url').forEach((e) => e.style.display = url ? '' : 'none');
    };
    document.querySelectorAll('input[name=sms_method]').forEach((r) => r.addEventListener('change', sync)); sync();
})();
</script>
<?php endif; ?>
<?php layout_end();
