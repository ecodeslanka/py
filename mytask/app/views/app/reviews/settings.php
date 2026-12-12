<div class="page-head"><h1>Review settings</h1><a class="btn" href="<?= url('/app/reviews') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?>
  <label class="check"><input type="checkbox" name="enabled" value="1" <?= checked($r['enabled'] ?? true) ?>> Collect reviews</label>
  <label class="check"><input type="checkbox" name="auto_publish" value="1" <?= checked($r['auto_publish'] ?? false) ?>> Auto-publish verified reviews with 4★ or more (others wait for moderation)</label>
  <label class="check"><input type="checkbox" name="public_form" value="1" <?= checked($r['public_form'] ?? false) ?>> Allow reviews without a booking link (shown as unverified, always moderated)</label>
  <label>Send review request this many hours after completion<input type="number" name="invite_delay_hours" value="<?= (int) ($r['invite_delay_hours'] ?? 2) ?>" min="0"></label>
  <label>Rating categories (one per line, optional)<textarea name="dimensions"><?= e(implode("\n", $r['dimensions'] ?? [])) ?></textarea></label>
  <fieldset><legend>Public display</legend>
    <label class="check"><input type="checkbox" name="show_name" value="1" <?= checked($r['show_name'] ?? true) ?>> Show reviewer name (first name + initial)</label>
    <label class="check"><input type="checkbox" name="show_date" value="1" <?= checked($r['show_date'] ?? true) ?>> Show date</label>
    <label class="check"><input type="checkbox" name="show_summary" value="1" <?= checked($r['show_summary'] ?? true) ?>> Show rating summary on profile</label></fieldset>
  <button class="btn btn-primary">Save</button>
</form>
