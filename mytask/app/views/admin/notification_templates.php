<div class="page-head"><h1>Default message templates</h1></div>
<p class="muted">These defaults are used by every business unless they customise their own.</p>
<div class="grid" style="grid-template-columns:240px 1fr;align-items:start">
  <div class="card"><ul class="list-plain"><?php foreach (NotificationService::EVENTS as $k => $l): ?><li><a href="?event=<?= $k ?>" style="<?= $k === $event ? 'font-weight:700' : '' ?>"><?= e($l) ?></a></li><?php endforeach; ?></ul></div>
  <div><div class="card small">Placeholders: <?php foreach (NotificationService::VARIABLES as $v): ?><code>{<?= $v ?>}</code> <?php endforeach; ?></div>
    <?php $have = []; foreach ($list as $tp): $have[$tp['recipient'] . $tp['channel']] = 1; ?>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="channel" value="<?= e($tp['channel']) ?>"><input type="hidden" name="recipient" value="<?= e($tp['recipient']) ?>">
      <h3><?= e(NotificationService::CHANNELS[$tp['channel']]) ?> → <?= e($tp['recipient']) ?></h3>
      <?php if ($tp['channel'] === 'email'): ?><label>Subject<input name="subject" value="<?= e($tp['subject']) ?>"></label><?php endif; ?>
      <label>Body<textarea name="body" rows="5"><?= e($tp['body']) ?></textarea></label>
      <?php if ($tp['channel'] === 'whatsapp'): ?><label>Approved WhatsApp template name (optional)<input name="provider_template_name" value="<?= e($tp['provider_template_name']) ?>"></label><?php endif; ?>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($tp['is_active']) ?>> Active</label><button class="btn btn-sm btn-primary">Save</button></form>
    <?php endforeach; ?>
    <form method="post" class="card"><?= csrf_field() ?><h3>Add template</h3><div class="form-grid"><label>Channel<select name="channel"><?php foreach (NotificationService::CHANNELS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></label><label>Recipient<select name="recipient"><option value="customer">Customer</option><option value="business">Business</option></select></label></div>
      <label>Subject<input name="subject"></label><label>Body<textarea name="body" rows="4" required></textarea></label><input type="hidden" name="is_active" value="1"><button class="btn btn-sm">Add</button></form>
  </div></div>
