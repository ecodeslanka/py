<div class="tabs">
  <?php if (can('shop.manage')): ?><a class="<?= $tab === 'shop' ? 'active' : '' ?>" href="<?= url('settings') ?>">Shop profile &amp; invoices</a><?php endif; ?>
  <?php if (can('sms.manage')): ?><a class="<?= $tab === 'sms' ? 'active' : '' ?>" href="<?= url('settings/sms') ?>">SMS (Dialog eSMS)</a><?php endif; ?>
  <?php if (can('branches.view')): ?><a href="<?= url('masters', ['type' => 'branches']) ?>">Branches</a><?php endif; ?>
</div>
