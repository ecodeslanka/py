<?php
/**
 * Super Admin (platform owner) panel
 *   /super                 overview
 *   /super/shops           all shops (filter + search)
 *   /super/view/{id}       shop details: trial days, expiry, status, users, log
 *   /super/add             create a shop
 *   /super/settings        platform settings (default trial days, registration, support contacts)
 *   /super/log             activity log
 *   /super/demo            (POST) load / reset / delete the demo shop (demo / demo123)
 */
require_once APP_ROOT . '/app/demo_seed.php';

if ($action === 'demo' && is_post()) {
    require_super();
    check_csrf();
    $do = post('do');
    try {
        if ($do === 'load') {
            @set_time_limit(120);
            $tid = demo_reset();
            tenant_log($tid, 'demo', 'Demo data loaded');
            flash('success', 'Demo shop is ready. Sign in with ' . DEMO_ADMIN['username'] . ' / ' . DEMO_ADMIN['password'] . ' (staff: ' . DEMO_STAFF['username'] . ' / ' . DEMO_STAFF['password'] . ').');
        } elseif ($do === 'delete' && ($tid = demo_tenant_id())) {
            delete_tenant($tid);
            save_platform_setting('demo_tenant_id', 0);
            flash('success', 'Demo shop deleted.');
        } elseif ($do === 'login-hint') {
            save_platform_setting('demo_on_login', post('on') ? '1' : '0');
            flash('success', post('on') ? 'The demo login is now shown on the sign-in page.' : 'The demo login is hidden from the sign-in page.');
        }
    } catch (Throwable $e) {
        flash('error', 'Demo data: ' . $e->getMessage());
    }
    redirect('super');
}

/* -------- back from "Open shop" (the session is the shop's admin at this point) */
if ($action === 'return') {
    if (is_post() && impersonating()) {
        check_csrf();
        $tid = tenant_id();
        session_regenerate_id(true);
        $_SESSION['user'] = $_SESSION['super_user'];
        unset($_SESSION['super_user']);
        set_tenant(0);
        redirect($tid ? 'super/view/' . $tid : 'super');
    }
    redirect('');
}

require_super();

if (in_array($action, ['update', 'backup'], true)) { require APP_ROOT . '/pages/super_update.php'; return; }

$states = ['trial' => 'On trial', 'active' => 'Active (paid)', 'expired' => 'Expired', 'suspended' => 'Suspended'];
$expiryCase = "CASE WHEN status='suspended' THEN 'suspended' WHEN expires_on IS NOT NULL AND expires_on < CURDATE() THEN 'expired' ELSE status END";

/** Change a shop's expiry and keep trial_days in step with it */
function super_set_expiry(array $t, ?string $date, string $why): void
{
    $trialDays = (int)$t['trial_days'];
    if ($t['status'] === 'trial' && $date) $trialDays = max(0, (int)round((strtotime($date) - strtotime(substr($t['created_at'], 0, 10))) / 86400));
    q("UPDATE tenants SET expires_on=?, trial_days=? WHERE id=?", [$date, $trialDays, $t['id']]);
    tenant_log((int)$t['id'], 'expiry', $why . ' → ' . ($date ? fdate($date) : 'no expiry'));
}

/* ================================================================ actions */
if ($id && is_post() && in_array($action, ['save', 'extend', 'status', 'open', 'delete', 'reset-password', 'user-toggle'], true)) {
    check_csrf();
    $t = row("SELECT * FROM tenants WHERE id=?", [$id]);
    if (!$t) { flash('error', 'Shop not found.'); redirect('super/shops'); }

    if ($action === 'save') {
        $name = post('name');
        $status = array_key_exists(post('status'), ['trial' => 1, 'active' => 1, 'suspended' => 1]) ? post('status') : $t['status'];
        $trialDays = max(0, (int)post('trial_days'));
        $noExpiry = (bool)post('no_expiry');
        $exp = post('expires_on');
        if ($name === '') { flash('error', 'Shop name is required.'); redirect('super/view/' . $id); }
        if (!$noExpiry && $exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) { flash('error', 'Invalid expiry date.'); redirect('super/view/' . $id); }

        // Trial days changed -> expiry = registration date + trial days. Otherwise the expiry date field wins.
        if ($noExpiry) $newExp = null;
        elseif ($status === 'trial' && $trialDays !== (int)$t['trial_days']) $newExp = date('Y-m-d', strtotime(substr($t['created_at'], 0, 10) . " +$trialDays days"));
        else $newExp = $exp !== '' ? $exp : $t['expires_on'];
        if ($status === 'trial' && $newExp) $trialDays = max(0, (int)round((strtotime($newExp) - strtotime(substr($t['created_at'], 0, 10))) / 86400));

        q("UPDATE tenants SET name=?, owner_name=?, email=?, mobile=?, address=?, status=?, trial_days=?, expires_on=?, plan_name=?, max_users=?, notes=? WHERE id=?",
            [$name, post('owner_name'), post('email'), post('mobile'), post('address'), $status, $trialDays, $newExp, post('plan_name'), max(0, (int)post('max_users')), post('notes'), $id]);
        $chg = [];
        if ($status !== $t['status']) $chg[] = "status {$t['status']} → $status";
        if ($trialDays !== (int)$t['trial_days']) $chg[] = "trial days {$t['trial_days']} → $trialDays";
        if ($newExp !== $t['expires_on']) $chg[] = 'expiry ' . ($t['expires_on'] ? fdate($t['expires_on']) : 'none') . ' → ' . ($newExp ? fdate($newExp) : 'none');
        tenant_log($id, 'updated', $chg ? implode(', ', $chg) : 'details edited');
        flash('success', 'Shop saved.' . ($newExp ? ' Expires on ' . fdate($newExp) . '.' : ' No expiry.'));
    }

    if ($action === 'extend') {
        $days = (int)post('days');
        if ($days === 0 || abs($days) > 3650) { flash('error', 'Enter the number of days to add (use a minus number to remove days).'); redirect('super/view/' . $id); }
        // adding days to an expired shop counts from today; otherwise from the current expiry
        $from = (!$t['expires_on'] || ($days > 0 && $t['expires_on'] < date('Y-m-d'))) ? date('Y-m-d') : $t['expires_on'];
        $new = date('Y-m-d', strtotime("$from " . ($days > 0 ? '+' : '') . "$days days"));
        if (post('activate')) q("UPDATE tenants SET status='active' WHERE id=?", [$id]);
        $t = row("SELECT * FROM tenants WHERE id=?", [$id]);
        super_set_expiry($t, $new, ($days > 0 ? '+' : '') . "$days days" . (post('activate') ? ' (activated as paid)' : ''));
        flash('success', ($days > 0 ? "Added $days" : 'Removed ' . abs($days)) . ' day(s). New expiry: ' . fdate($new) . '.');
    }

    if ($action === 'status') {
        $s = post('status');
        if (in_array($s, ['trial', 'active', 'suspended'], true)) {
            q("UPDATE tenants SET status=? WHERE id=?", [$s, $id]);
            tenant_log($id, 'status', "{$t['status']} → $s");
            flash('success', 'Status changed to ' . $s . '.');
        }
    }

    if ($action === 'open') {
        $admin = row("SELECT * FROM users WHERE tenant_id=? AND user_type='admin' AND active=1 ORDER BY id LIMIT 1", [$id]);
        if (!$admin) { flash('error', 'This shop has no active admin user.'); redirect('super/view/' . $id); }
        tenant_log($id, 'opened', 'Super admin opened the shop');
        $super = user();
        session_regenerate_id(true);
        unset($admin['password_hash']);
        $_SESSION['super_user'] = $super;
        $_SESSION['user'] = $admin;
        redirect('');
    }

    if ($action === 'delete') {
        if (post('confirm_id') !== (string)$id) { flash('error', 'Type the shop ID to confirm deleting it.'); redirect('super/view/' . $id); }
        delete_tenant($id);
        flash('success', 'Shop "' . $t['name'] . '" and all its data were deleted.');
        redirect('super/shops');
    }

    if ($action === 'reset-password') {
        $uid = (int)post('user_id');
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 6) flash('error', 'Password must be at least 6 characters.');
        elseif (!val("SELECT COUNT(*) FROM users WHERE id=? AND tenant_id=?", [$uid, $id])) flash('error', 'User not found.');
        else {
            q("UPDATE users SET password_hash=? WHERE id=? AND tenant_id=?", [password_hash($pw, PASSWORD_DEFAULT), $uid, $id]);
            tenant_log($id, 'password', 'Password reset for user #' . $uid);
            flash('success', 'Password changed.');
        }
    }

    if ($action === 'user-toggle') {
        $uid = (int)post('user_id');
        q("UPDATE users SET active = 1 - active WHERE id=? AND tenant_id=?", [$uid, $id]);
        flash('success', 'User updated.');
    }
    redirect('super/view/' . $id);
}

/* ================================================================ add shop */
if ($action === 'add') {
    $f = ['shop_name' => '', 'full_name' => '', 'mobile' => '', 'email' => '', 'address' => '', 'username' => '', 'status' => 'trial', 'days' => platform_setting('default_trial_days', 14)];
    if (is_post()) {
        check_csrf();
        foreach ($f as $k => $_) $f[$k] = post($k);
        $pw = (string)($_POST['password'] ?? '');
        $err = '';
        if ($f['shop_name'] === '') $err = 'Shop name is required.';
        elseif (!preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $f['username'])) $err = 'Username must be 3-60 characters (letters, numbers, . _ @ -).';
        elseif (val("SELECT COUNT(*) FROM users WHERE username=?", [$f['username']])) $err = 'That username is already taken.';
        elseif (strlen($pw) < 6) $err = 'Password must be at least 6 characters.';
        elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'E-mail address looks wrong.';
        if ($err) flash('error', $err);
        else {
            $status = in_array($f['status'], ['trial', 'active'], true) ? $f['status'] : 'trial';
            $tid = create_tenant(['name' => $f['shop_name'], 'mobile' => $f['mobile'], 'email' => $f['email'], 'address' => $f['address']],
                ['username' => $f['username'], 'full_name' => $f['full_name'], 'password' => $pw], max(0, (int)$f['days']), $status);
            if ($status === 'active' && (int)$f['days'] <= 0) q("UPDATE tenants SET expires_on=NULL WHERE id=?", [$tid]);
            flash('success', 'Shop created. The owner can sign in with user name "' . $f['username'] . '".');
            redirect('super/view/' . $tid);
        }
    }
    layout_start('Add Shop', 'super-add', ['back' => 'super/shops']);
    ?>
    <form class="card" method="post" style="max-width:760px"><?= csrf_field() ?>
      <div class="card-h"><h2>New shop</h2></div>
      <div class="card-b grid g2">
        <div class="field span2"><label>Shop name *</label><input type="text" name="shop_name" required value="<?= e($f['shop_name']) ?>"></div>
        <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($f['mobile']) ?>"></div>
        <div class="field"><label>E-mail</label><input type="email" name="email" value="<?= e($f['email']) ?>"></div>
        <div class="field span2"><label>Address</label><input type="text" name="address" value="<?= e($f['address']) ?>"></div>
        <div class="field"><label>Plan</label><select name="status" id="ns"><option value="trial" <?= $f['status'] === 'trial' ? 'selected' : '' ?>>Free trial</option><option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Active (paid)</option></select></div>
        <div class="field"><label>Days</label><input type="number" name="days" min="0" max="3650" value="<?= e($f['days']) ?>"><div class="hint">Trial length, or paid period. 0 with "Active" = no expiry.</div></div>
        <div class="section-title span2">Owner login (shop admin)</div>
        <div class="field"><label>Owner name</label><input type="text" name="full_name" value="<?= e($f['full_name']) ?>"></div>
        <div class="field"><label>Username *</label><input type="text" name="username" required autocapitalize="none" value="<?= e($f['username']) ?>"></div>
        <div class="field"><label>Password *</label><input type="text" name="password" required minlength="6" autocomplete="off"></div>
        <div class="btns span2"><button class="btn primary">Create shop</button><a class="btn" href="<?= e(url('super/shops')) ?>">Cancel</a></div>
      </div>
    </form>
    <?php
    layout_end('super-add');
    return;
}

/* ================================================================ platform settings */
if ($action === 'settings') {
    $keys = ['platform_name', 'platform_tagline', 'default_trial_days', 'support_mobile', 'support_email', 'expired_message'];
    if (is_post()) {
        check_csrf();
        foreach ($keys as $k) save_platform_setting($k, $k === 'default_trial_days' ? (string)max(0, min(3650, (int)post($k))) : post($k));
        save_platform_setting('allow_registration', post('allow_registration') ? '1' : '0');
        flash('success', 'Platform settings saved.');
        redirect('super/settings');
    }
    $s = fn($k, $d = '') => e(platform_setting($k, $d));
    layout_start('Platform Settings', 'super-settings');
    ?>
    <form method="post"><?= csrf_field() ?>
    <div class="grid g2">
      <div class="card"><div class="card-h"><h2>Registration &amp; trial</h2></div><div class="card-b">
        <div class="field"><label class="check"><input type="checkbox" name="allow_registration" value="1" <?= platform_setting('allow_registration', '1') === '1' ? 'checked' : '' ?>> Allow new shops to register themselves</label>
          <div class="hint">Sign-up page: <a href="<?= e(public_url('register')) ?>" target="_blank"><?= e(public_url('register')) ?></a></div></div>
        <div class="field"><label>Free trial for new shops (days)</label><input type="number" name="default_trial_days" min="0" max="3650" value="<?= $s('default_trial_days', '14') ?>">
          <div class="hint">Applies to new registrations. Change an existing shop's days on its page.</div></div>
        <div class="field"><label>Platform name</label><input type="text" name="platform_name" value="<?= $s('platform_name') ?>"></div>
        <div class="field mb0"><label>Tagline (sign-in page)</label><input type="text" name="platform_tagline" value="<?= $s('platform_tagline') ?>"></div>
      </div></div>
      <div class="card"><div class="card-h"><h2>Support &amp; renewals</h2></div><div class="card-b">
        <div class="field"><label>Support mobile / WhatsApp</label><input type="tel" name="support_mobile" value="<?= $s('support_mobile') ?>"></div>
        <div class="field"><label>Support e-mail</label><input type="email" name="support_email" value="<?= $s('support_email') ?>"></div>
        <div class="field mb0"><label>Message shown when a trial / subscription ends</label><textarea name="expired_message" rows="4"><?= $s('expired_message') ?></textarea></div>
      </div></div>
    </div>
    <div class="sticky-save"><div class="save-bar"><span>Platform</span><button class="btn primary">Save settings</button></div></div>
    </form>
    <?php
    layout_end('super-settings');
    return;
}

/* ================================================================ activity log */
if ($action === 'log') {
    $pg = paginate((int)val("SELECT COUNT(*) FROM tenant_log"), 40);
    $list = rows("SELECT l.*, t.name tname, u.username FROM tenant_log l LEFT JOIN tenants t ON t.id=l.tenant_id LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    layout_start('Activity Log', 'super-log');
    ?>
    <div class="card"><div class="card-h"><h2>Activity (<?= $pg['total'] ?>)</h2></div>
      <ul class="list"><?php foreach ($list as $l): ?>
        <li><span class="dot-ic blue"><?= icon('clock', 18) ?></span><div class="grow"><b><?= $l['tname'] ? '<a href="' . e(url('super/view/' . $l['tenant_id'])) . '">' . e($l['tname']) . '</a>' : 'Shop #' . (int)$l['tenant_id'] ?> · <?= e(ucfirst($l['action'])) ?></b><small><?= e($l['details']) ?></small></div>
          <small class="tr nowrap"><?= fdatetime($l['created_at']) ?><br><?= e($l['username'] ?: 'shop owner') ?></small></li>
      <?php endforeach; ?></ul>
      <?= $list ? pager_links($pg) : '<div class="empty">No activity yet.</div>' ?>
    </div>
    <?php
    layout_end('super-log');
    return;
}

/* ================================================================ shop details */
if ($action === 'view') {
    $t = row("SELECT * FROM tenants WHERE id=?", [$id]);
    if (!$t) { flash('error', 'Shop not found.'); redirect('super/shops'); }
    $st = tenant_state($t);
    $left = tenant_days_left($t);
    $users = rows("SELECT * FROM users WHERE tenant_id=? ORDER BY user_type, username", [$id]);
    $log = rows("SELECT l.*, u.username FROM tenant_log l LEFT JOIN users u ON u.id=l.user_id WHERE l.tenant_id=? ORDER BY l.id DESC LIMIT 15", [$id]);
    set_tenant($id);
    $stats = [
        'invoices' => (int)val("SELECT COUNT(*) FROM invoices WHERE doc_type='invoice'"),
        'sales' => (float)val("SELECT COALESCE(SUM(total),0) FROM invoices WHERE doc_type='invoice'"),
        'customers' => (int)val("SELECT COUNT(*) FROM customers"),
        'items' => (int)val("SELECT COUNT(*) FROM items"),
        'currency' => setting('currency', 'Rs.'),
    ];
    set_tenant(0);
    layout_start($t['name'], 'super-shops', ['back' => 'super/shops']);
    ?>
    <div class="shop-head card">
      <div class="card-b">
        <div class="cust-card"><span class="avatar" style="background:var(--brand)"><?= e(mb_strtoupper(mb_substr($t['name'], 0, 1))) ?></span>
          <div class="grow"><b style="font-size:17px"><?= e($t['name']) ?></b><small>ID <?= (int)$t['id'] ?> · registered <?= fdate($t['created_at']) ?> · last active <?= $t['last_active'] ? fdatetime($t['last_active']) : 'never' ?></small></div>
          <?= status_badge($st) ?></div>
        <div class="plan-hero <?= $st ?> mt">
          <div class="big"><?= $left === null ? '∞' : $left ?></div>
          <div><b><?= $left === null ? 'No expiry' : ($left < 0 ? 'days since expiry' : 'days left') ?></b>
            <small><?= $t['status'] === 'trial' ? 'Trial of ' . (int)$t['trial_days'] . ' days' : e($t['plan_name'] ?: ucfirst($t['status'])) ?><?= $t['expires_on'] ? ' · expires ' . fdate($t['expires_on']) : '' ?></small></div>
        </div>
        <div class="btns mt">
          <form method="post" action="<?= e(url('super/open/' . $id)) ?>" class="inline"><?= csrf_field() ?><button class="btn primary"><?= icon('login', 18) ?> Open shop</button></form>
          <?php if ($t['status'] === 'suspended'): ?>
            <form method="post" action="<?= e(url('super/status/' . $id)) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button class="btn green"><?= icon('play', 16) ?> Reactivate</button></form>
          <?php else: ?>
            <form method="post" action="<?= e(url('super/status/' . $id)) ?>" class="inline" data-confirm="Suspend this shop? Its users will not be able to use the system."><?= csrf_field() ?><input type="hidden" name="status" value="suspended"><button class="btn danger"><?= icon('pause', 16) ?> Suspend</button></form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="stats">
      <div class="stat blue"><div class="k"><?= icon('file', 16) ?> Invoices</div><div class="v"><?= $stats['invoices'] ?></div></div>
      <div class="stat green"><div class="k"><?= icon('money', 16) ?> Sales</div><div class="v"><?= e($stats['currency']) ?> <?= number_format($stats['sales'], 0) ?></div></div>
      <div class="stat amber"><div class="k"><?= icon('users', 16) ?> Customers</div><div class="v"><?= $stats['customers'] ?></div></div>
      <div class="stat"><div class="k"><?= icon('box', 16) ?> Items</div><div class="v"><?= $stats['items'] ?></div></div>
    </div>

    <div class="grid split">
      <div>
        <div class="card"><div class="card-h"><h2>Add / remove days</h2></div><div class="card-b">
          <form method="post" action="<?= e(url('super/extend/' . $id)) ?>"><?= csrf_field() ?>
            <div class="quick-days">
              <?php foreach ([7, 14, 30, 90, 365] as $d): ?><button class="btn" name="days" value="<?= $d ?>">+<?= $d === 365 ? '1 yr' : $d . ' d' ?></button><?php endforeach; ?>
            </div>
          </form>
          <form method="post" action="<?= e(url('super/extend/' . $id)) ?>" class="mt"><?= csrf_field() ?>
            <div class="input-group"><input type="number" name="days" placeholder="Days, e.g. 10 or -5" required><button class="btn primary">Apply</button></div>
            <label class="check mt"><input type="checkbox" name="activate" value="1"> Also mark as paid (Active)</label>
            <div class="hint">Days are added to the current expiry date (or to today if it has already expired). A minus number removes days.</div>
          </form>
        </div></div>

        <form class="card" method="post" action="<?= e(url('super/save/' . $id)) ?>"><?= csrf_field() ?>
          <div class="card-h"><h2>Plan &amp; details</h2></div>
          <div class="card-b grid g2">
            <div class="field"><label>Status</label><select name="status">
              <?php foreach (['trial' => 'Free trial', 'active' => 'Active (paid)', 'suspended' => 'Suspended'] as $k => $v): ?><option value="<?= $k ?>" <?= $t['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label>Trial days</label><input type="number" name="trial_days" min="0" max="3650" value="<?= (int)$t['trial_days'] ?>"><div class="hint">Changing it sets expiry = registration date + days.</div></div>
            <div class="field"><label>Expiry date</label><input type="date" name="expires_on" value="<?= e($t['expires_on']) ?>"></div>
            <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="no_expiry" value="1" <?= $t['expires_on'] ? '' : 'checked' ?>> Never expires</label></div>
            <div class="field"><label>Plan name <span class="opt">(optional)</span></label><input type="text" name="plan_name" placeholder="e.g. Monthly, Yearly" value="<?= e($t['plan_name']) ?>"></div>
            <div class="field"><label>Max users <span class="opt">(0 = unlimited)</span></label><input type="number" name="max_users" min="0" value="<?= (int)$t['max_users'] ?>"></div>
            <div class="field span2"><label>Shop name *</label><input type="text" name="name" required value="<?= e($t['name']) ?>"></div>
            <div class="field"><label>Owner</label><input type="text" name="owner_name" value="<?= e($t['owner_name']) ?>"></div>
            <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($t['mobile']) ?>"></div>
            <div class="field"><label>E-mail</label><input type="email" name="email" value="<?= e($t['email']) ?>"></div>
            <div class="field"><label>Address</label><input type="text" name="address" value="<?= e($t['address']) ?>"></div>
            <div class="field span2"><label>Private notes</label><textarea name="notes" rows="2"><?= e($t['notes']) ?></textarea></div>
            <div class="btns span2"><button class="btn primary">Save</button></div>
          </div>
        </form>
      </div>

      <div>
        <div class="card"><div class="card-h"><h2>Contact</h2></div><div class="card-b">
          <dl class="kv">
            <dt>Owner</dt><dd><?= e($t['owner_name'] ?: '-') ?></dd>
            <dt>Mobile</dt><dd><?= $t['mobile'] ? '<a href="tel:' . e($t['mobile']) . '">' . e($t['mobile']) . '</a>' : '-' ?></dd>
            <dt>E-mail</dt><dd><?= $t['email'] ? '<a href="mailto:' . e($t['email']) . '">' . e($t['email']) . '</a>' : '-' ?></dd>
          </dl>
        </div></div>

        <div class="card"><div class="card-h"><h2>Users (<?= count($users) ?>)</h2></div>
          <ul class="list"><?php foreach ($users as $u): ?>
            <li><span class="avatar"><?= e(strtoupper(substr($u['username'], 0, 1))) ?></span>
              <div class="grow"><b><?= e($u['username']) ?> <?= $u['active'] ? '' : '<span class="badge grey">Disabled</span>' ?></b><small><?= e(ucfirst($u['user_type'])) ?> · <?= e($u['full_name']) ?> · last login <?= fdatetime($u['last_login']) ?></small></div>
              <details class="pop"><summary class="btn sm ghost"><?= icon('more', 16) ?></summary><div class="pop-b">
                <form method="post" action="<?= e(url('super/reset-password/' . $id)) ?>"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <label>New password</label><div class="input-group"><input type="text" name="password" minlength="6" required autocomplete="off"><button class="btn primary sm" style="height:42px">Set</button></div></form>
                <form method="post" action="<?= e(url('super/user-toggle/' . $id)) ?>" class="mt"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn sm block"><?= $u['active'] ? 'Disable user' : 'Enable user' ?></button></form>
              </div></details></li>
          <?php endforeach; ?></ul>
        </div>

        <div class="card"><div class="card-h"><h2>History</h2></div>
          <ul class="list"><?php foreach ($log as $l): ?>
            <li><div class="grow"><b><?= e(ucfirst($l['action'])) ?></b><small><?= e($l['details']) ?></small></div><small class="tr"><?= fdatetime($l['created_at']) ?></small></li>
          <?php endforeach; ?></ul><?= $log ? '' : '<div class="empty">No history.</div>' ?>
        </div>

        <form class="card danger-zone" method="post" action="<?= e(url('super/delete/' . $id)) ?>" data-confirm="Delete this shop and ALL its invoices, customers, items and users? This cannot be undone."><?= csrf_field() ?>
          <div class="card-h"><h2 class="text-red">Delete shop</h2></div>
          <div class="card-b"><p class="hint" style="margin-top:0">Removes the shop, its users and all its data permanently. Type the shop ID (<b><?= (int)$id ?></b>) to confirm.</p>
            <div class="input-group"><input type="text" name="confirm_id" inputmode="numeric" required placeholder="Shop ID"><button class="btn danger">Delete</button></div></div>
        </form>
      </div>
    </div>
    <?php
    layout_end('super-shops');
    return;
}

/* ================================================================ shops list */
if ($action === 'shops') {
    $f = get('f');
    $s = get('q');
    $w = '1=1'; $p = [];
    if (isset($states[$f])) { $w .= " AND ($expiryCase) = ?"; $p[] = $f; }
    if ($f === 'expiring') { $w .= " AND status<>'suspended' AND expires_on BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)"; }
    if ($s !== '') { $w .= " AND (name LIKE ? OR owner_name LIKE ? OR email LIKE ? OR mobile LIKE ? OR id = ?)"; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", (int)$s); }
    $pg = paginate((int)val("SELECT COUNT(*) FROM tenants WHERE $w", $p), 30);
    $list = rows("SELECT t.*, (SELECT COUNT(*) FROM users u WHERE u.tenant_id=t.id) nusers FROM tenants t WHERE $w ORDER BY t.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    layout_start('Shops', 'super-shops');
    ?>
    <form class="filters" method="get" style="margin-bottom:10px">
      <div class="field grow"><input type="search" name="q" placeholder="Search name, owner, e-mail, mobile, ID" value="<?= e($s) ?>"></div>
      <?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?>
      <button class="btn"><?= icon('search', 18) ?></button>
    </form>
    <div class="chips" style="margin-bottom:12px">
      <a href="<?= e(url('super/shops')) ?>" class="<?= $f === '' ? 'on' : '' ?>">All</a>
      <?php foreach ($states + ['expiring' => 'Expiring in 7 days'] as $k => $v): ?><a href="<?= e(url('super/shops?f=' . $k)) ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?>
    </div>
    <div class="card">
      <table class="tbl cards">
        <thead><tr><th>Shop</th><th>Status</th><th>Expires</th><th>Users</th><th>Last active</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($list as $t): $left = tenant_days_left($t); $stt = tenant_state($t); ?>
          <tr>
            <td class="t-main"><a href="<?= e(url('super/view/' . $t['id'])) ?>"><b><?= e($t['name']) ?></b></a><small>#<?= (int)$t['id'] ?> · <?= e($t['owner_name'] ?: '-') ?><?= $t['mobile'] ? ' · ' . e($t['mobile']) : '' ?></small></td>
            <td data-l="Status"><?= status_badge($stt) ?></td>
            <td data-l="Expires"><?= $t['expires_on'] ? fdate($t['expires_on']) . ' <small class="' . ($left < 0 ? 'text-red' : ($left <= 3 ? 'text-amber' : '')) . '">(' . ($left < 0 ? abs($left) . 'd ago' : $left . 'd left') . ')</small>' : 'Never' ?></td>
            <td data-l="Users"><?= (int)$t['nusers'] ?></td>
            <td data-l="Last active"><?= $t['last_active'] ? fdatetime($t['last_active']) : '-' ?></td>
            <td class="acts"><a class="btn sm" href="<?= e(url('super/view/' . $t['id'])) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?= $list ? pager_links($pg) : '<div class="empty">' . icon('store', 30) . 'No shops found.</div>' ?>
    </div>
    <?php
    layout_end('super-shops');
    return;
}

/* ================================================================ overview */
$cnt = ['total' => 0, 'trial' => 0, 'active' => 0, 'expired' => 0, 'suspended' => 0];
foreach (rows("SELECT ($expiryCase) s, COUNT(*) n FROM tenants GROUP BY s") as $r) { $cnt[$r['s']] = (int)$r['n']; $cnt['total'] += (int)$r['n']; }
$new30 = (int)val("SELECT COUNT(*) FROM tenants WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$expiring = rows("SELECT * FROM tenants WHERE status<>'suspended' AND expires_on BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY expires_on LIMIT 10");
$recent = rows("SELECT * FROM tenants ORDER BY id DESC LIMIT 8");
$activeToday = (int)val("SELECT COUNT(*) FROM tenants WHERE last_active >= CURDATE()");
layout_start('Super Admin', 'super');
if (password_verify('super123', (string)val("SELECT password_hash FROM users WHERE id=?", [user()['id']]))): ?>
  <a class="flash error" style="display:block" href="<?= e(url('profile')) ?>"><?= icon('alert', 16) ?> You are still using the default password <b>super123</b>. Tap here to change it now.</a>
<?php endif;
?>
<div class="stats">
  <a class="stat blue" href="<?= e(url('super/shops')) ?>"><div class="k"><?= icon('store', 16) ?> Shops</div><div class="v"><?= $cnt['total'] ?></div><div class="s"><?= $new30 ?> new in 30 days · <?= $activeToday ?> active today</div></a>
  <a class="stat amber" href="<?= e(url('super/shops?f=trial')) ?>"><div class="k"><?= icon('clock', 16) ?> On trial</div><div class="v"><?= $cnt['trial'] ?></div><div class="s"><?= count($expiring) ?> expiring in 7 days</div></a>
  <a class="stat green" href="<?= e(url('super/shops?f=active')) ?>"><div class="k"><?= icon('check', 16) ?> Paid / active</div><div class="v"><?= $cnt['active'] ?></div></a>
  <a class="stat red" href="<?= e(url('super/shops?f=expired')) ?>"><div class="k"><?= icon('alert', 16) ?> Expired · suspended</div><div class="v"><?= $cnt['expired'] ?> · <?= $cnt['suspended'] ?></div></a>
</div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>Expiring in 7 days</h2><a class="btn sm ghost" href="<?= e(url('super/shops?f=expiring')) ?>">All</a></div>
    <ul class="list"><?php foreach ($expiring as $t): $left = tenant_days_left($t); ?>
      <li><span class="dot-ic <?= $left <= 1 ? 'red' : 'amber' ?>"><?= icon('clock', 18) ?></span>
        <div class="grow"><b><?= e($t['name']) ?></b><small><?= ucfirst($t['status']) ?> · <?= $left === 0 ? 'ends today' : $left . ' day(s) left' ?> · <?= fdate($t['expires_on']) ?></small></div>
        <a class="btn sm" href="<?= e(url('super/view/' . $t['id'])) ?>">Extend</a></li>
    <?php endforeach; ?></ul><?= $expiring ? '' : '<div class="empty">Nothing expiring this week.</div>' ?>
  </div>
  <div class="card"><div class="card-h"><h2>Newest shops</h2><a class="btn sm ghost" href="<?= e(url('super/shops')) ?>">All</a></div>
    <ul class="list"><?php foreach ($recent as $t): ?>
      <li><span class="avatar" style="background:var(--brand)"><?= e(mb_strtoupper(mb_substr($t['name'], 0, 1))) ?></span>
        <div class="grow"><b><a href="<?= e(url('super/view/' . $t['id'])) ?>"><?= e($t['name']) ?></a></b><small><?= e($t['owner_name'] ?: '-') ?> · <?= fdate($t['created_at']) ?></small></div><?= status_badge(tenant_state($t)) ?></li>
    <?php endforeach; ?></ul><?= $recent ? '' : '<div class="empty">No shops yet. Share the sign-up link: <a href="' . e(public_url('register')) . '">' . e(public_url('register')) . '</a></div>' ?>
  </div>
  <?php $demo = demo_tenant_id(); $dt = $demo ? row("SELECT * FROM tenants WHERE id=?", [$demo]) : null; ?>
  <div class="card"><div class="card-h"><h2>Demo shop</h2><?= $dt ? '<a class="btn sm ghost" href="' . e(url('super/view/' . $demo)) . '">Open details</a>' : '' ?></div><div class="card-b">
    <p style="margin-top:0">A complete sample business (<i>Cool Breeze Air Conditioning</i>) with AC units, spare parts with low-stock alerts, GRNs, suppliers, customers, invoices, quotations, jobs, AC services, expenses and petty cash — for training, testing and showing the system to customers.</p>
    <div class="det-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px">
      <div class="badge blue" style="padding:8px 10px">Admin: <b><?= DEMO_ADMIN['username'] ?></b> / <b><?= DEMO_ADMIN['password'] ?></b></div>
      <div class="badge grey" style="padding:8px 10px">Staff: <b><?= DEMO_STAFF['username'] ?></b> / <b><?= DEMO_STAFF['password'] ?></b></div>
    </div>
    <?php if ($dt): ?><p class="muted" style="margin-top:0">Loaded <?= fdate($dt['created_at']) ?>. Reloading deletes every change made in the demo shop and starts fresh.</p><?php endif; ?>
    <div class="btns">
      <form method="post" action="<?= e(url('super/demo')) ?>" data-confirm="<?= $dt ? 'Delete the current demo shop and load fresh demo data?' : 'Create the demo shop with sample data?' ?>"><?= csrf_field() ?><input type="hidden" name="do" value="load"><button class="btn primary"><?= icon('plus', 16) ?> <?= $dt ? 'Reset demo data' : 'Load demo data' ?></button></form>
      <?php if ($dt): ?>
      <form method="post" action="<?= e(url('super/demo')) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="login-hint"><input type="hidden" name="on" value="<?= platform_setting('demo_on_login') === '1' ? '' : '1' ?>"><button class="btn"><?= platform_setting('demo_on_login') === '1' ? 'Hide' : 'Show' ?> demo login on sign-in page</button></form>
      <form method="post" action="<?= e(url('super/demo')) ?>" data-confirm="Delete the demo shop and all its data?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn ghost danger">Delete demo shop</button></form>
      <?php endif; ?>
    </div>
  </div></div>
</div>
<?php layout_end('super');
