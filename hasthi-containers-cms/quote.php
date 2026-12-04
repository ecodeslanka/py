<?php
require_once 'includes/form-handler.php';
handle_form('Quote', ['name', 'phone', 'email', 'model', 'purpose', 'option', 'location', 'timeline', 'details'], ['name', 'phone', 'model', 'location']);
$products = all_products();
$sel = $form['old']['model'] ?? ($_GET['model'] ?? '');
$pageTitle = 'Request a Quote';
include 'includes/header.php';
page_banner('quote', ['Request a Quote' => '']);
?>
<section class="section alt">
  <div class="wrap" style="max-width:900px">
    <div class="form-card reveal">
      <?php if ($form['ok']): ?><div class="alert ok"><?= e(s('quote.success')) ?></div><?php endif; ?>
      <?php if ($form['error']): ?><div class="alert err"><?= e($form['error']) ?></div><?php endif; ?>
      <form method="post" class="form-grid" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div><label for="name">Full name *</label><input id="name" name="name" required value="<?= old('name') ?>"></div>
        <div><label for="phone">Phone / WhatsApp *</label><input id="phone" name="phone" type="tel" required value="<?= old('phone') ?>"></div>
        <div class="full"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= old('email') ?>"></div>
        <div>
          <label for="model">Model / type *</label>
          <select id="model" name="model" required>
            <option value="">Select…</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= e($p['name']) ?>" <?= in_array($sel, [$p['slug'], $p['name']], true) ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
            <?php foreach (lines(s('quote.extra_models')) as $o): ?>
              <option value="<?= e($o) ?>" <?= ($sel === $o || ($sel === 'custom' && stripos($o, 'custom') !== false)) ? 'selected' : '' ?>><?= e($o) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="option">Buy or rent?</label>
          <select id="option" name="option">
            <?php foreach (['Buy', 'Rent', 'Not sure yet'] as $o): ?><option <?= old('option') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label for="location">Site location (city) *</label><input id="location" name="location" required value="<?= old('location') ?>" placeholder="e.g. Negombo"></div>
        <div>
          <label for="timeline">When do you need it?</label>
          <select id="timeline" name="timeline">
            <?php foreach (['Within 1 month', '1–3 months', '3+ months', 'Just researching'] as $o): ?><option <?= old('timeline') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="full"><label for="purpose">Purpose of use</label><input id="purpose" name="purpose" value="<?= old('purpose') ?>" placeholder="e.g. site office for a 12-month project"></div>
        <div class="full"><label for="details">Extra details</label><textarea id="details" name="details" placeholder="Size, rooms, A/C, toilet, colours, budget…"><?= old('details') ?></textarea></div>
        <div class="full"><button class="btn btn-orange" type="submit">Send Quote Request <?= fa('fa-regular fa-paper-plane') ?></button></div>
      </form>
    </div>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
