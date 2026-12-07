<?php
/**
 * includes/ad-form-body.php
 * The full matrimonial application form (every section + contact), shared by
 * the member form (post-ad.php, $ctx = 'site') and the admin form
 * (admin/ad-form.php, $ctx = 'admin').
 *
 * Expects: $values (flat field values), $contact (contact column values),
 *          $ctx ('site'|'admin'), $existingFiles (field => stored filename).
 */
$existingFiles = $existingFiles ?? [];
$sel2 = $ctx === 'site' ? ' select2-field select2-code' : '';
$sections = profileSections();
$n = 0;
foreach (adFormSectionOrder() as $sKey):
    $section = $sections[$sKey];
    $n++;
?>
  <div class="form-section-title"><i class="fa-solid <?= sanitize($section['icon']) ?>"></i> <?= $n ?>. <?= sanitize(pfLabel($section)) ?><?= $sKey === 'looking' ? ' <span class="req">*</span>' : '' ?></div>
  <?php renderProfileSection($sKey, $values, $ctx, $existingFiles); ?>
<?php endforeach; $n++; ?>

  <div class="form-section-title"><i class="fa-solid fa-phone-volume"></i> <?= $n ?>. <?= te('Contact Information to Receive Proposals') ?> <span class="req">*</span></div>

  <div class="field field-wide contact-channel">
    <label class="checkbox-inline">
      <input type="checkbox" name="receive_call" id="receiveCall" value="1" <?= !empty($contact['receive_call']) ? 'checked' : '' ?>>
      <strong><i class="fa-solid fa-phone" style="color:var(--red)"></i> <?= te('Receive Call') ?></strong>
    </label>
    <div class="contact-subfields" id="callFields">
      <div class="field">
        <label><?= te('Country Code') ?></label>
        <select name="call_country_code" class="<?= trim($sel2) ?>">
          <?php foreach (optionsCountries() as $cName => $cCode): ?>
            <option value="<?= sanitize($cCode) ?>" <?= ((string)($contact['call_country_code'] ?? '94') === $cCode) ? 'selected' : '' ?>><?= te($cName) ?> (+<?= sanitize($cCode) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= te('Phone No') ?></label>
        <input type="tel" name="call_phone" id="callPhone" value="<?= sanitize($contact['call_phone'] ?? '') ?>" placeholder="0771234567">
      </div>
    </div>
  </div>

  <div class="field field-wide contact-channel">
    <label class="checkbox-inline">
      <input type="checkbox" name="receive_whatsapp" id="receiveWhatsapp" value="1" <?= !empty($contact['receive_whatsapp']) ? 'checked' : '' ?>>
      <strong><i class="fa-brands fa-whatsapp"></i> WhatsApp</strong>
    </label>
    <label class="checkbox-inline checkbox-inline--muted">
      <input type="checkbox" name="whatsapp_same_as_call" id="whatsappSame" value="1" <?= !empty($contact['whatsapp_same_as_call']) ? 'checked' : '' ?>>
      <?= te('Same as above') ?>
    </label>
    <div class="contact-subfields" id="whatsappFields">
      <div class="field">
        <label><?= te('Country Code') ?></label>
        <select name="whatsapp_country_code" class="<?= trim($sel2) ?>" id="whatsappCountrySelect">
          <?php foreach (optionsCountries() as $cName => $cCode): ?>
            <option value="<?= sanitize($cCode) ?>" <?= ((string)($contact['whatsapp_country_code'] ?? '94') === $cCode) ? 'selected' : '' ?>><?= te($cName) ?> (+<?= sanitize($cCode) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= te('Phone No') ?></label>
        <input type="tel" name="whatsapp_phone" id="whatsappPhone" value="<?= sanitize($contact['whatsapp_phone'] ?? '') ?>" placeholder="0771234567">
      </div>
    </div>
  </div>
<?php renderProfileFormScript(); ?>
