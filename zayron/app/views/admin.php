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
