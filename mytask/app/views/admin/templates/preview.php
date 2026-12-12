<?php $wf = $cfg['workflow'] ?? []; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/admin/templates/' . $tp['id']) ?>">Back to builder</a></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Business dashboard menu</h3><ul class="list-plain"><?php foreach ($cfg['modules'] ?? [] as $m): ?><li><?= icon('check') ?> <?= e(TemplateProvisioner::MODULES[$m][0] ?? $m) ?></li><?php endforeach; ?></ul>
    <p class="small muted">Staff are called “<?= e($cfg['terminology']['staff_plural'] ?? 'Staff') ?>”, bookings “<?= e($cfg['terminology']['bookings'] ?? 'Bookings') ?>”, customers “<?= e($cfg['terminology']['customers'] ?? 'Customers') ?>”.</p></div>
  <div class="card"><h3>Customer booking form</h3>
    <label>Name<input disabled placeholder="Customer name"></label><label>Phone<input disabled placeholder="07X XXX XXXX"></label>
    <?php foreach ($cfg['form_fields'] ?? [] as $f): if (empty($f['visible'])) continue; ?><label><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?>
      <?php if (in_array($f['type'], ['select', 'multiselect', 'radio'], true)): ?><select disabled><?php foreach ($f['options'] as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select>
      <?php elseif ($f['type'] === 'textarea'): ?><textarea disabled></textarea><?php elseif ($f['type'] === 'checkbox'): ?><input type="checkbox" disabled><?php else: ?><input type="<?= in_array($f['type'], ['date', 'time', 'number', 'email'], true) ? $f['type'] : 'text' ?>" disabled><?php endif; ?>
      <?php if (!empty($f['help'])): ?><span class="help"><?= e($f['help']) ?></span><?php endif; ?></label><?php endforeach; ?></div>
  <div class="card"><h3>Workflow</h3><div class="flex"><?php foreach ($wf['statuses'] ?? [] as $s): ?><span class="badge" style="background:<?= e($s['color'] ?? '#64748b') ?>;color:#fff"><?= e($s['label']) ?></span><?php endforeach; ?></div>
    <table class="table small mt"><?php foreach ($wf['transitions'] ?? [] as $from => $tos): ?><tr><td><?= e($from) ?></td><td>→ <?= e(implode(', ', $tos)) ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h3>Sample services</h3><ul><?php foreach ($cfg['sample_services'] ?? [] as $s): ?><li><?= e($s['name'] ?? '') ?> – <?= (int) ($s['duration'] ?? $s['duration_min'] ?? 0) ?> min, <?= money($s['price'] ?? 0) ?></li><?php endforeach; ?></ul></div>
</div>
