<?php
// Audit log report: every create / edit / delete / login / payment / attendance with details.
$from = get('from') ?: date('Y-m-d', strtotime('-6 days'));
$to = get('to') ?: date('Y-m-d');
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $from)) $from = date('Y-m-d', strtotime('-6 days'));
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $to)) $to = date('Y-m-d');
if ($to < $from) [$from, $to] = [$to, $from];
$userId = (int)get('user_id');
$action = get('action');
$entity = get('entity');
$search = get('q');
$superAll = is_super() && !iid();
$instF = $superAll ? (int)get('institute_id') : (int)iid();

$where = ['a.created_at BETWEEN ? AND ?'];
$params = [$from . ' 00:00:00', $to . ' 23:59:59'];
if ($instF) { $where[] = 'a.institute_id = ?'; $params[] = $instF; }
elseif (!$superAll) { $where[] = '1 = 0'; }
if ($userId) { $where[] = 'a.user_id = ?'; $params[] = $userId; }
if ($action !== '') { $where[] = 'a.action = ?'; $params[] = $action; }
if ($entity !== '') { $where[] = 'a.entity = ?'; $params[] = $entity; }
if ($search !== '') { $where[] = '(a.description LIKE ? OR a.user_name LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$W = implode(' AND ', $where);

if (get('export')) {
    require_perm('audit.export');
    audit('export', 'audit', null, "Exported audit log $from to $to");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audit-log-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Time', 'Institute', 'User', 'Action', 'Item', 'Item ID', 'Description', 'Changes', 'IP']);
    foreach (q("SELECT a.*, i.name inst FROM audit_log a LEFT JOIN institutes i ON i.id = a.institute_id WHERE $W ORDER BY a.id DESC", $params) as $r) {
        $ch = $r['changes'] ? implode(' | ', array_map(fn($c) => "$c[0]: $c[1] -> $c[2]", json_decode($r['changes'], true) ?: [])) : '';
        fputcsv($out, [$r['created_at'], $r['inst'], $r['user_name'], $r['action'], $r['entity'], $r['entity_id'], $r['description'], $ch, $r['ip']]);
    }
    exit;
}

$page = max(1, (int)get('page', 1));
$per = 50;
$total = (int)qv("SELECT COUNT(*) FROM audit_log a WHERE $W", $params);
$rows = q("SELECT a.*, i.name inst FROM audit_log a LEFT JOIN institutes i ON i.id = a.institute_id WHERE $W ORDER BY a.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params)->fetchAll();
$byAction = [];
foreach (q("SELECT a.action, COUNT(*) n FROM audit_log a WHERE $W GROUP BY a.action", $params) as $r) $byAction[$r['action']] = (int)$r['n'];
$byUser = q("SELECT a.user_name, COUNT(*) n FROM audit_log a WHERE $W AND a.user_name IS NOT NULL GROUP BY a.user_name ORDER BY n DESC LIMIT 6", $params)->fetchAll();
$daily = [];
if ((strtotime($to) - strtotime($from)) / 86400 <= 62) for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) $daily[$d] = 0;
foreach (q("SELECT DATE(a.created_at) d, COUNT(*) n FROM audit_log a WHERE $W GROUP BY d", $params) as $r) if (isset($daily[$r['d']])) $daily[$r['d']] = (int)$r['n'];

$users = $superAll
    ? q('SELECT id, name, username FROM users ' . ($instF ? 'WHERE institute_id = ' . $instF : '') . ' ORDER BY name')->fetchAll()
    : q('SELECT id, name, username FROM users WHERE institute_id = ? OR is_super = 1 ORDER BY name', [iid()])->fetchAll();
$entities = q("SELECT DISTINCT entity FROM audit_log a WHERE " . ($instF ? 'a.institute_id = ' . $instF : '1=1') . ' ORDER BY entity')->fetchAll(PDO::FETCH_COLUMN);
$actionStyle = ['create' => 'good', 'update' => 'primary', 'delete' => 'bad', 'login' => '', 'logout' => '', 'failed' => 'bad', 'payment' => 'good', 'attendance' => 'primary',
    'activate' => 'good', 'deactivate' => 'warn', 'assign' => 'primary', 'sms' => '', 'print' => '', 'export' => '', 'open' => 'warn'];
$qs = fn(array $o = []) => '?' . http_build_query(array_filter(array_merge(['from' => $from, 'to' => $to, 'user_id' => $userId ?: null, 'action' => $action ?: null, 'entity' => $entity ?: null, 'q' => $search ?: null, 'institute_id' => $superAll && $instF ? $instF : null], $o), fn($v) => $v !== null && $v !== ''));

layout_start('Audit log', 'audit');
?>
<div class="page-head m-hide-title">
    <div><h2>Audit log</h2><p>Who added, edited or deleted what — with full details · <?= fmt_date($from) ?> – <?= fmt_date($to) ?></p></div>
    <div class="actions no-print">
        <?php if (can('audit.export')): ?><a class="btn btn-light" href="<?= $qs(['export' => 1]) ?>"><?= icon('download') ?> CSV</a><?php endif; ?>
        <button class="btn btn-ghost" type="button" onclick="window.print()"><?= icon('print') ?> Print</button>
    </div>
</div>

<form class="card no-print" method="get" style="padding:14px">
    <div class="form-grid cols-4" style="align-items:end">
        <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
        <div class="field"><label>User</label><select name="user_id" data-clear="1" data-placeholder="All users"><option value=""></option>
            <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $userId == $u['id'] ? 'selected' : '' ?>><?= e($u['name'] . ' (@' . $u['username'] . ')') ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Action</label><select name="action" data-clear="1" data-placeholder="All actions"><option value=""></option>
            <?php foreach (array_keys($actionStyle) as $a): ?><option value="<?= $a ?>" <?= $action === $a ? 'selected' : '' ?>><?= ucfirst($a) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Item type</label><select name="entity" data-clear="1" data-placeholder="All items"><option value=""></option>
            <?php foreach ($entities as $en): ?><option value="<?= e($en) ?>" <?= $entity === $en ? 'selected' : '' ?>><?= e(ucfirst($en)) ?></option><?php endforeach; ?></select></div>
        <?php if ($superAll): ?>
        <div class="field"><label>Institute</label><select name="institute_id" data-clear="1" data-placeholder="All institutes"><option value=""></option>
            <?php foreach (q('SELECT id, name FROM institutes ORDER BY name') as $i): ?><option value="<?= $i['id'] ?>" <?= $instF == $i['id'] ? 'selected' : '' ?>><?= e($i['name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="field <?= $superAll ? '' : 'span-2' ?>"><label>Search</label><input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, ID, description…"></div>
        <div class="flex"><button class="btn flex-1" type="submit"><?= icon('search', 18) ?> Apply</button></div>
    </div>
</form>

<div class="grid g-4 mb">
    <div class="kpi hero"><div class="k-label">Events</div><div class="k-value"><?= $total ?></div><div class="k-sub"><?= count($byUser) ?> active users</div></div>
    <div class="kpi"><div class="k-label">Created</div><div class="k-value" style="color:var(--good)"><?= $byAction['create'] ?? 0 ?></div><div class="k-sub"><?= ($byAction['payment'] ?? 0) ?> payments · <?= ($byAction['attendance'] ?? 0) ?> attendance</div></div>
    <div class="kpi"><div class="k-label">Edited</div><div class="k-value" style="color:var(--primary)"><?= $byAction['update'] ?? 0 ?></div><div class="k-sub"><?= ($byAction['login'] ?? 0) ?> logins</div></div>
    <div class="kpi"><div class="k-label">Deleted</div><div class="k-value" style="color:var(--bad)"><?= $byAction['delete'] ?? 0 ?></div><div class="k-sub"><?= ($byAction['failed'] ?? 0) ?> failed logins</div></div>
</div>

<div class="grid g-2">
    <div class="card">
        <div class="card-head"><h3>Activity per day</h3></div>
        <?php if ($daily): $mx = max(1, max($daily)); ?>
            <div class="bars" style="height:140px" role="img" aria-label="Audit events per day">
                <?php foreach ($daily as $d => $n): ?><div class="bar" style="height:<?= max(1.5, round($n / $mx * 100)) ?>%;<?= $n ? '' : 'background:#e2e3f0' ?>" data-tip="<?= date('D d M', strtotime($d)) ?>: <?= $n ?> events"></div><?php endforeach; ?>
            </div>
            <div class="bars-x"><?php $i = 0; $st = max(1, (int)ceil(count($daily) / 10)); foreach ($daily as $d => $n): ?><span><?= $i++ % $st === 0 ? date('d/m', strtotime($d)) : '' ?></span><?php endforeach; ?></div>
        <?php else: ?><p class="muted small">Choose a range of 62 days or less for the daily chart.</p><?php endif; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>Most active users</h3></div>
        <?php $mu = max(1, max(array_column($byUser, 'n') ?: [0])); ?>
        <div class="hbar">
            <?php foreach ($byUser as $u): ?>
                <div class="hb-row"><span class="hb-name"><?= e($u['user_name']) ?></span><div class="hb-track"><div class="hb-fill" style="width:<?= round($u['n'] / $mu * 100) ?>%" data-tip="<?= (int)$u['n'] ?> events"></div></div><span class="hb-val"><?= (int)$u['n'] ?></span></div>
            <?php endforeach; ?>
            <?php if (!$byUser): ?><p class="muted small">No activity.</p><?php endif; ?>
        </div>
    </div>
</div>

<div class="card p0">
    <?php if (!$rows): ?><div class="empty"><div class="empty-ico">📜</div><p>No audit events for these filters.</p></div><?php else: ?>
    <table class="table rtable">
        <thead><tr><th>Time</th><?php if ($superAll): ?><th>Institute</th><?php endif; ?><th>User</th><th>Action</th><th>Details</th></tr></thead>
        <tbody><?php foreach ($rows as $r): $ch = $r['changes'] ? (json_decode($r['changes'], true) ?: []) : []; ?>
            <tr>
                <td class="cell-main nowrap"><strong><?= date('d M Y', strtotime($r['created_at'])) ?></strong> <span class="muted small"><?= date('g:i:s A', strtotime($r['created_at'])) ?></span></td>
                <?php if ($superAll): ?><td data-label="Institute"><span class="small"><?= e($r['inst'] ?: 'Platform') ?></span></td><?php endif; ?>
                <td data-label="User"><span class="small"><strong><?= e($r['user_name'] ?: 'System') ?></strong></span></td>
                <td data-label="Action" class="nowrap"><span class="badge <?= $actionStyle[$r['action']] ?? '' ?> audit-act"><?= e($r['action']) ?></span> <span class="small muted"><?= e($r['entity']) ?><?= $r['entity_id'] ? ' #' . (int)$r['entity_id'] : '' ?></span></td>
                <td data-label="Details" style="text-align:left">
                    <div class="small"><?= e($r['description']) ?></div>
                    <?php if ($ch): ?>
                        <details class="audit-more"><summary><?= count($ch) ?> field change<?= count($ch) > 1 ? 's' : '' ?></summary>
                            <table class="chg"><tr><th>Field</th><th>Before</th><th>After</th></tr>
                                <?php foreach ($ch as $c): ?><tr><td><?= e($c[0]) ?></td><td class="old"><?= e($c[1] === '' ? '—' : $c[1]) ?></td><td class="new"><?= e($c[2] === '' ? '—' : $c[2]) ?></td></tr><?php endforeach; ?>
                            </table></details>
                    <?php endif; ?>
                    <div class="small muted"><?= e($r['ip']) ?></div>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
</div>
<?php if ($total > $per): $pages = (int)ceil($total / $per); ?>
    <div class="flex no-print" style="justify-content:center">
        <?php if ($page > 1): ?><a class="btn btn-sm btn-light" href="<?= $qs(['page' => $page - 1]) ?>">‹ Newer</a><?php endif; ?>
        <span class="small muted">Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-sm btn-light" href="<?= $qs(['page' => $page + 1]) ?>">Older ›</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php layout_end();
