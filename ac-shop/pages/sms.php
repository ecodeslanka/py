<?php
require_admin();
$presets = sms_presets();
$secret = ['sms_apikey', 'sms_password'];
$keys = ['sms_enabled', 'sms_provider', 'sms_method', 'sms_url', 'sms_user', 'sms_password', 'sms_apikey', 'sms_sender', 'sms_body', 'sms_headers', 'sms_success', 'sms_phone_format', 'public_url',
    'sms_tpl_invoice', 'sms_tpl_quotation', 'sms_tpl_service', 'sms_tpl_claim'];
const MASKED = '••••••••';

if ($action === 'test' && is_post()) {
    check_csrf();
    [$ok, $resp] = sms_send(post('mobile'), post('message') ?: 'Test SMS from ' . setting('shop_name'), 'test');
    flash($ok ? 'success' : 'error', ($ok ? 'Test SMS sent. ' : 'Test SMS failed. ') . mb_substr($resp, 0, 300));
    redirect('sms');
}

if ($action === 'dialog-login' && is_post()) {
    check_csrf();
    [$token, $msg, $u] = dialog_login(true);
    if ($token) {
        $masks = array_filter(array_merge([$u['defaultMask'] ?? null], array_column((array)($u['additional_mask'] ?? []), 'mask')));
        if (isset($u['walletBalance'])) save_setting('dialog_wallet', (string)$u['walletBalance']);
        save_setting('dialog_masks', implode(',', $masks));
        flash('success', 'Dialog eSMS login OK' . (isset($u['walletBalance']) ? ' · wallet balance LKR ' . $u['walletBalance'] : '') . ($masks ? ' · masks: ' . implode(', ', $masks) : ''));
    } else flash('error', $msg);
    redirect('sms');
}

if (is_post()) {
    check_csrf();
    $before = setting('sms_user') . '|' . setting('sms_password');
    foreach ($keys as $k) {
        if (!array_key_exists($k, $_POST) && $k !== 'sms_enabled') continue;
        if ($k === 'sms_enabled') { save_setting($k, post($k) ? '1' : '0'); continue; }
        if (in_array($k, $secret, true) && post($k) === MASKED) continue;
        save_setting($k, $k === 'public_url' ? rtrim(post($k), '/') : post($k));
    }
    if ($before !== setting('sms_user') . '|' . setting('sms_password')) save_setting('dialog_token', '');
    flash('success', 'SMS settings saved.');
    redirect('sms' . (get('tab') ? '?tab=' . urlencode(get('tab')) : ''));
}

$tab = get('tab', 'settings');
$s = fn($k, $d = '') => e(setting($k, $d));
$sec = fn($k) => setting($k) !== '' ? MASKED : '';
$prov = setting('sms_provider', 'dialog_url');
$linkBase = public_url('');
$isLocal = (bool)preg_match('#//(localhost|127\.|192\.168\.|10\.)#', $linkBase);
layout_start('SMS Settings', 'sms');
?>
<div class="tabs">
  <a href="?tab=settings" class="<?= $tab === 'settings' ? 'on' : '' ?>">Gateway</a>
  <a href="?tab=templates" class="<?= $tab === 'templates' ? 'on' : '' ?>">Message templates</a>
  <a href="?tab=log" class="<?= $tab === 'log' ? 'on' : '' ?>">SMS log</a>
</div>

<?php if ($tab === 'log'):
  $pg = paginate((int)val("SELECT COUNT(*) FROM sms_log"), 40);
  $log = rows("SELECT * FROM sms_log ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); ?>
  <div class="card">
    <table class="tbl cards">
      <thead><tr><th>Date</th><th>To</th><th>Message</th><th>Type</th><th>Status</th><th>Response</th></tr></thead>
      <tbody><?php foreach ($log as $l): ?>
        <tr><td data-l="Date" class="nowrap"><?= fdatetime($l['created_at']) ?></td><td data-l="To"><?= e($l['mobile']) ?></td><td class="t-main"><small style="color:var(--ink)"><?= e($l['message']) ?></small></td><td data-l="Type"><?= e($l['context']) ?></td>
          <td data-l="Status"><?= $l['ok'] ? '<span class="badge green">Sent</span>' : '<span class="badge red">Failed</span>' ?></td><td data-l="Response"><small><?= e(mb_substr((string)$l['response'], 0, 160)) ?></small></td></tr>
      <?php endforeach; ?></tbody>
    </table>
    <?= $log ? pager_links($pg) : '<div class="empty">No SMS sent yet.</div>' ?>
  </div>

<?php elseif ($tab === 'templates'): ?>
<form method="post" action="?tab=templates"><?= csrf_field() ?>
  <div class="card"><div class="card-h"><h2>Message templates</h2></div><div class="card-b">
    <div class="flash info"><b>{link}</b> adds a link to the bill / quotation that the customer can open on the phone (no login needed).</div>
    <?php foreach ([
        'sms_tpl_invoice' => ['Invoice SMS', '{customer} {invoice_no} {date} {total} {paid} {balance} {link} {shop} {shop_mobile}'],
        'sms_tpl_quotation' => ['Quotation SMS', '{customer} {invoice_no} {date} {total} {link} {shop} {shop_mobile}'],
        'sms_tpl_service' => ['Service reminder SMS', '{customer} {item} {service} {due_date} {serial} {shop} {shop_mobile}'],
        'sms_tpl_claim' => ['Warranty claim update SMS', '{customer} {claim_no} {item} {status} {serial} {shop} {shop_mobile}'],
    ] as $k => [$label, $ph]): ?>
      <div class="field"><label><?= $label ?></label><textarea name="<?= $k ?>" rows="3" data-sms-count><?= $s($k) ?></textarea><div class="hint"><?= $ph ?> · <span data-count></span></div></div>
    <?php endforeach; ?>
  </div></div>
  <div class="sticky-save"><div class="save-bar"><span>SMS templates</span><button class="btn primary">Save</button></div></div>
</form>
<script>document.querySelectorAll('[data-sms-count]').forEach(t=>{const c=t.parentElement.querySelector('[data-count]');const u=()=>{const n=t.value.replace(/\{link\}/g,'x'.repeat(<?= strlen(public_url('b/0123456789abcdef')) ?>)).replace(/\{[a-z_]+\}/g,'xxxxxxxxxx').length;c.textContent='≈ '+n+' characters ('+(n<=160?1:Math.ceil(n/153))+' SMS)';};t.addEventListener('input',u);u();});</script>

<?php else: ?>
<form method="post" action="?tab=settings"><?= csrf_field() ?>
  <div class="grid split">
    <div>
      <div class="card"><div class="card-h"><h2>SMS gateway</h2><?= sms_enabled() ? '<span class="badge green">Active</span>' : '<span class="badge grey">Off</span>' ?></div><div class="card-b">
        <div class="field"><label class="check"><input type="checkbox" name="sms_enabled" value="1" <?= setting('sms_enabled') === '1' ? 'checked' : '' ?>> Enable SMS</label></div>
        <div class="field"><label>Provider</label>
          <select name="sms_provider" id="sms_provider"><?php foreach ($presets as $k => $p): ?><option value="<?= $k ?>" <?= $prov === $k ? 'selected' : '' ?>><?= e($p['label']) ?></option><?php endforeach; ?></select></div>

        <!-- Dialog: URL key -->
        <div data-show-when="sms_provider:dialog_url">
          <div class="field"><label>URL Message Key (esmsqk)</label><input type="password" name="sms_apikey" value="<?= $sec('sms_apikey') ?>" autocomplete="new-password">
            <div class="hint">Log in to <a href="https://e-sms.dialog.lk" target="_blank" rel="noopener">e-sms.dialog.lk</a> → <b>URL Message Key</b> section → generate the key. Generating a new key makes the old one invalid. If you can't see the section, ask Dialog eSMS admin to enable "Send SMS via GET".</div></div>
        </div>
        <!-- Dialog: API -->
        <div data-show-when="sms_provider:dialog_api">
          <div class="grid g2">
            <div class="field"><label>eSMS username</label><input type="text" name="sms_user" value="<?= $s('sms_user') ?>" autocomplete="off" placeholder="947xxxxxxxx"></div>
            <div class="field"><label>eSMS password</label><input type="password" name="sms_password" value="<?= $sec('sms_password') ?>" autocomplete="new-password"></div>
          </div>
          <div class="hint" style="margin:-6px 0 14px">The system logs in once and reuses the access token for 12 hours. Careful: 5 wrong passwords lock the eSMS account.</div>
        </div>
        <div data-show-when="sms_provider:dialog_url,dialog_api">
          <div class="grid g2">
            <div class="field"><label>Mask / source address <span class="opt">(optional, max 11)</span></label><input type="text" name="sms_sender" maxlength="11" value="<?= $s('sms_sender') ?>" <?= setting('dialog_masks') ? 'list="masks"' : '' ?>>
              <datalist id="masks"><?php foreach (array_filter(explode(',', setting('dialog_masks'))) as $m): ?><option value="<?= e($m) ?>"><?php endforeach; ?></datalist>
              <div class="hint">Leave empty to use your account's default mask.</div></div>
            <div class="field"><label>Mobile number format</label><select name="sms_phone_format"><?php foreach (['0' => '0771234567', '94' => '94771234567', '9' => '771234567'] as $k => $v): ?><option value="<?= $k ?>" <?= setting('sms_phone_format', '0') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
          </div>
          <?php if (setting('dialog_wallet') !== ''): ?><p class="mb0" style="margin-top:0">Last known eSMS wallet balance: <b>LKR <?= $s('dialog_wallet') ?></b></p><?php endif; ?>
        </div>

        <!-- Generic -->
        <div data-show-when="sms_provider:notifylk,textlk,custom">
          <div class="grid g3">
            <div class="field"><label>User ID / username</label><input type="text" name="sms_user" value="<?= $s('sms_user') ?>" data-generic></div>
            <div class="field"><label>API key / token</label><input type="password" name="sms_apikey" value="<?= $sec('sms_apikey') ?>" autocomplete="new-password" data-generic></div>
            <div class="field"><label>Sender ID</label><input type="text" name="sms_sender" value="<?= $s('sms_sender') ?>" data-generic></div>
          </div>
          <div class="grid g2">
            <div class="field"><label>HTTP method</label><select name="sms_method" id="sms_method">
              <?php foreach (['GET' => 'GET (parameters in URL)', 'POST' => 'POST (form fields)', 'POSTJSON' => 'POST (JSON body)'] as $k => $v): ?><option value="<?= $k ?>" <?= setting('sms_method', 'GET') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Mobile number format</label><select name="sms_phone_format" data-generic>
              <?php foreach (['94' => '94771234567', '+94' => '+94771234567', '0' => '0771234567'] as $k => $v): ?><option value="<?= $k ?>" <?= setting('sms_phone_format', '94') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="field"><label>API URL</label><input type="text" name="sms_url" id="sms_url" value="<?= $s('sms_url') ?>" placeholder="https://provider/api/send?user={user}&key={apikey}&to={to}&msg={message}"></div>
          <div class="field" data-show-when="sms_method:POST,POSTJSON"><label>Request body</label><textarea name="sms_body" id="sms_body" rows="3"><?= $s('sms_body') ?></textarea></div>
          <div class="field"><label>Extra headers <span class="opt">(one per line)</span></label><textarea name="sms_headers" id="sms_headers" rows="2"><?= $s('sms_headers') ?></textarea></div>
          <div class="field mb0"><label>Success text in response <span class="opt">(optional)</span></label><input type="text" name="sms_success" id="sms_success" value="<?= $s('sms_success') ?>"><div class="hint">Placeholders: {user} {apikey} {sender} {to} {message}</div></div>
        </div>
      </div></div>
    </div>

    <div>
      <div class="card"><div class="card-h"><h2>Bill &amp; quotation links</h2></div><div class="card-b">
        <div class="field"><label>Public web address of this system</label><input type="url" name="public_url" value="<?= $s('public_url') ?>" placeholder="https://www.yourshop.lk/ac-shop">
          <div class="hint">Used to build the <b>{link}</b> in SMS. Leave empty to use the current address.</div></div>
        <p class="mb0" style="margin-top:0">Links will look like:<br><code style="word-break:break-all"><?= e(public_url('b/3f9a1c07e2b4d856')) ?></code></p>
        <?php if ($isLocal): ?><div class="flash error mt mb0">This address only works inside your shop network. Customers can open bill links only when the system is on a public website / domain.</div><?php endif; ?>
      </div></div>
    </div>
  </div>
  <div class="sticky-save"><div class="save-bar"><span>SMS settings</span><button class="btn primary">Save</button></div></div>
</form>

<div class="grid g2 mt">
  <form class="card" method="post" action="<?= e(url('sms/test')) ?>"><?= csrf_field() ?>
    <div class="card-h"><h2>Send a test SMS</h2></div>
    <div class="card-b">
      <div class="field"><label>Mobile no</label><input type="tel" name="mobile" required placeholder="0771234567"></div>
      <div class="field"><label>Message</label><input type="text" name="message" value="Test SMS from <?= $s('shop_name') ?>"></div>
      <button class="btn"><?= icon('send', 16) ?> Send test (save settings first)</button>
    </div>
  </form>
  <?php if ($prov === 'dialog_api'): ?>
  <form class="card" method="post" action="<?= e(url('sms/dialog-login')) ?>"><?= csrf_field() ?>
    <div class="card-h"><h2>Dialog account check</h2></div>
    <div class="card-b"><p style="margin-top:0">Logs in with the saved username and password, and shows your wallet balance and masks.</p><button class="btn"><?= icon('check', 16) ?> Test login &amp; balance</button></div>
  </form>
  <?php endif; ?>
</div>
<script>
(function(){
  const P = <?= json_encode($presets) ?>;
  const sel = document.getElementById('sms_provider');
  // only submit the inputs of the visible provider section (some names repeat)
  function toggle(){
    const dialog = sel.value.startsWith('dialog');
    document.querySelectorAll('[data-generic]').forEach(i => i.disabled = dialog);
    document.querySelectorAll('[data-show-when^="sms_provider:dialog"] input, [data-show-when^="sms_provider:dialog"] select').forEach(i => {
      const box = i.closest('[data-show-when]'); i.disabled = !box.dataset.showWhen.split(':')[1].split(',').includes(sel.value);
    });
  }
  sel.addEventListener('change', () => {
    toggle();
    const p = P[sel.value]; if (!p || !p.url) return;
    document.getElementById('sms_method').value = p.method;
    document.getElementById('sms_method').dispatchEvent(new Event('change'));
    document.getElementById('sms_url').value = p.url;
    document.getElementById('sms_body').value = p.body;
    document.getElementById('sms_headers').value = p.headers;
    document.getElementById('sms_success').value = p.success;
    document.querySelector('[name=sms_phone_format][data-generic]').value = p.phone;
  });
  toggle();
})();
</script>
<?php endif; ?>
<?php layout_end('sms');
