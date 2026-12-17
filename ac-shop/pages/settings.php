<?php
require_admin();
$fields = ['shop_name', 'address', 'email', 'landline', 'mobile1', 'mobile2', 'whatsapp', 'website', 'tagline',
    'invoice_prefix', 'quotation_prefix', 'claim_prefix', 'currency', 'service_reminder_days', 'low_stock_default', 'invoice_terms', 'footer_mode'];

if (is_post()) {
    check_csrf();
    if (post('shop_name') === '' || post('address') === '' || post('mobile1') === '' || post('tagline') === '') {
        flash('error', 'Shop name, address, mobile no 01 and tagline are required.');
    } else {
        foreach ($fields as $f) save_setting($f, post($f));
        q("UPDATE tenants SET name=? WHERE id=?", [post('shop_name'), tenant_id()]); // keep the Super Admin list in step
        // footer html: allow only simple formatting tags
        $html = strip_tags((string)($_POST['invoice_footer'] ?? ''), '<b><strong><u><i><em><br><div><p><span>');
        $html = preg_replace('/\s(on\w+|style|class)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        save_setting('invoice_footer', $html);
        if ($p = upload_image('logo', 'logo')) save_setting('logo', $p);
        if ($p = upload_image('footer_image', 'footer')) save_setting('footer_image', $p);
        if (post('remove_logo')) save_setting('logo', '');
        if (post('remove_footer_image')) save_setting('footer_image', '');
        flash('success', 'Shop settings saved.');
    }
    redirect('settings');
}
$s = fn($k, $d = '') => e(setting($k, $d));
layout_start('Shop Settings', 'settings');
?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid split">
  <div>
    <div class="card"><div class="card-h"><h2>01. Shop details</h2></div><div class="card-b">
      <div class="grid g2">
        <div class="field span2"><label>Shop name *</label><input type="text" name="shop_name" required value="<?= $s('shop_name') ?>"></div>
        <div class="field span2"><label>Address *</label><textarea name="address" rows="2" required><?= $s('address') ?></textarea></div>
        <div class="field"><label>Mobile no 01 *</label><input type="tel" name="mobile1" required value="<?= $s('mobile1') ?>"></div>
        <div class="field"><label>Mobile no 02 <span class="opt">(optional)</span></label><input type="tel" name="mobile2" value="<?= $s('mobile2') ?>"></div>
        <div class="field"><label>Landline no <span class="opt">(optional)</span></label><input type="tel" name="landline" value="<?= $s('landline') ?>"></div>
        <div class="field"><label>WhatsApp no <span class="opt">(optional)</span></label><input type="tel" name="whatsapp" value="<?= $s('whatsapp') ?>"></div>
        <div class="field"><label>Email <span class="opt">(optional)</span></label><input type="email" name="email" value="<?= $s('email') ?>"></div>
        <div class="field"><label>Website <span class="opt">(optional)</span></label><input type="text" name="website" value="<?= $s('website') ?>"></div>
        <div class="field span2"><label>Company tagline *</label><input type="text" name="tagline" required value="<?= $s('tagline') ?>"></div>
      </div>
    </div></div>

    <div class="card"><div class="card-h"><h2>Invoice footer</h2></div><div class="card-b">
      <div class="field">
        <label>Footer shows</label>
        <select name="footer_mode" id="footer_mode">
          <?php foreach (['text' => 'Footer text only', 'image' => 'Footer image only', 'both' => 'Text and image'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= setting('footer_mode', 'text') === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" data-rte data-show-when="footer_mode:text,both">
        <label>Footer text (select text and press B / U to format)</label>
        <div class="rte-bar"><button data-cmd="bold"><b>B</b></button><button data-cmd="underline"><u>U</u></button><button data-cmd="italic"><i>I</i></button></div>
        <div class="rte" contenteditable="true"><?= setting('invoice_footer') ?></div>
        <input type="hidden" name="invoice_footer" value="<?= $s('invoice_footer') ?>">
      </div>
      <div class="field" data-show-when="footer_mode:image,both">
        <label>Footer image</label>
        <?php if (setting('footer_image')): ?><p><img class="logo-prev" style="max-width:100%" src="<?= e(url(setting('footer_image'))) ?>"><br><label class="check"><input type="checkbox" name="remove_footer_image" value="1"> Remove image</label></p><?php endif; ?>
        <input type="file" name="footer_image" accept="image/*">
        <div class="hint">Wide banner image (e.g. 2000 × 250 px) printed at the bottom of invoices.</div>
      </div>
      <div class="field mb0"><label>Terms printed on quotations <span class="opt">(optional)</span></label><textarea name="invoice_terms" rows="2"><?= $s('invoice_terms') ?></textarea></div>
    </div></div>
  </div>

  <div>
    <div class="card"><div class="card-h"><h2>Logo</h2></div><div class="card-b">
      <?php if (setting('logo')): ?><p><img class="logo-prev" src="<?= e(url(setting('logo'))) ?>"><br><label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label></p><?php endif; ?>
      <input type="file" name="logo" accept="image/*">
      <div class="hint">Shown on invoices, login and the menu. PNG with transparent background works best.</div>
    </div></div>

    <div class="card"><div class="card-h"><h2>Numbering &amp; other</h2></div><div class="card-b">
      <div class="field"><label>Invoice no prefix</label><input type="text" name="invoice_prefix" value="<?= $s('invoice_prefix', 'INV-') ?>"></div>
      <div class="field"><label>Quotation no prefix</label><input type="text" name="quotation_prefix" value="<?= $s('quotation_prefix', 'QT-') ?>"></div>
      <div class="field"><label>Warranty claim prefix</label><input type="text" name="claim_prefix" value="<?= $s('claim_prefix', 'WC-') ?>"></div>
      <div class="field"><label>Currency symbol</label><input type="text" name="currency" value="<?= $s('currency', 'Rs.') ?>"></div>
      <div class="field"><label>Show upcoming services (days ahead)</label><input type="number" min="0" max="60" name="service_reminder_days" value="<?= $s('service_reminder_days', '3') ?>"></div>
      <div class="field mb0"><label>Default low-stock alert qty</label><input type="number" min="0" step="0.01" name="low_stock_default" value="<?= $s('low_stock_default', '2') ?>"><div class="hint">Used for items without their own <i>Alert qty</i>.</div></div>
    </div></div>
  </div>
</div>
<div class="sticky-save"><div class="save-bar"><span>Shop configuration</span><button class="btn primary">Save settings</button></div></div>
</form>
<?php layout_end('settings');
