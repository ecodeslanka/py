<?php $t = current_tenant(); ?>
<section class="pub-section" style="max-width:620px">
  <form method="post" class="card"><?= csrf_field() ?>
    <h1 style="color:var(--primary)">How was your experience?</h1>
    <p class="muted"><?= e($booking['services']) ?> · <?= e(nice_dt($booking['start_at'])) ?></p>
    <label>Overall rating</label>
    <div class="star-input" style="font-size:2.2rem;color:#f59e0b;cursor:pointer"><input type="hidden" name="rating" value="0"><span>☆</span><span>☆</span><span>☆</span><span>☆</span><span>☆</span></div>
    <?php foreach ($dims as $k => $label): ?>
      <label><?= e($label) ?><select name="dim[<?= e($k) ?>]"><option value="">–</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option><?php endfor; ?></select></label>
    <?php endforeach; ?>
    <label>Your review<textarea name="review_text" maxlength="3000" placeholder="Tell others about your experience"></textarea></label>
    <label>Display name<input name="display_name" value="<?= e(explode(' ', $booking['customer_name'])[0]) ?>" maxlength="100"><span class="help">Your phone number and email are never shown publicly.</span></label>
    <button class="btn btn-block" style="background:var(--accent);color:#fff;border:0">Submit review</button>
  </form>
</section>
