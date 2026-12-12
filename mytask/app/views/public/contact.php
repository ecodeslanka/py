<?php $t = current_tenant(); ?>
<section class="pub-section" style="max-width:900px">
  <h1 style="color:var(--primary)"><?= e($c['heading'] ?: 'Contact ' . $t['name']) ?></h1>
  <?php if ($c['intro']): ?><p class="muted"><?= nl2br(e($c['intro'])) ?></p><?php endif; ?>
  <div class="grid grid-2">
    <form method="post" class="card"><?= csrf_field() ?>
      <input type="text" name="website_hp" class="hp" tabindex="-1" autocomplete="off">
      <?php foreach ($fields as $f): $k = $f['key']; $name = 'f[' . e($k) . ']'; $ov = old('f', [])[$k] ?? ''; $req = !empty($f['required']) ? 'required' : ''; ?>
        <?php if ($f['type'] === 'textarea'): ?><label><?= e($f['label']) ?><textarea name="<?= $name ?>" <?= $req ?>><?= e($ov) ?></textarea></label>
        <?php elseif ($f['type'] === 'select'): ?><label><?= e($f['label']) ?><select name="<?= $name ?>" <?= $req ?>><option value="">Select…</option><?php foreach ((array) $f['options'] as $o): ?><option <?= selected($ov, $o) ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
        <?php else: $type = ['email' => 'email', 'phone' => 'tel', 'date' => 'date', 'number' => 'number'][$f['type']] ?? 'text'; ?>
          <label><?= e($f['label']) ?><input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($ov) ?>" <?= $req ?>></label>
        <?php endif; ?>
      <?php endforeach; ?>
      <label>Spam check: what is <?= e($captcha) ?>?<input type="number" name="captcha" required></label>
      <label class="check"><input type="checkbox" name="consent" value="1" required> I agree that <?= e($t['name']) ?> may contact me about my enquiry (privacy notice).</label>
      <button class="btn btn-block" style="background:var(--accent);color:#fff;border:0">Send message</button>
    </form>
    <div>
      <div class="card"><ul class="list-plain">
        <?php if ($c['show_phone'] && $t['phone']): ?><li><?= icon('phone') ?> <a href="tel:<?= e($t['phone']) ?>" data-track="call_click"><?= e($t['phone']) ?></a></li><?php endif; ?>
        <?php if ($c['show_whatsapp'] && ($t['whatsapp'] ?: $t['phone'])): ?><li><?= icon('whatsapp') ?> <a href="<?= e(PageService::whatsappLink($t['whatsapp'] ?: $t['phone'])) ?>" target="_blank" data-track="whatsapp_click">Chat on WhatsApp</a></li><?php endif; ?>
        <?php if ($c['show_email'] && $t['email']): ?><li><?= icon('mail') ?> <a href="mailto:<?= e($t['email']) ?>"><?= e($t['email']) ?></a></li><?php endif; ?>
        <?php if ($c['show_address'] && ($t['address'] || $t['city'])): ?><li><?= icon('map-pin') ?> <?= e(trim($t['address'] . ', ' . $t['city'], ', ')) ?></li><?php endif; ?>
      </ul></div>
      <?php if ($c['show_hours'] && $hours): ?><div class="card"><h3>Opening hours</h3><table class="table"><?php foreach (weekdays() as $i => $d): ?><tr><td><?= $d ?></td><td><?= e(isset($hours[$i]) ? implode(', ', $hours[$i]) : 'Closed') ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
    </div>
  </div>
</section>
