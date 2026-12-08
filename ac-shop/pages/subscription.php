<?php
/** Shop subscription status. When the trial / subscription is over this is the only page a shop can open. */
$t = tenant();
$st = tenant_state($t);
$left = tenant_days_left($t);
$supMobile = platform_setting('support_mobile');
$supEmail = platform_setting('support_email');
$pname = platform_setting('platform_name', 'AC Shop Cloud');
$wa = preg_replace('/\D/', '', (string)$supMobile);
if (str_starts_with($wa, '0')) $wa = '94' . substr($wa, 1);
$waText = rawurlencode("Hi, I'd like to renew my $pname subscription. Shop: {$t['name']} (ID {$t['id']})");

$contact = function (bool $fallback = true) use ($supMobile, $supEmail, $wa, $waText, $pname, $t) {
    if (!$supMobile && !$supEmail) return !$fallback ? '' : '<p class="muted tc">Please contact the ' . e($pname) . ' team to renew.</p>';
    $h = '<div class="grid g2 mt">';
    if ($supMobile) {
        $h .= '<a class="btn green block" href="https://wa.me/' . e($wa) . '?text=' . $waText . '" target="_blank" rel="noopener">' . icon('sms', 18) . ' WhatsApp us</a>';
        $h .= '<a class="btn block" href="tel:' . e($supMobile) . '">' . icon('bell', 18) . ' Call ' . e($supMobile) . '</a>';
    }
    if ($supEmail) $h .= '<a class="btn block span2" href="mailto:' . e($supEmail) . '?subject=' . rawurlencode('Renewal - ' . $t['name'] . ' (ID ' . $t['id'] . ')') . '">' . icon('send', 18) . ' ' . e($supEmail) . '</a>';
    return $h . '</div>';
};

if (!tenant_can_use($t)) {
    auth_page_start('Subscription');
    ?>
    <div class="login-card">
      <div class="brand-ic" style="background:linear-gradient(135deg,#ff8a65,#c8352b)"><?= icon($st === 'suspended' ? 'pause' : 'clock', 30) ?></div>
      <h1><?= $st === 'suspended' ? 'Account suspended' : ($t['status'] === 'trial' ? 'Your free trial has ended' : 'Subscription expired') ?></h1>
      <p class="sub"><?= e($t['name']) ?> · Shop ID <?= (int)$t['id'] ?></p>
      <?php foreach (take_flashes() as [$ft, $m]): ?><div class="flash <?= e($ft) ?>"><?= e($m) ?></div><?php endforeach; ?>
      <div class="flash info" style="padding-right:14px"><?= nl2br(e(platform_setting('expired_message'))) ?></div>
      <?php if ($t['expires_on']): ?><p class="tc muted">Ended on <b><?= fdate($t['expires_on']) ?></b></p><?php endif; ?>
      <?= $contact() ?>
      <?php if (impersonating()): ?>
        <form method="post" action="<?= e(url('super/return')) ?>" class="mt"><?= csrf_field() ?><button class="btn primary block"><?= icon('crown', 18) ?> Back to Super Admin</button></form>
      <?php endif; ?>
      <a class="btn ghost block mt" href="<?= e(url('logout')) ?>"><?= icon('logout', 18) ?> Sign out</a>
    </div>
    <?php
    auth_page_end();
    return;
}

layout_start('Subscription', 'subscription');
$users = (int)val("SELECT COUNT(*) FROM users WHERE tenant_id=?", [$t['id']]);
?>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>Your plan</h2><?= status_badge($st) ?></div><div class="card-b">
    <div class="plan-hero <?= $st ?>">
      <div class="big"><?= $left === null ? '∞' : max(0, $left) ?></div>
      <div><b><?= $left === null ? 'No expiry' : 'day' . ($left == 1 ? '' : 's') . ' left' ?></b><small><?= $st === 'trial' ? 'Free trial' : e($t['plan_name'] ?: 'Subscription') ?><?= $t['expires_on'] ? ' · until ' . fdate($t['expires_on']) : '' ?></small></div>
    </div>
    <?php if ($t['expires_on'] && $st === 'trial'):
        $total = max(1, (int)$t['trial_days']); $used = min($total, max(0, $total - (int)$left)); ?>
      <div class="meter mt"><span style="width:<?= round($used / $total * 100) ?>%"></span></div>
      <p class="hint"><?= $used ?> of <?= $total ?> trial days used</p>
    <?php endif; ?>
    <dl class="kv mt">
      <dt>Shop ID</dt><dd><?= (int)$t['id'] ?></dd>
      <dt>Shop</dt><dd><?= e($t['name']) ?></dd>
      <dt>Registered</dt><dd><?= fdate($t['created_at']) ?></dd>
      <dt>Users</dt><dd><?= $users ?><?= $t['max_users'] > 0 ? ' of ' . (int)$t['max_users'] : '' ?></dd>
    </dl>
  </div></div>
  <div class="card"><div class="card-h"><h2><?= $st === 'trial' ? 'Upgrade / renew' : 'Renew' ?></h2></div><div class="card-b">
    <p class="mb0">To <?= $st === 'trial' ? 'continue after your trial' : 'extend your subscription' ?>, contact the <?= e($pname) ?> team. Your data stays safe.</p>
    <?= $contact(false) ?>
  </div></div>
</div>
<?php layout_end('subscription');
