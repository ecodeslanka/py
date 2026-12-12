<?php $sel = fn($k, $opts) => implode('', array_map(fn($o, $l) => '<option value="' . e($o) . '" ' . selected($v[$k], $o) . '>' . e($l) . '</option>', array_keys($opts), $opts)); ?>
<div class="page-head"><h1>Integrations</h1></div>
<p class="muted">Secrets are encrypted at rest with the application key. Leave a secret blank to keep the stored value. Use the "log" driver while testing – messages are written to storage/logs/messages.log.</p>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>✉️ Email</h3><label>Driver<select name="email_driver"><?= $sel('email_driver', ['log' => 'Log only (testing)', 'mail' => 'PHP mail()', 'smtp' => 'SMTP']) ?></select></label>
    <div class="form-grid"><label>From address<input name="mail_from_address" value="<?= e($v['mail_from_address']) ?>"></label><label>From name<input name="mail_from_name" value="<?= e($v['mail_from_name']) ?>"></label>
      <label>SMTP host<input name="smtp_host" value="<?= e($v['smtp_host']) ?>"></label><label>SMTP port<input name="smtp_port" value="<?= e($v['smtp_port']) ?>" placeholder="587"></label>
      <label>SMTP user<input name="smtp_user" value="<?= e($v['smtp_user']) ?>" autocomplete="off"></label><label>SMTP password<input type="password" name="smtp_pass" placeholder="<?= e($v['smtp_pass']) ?>" autocomplete="new-password"></label>
      <label>Security<select name="smtp_secure"><?= $sel('smtp_secure', ['tls' => 'STARTTLS', 'ssl' => 'SSL', '' => 'None']) ?></select></label></div></div>
  <div class="card"><h3>📱 SMS</h3><label>Driver<select name="sms_driver"><?= $sel('sms_driver', ['log' => 'Log only (testing)', 'notifylk' => 'Notify.lk', 'twilio' => 'Twilio', 'http' => 'Generic HTTP JSON']) ?></select></label>
    <div class="form-grid"><label>User ID / Account SID<input name="sms_user_id" value="<?= e($v['sms_user_id']) ?>"></label><label>API key / token<input type="password" name="sms_api_key" placeholder="<?= e($v['sms_api_key']) ?>" autocomplete="new-password"></label>
      <label>Sender ID / from<input name="sms_sender_id" value="<?= e($v['sms_sender_id']) ?>"></label><label>HTTP endpoint (generic)<input name="sms_http_url" value="<?= e($v['sms_http_url']) ?>"></label></div></div>
  <div class="card"><h3>💬 WhatsApp Business (Cloud API)</h3><label>Driver<select name="whatsapp_driver"><?= $sel('whatsapp_driver', ['log' => 'Log only (testing)', 'cloud_api' => 'Meta WhatsApp Cloud API']) ?></select></label>
    <div class="form-grid"><label>Phone number ID<input name="wa_phone_number_id" value="<?= e($v['wa_phone_number_id']) ?>"></label><label>Access token<input type="password" name="wa_access_token" placeholder="<?= e($v['wa_access_token']) ?>" autocomplete="new-password"></label>
      <label>App secret (webhook signature)<input type="password" name="wa_app_secret" placeholder="<?= e($v['wa_app_secret']) ?>" autocomplete="new-password"></label><label>Webhook verify token<input name="wa_verify_token" value="<?= e($v['wa_verify_token']) ?>"></label>
      <label>Approved template name (business-initiated)<input name="wa_default_template" value="<?= e($v['wa_default_template']) ?>"></label><label>Template language<input name="wa_template_lang" value="<?= e($v['wa_template_lang']) ?>" placeholder="en"></label></div>
    <p class="small">Webhook URL: <code><?= e($webhook) ?></code></p></div>
  <div class="card"><h3>💳 Payment gateway (platform subscriptions)</h3><label>Gateway<select name="payment_gateway"><?= $sel('payment_gateway', ['' => 'Manual / bank transfer', 'payhere' => 'PayHere', 'stripe' => 'Stripe']) ?></select></label>
    <div class="form-grid"><label>Merchant ID / key<input name="payment_merchant_id" value="<?= e($v['payment_merchant_id']) ?>"></label><label>Secret<input type="password" name="payment_secret" placeholder="<?= e($v['payment_secret']) ?>" autocomplete="new-password"></label></div>
    <p class="small muted">Card data is never stored by MyTask – use the gateway's hosted checkout.</p></div>
</div>
<button class="btn btn-primary btn-lg">Save integrations</button>
</form>
