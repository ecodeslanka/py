<?php $v = fn($k) => e(old($k, $c[$k] ?? '')); ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url($c ? '/app/customers/' . $c['id'] : '/app/customers') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?>
  <div class="form-grid">
    <label>Full name<input name="name" value="<?= $v('name') ?>" required></label>
    <label>Phone / WhatsApp<input name="phone" value="<?= $v('phone') ?>"></label>
    <label>Email<input type="email" name="email" value="<?= $v('email') ?>"></label>
    <label>Preferred contact<select name="preferred_contact"><?php foreach (['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email', 'phone' => 'Phone call'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($c['preferred_contact'] ?? 'whatsapp', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label class="span-2">Tags (comma separated)<input name="tags" value="<?= $v('tags') ?>" placeholder="VIP, Bridal, Corporate"></label>
    <label class="span-2">Notes<textarea name="notes"><?= $v('notes') ?></textarea></label>
    <?php if (can('customers.sensitive')): ?><label class="span-2">Sensitive notes (allergies, skin conditions – visible to owners/managers only)<textarea name="sensitive_notes"><?= $v('sensitive_notes') ?></textarea></label><?php endif; ?>
  </div>
  <fieldset><legend>Consent (recorded with date & source)</legend>
    <label class="check"><input type="checkbox" name="consent_transactional" value="1" <?= checked($consents['transactional'] ?? true) ?>> Booking messages by WhatsApp / SMS (confirmations, reminders)</label>
    <label class="check"><input type="checkbox" name="consent_marketing" value="1" <?= checked($consents['marketing'] ?? false) ?>> Marketing & offers</label></fieldset>
  <button class="btn btn-primary">Save</button>
</form>
