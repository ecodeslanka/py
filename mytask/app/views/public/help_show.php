<section class="wrap" style="padding:2rem 1.2rem;max-width:820px">
  <p><a href="<?= url(current_tenant() ? '/app/help' : '/help') ?>">← Help centre</a></p>
  <div class="card">
    <h1><?= e($t['title']) ?></h1>
    <?php if ($t['video_url']): ?>
      <?php if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{6,})#', $t['video_url'], $m)): ?>
        <div style="position:relative;padding-top:56.25%;margin-bottom:1rem"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($m[1]) ?>" style="position:absolute;inset:0;width:100%;height:100%;border:0;border-radius:10px" allowfullscreen></iframe></div>
      <?php else: ?><p><a class="btn" href="<?= e($t['video_url']) ?>" target="_blank" rel="noopener">▶ Watch video</a></p><?php endif; ?>
    <?php endif; ?>
    <?= HelpController::md((string) $t['body']) ?>
    <?php if (current_user() && !empty($_SESSION['tenant_id'])): ?>
      <form method="post" action="<?= url('/app/tutorial/' . $t['id'] . '/done') ?>"><?= csrf_field() ?><button class="btn btn-sm"><?= icon('check') ?> Mark as completed</button></form>
    <?php endif; ?>
  </div>
</section>
