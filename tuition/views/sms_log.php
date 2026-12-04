<?php
$rows = q('SELECT * FROM sms_log WHERE institute_id = ? ORDER BY id DESC LIMIT 200', [iid()])->fetchAll();
$sent = (int)qv("SELECT COUNT(*) FROM sms_log WHERE institute_id = ? AND status = 'sent'", [iid()]);
$failed = (int)qv("SELECT COUNT(*) FROM sms_log WHERE institute_id = ? AND status <> 'sent'", [iid()]);
layout_start('SMS log', 'sms-log');
?>
<div class="page-head m-hide-title"><div><h2>SMS log</h2><p>Last 200 messages</p></div><div class="actions"><a class="btn btn-light <?= can('settings.sms') ? '' : 'hidden' ?>" href="<?= url('settings?tab=sms') ?>"><?= icon('settings') ?> SMS settings</a></div></div>
<div class="grid g-2 mb">
    <div class="kpi"><div class="k-label">Sent</div><div class="k-value" style="color:var(--good)"><?= $sent ?></div></div>
    <div class="kpi"><div class="k-label">Failed / invalid</div><div class="k-value" style="color:var(--bad)"><?= $failed ?></div></div>
</div>
<div class="card p0">
<?php if (!$rows): ?><div class="empty"><div class="empty-ico">✉️</div><p>No SMS sent yet.</p></div><?php else: ?>
<table class="table rtable">
    <thead><tr><th>Time</th><th>Mobile</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
        <tr><td class="cell-main nowrap"><strong><?= date('d M, g:i A', strtotime($r['created_at'])) ?></strong></td>
            <td data-label="Mobile"><?= e($r['mobile']) ?></td>
            <td data-label="Type"><span class="badge"><?= e($r['kind']) ?></span></td>
            <td data-label="Message"><span class="small"><?= e($r['message']) ?></span></td>
            <td data-label="Status"><span class="badge <?= $r['status'] === 'sent' ? 'good' : 'bad' ?>" title="<?= e($r['response']) ?>"><?= e($r['status']) ?></span></td></tr>
    <?php endforeach; ?></tbody>
</table>
<?php endif; ?>
</div>
<?php layout_end();
