<div class="page-head"><h1>Reviews</h1><div class="flex"><a class="btn" href="<?= url('/reviews/' . current_tenant()['slug']) ?>" target="_blank">Public reviews page ↗</a><?php if (can('reviews.settings')): ?><a class="btn" href="<?= url('/app/reviews/settings') ?>">Settings</a><?php endif; ?></div></div>
<div class="grid grid-4">
  <div class="stat"><div class="label">Average rating</div><div class="value"><?= $summary['avg'] ?: '–' ?> <?= ReviewService::stars($summary['avg']) ?></div></div>
  <div class="stat"><div class="label">Published reviews</div><div class="value"><?= $summary['count'] ?></div></div>
  <div class="stat"><div class="label">Awaiting moderation</div><div class="value"><?= $counts['pending'] ?? 0 ?></div></div>
  <div class="stat"><div class="label">Invitations → reviews</div><div class="value"><?= (int) $invites['completed'] ?> / <?= (int) $invites['sent'] ?></div></div>
</div>
<div class="tabs"><?php foreach (['pending' => 'Pending', 'approved' => 'Published', 'flagged' => 'Flagged', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l): ?><a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?> <?= isset($counts[$k]) ? '(' . $counts[$k] . ')' : '' ?></a><?php endforeach; ?></div>
<?php foreach ($page['items'] as $r): ?>
<div class="card review">
  <div class="flex between"><div><?= ReviewService::stars((float) $r['rating']) ?> <strong><?= e($r['display_name'] ?: $r['customer_name']) ?></strong>
    <?= $r['is_verified'] ? '<span class="tag">' . icon('shield-check') . ' Verified booking</span>' : '' ?> <span class="badge"><?= e($r['status']) ?></span></div>
    <span class="small muted"><?= e(nice_dt($r['created_at'])) ?> · <?php if ($r['booking_id']): ?><a href="<?= url('/app/bookings/' . $r['booking_id']) ?>"><?= e($r['reference']) ?></a><?php endif; ?></span></div>
  <p><?= nl2br(e($r['review_text'])) ?></p>
  <?php if ($d = jdec($r['dimensions'])): ?><p class="small"><?php foreach ($d as $k => $v): ?><?= e(ucwords(str_replace('_', ' ', $k))) ?>: <?= (int) $v ?>/5 · <?php endforeach; ?></p><?php endif; ?>
  <?php if ($r['reply']): ?><blockquote class="small"><strong>Your reply:</strong> <?= nl2br(e($r['reply'])) ?></blockquote><?php endif; ?>
  <div class="flex">
    <?php if (can('reviews.moderate')): foreach (['approve' => 'Publish', 'flag' => 'Flag', 'pending' => 'Hide (pending)'] as $a => $l): if (($a === 'approve' && $r['status'] === 'approved') || ($a === 'pending' && $r['status'] === 'pending')) continue; ?>
      <form method="post" class="inline" action="<?= url('/app/reviews/' . $r['id'] . '/moderate') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $a ?>"><button class="btn btn-sm"><?= $l ?></button></form>
    <?php endforeach; if ($r['status'] !== 'rejected'): ?>
      <form method="post" class="inline flex" action="<?= url('/app/reviews/' . $r['id'] . '/moderate') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input name="reason" placeholder="Reason (spam, abusive, private info…)" required style="margin:0;width:240px"><button class="btn btn-sm btn-danger">Reject</button></form>
    <?php endif; endif; ?>
  </div>
  <?php if (can('reviews.reply')): ?><form method="post" action="<?= url('/app/reviews/' . $r['id'] . '/reply') ?>" class="mt"><?= csrf_field() ?><textarea name="reply_text" rows="2" placeholder="Write a public reply…"><?= e($r['reply']) ?></textarea><button class="btn btn-sm">Save reply</button></form><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$page['items']): ?><div class="card empty">No reviews here. Reviews are invited automatically after completed bookings.</div><?php endif; ?>
<?php partial('pagination', ['page' => $page]); ?>
