<div class="page-head"><h1>Support</h1><a class="btn btn-primary" href="<?= url('/app/support/new') ?>">+ New ticket</a></div>
<p class="muted">Need help? Browse the <a href="<?= url('/app/help') ?>">help centre</a> or open a ticket with our team.</p>
<div class="card"><table class="table"><tr><th>Subject</th><th>Priority</th><th>Status</th><th>Messages</th><th>Updated</th></tr>
  <?php foreach ($tickets as $tk): ?><tr><td><a href="<?= url('/app/support/' . $tk['id']) ?>"><?= e($tk['subject']) ?></a></td><td><?= e($tk['priority']) ?></td><td><span class="badge"><?= e($tk['status']) ?></span></td><td><?= (int) $tk['n'] ?></td><td class="small"><?= e(nice_dt($tk['updated_at'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$tickets): ?><tr><td colspan="5" class="empty">No tickets yet.</td></tr><?php endif; ?></table></div>
