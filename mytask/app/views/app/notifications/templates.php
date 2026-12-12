<div class="page-head"><h1>Notifications</h1></div>
<?php $tab = 'templates'; include __DIR__ . '/_tabs.php'; ?>
<div class="grid" style="grid-template-columns:240px 1fr;align-items:start">
  <div class="card"><ul class="list-plain"><?php foreach (NotificationService::EVENTS as $k => $l): ?><li><a href="?event=<?= $k ?>" style="<?= $k === $event ? 'font-weight:700' : '' ?>"><?= e($l) ?></a></li><?php endforeach; ?></ul></div>
  <div>
    <div class="card small"><strong>Placeholders:</strong> <?php foreach (NotificationService::VARIABLES as $v): ?><code>{<?= $v ?>}</code> <?php endforeach; ?></div>
    <?php foreach ($list as $it): $tp = $it['tpl']; ?>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="event" value="<?= e($event) ?>"><input type="hidden" name="channel" value="<?= $it['channel'] ?>"><input type="hidden" name="recipient" value="<?= $it['recipient'] ?>">
      <div class="flex between"><h3><?= e(NotificationService::CHANNELS[$it['channel']]) ?> → <?= e($it['recipient']) ?></h3><span class="tag"><?= $it['custom'] ? 'Customised' : 'Platform default' ?></span></div>
      <?php if ($it['channel'] === 'email'): ?><label>Subject<input name="subject" value="<?= e($tp['subject']) ?>"></label><?php endif; ?>
      <label>Message<textarea name="body" rows="5"><?= e($tp['body']) ?></textarea></label>
      <?php if ($it['channel'] !== 'email'): ?><p class="small muted"><?= mb_strlen($tp['body']) ?> characters<?= $it['channel'] === 'sms' ? ' (~' . ceil(mb_strlen($tp['body']) / 160) . ' SMS)' : '' ?></p><?php endif; ?>
      <details><summary class="small">Preview</summary><div class="summary-box small"><?= nl2br(e(NotificationService::render($tp['body'], $sample))) ?></div></details>
      <div class="flex mt"><label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($tp['is_active']) ?>> Active</label>
        <?php if (can('notifications.edit')): ?><button class="btn btn-primary btn-sm">Save</button><?php if ($it['custom']): ?><button class="btn btn-sm" name="reset" value="1">Reset to default</button><?php endif; endif; ?></div>
    </form>
    <?php endforeach; ?>
  </div>
</div>
