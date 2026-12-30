<?php
use Zayron\{App, Ui};
use function Zayron\{h, L};
$rows = App::$db->all('SELECT u.*, COUNT(s.id) sites, SUM(s.verified_at IS NOT NULL) verified FROM {users} u LEFT JOIN {sites} s ON s.user_id = u.id GROUP BY u.id ORDER BY u.id DESC LIMIT 500');
?>
<h1><?= h(L('Customers', 'පාරිභෝගිකයන්')) ?></h1>
<div class="scroll"><table><thead><tr><th><?= h(L('Name', 'නම')) ?><th>Email<th><?= h(L('Websites', 'වෙබ් අඩවි')) ?><th><?= h(L('Joined', 'එක් වූ දිනය')) ?><th>Plan<th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= h($u['name']) ?><td class="break"><?= h($u['email']) ?><td><?= (int) $u['verified'] ?> / <?= $u['sites'] ?><td class="nowrap"><?= gmdate('Y-m-d', $u['created_at']) ?>
<td><form method="post" class="inline row"><?= Ui::csrf() ?><input type="hidden" name="do" value="plan"><input type="hidden" name="user" value="<?= $u['id'] ?>"><select name="plan" aria-label="Plan"><?php foreach (App::$c['plans'] as $k => $_): ?><option<?= $k === $u['plan'] ? ' selected' : '' ?>><?= h($k) ?></option><?php endforeach ?></select><button class="small"><?= h(L('Save', 'සුරකින්න')) ?></button></form>
<td><?= $u['id'] === $user['id'] ? '' : Ui::button('suspend', $u['suspended'] ? L('Reactivate', 'නැවත සක්‍රිය') : L('Suspend', 'අත්හිටුවන්න'), ['user' => $u['id']], $u['suspended'] ? 'small' : 'small danger') ?></tr><?php endforeach ?></tbody></table></div>
<?php $sites = App::$db->all('SELECT s.*, u.email FROM {sites} s JOIN {users} u ON u.id = s.user_id ORDER BY s.verified_at IS NOT NULL, s.id DESC LIMIT 500'); ?>
<h2><?= h(L('Websites', 'වෙබ් අඩවි')) ?></h2>
<p class="muted"><?= h(L('Special: you can approve a website without verification. Do it only when you know that the customer owns it.', 'විශේෂ: තහවුරු කිරීමකින් තොරව වෙබ් අඩවියක් අනුමත කළ හැක. එය පාරිභෝගිකයාගේ බව ඔබ දන්නේ නම් පමණක් කරන්න.')) ?></p>
<?php if (!$sites): ?><?= Ui::empty() ?><?php else: ?><div class="scroll"><table><thead><tr><th><?= h(L('Website', 'වෙබ් අඩවිය')) ?><th>Email<th><?= h(L('Status', 'තත්ත්වය')) ?><th><?= h(L('Ownership', 'හිමිකම')) ?><th></tr></thead><tbody>
<?php foreach ($sites as $s): $special = $s['verified_at'] && $s['verify_method'] === 'admin'; ?><tr><td class="break"><b><?= h($s['domain']) ?></b><td class="break"><?= h($s['email']) ?><td><?= Ui::state($s) ?>
<td><?= h(!$s['verified_at'] ? '–' : ($special ? L('Special approval', 'විශේෂ අනුමැතිය') : L('Verified', 'තහවුරු කර ඇත') . ' (' . $s['verify_method'] . ')')) ?>
<td><?= !$s['verified_at'] ? Ui::button('approve', L('Approve without verification', 'තහවුරු නොකර අනුමත කරන්න'), ['site' => $s['id']]) : ($special ? Ui::button('unapprove', L('Cancel approval', 'අනුමැතිය ඉවත් කරන්න'), ['site' => $s['id']], 'small danger') : '') ?></tr><?php endforeach ?></tbody></table></div><?php endif ?>
