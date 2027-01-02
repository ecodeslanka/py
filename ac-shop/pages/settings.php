<?php
require_admin();
$fields = ['shop_name', 'address', 'email', 'landline', 'mobile1', 'mobile2', 'whatsapp', 'website', 'tagline',
    'invoice_prefix', 'quotation_prefix', 'claim_prefix', 'currency', 'service_reminder_days', 'low_stock_default', 'invoice_terms', 'footer_mode', 'quotation_valid_days',
    'agreement_prefix', 'agr_short', 'agr_reg_rate', 'agr_chem_rate', 'agr_reg_freq', 'agr_chem_freq',
    'print_size', 'print_buttons', 'invoice_style', 'quotation_style', 'doc_style', 'print_signatory', 'print_80_width', 'print_80_footer'];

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
        // invoice / quotation types: printed title + default terms of each type
        foreach (['invoice', 'quotation'] as $dt) foreach (doc_kinds($dt) as $k => $_) {
            save_setting("kind_title_{$dt}_{$k}", mb_substr(trim((string)($_POST['kt'][$dt][$k] ?? '')), 0, 80));
            $t = trim(str_replace("\r", '', (string)($_POST['kx'][$dt][$k] ?? '')));
            save_setting("kind_terms_{$dt}_{$k}", $t === trim(doc_kind_terms_default($dt, $k)) ? '' : $t);
        }
        // maintenance agreement texts (stored only when different from the default)
        foreach (['title', 'intro', 'terms', 'declaration'] as $k) {
            $t = trim(str_replace("\r", '', (string)($_POST['agr'][$k] ?? '')));
            save_setting('agr_' . $k, $t === trim(agr_text_default($k)) ? '' : $t);
        }
        save_setting('fifo_sell_price', post('fifo_sell_price') ? '1' : '0');
        foreach (['print_80_logo', 'print_80_terms', 'print_item_code'] as $f) save_setting($f, post($f) ? '1' : '0');
        save_setting('print_color', preg_match('/^#[0-9a-f]{6}$/i', post('print_color')) ? post('print_color') : '#0b2a5b');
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
      <label class="check" style="margin-top:12px"><input type="checkbox" name="fifo_sell_price" value="1" <?= setting('fifo_sell_price', '1') === '1' ? 'checked' : '' ?>> FIFO selling price — sell old stock at its old price until that batch is finished</label>
      <div class="hint">Stock is always issued FIFO (oldest batch first) and profit uses each batch's cost. When a GRN brings a new selling price, untick this to use the newest price for all stock.</div>
    </div></div>
  </div>
</div>
<div class="card" id="agreements"><div class="card-h"><h2>Maintenance agreements</h2><a class="btn sm ghost" href="<?= e(url('agreements')) ?>">Open agreements</a></div><div class="card-b">
  <div class="grid g3">
    <div class="field"><label>Agreement no prefix</label><input type="text" name="agreement_prefix" value="<?= $s('agreement_prefix', 'AGR-') ?>"></div>
    <div class="field span2"><label>Short company name <span class="opt">(used as {short} in the text)</span></label><input type="text" name="agr_short" value="<?= $s('agr_short') ?>" placeholder="<?= $s('shop_name') ?>"></div>
    <div class="field"><label>Default regular visits / year</label><input type="number" min="0" max="52" name="agr_reg_freq" value="<?= $s('agr_reg_freq', '3') ?>"></div>
    <div class="field"><label>Default regular rate</label><input type="number" min="0" step="0.01" name="agr_reg_rate" value="<?= $s('agr_reg_rate', '3500') ?>"></div>
    <div class="field"></div>
    <div class="field"><label>Default chemical visits / year</label><input type="number" min="0" max="52" name="agr_chem_freq" value="<?= $s('agr_chem_freq', '1') ?>"></div>
    <div class="field"><label>Default chemical rate</label><input type="number" min="0" step="0.01" name="agr_chem_rate" value="<?= $s('agr_chem_rate', '6500') ?>"></div>
  </div>
  <p class="muted">Printed text. Placeholders: <code>{shop}</code> <code>{short}</code> <code>{address}</code> <code>{mobile}</code> · <code>**bold**</code> <code>__underline__</code>.</p>
  <div class="field"><label>Title</label><input type="text" name="agr[title]" value="<?= e(agr_text('title')) ?>"></div>
  <div class="field"><label>Introduction (one paragraph per line)</label><textarea name="agr[intro]" rows="4"><?= e(agr_text('intro')) ?></textarea></div>
  <div class="field"><label>Terms &amp; conditions (one per line — can be changed on each agreement)</label><textarea name="agr[terms]" rows="8"><?= e(agr_text('terms')) ?></textarea></div>
  <div class="field"><label>Customer declaration</label><textarea name="agr[declaration]" rows="2"><?= e(agr_text('declaration')) ?></textarea></div>
</div></div>
<?php $lastInv = (int)val("SELECT id FROM invoices WHERE doc_type='invoice' ORDER BY id DESC LIMIT 1"); $lastQt = (int)val("SELECT id FROM invoices WHERE doc_type='quotation' ORDER BY id DESC LIMIT 1"); ?>
<div class="card" id="printing"><div class="card-h"><h2><?= icon('print', 18) ?> Printing</h2></div><div class="card-b">
  <div class="grid g3">
    <div class="field"><label>Default print size</label><select name="print_size"><option value="a4">A4 page</option><option value="80mm" <?= setting('print_size') === '80mm' ? 'selected' : '' ?>>Thermal receipt (80 / 58 mm)</option></select><div class="hint">Used by the Print button and Save &amp; Print.</div></div>
    <div class="field"><label>Print buttons</label><select name="print_buttons"><option value="default">One button — default size</option><option value="both" <?= setting('print_buttons') === 'both' ? 'selected' : '' ?>>Show both — A4 and 80mm</option></select><div class="hint">The size can also be switched on the print page.</div></div>
    <div class="field"><label>Receipt paper width</label><select name="print_80_width"><option value="80">80 mm</option><option value="58" <?= setting('print_80_width') === '58' ? 'selected' : '' ?>>58 mm</option></select></div>
  </div>
  <?php foreach (['invoice_style' => ['Invoice style (A4)', $lastInv], 'quotation_style' => ['Quotation / estimate style (A4)', $lastQt], 'doc_style' => ['GRN, job card &amp; receipt style (A4)', 0]] as $key => [$lbl, $pid]): $cur = setting($key, 'modern'); ?>
  <div class="field"><label><?= $lbl ?></label>
    <div class="style-pick">
    <?php foreach (PRINT_STYLES as $k => [$nm, $ds]): if ($key === 'doc_style' && $k === 'classic') continue; ?>
      <label class="sp <?= $cur === $k ? 'on' : '' ?>"><input type="radio" name="<?= $key ?>" value="<?= $k ?>" <?= $cur === $k ? 'checked' : '' ?>>
        <span class="sp-img sp-<?= $k ?>"><i></i><i></i><i></i><i></i></span>
        <span class="sp-t"><b><?= e($nm) ?><?= $k === 'modern' ? ' <small class="badge blue">default</small>' : '' ?></b><small><?= e($ds) ?></small>
        <?php if ($pid): ?><a href="<?= e(url('invoices/print/' . $pid . '?size=a4&style=' . $k)) ?>" target="_blank">Preview</a><?php endif; ?></span></label>
    <?php endforeach; ?>
    </div></div>
  <?php endforeach; ?>
  <div class="grid g3">
    <div class="field"><label>Colour (Modern &amp; Compact)</label><input type="color" name="print_color" value="<?= e(print_color()) ?>" style="height:42px;padding:4px"></div>
    <div class="field"><label>Signature label</label><input type="text" name="print_signatory" value="<?= $s('print_signatory', 'Manager') ?>" placeholder="Manager"><div class="hint">Under "Yours faithfully,".</div></div>
    <div class="field"><label>Receipt footer line</label><input type="text" name="print_80_footer" value="<?= $s('print_80_footer', 'Thank you! Come again.') ?>"></div>
  </div>
  <label class="check"><input type="checkbox" name="print_80_logo" value="1" <?= setting('print_80_logo', '1') === '1' ? 'checked' : '' ?>> Print the logo on receipts</label>
  <label class="check"><input type="checkbox" name="print_80_terms" value="1" <?= setting('print_80_terms', '1') === '1' ? 'checked' : '' ?>> Print terms &amp; conditions on receipts</label>
  <label class="check"><input type="checkbox" name="print_item_code" value="1" <?= setting('print_item_code', '0') === '1' ? 'checked' : '' ?>> Show item codes on A4 prints</label>
</div></div>
<div class="card" id="types"><div class="card-h"><h2>Invoice &amp; quotation types</h2></div><div class="card-b">
  <p class="muted" style="margin-top:0">Each type has its own printed title and terms. The terms are filled into new invoices / quotations of that type and can still be edited there.
    Placeholders: <code>{compressor_years}</code> <code>{pcb_years}</code> <code>{unit_years}</code> (from <a href="<?= e(url('warranties')) ?>">Warranty Types</a>), <code>{validity_days}</code>, <code>{shop}</code>.</p>
  <div class="field" style="max-width:220px"><label>Quotation valid for (days)</label><input type="number" min="1" max="365" name="quotation_valid_days" value="<?= $s('quotation_valid_days', '14') ?>"></div>
  <?php foreach (['invoice' => 'Invoice types', 'quotation' => 'Quotation types'] as $dt => $hd): ?>
    <h3 style="margin:16px 0 8px"><?= $hd ?></h3>
    <div class="grid g2">
    <?php foreach (doc_kinds($dt) as $k => [$lbl, $defTitle]): ?>
      <div class="kind-card">
        <div class="field"><label><b><?= e($lbl) ?></b> — printed title</label><input type="text" name="kt[<?= $dt ?>][<?= $k ?>]" value="<?= e(setting("kind_title_{$dt}_{$k}")) ?>" placeholder="<?= e($defTitle) ?>"></div>
        <div class="field mb0"><label>Default terms <span class="opt">(one per line)</span></label><textarea name="kx[<?= $dt ?>][<?= $k ?>]" rows="4"><?= e(doc_kind_terms_template($dt, $k)) ?></textarea></div>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div></div>
<div class="sticky-save"><div class="save-bar"><span>Shop configuration</span><button class="btn primary">Save settings</button></div></div>
</form>
<?php layout_end('settings');
