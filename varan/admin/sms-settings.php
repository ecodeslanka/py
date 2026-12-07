<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$pageTitle = "SMS Gateway (Dialog eSMS)";
$active = 'sms-settings';
$errors = [];
$notice = null;      // ['ok' => bool, 'message' => string]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ---------- Save settings ---------- */
    if (isset($_POST['save_settings'])) {
        $method   = ($_POST['send_method'] ?? 'api') === 'url' ? 'url' : 'api';
        $username = trim($_POST['esms_username'] ?? '');
        $password = (string)($_POST['esms_password'] ?? '');
        $urlKey   = trim($_POST['url_key'] ?? '');
        $mask     = trim($_POST['default_mask'] ?? '');
        $baseUrl  = trim($_POST['api_base_url'] ?? '');
        $enabled  = isset($_POST['enabled']) ? 1 : 0;
        $current  = getSmsSettings();

        if ($password === '') $password = (string)($current['esms_password'] ?? '');   // blank = keep saved
        if ($urlKey === '' && !isset($_POST['clear_url_key'])) $urlKey = (string)($current['url_key'] ?? '');

        if (mb_strlen($mask) > 11) $errors[] = 'Sender mask can be at most 11 characters (Dialog rule).';
        if ($baseUrl !== '' && !preg_match('~^https?://~i', $baseUrl)) $errors[] = 'API base URL must start with https://';
        if ($enabled && $method === 'api' && ($username === '' || $password === '')) $errors[] = 'eSMS username and password are required for the API method.';
        if ($enabled && $method === 'url' && $urlKey === '') $errors[] = 'URL Message Key (esmsqk) is required for the URL method.';

        if (empty($errors)) {
            $credsChanged = $username !== (string)$current['esms_username'] || $password !== (string)$current['esms_password']
                || $baseUrl !== (string)$current['api_base_url'];
            $data = [
                'enabled' => $enabled, 'send_method' => $method, 'esms_username' => $username,
                'esms_password' => $password, 'url_key' => $urlKey !== '' ? $urlKey : null,
                'default_mask' => $mask !== '' ? $mask : null, 'api_base_url' => $baseUrl !== '' ? $baseUrl : null,
            ];
            if ($credsChanged) {
                $data += ['access_token' => null, 'token_expires_at' => null, 'last_login_error' => null, 'last_login_fail_at' => null];
            }
            saveSmsSettings($data);
            $notice = ['ok' => true, 'message' => 'SMS settings saved.' . ($credsChanged && $method === 'api' ? ' Press "Test Connection" to log in and check your balance.' : '')];
        }
    }

    /* ---------- Test connection (logs in, shows balance & masks) ---------- */
    if (isset($_POST['test_connection'])) {
        if (esmsSendMethod() === 'url') {
            $notice = ['ok' => true, 'message' => 'The URL-key method has no login step. Use "Send Test SMS" below to check it.'];
        } else {
            $r = esmsLogin(true);
            $st = getSmsSettings(true);
            $notice = $r['ok']
                ? ['ok' => true, 'message' => 'Connected to Dialog eSMS. ' . ($st['wallet_balance'] !== null ? 'Wallet balance: LKR ' . $st['wallet_balance'] . '. ' : '') . ($st['account_masks'] ? 'Masks on your account: ' . $st['account_masks'] . '.' : '')]
                : ['ok' => false, 'message' => 'Login failed: ' . $r['message']];
        }
    }

    /* ---------- Send a test SMS ---------- */
    if (isset($_POST['send_test'])) {
        $to = trim($_POST['test_mobile'] ?? '');
        $msg = trim($_POST['test_message'] ?? '');
        if (esmsNormalizeMobile($to) === null) {
            $notice = ['ok' => false, 'message' => 'Enter a valid Sri Lankan mobile number, e.g. 0771234567.'];
        } elseif ($msg === '') {
            $notice = ['ok' => false, 'message' => 'Enter a message.'];
        } else {
            $ok = esmsSendSms($to, $msg, 'Admin test', true);
            $res = esmsLastResult();
            $notice = ['ok' => $ok, 'message' => ($ok ? 'Test SMS sent to ' . $to . '. ' : 'Test SMS failed: ') . $res['message']
                . (!empty($res['transaction_id']) ? ' — Transaction ID ' . $res['transaction_id'] : '')];
        }
    }

    /* ---------- Check a transaction ---------- */
    if (isset($_POST['check_tx'])) {
        $tx = preg_replace('/\D/', '', $_POST['transaction_id'] ?? '');
        $notice = $tx === '' ? ['ok' => false, 'message' => 'Enter a transaction ID.'] : esmsCheckTransaction($tx);
    }
}

$s = getSmsSettings(true);
$method = esmsSendMethod();
$logs = getSmsLogs(30);
$masks = array_filter(explode(',', (string)$s['account_masks']));
include __DIR__ . '/includes/admin-header.php';
?>

<?php if ($notice): ?>
  <div class="alert <?= $notice['ok'] ? 'alert-success' : 'alert-error' ?>"><i class="fa-solid <?= $notice['ok'] ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i> <span><?= sanitize($notice['message']) ?></span></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="gateway-status">
  <div class="gw-card <?= isSmsGatewayEnabled() ? 'ok' : 'off' ?>">
    <i class="fa-solid fa-comment-sms"></i>
    <div><strong>Gateway status</strong><span><?= isSmsGatewayEnabled() ? 'Enabled — ' . ($method === 'api' ? 'API (username/password)' : 'URL Message Key') : 'Off / not configured' ?></span></div>
  </div>
  <div class="gw-card <?= ($method === 'url' || (!empty($s['access_token']) && strtotime((string)$s['token_expires_at']) > time())) ? 'ok' : 'off' ?>">
    <i class="fa-solid fa-wallet"></i>
    <div><strong>Account</strong><span>
      <?php if ($method === 'url'): ?>URL key method — no login needed
      <?php elseif (!empty($s['access_token']) && strtotime((string)$s['token_expires_at']) > time()): ?>Logged in<?= $s['wallet_balance'] !== null ? ' · Balance LKR ' . sanitize($s['wallet_balance']) : '' ?> · token until <?= date('d M, h:i A', strtotime($s['token_expires_at'])) ?>
      <?php elseif (!empty($s['last_login_error'])): ?>Last login failed: <?= sanitize($s['last_login_error']) ?>
      <?php else: ?>Not logged in yet — press Test Connection<?php endif; ?>
    </span></div>
  </div>
</div>

<div class="admin-grid-2">
  <form method="post" class="admin-panel" autocomplete="off">
    <div class="admin-panel-head"><h3><i class="fa-solid fa-sliders"></i> Dialog eSMS configuration</h3></div>

    <div class="toggle-row">
      <label class="switch"><input type="checkbox" name="enabled" value="1" <?= !empty($s['enabled']) ? 'checked' : '' ?>><span class="slider"></span></label>
      <div><strong>Enable SMS gateway</strong><small class="field-hint">Master switch. When off, no SMS / SMS-OTP is sent anywhere on the site.</small></div>
    </div>

    <div class="admin-form-grid">
      <div class="field field-wide">
        <label>Sending method</label>
        <select name="send_method" id="smsMethod">
          <option value="api" <?= $method === 'api' ? 'selected' : '' ?>>API — eSMS username &amp; password (recommended)</option>
          <option value="url" <?= $method === 'url' ? 'selected' : '' ?>>URL Message Key (esmsqk) — only if Dialog enabled it for you</option>
        </select>
      </div>

      <div class="field sms-api">
        <label>eSMS Username</label>
        <input type="text" name="esms_username" value="<?= sanitize($s['esms_username'] ?? '') ?>" placeholder="947XXXXXXXX or your eSMS username" autocomplete="off">
      </div>
      <div class="field sms-api">
        <label>eSMS Password</label>
        <input type="password" name="esms_password" placeholder="<?= !empty($s['esms_password']) ? '•••••••• saved — leave blank to keep' : 'Your e-sms.dialog.lk password' ?>" autocomplete="new-password">
      </div>
      <div class="field field-wide sms-api">
        <small class="field-hint"><i class="fa-solid fa-triangle-exclamation" style="color:#B8860B"></i> Dialog locks the account after <strong>5 wrong passwords</strong>. After a failed login the site pauses automatic logins for 15 minutes.</small>
      </div>

      <div class="field field-wide sms-url">
        <label>URL Message Key (esmsqk)</label>
        <input type="password" name="url_key" placeholder="<?= !empty($s['url_key']) ? '•••••••• saved — leave blank to keep' : 'Copy from e-sms.dialog.lk → URL Message Key' ?>" autocomplete="new-password">
        <small class="field-hint">Generating a new key in the eSMS portal makes the old one invalid.</small>
      </div>

      <div class="field field-wide">
        <label>Sender Mask / Source Address (optional, max 11)</label>
        <input type="text" name="default_mask" maxlength="11" list="maskList" value="<?= sanitize($s['default_mask'] ?? '') ?>" placeholder="e.g. VaranLK — leave blank to use your account's default mask">
        <datalist id="maskList"><?php foreach ($masks as $m): ?><option value="<?= sanitize($m) ?>"><?php endforeach; ?></datalist>
        <?php if ($masks): ?><small class="field-hint">Masks approved on your account: <strong><?= sanitize(implode(', ', $masks)) ?></strong></small><?php endif; ?>
      </div>

      <details class="field field-wide advanced-box">
        <summary>Advanced</summary>
        <label style="margin-top:10px;">API base URL</label>
        <input type="text" name="api_base_url" value="<?= sanitize($s['api_base_url'] ?? '') ?>" placeholder="<?= ESMS_DEFAULT_BASE_URL ?>">
        <small class="field-hint">Leave blank — the official address is <code><?= ESMS_DEFAULT_BASE_URL ?></code>. Only change if Dialog gives you a new one.</small>
      </details>
    </div>

    <div class="btn-row">
      <button type="submit" name="save_settings" value="1" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
      <button type="submit" name="test_connection" value="1" class="btn btn-ghost"><i class="fa-solid fa-plug-circle-check"></i> Test Connection</button>
    </div>
    <p class="muted-text" style="margin-top:14px;"><i class="fa-solid fa-shield-halved"></i> SMS OTP for registration / ad posting is switched on in <a class="admin-link" href="<?= SITE_URL ?>/admin/otp-settings">OTP &amp; Verification</a>.</p>
  </form>

  <div>
    <form method="post" class="admin-panel">
      <div class="admin-panel-head"><h3><i class="fa-solid fa-paper-plane"></i> Send a test SMS</h3></div>
      <p class="muted-text" style="margin-top:-6px;">Save first. Works even while the gateway switch is off, so you can test before going live. Each test SMS uses your eSMS credit.</p>
      <div class="field" style="margin-bottom:12px;">
        <label>Mobile number</label>
        <input type="tel" name="test_mobile" value="<?= sanitize($_POST['test_mobile'] ?? '') ?>" placeholder="0771234567">
      </div>
      <div class="field" style="margin-bottom:14px;">
        <label>Message</label>
        <textarea name="test_message" rows="3" maxlength="300"><?= sanitize($_POST['test_message'] ?? 'Test message from ' . SITE_NAME . '. SMS gateway is working.') ?></textarea>
      </div>
      <button type="submit" name="send_test" value="1" class="btn btn-gold btn-block"><i class="fa-solid fa-paper-plane"></i> Send Test SMS</button>
    </form>

    <?php if ($method === 'api'): ?>
    <form method="post" class="admin-panel" style="margin-top:20px;">
      <div class="admin-panel-head"><h3><i class="fa-solid fa-magnifying-glass"></i> Check delivery by Transaction ID</h3></div>
      <div class="admin-inline-form">
        <input type="text" name="transaction_id" inputmode="numeric" placeholder="Transaction ID from the log below" value="<?= sanitize($_POST['transaction_id'] ?? '') ?>">
        <button type="submit" name="check_tx" value="1" class="btn btn-ghost"><i class="fa-solid fa-magnifying-glass"></i> Check</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="admin-panel" style="margin-top:20px;">
  <div class="admin-panel-head"><h3><i class="fa-solid fa-clock-rotate-left"></i> Recent SMS (last 30)</h3><span class="muted-text">OTP codes are hidden in the log</span></div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Time</th><th>Mobile</th><th>Purpose</th><th>Message</th><th>Status</th><th>Transaction / Campaign</th><th>Details</th></tr></thead>
      <tbody>
      <?php if (!$logs): ?>
        <tr><td colspan="7" style="text-align:center; color:var(--ink-soft);">No SMS sent yet.</td></tr>
      <?php else: foreach ($logs as $l): ?>
        <tr>
          <td style="white-space:nowrap;"><?= date('d M, h:i A', strtotime($l['created_at'])) ?></td>
          <td><?= sanitize($l['mobile']) ?></td>
          <td><?= sanitize($l['purpose'] ?: '—') ?></td>
          <td style="max-width:260px;"><?= sanitize(mb_strimwidth((string)$l['message'], 0, 90, '…')) ?></td>
          <td><span class="status-badge <?= $l['status'] === 'sent' ? 'status-approved' : 'status-rejected' ?>"><?= sanitize($l['status']) ?></span></td>
          <td><?= sanitize($l['transaction_id'] ?: '—') ?><?= $l['campaign_id'] ? '<br><span class="muted-text">#' . sanitize($l['campaign_id']) . '</span>' : '' ?></td>
          <td style="max-width:280px; overflow-wrap:anywhere; font-size:12.5px; color:var(--ink-soft);"><?php
            $raw = (string)$l['response']; $j = json_decode($raw, true);
            if (is_array($j)) { $txt = trim(($j['comment'] ?? '') . (!empty($j['errCode']) ? ' [' . esmsErrorText($j['errCode']) . ']' : '')); }
            elseif (preg_match('/^\d+$/', trim($raw))) { $txt = trim($raw) === '1' ? 'Success' : esmsErrorText(trim($raw)); }
            else { $txt = $raw; }
            echo sanitize(mb_strimwidth($txt, 0, 160, '…'));
          ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
