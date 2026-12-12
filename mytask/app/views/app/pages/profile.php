<?php $branding = EntitlementService::feature('custom_branding'); $seo = EntitlementService::feature('advanced_seo'); ?>
<div class="page-head"><h1>Business profile</h1><div class="flex"><span class="badge"><?= e($p['status']) ?></span><a class="btn" target="_blank" href="<?= url('/business/' . $t['slug'] . ($p['status'] !== 'published' ? '?preview=1' : '')) ?>">Preview ↗</a></div></div>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
<div>
  <div class="card"><h3>Publishing</h3><div class="form-grid">
    <label>Page status<select name="status"><?php foreach (['draft' => 'Draft (only you can preview)', 'published' => 'Published', 'unpublished' => 'Unpublished', 'closed' => 'Temporarily closed'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['status'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Visibility<select name="visibility"><option value="full">Full profile</option><option value="contact_only" <?= selected($p['visibility'], 'contact_only') ?>>Contact details only</option></select></label>
    <label>Main button<select name="primary_cta"><?php foreach (['book' => 'Book now', 'quote' => 'Check availability / request quote', 'contact' => 'Contact us', 'whatsapp' => 'WhatsApp us'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['primary_cta'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Button label (optional)<input name="cta_label" value="<?= e($p['cta_label']) ?>"></label>
    <label class="span-2">Holiday / closure notice<input name="holiday_notice" value="<?= e($p['holiday_notice']) ?>" placeholder="Closed 13–15 April for New Year"></label>
  </div></div>
  <div class="card"><h3>Business details</h3><div class="form-grid">
    <label>Business name<input name="name" value="<?= e($t['name']) ?>" required></label><label>Contact person<input name="contact_person" value="<?= e($p['contact_person']) ?>"></label>
    <label>Phone<input name="phone" value="<?= e($t['phone']) ?>"></label><label>WhatsApp<input name="whatsapp" value="<?= e($t['whatsapp']) ?>"></label>
    <label>Email<input type="email" name="email" value="<?= e($t['email']) ?>"></label><label>Website<input name="website" value="<?= e($t['website']) ?>" placeholder="https://"></label>
    <label>Address<input name="address" value="<?= e($t['address']) ?>"></label><label>City<input name="city" value="<?= e($t['city']) ?>"></label>
    <label class="span-2">Google Maps embed URL<input name="map_embed_url" value="<?= e($p['map_embed_url']) ?>" placeholder="https://www.google.com/maps/embed?pb=…"></label>
    <label>Logo<input type="file" name="logo" accept="image/*"><?php if ($t['logo_media_id']): ?><img src="<?= e(MediaService::url((int) $t['logo_media_id'])) ?>" style="height:48px" alt=""><?php endif; ?></label>
    <label>Cover image<input type="file" name="cover" accept="image/*"><?php if ($p['cover_media_id']): ?><img src="<?= e(MediaService::url((int) $p['cover_media_id'])) ?>" style="height:48px" alt=""><?php endif; ?></label>
  </div></div>
  <div class="card"><h3>About</h3>
    <label>Tagline<input name="tagline" value="<?= e($p['tagline']) ?>" maxlength="160"></label>
    <label>Short description<textarea name="short_description" maxlength="300" rows="2"><?= e($p['short_description']) ?></textarea></label>
    <label>About us<textarea name="about" rows="6"><?= e($p['about']) ?></textarea></label>
    <div class="form-grid"><label>Service areas<input name="service_areas" value="<?= e($p['service_areas']) ?>" placeholder="Colombo, Gampaha, Kandy"></label><label>Languages<input name="languages" value="<?= e($p['languages']) ?>" placeholder="Sinhala, English, Tamil"></label></div>
    <label>Policies (cancellation, deposit, late arrival…)<textarea name="policies" rows="4"><?= e($p['policies']) ?></textarea></label>
  </div>
</div>
<div>
  <div class="card"><h3>Sections</h3><p class="small muted">Tick to show. Drag order: use the numbers (lower first).</p>
    <table class="table"><?php foreach ($sections as $i => $s): if (!isset(PageService::SECTIONS[$s['key']])) continue; ?><tr>
      <td><label class="check"><input type="checkbox" name="section_visible[<?= e($s['key']) ?>]" value="1" <?= checked($s['visible']) ?>> <?= e(PageService::SECTIONS[$s['key']]) ?></label><input type="hidden" name="section_order[]" value="<?= e($s['key']) ?>"></td>
      <td class="right"><button type="button" class="btn btn-sm" onclick="const r=this.closest('tr');r.previousElementSibling&&r.parentNode.insertBefore(r,r.previousElementSibling)">↑</button><button type="button" class="btn btn-sm" onclick="const r=this.closest('tr');r.nextElementSibling&&r.parentNode.insertBefore(r.nextElementSibling,r)">↓</button></td></tr><?php endforeach; ?></table>
    <div class="checks"><?php foreach (['show_prices' => 'Show prices', 'show_staff' => 'Show team', 'show_gallery' => 'Show gallery', 'show_reviews' => 'Show reviews', 'show_address' => 'Show address', 'show_contact' => 'Show phone & email'] as $k => $l): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= checked($p[$k]) ?>> <?= $l ?></label><?php endforeach; ?></div></div>
  <div class="card"><h3>Theme</h3>
    <label>Style<select name="theme"><?php foreach (['fresh' => 'Fresh (default)', 'elegant' => 'Elegant', 'bold' => 'Bold'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['theme'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <?php if ($branding): ?><div class="form-grid"><label>Primary colour<input type="color" name="primary_color" value="<?= e($p['primary_color'] ?: '#0f2a4a') ?>"></label><label>Accent colour<input type="color" name="accent_color" value="<?= e($p['accent_color'] ?: '#22c55e') ?>"></label></div>
    <?php else: ?><p class="small muted"><?= icon('lock') ?> Custom colours are available on higher plans. <a href="<?= url('/app/billing') ?>">Upgrade</a></p><?php endif; ?></div>
  <div class="card"><h3>Social links</h3><?php foreach (PageService::SOCIAL as $k => $l): ?><label><?= $l ?><input name="social[<?= $k ?>]" value="<?= e($social[$k] ?? '') ?>" placeholder="https://"></label><?php endforeach; ?></div>
  <div class="card"><h3>SEO & sharing</h3>
    <label>Page title<input name="seo_title" value="<?= e($p['seo_title']) ?>" maxlength="70" placeholder="<?= e($t['name']) ?> – <?= e($t['city']) ?>"></label>
    <label>Meta description<textarea name="seo_description" maxlength="170" rows="2"><?= e($p['seo_description']) ?></textarea></label>
    <?php if ($seo): ?><label class="check"><input type="checkbox" name="noindex" value="1" <?= checked($p['noindex']) ?>> Hide from search engines (noindex)</label><?php endif; ?></div>
</div></div>
<button class="btn btn-primary btn-lg">Save profile</button>
</form>
