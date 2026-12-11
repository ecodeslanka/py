<div class="page-head"><div><h1>SMS Settings</h1><div class="sub">Send order confirmations through Dialog eSMS. The password is stored encrypted and never shown again.</div></div></div>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>
<div class="split">
  <form method="post" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card-head"><h2>Dialog eSMS</h2><label class="check"><input type="checkbox" name="enabled" value="1"<?= checked($s['enabled']) ?>> Enabled</label></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="field col-12"><label>API base URL</label><input name="api_url" value="<?= e($s['api_url'] ?: 'https://e-sms.dialog.lk/api/v1') ?>"></div>
        <div class="field col-4"><label>Username</label><input name="username" value="<?= e($s['username']) ?>" autocomplete="off"></div>
        <div class="field col-4"><label>Password</label><input type="password" name="password" placeholder="<?= $s['password_enc'] ? 'Saved - leave empty to keep' : '' ?>" autocomplete="new-password"></div>
        <div class="field col-4"><label>Sender mask</label><input name="sender_mask" value="<?= e($s['sender_mask']) ?>" maxlength="30"></div>
        <div class="col-6"><label class="check"><input type="checkbox" name="send_on_create" value="1"<?= checked($s['send_on_create']) ?>> Offer SMS when an invoice is saved</label></div>
        <div class="col-6"><label class="check"><input type="checkbox" name="send_on_payment" value="1"<?= checked($s['send_on_payment']) ?>> Send SMS when a payment is added</label></div>
        <div class="field col-12"><label>Message template</label><textarea name="template" rows="4" maxlength="600"><?= e($s['template']) ?></textarea>
          <div class="hint">Placeholders: {customer} {invoice} {total} {paid} {balance} {delivery_date} {shop}</div></div>
        <div class="field col-6"><label>Send a test SMS to</label><input name="test_mobile" placeholder="07XXXXXXXX (optional)"></div>
      </div>
      <div class="form-actions"><button class="btn btn-primary"><?= icon('check') ?>Save</button></div>
    </div>
  </form>
  <div class="card">
    <div class="card-head"><h2>Recent SMS</h2></div>
    <div class="card-body tight"><table class="table"><tbody>
      <?php foreach ($logs as $l): ?>
        <tr><td><?= status_badge($l['status']) ?> <b><?= e($l['mobile']) ?></b> <?= $l['invoice_no'] ? '&middot; ' . e($l['invoice_no']) : '' ?><span class="sub"><?= dmy($l['created_at'], true) ?> &middot; <?= e($l['response']) ?></span></td></tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?><tr><td class="empty">No SMS sent yet.</td></tr><?php endif; ?>
    </tbody></table>
    <p class="hint" style="padding:8px 12px">"Accepted" means the provider accepted the message, not that it reached the handset.</p></div>
  </div>
</div>
