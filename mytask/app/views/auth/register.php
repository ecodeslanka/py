<h1 class="center">Start your free trial</h1>
<p class="center muted">Choose your industry – we’ll set up your modules, booking form and workflow automatically.</p>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="span-2"><strong>Your industry</strong>
    <div class="grid grid-2 mt">
      <?php foreach ($industries as $i => $ind): ?>
        <label class="svc-pick"><input type="radio" name="industry_id" value="<?= $ind['id'] ?>" <?= checked((int) old('industry_id', $industries[0]['id'] ?? 0) === (int) $ind['id']) ?>>
          <span><strong><?= ind_icon($ind['icon']) ?> <?= e($ind['name']) ?></strong><br><span class="small muted"><?= e($ind['description']) ?></span></span></label>
      <?php endforeach; ?>
    </div>
  </div>
  <label>Your name<input name="name" value="<?= e(old('name')) ?>" required></label>
  <label>Business name<input name="business_name" value="<?= e(old('business_name')) ?>" required></label>
  <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" required></label>
  <label>Mobile / WhatsApp<input type="tel" name="phone" value="<?= e(old('phone')) ?>"></label>
  <label>City<input name="city" value="<?= e(old('city')) ?>"></label>
  <label>Password<input type="password" name="password" required minlength="8"><span class="help">At least 8 characters</span></label>
  <label class="span-2">Plan
    <select name="plan_id">
      <?php $sel = (int) ($_GET['plan'] ?? old('plan_id', 0)); foreach ($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= selected($sel ?: ($p['code'] === 'trial' ? $p['id'] : 0), $p['id']) ?>><?= e($p['name']) ?><?= $p['trial_days'] ? ' – ' . (int) $p['trial_days'] . '-day free trial' : '' ?></option>
      <?php endforeach; ?>
    </select></label>
  <label class="check span-2"><input type="checkbox" name="terms" value="1" required> I agree to the terms of service and privacy notice.</label>
  <button class="btn btn-accent btn-block span-2 btn-lg">Create my booking system</button>
</form>
<p class="center small mt">Already have an account? <a href="<?= url('/login') ?>">Log in</a></p>
