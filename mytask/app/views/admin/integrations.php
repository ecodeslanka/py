<?php $sel = fn($k, $opts) => implode('', array_map(fn($o, $l) => '<option value="' . e($o) . '" ' . selected($v[$k], $o) . '>' . e($l) . '</option>', array_keys($opts), $opts)); ?>
<div class="page-head"><h1>Integrations</h1></div>
<p class="muted">Secrets are encrypted at rest with the application key. Leave a secret blank to keep the stored value. Use the "log" driver while testing – messages are written to storage/logs/messages.log.</p>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3><?= icon('mail') ?> Email</h3><label>Driver<select name="email_driver"><?= $sel('email_driver', ['log' => 'Log only (testing)', 'mail' => 'PHP mail()', 'smtp' => 'SMTP']) ?></select></label>
    <div class="form-grid"><label>From address<input name="mail_from_address" value="<?= e($v['mail_from_address']) ?>"></label><label>From name<input name="mail_from_name" value="<?= e($v['mail_from_name']) ?>"></label>
      <label>SMTP host<input name="smtp_host" value="<?= e($v['smtp_host']) ?>"></label><label>SMTP port<input name="smtp_port" value="<?= e($v['smtp_port']) ?>" placeholder="587"></label>
      <label>SMTP user<input name="smtp_user" value="<?= e($v['smtp_user']) ?>" autocomplete="off"></label><label>SMTP password<input type="password" name="smtp_pass" placeholder="<?= e($v['smtp_pass']) ?>" autocomplete="new-password"></label>
      <label>Security<select name="smtp_secure"><?= $sel('smtp_secure', ['tls' => 'STARTTLS', 'ssl' => 'SSL', '' => 'None']) ?></select></label></div></div>
  <div class="card"><h3><?= icon('message-square') ?> SMS</h3><label>Driver<select name="sms_driver"><?= $sel('sms_driver', ['log' => 'Log only (testing)', 'dialog' => 'Dialog eSMS (Sri Lanka)', 'notifylk' => 'Notify.lk', 'twilio' => 'Twilio', 'http' => 'Generic HTTP JSON']) ?></select></label>
    <div class="form-grid"><label>Username / User ID / SID<input name="sms_user_id" value="<?= e($v['sms_user_id']) ?>" autocomplete="off"><small class="muted">Dialog: your e-sms.dialog.lk username</small></label>
      <label>Password / API key<input type="password" name="sms_api_key" placeholder="<?= e($v['sms_api_key']) ?>" autocomplete="new-password"></label>
      <label>Sender mask / ID<input name="sms_sender_id" value="<?= e($v['sms_sender_id']) ?>" maxlength="11"><small class="muted">Max 11 chars. Blank = account default mask</small></label>
      <label>Dialog send mode<select name="dialog_mode"><?= $sel('dialog_mode', ['api' => 'API (token login, JSON)', 'url' => 'URL message key (GET)']) ?></select></label>
      <label>Dialog URL message key (esmsqk)<input type="password" name="dialog_esmsqk" placeholder="<?= e($v['dialog_esmsqk']) ?>" autocomplete="new-password"></label>
      <label>HTTP endpoint (generic driver)<input name="sms_http_url" value="<?= e($v['sms_http_url']) ?>"></label></div>
    <p class="small muted">Dialog tokens are valid for 12 hours and are cached encrypted; the system logs in again automatically when a token expires. Only Sri Lankan mobiles (07XXXXXXXX) are accepted.</p></div>
  <div class="card"><h3><?= icon('whatsapp') ?> WhatsApp</h3><label>Driver<select name="whatsapp_driver"><?= $sel('whatsapp_driver', ['log' => 'Log only (testing)', 'ecodes' => 'ECODES WA API', 'cloud_api' => 'Meta WhatsApp Cloud API']) ?></select></label>
    <h4>ECODES WA API</h4>
    <div class="form-grid"><label>API base URL<input name="wa_ecodes_url" value="<?= e($v['wa_ecodes_url']) ?>" placeholder="https://ecodes.online"></label>
      <label>API key (Bearer)<input type="password" name="wa_ecodes_key" placeholder="<?= e($v['wa_ecodes_key']) ?>" autocomplete="new-password"></label></div>
    <h4>Meta Cloud API</h4>
    <div class="form-grid"><label>Phone number ID<input name="wa_phone_number_id" value="<?= e($v['wa_phone_number_id']) ?>"></label><label>Access token<input type="password" name="wa_access_token" placeholder="<?= e($v['wa_access_token']) ?>" autocomplete="new-password"></label>
      <label>App secret (webhook signature)<input type="password" name="wa_app_secret" placeholder="<?= e($v['wa_app_secret']) ?>" autocomplete="new-password"></label><label>Webhook verify token<input name="wa_verify_token" value="<?= e($v['wa_verify_token']) ?>"></label>
      <label>Approved template name<input name="wa_default_template" value="<?= e($v['wa_default_template']) ?>"></label><label>Template language<input name="wa_template_lang" value="<?= e($v['wa_template_lang']) ?>" placeholder="en"></label></div>
    <p class="small">Cloud API webhook URL: <code><?= e($webhook) ?></code></p></div>
  <div class="card"><h3><?= icon('credit-card') ?> Payment gateway (platform subscriptions)</h3><label>Gateway<select name="payment_gateway"><?= $sel('payment_gateway', ['' => 'Manual / bank transfer', 'payhere' => 'PayHere', 'stripe' => 'Stripe']) ?></select></label>
    <div class="form-grid"><label>Merchant ID / key<input name="payment_merchant_id" value="<?= e($v['payment_merchant_id']) ?>"></label><label>Secret<input type="password" name="payment_secret" placeholder="<?= e($v['payment_secret']) ?>" autocomplete="new-password"></label></div>
    <p class="small muted">Card data is never stored by MyTask – use the gateway's hosted checkout.</p></div>
</div>
<button class="btn btn-primary btn-lg">Save integrations</button>
</form>

<div class="page-head" style="margin-top:2rem"><h2>Connection checks</h2></div>
<div class="grid grid-3" style="align-items:start">
  <div class="card"><h3><?= icon('message-square') ?> Dialog eSMS</h3><p class="small muted">Logs in with the saved credentials and shows your default mask and wallet balance.</p>
    <form method="post" action="<?= url('/admin/integrations/check') ?>"><?= csrf_field() ?><input type="hidden" name="check" value="dialog_login"><button class="btn">Test Dialog login</button></form></div>
  <div class="card"><h3><?= icon('whatsapp') ?> ECODES WhatsApp</h3>
    <div class="btn-row">
      <form method="post" action="<?= url('/admin/integrations/check') ?>"><?= csrf_field() ?><input type="hidden" name="check" value="wa_status"><button class="btn">Connection status</button></form>
      <form method="post" action="<?= url('/admin/integrations/check') ?>"><?= csrf_field() ?><input type="hidden" name="check" value="wa_usage"><button class="btn">Today's usage</button></form>
    </div>
    <form method="post" action="<?= url('/admin/integrations/check') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="check" value="wa_on"><input name="number" placeholder="0771234567" required><button class="btn">On WhatsApp?</button></form></div>
  <div class="card"><h3><?= icon('send') ?> Send a test message</h3>
    <form method="post" action="<?= url('/admin/integrations/check') ?>"><?= csrf_field() ?><input type="hidden" name="check" value="send_test">
      <label>Channel<select name="channel"><option value="sms">SMS</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option></select></label>
      <label>To<input name="to" placeholder="0771234567 or email" required></label><button class="btn btn-primary">Send test</button></form></div>
</div>
