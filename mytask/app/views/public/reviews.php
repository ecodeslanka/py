<?php $t = current_tenant(); ?>
<section class="pub-section" style="max-width:820px">
  <h1 style="color:var(--primary)">Reviews of <?= e($t['name']) ?></h1>
  <?php if (tcfg('review.show_summary', true, $t)): ?>
  <div class="card flex" style="align-items:flex-start">
    <div style="min-width:150px"><div style="font-size:2.6rem;font-weight:800;color:var(--primary)"><?= $summary['avg'] ?></div><?= ReviewService::stars($summary['avg']) ?><div class="small muted"><?= $summary['count'] ?> verified reviews</div></div>
    <div class="grow"><?php foreach ($summary['dist'] as $star => $n): $pct = $summary['count'] ? round($n / $summary['count'] * 100) : 0; ?>
      <div class="flex small" style="gap:.5rem"><span style="width:28px"><?= $star ?>★</span><div class="bar grow"><span style="width:<?= $pct ?>%"></span></div><span style="width:30px"><?= $n ?></span></div><?php endforeach; ?></div>
  </div>
  <?php endif; ?>
  <div class="card">
    <?php if (!$list['items']): ?><p class="empty">No reviews yet.</p><?php endif; ?>
    <?php foreach ($list['items'] as $r): ?>
      <div class="review"><?= ReviewService::stars((float) $r['rating']) ?> <strong><?= e(tcfg('review.show_name', true, $t) ? $r['display_name'] : 'Customer') ?></strong>
        <?php if ($r['is_verified']): ?><span class="badge badge-completed">Verified booking</span><?php endif; ?>
        <?php if (tcfg('review.show_date', true, $t)): ?><span class="small muted"><?= e(local($r['created_at'], 'j M Y')) ?></span><?php endif; ?>
        <?php if ($r['review_text']): ?><p class="mb0"><?= nl2br(e($r['review_text'])) ?></p><?php endif; ?>
        <?php if ($r['reply']): ?><div class="reply"><strong>Reply from <?= e($t['name']) ?>:</strong> <?= nl2br(e($r['reply'])) ?></div><?php endif; ?></div>
    <?php endforeach; ?>
    <?php if ($list['pages'] > 1): ?><div class="pagination"><?php for ($i = 1; $i <= $list['pages']; $i++): ?><?= $i === $list['page'] ? "<span class='active'>$i</span>" : '<a href="' . page_url($i) . '">' . $i . '</a>' ?><?php endfor; ?></div><?php endif; ?>
  </div>
  <p class="small muted">Only customers with a completed booking can leave a review. To report a review, please contact <?= e(setting('support_email', 'support')) ?>.</p>
</section>
