<?php
use Zayron\{App, Ui};
use function Zayron\{h, L};
$rows = App::$db->all('SELECT s.*, (SELECT COUNT(*) FROM {events} e WHERE e.site_id = s.id AND e.created_at > ?) threats FROM {sites} s WHERE user_id = ? ORDER BY domain', [time() - 604800, $user['id']]);
$limit = App::$c['plans'][$user['plan']]['sites'] ?? 0;
?>
<h1><?= h(L('My websites', 'මගේ වෙබ් අඩවි')) ?></h1>
<form method="post" class="card row"><?= Ui::csrf() ?><input type="hidden" name="do" value="add">
<label class="grow"><?= h(L('Add a website', 'වෙබ් අඩවියක් එකතු කරන්න')) ?><input name="domain" placeholder="example.com" required></label>
<?php if ($user['is_admin']): ?><?= Ui::check('skip', false, L('Special: add without verification', 'විශේෂ: තහවුරු කිරීමකින් තොරව එකතු කරන්න'), L('Admin only. Use it only for websites you may manage.', 'Admin ට පමණයි. ඔබට අවසර ඇති වෙබ් අඩවි සඳහා පමණක් භාවිතා කරන්න.')) ?><?php endif ?>
<button><?= h(L('Add website', 'එකතු කරන්න')) ?></button>
<small class="muted"><?= count($rows) ?> / <?= $limit ?> · <?= h(ucfirst($user['plan'])) ?></small></form>
<?php if (!$rows): ?><?= Ui::empty(L('Add your first website to begin.', 'පටන් ගැනීමට ඔබේ පළමු වෙබ් අඩවිය එකතු කරන්න.')) ?>
<?php else: ?>
<?= Ui::chart(array_column($rows, 'id')) ?>
<div class="scroll"><table><thead><tr><th><?= h(L('Website', 'වෙබ් අඩවිය')) ?><th><?= h(L('Status', 'තත්ත්වය')) ?><th class="num"><?= h(L('Threats, 7 days', 'තර්ජන, දින 7')) ?><th class="num"><?= h(L('Score', 'ලකුණු')) ?><th></tr></thead><tbody>
<?php foreach ($rows as $s): ?><tr><td><a href="index.php?p=site&amp;id=<?= $s['id'] ?>"><b><?= h($s['domain']) ?></b></a><td><?= Ui::state($s) ?><td class="num"><?= number_format($s['threats']) ?><td class="num"><?= $s['score'] === null ? '–' : $s['score'] . ' (' . Ui::grade($s['score']) . ')' ?>
<td><a href="index.php?p=site&amp;id=<?= $s['id'] ?>"><?= h($s['verified_at'] ? L('Open', 'විවෘත කරන්න') : L('Verify', 'තහවුරු කරන්න')) ?></a></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
