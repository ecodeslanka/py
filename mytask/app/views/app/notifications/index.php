<div class="page-head"><h1>Notifications</h1></div>
<?php $tab = 'settings'; include __DIR__ . '/_tabs.php'; ?>
<div class="grid grid-3"><?php foreach ($usage as $c => [$used, $lim, $on]): ?><div class="stat"><div class="label"><?= e(NotificationService::CHANNELS[$c]) ?> this month</div><div class="value"><?= $on ? $used . ($lim !== null ? ' / ' . $lim : '') : icon('lock') ?></div><div class="sub"><?= $on ? ($lim === null ? 'Unlimited' : 'Plan quota') : 'Not in your plan – <a href="' . url('/app/billing') . '">upgrade</a>' ?></div></div><?php endforeach; ?></div>
<form method="post"><?= csrf_field() ?>
<div class="card"><h3>Which messages are sent automatically</h3><div class="table-wrap"><table class="table">
  <tr><th>Event</th><th colspan="3">To customer</th><th colspan="3">To business</th></tr>
  <tr><th></th><?php for ($i = 0; $i < 2; $i++) foreach (NotificationService::CHANNELS as $l) echo '<th class="small">' . $l . '</th>'; ?></tr>
  <?php foreach (NotificationService::EVENTS as $ev => $label): ?><tr><td><?= e($label) ?></td>
    <?php foreach (['customer', 'business'] as $r) foreach (array_keys(NotificationService::CHANNELS) as $c): ?><td><input type="checkbox" name="ev[<?= $ev ?>][<?= $r ?>][<?= $c ?>]" value="1" <?= checked(in_array($c, $n['events'][$ev][$r] ?? [], true)) ?>></td><?php endforeach; ?></tr>
  <?php endforeach; ?></table></div>
  <p class="small muted">WhatsApp and SMS are only sent to customers who gave messaging consent. Marketing messages are never sent without marketing consent.</p></div>
<div class="card"><h3>Timing</h3><div class="form-grid">
  <label>Reminder hours before appointment<input name="reminder_hours" value="<?= e(implode(', ', $n['reminder_hours'] ?? [24])) ?>"><span class="help">e.g. "24, 2" sends one reminder a day before and one 2 hours before</span></label>
  <div><label>Quiet hours (reminders & review requests wait until morning)</label><div class="flex"><input type="time" name="quiet_start" value="<?= e($n['quiet_hours']['start'] ?? '') ?>" style="width:auto"> to <input type="time" name="quiet_end" value="<?= e($n['quiet_hours']['end'] ?? '') ?>" style="width:auto"></div></div>
  <label class="check span-2"><input type="checkbox" name="fallback_to_sms" value="1" <?= checked($n['fallback_to_sms'] ?? false) ?>> If WhatsApp/email can't be sent, fall back to SMS</label>
</div></div>
<?php if (can('notifications.edit')): ?><button class="btn btn-primary">Save</button><?php endif; ?>
</form>
<?php if (can('notifications.edit')): ?><form method="post" action="<?= url('/app/notifications/test') ?>" class="card mt flex"><?= csrf_field() ?><strong>Send a test:</strong>
  <select name="channel" style="width:auto;margin:0"><?php foreach (NotificationService::CHANNELS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select>
  <input name="to" placeholder="Email or phone" required style="width:auto;margin:0"><button class="btn">Send test</button></form><?php endif; ?>
