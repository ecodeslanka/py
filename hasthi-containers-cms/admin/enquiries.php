<?php
require __DIR__ . '/inc/bootstrap.php';

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Type', 'Name', 'Phone', 'Email', 'Details']);
    foreach (rows('SELECT * FROM enquiries ORDER BY id DESC') as $r) {
        $d = json_decode($r['data'] ?? '', true) ?: [];
        fputcsv($out, [$r['created_at'], $r['type'], $r['name'], $r['phone'], $r['email'], implode(' | ', array_map(fn($k, $v) => ucfirst($k) . ': ' . $v, array_keys($d), $d))]);
    }
    exit;
}

if (post_guard()) {
    $a = $_POST['action'] ?? '';
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    if (!empty($_POST['id'])) $ids = [(int)$_POST['id']];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($a === 'delete') { q("DELETE FROM enquiries WHERE id IN ($in)", $ids); flash(count($ids) . ' enquiry(s) deleted.'); }
        if ($a === 'read')   { q("UPDATE enquiries SET is_read = 1 WHERE id IN ($in)", $ids); flash('Marked as read.'); }
        if ($a === 'unread') { q("UPDATE enquiries SET is_read = 0 WHERE id IN ($in)", $ids); flash('Marked as unread.'); }
    }
    go('enquiries.php');
}

if (isset($_GET['view']) && ($r = row('SELECT * FROM enquiries WHERE id = ?', [(int)$_GET['view']]))) {
    q('UPDATE enquiries SET is_read = 1 WHERE id = ?', [$r['id']]);
    $d = json_decode($r['data'] ?? '', true) ?: [];
    admin_header('Enquiry from ' . $r['name'], 'enquiries');
    $wa = preg_replace('/\D/', '', $r['phone']);
    if (str_starts_with($wa, '0')) $wa = '94' . substr($wa, 1);
    ?>
    <p><a href="enquiries.php" class="back"><i class="fa-solid fa-arrow-left"></i> Back to enquiries</a></p>
    <div class="card">
      <h2 class="card-title"><span class="pill"><?= e($r['type']) ?></span> <?= e($r['name']) ?> <small class="muted"> · <?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></small></h2>
      <dl class="detail">
        <dt>Phone</dt><dd><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a></dd>
        <?php if ($r['email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd><?php endif; ?>
        <?php foreach ($d as $k => $v): if ($v === '') continue; ?><dt><?= e(ucfirst(str_replace('_', ' ', $k))) ?></dt><dd><?= nl2br(e($v)) ?></dd><?php endforeach; ?>
      </dl>
      <div class="form-actions">
        <?php if ($wa): ?><a class="btn btn-wa" href="https://wa.me/<?= e($wa) ?>" target="_blank"><i class="fa-brands fa-whatsapp"></i> Reply on WhatsApp</a><?php endif; ?>
        <?php if ($r['email']): ?><a class="btn btn-light" href="mailto:<?= e($r['email']) ?>"><i class="fa-regular fa-envelope"></i> Reply by email</a><?php endif; ?>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-light" name="action" value="unread"><i class="fa-regular fa-envelope"></i> Mark unread</button>
          <button class="btn btn-danger" name="action" value="delete" onclick="return confirm('Delete this enquiry?')"><i class="fa-solid fa-trash"></i> Delete</button></form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

$list = rows('SELECT * FROM enquiries ORDER BY id DESC LIMIT 500');
admin_header('Enquiries', 'enquiries');
?>
<div class="toolbar"><p class="intro">Messages sent from the Contact and Request a Quote forms.</p>
  <a class="btn btn-light" href="enquiries.php?export=csv"><i class="fa-solid fa-file-csv"></i> Download CSV</a></div>
<form method="post" class="card list-card">
  <?= csrf_field() ?>
  <?php if (!$list): ?><p class="empty">No enquiries yet.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th class="w1"><input type="checkbox" class="js-check-all"></th><th>Date</th><th>Type</th><th>Name</th><th>Phone</th><th>Message / details</th><th class="w1"></th></tr></thead>
    <tbody><?php foreach ($list as $r): $d = json_decode($r['data'] ?? '', true) ?: []; ?>
      <tr class="<?= $r['is_read'] ? '' : 'unread' ?>">
        <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>"></td>
        <td class="nowrap"><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td>
        <td><span class="pill"><?= e($r['type']) ?></span></td>
        <td><a href="enquiries.php?view=<?= (int)$r['id'] ?>" class="strong"><?= e($r['name']) ?></a></td>
        <td class="nowrap"><?= e($r['phone']) ?></td>
        <td class="muted"><?= e(mb_strimwidth(implode(' · ', array_filter($d, 'strlen')), 0, 90, '…')) ?></td>
        <td><a class="icon-btn" href="enquiries.php?view=<?= (int)$r['id'] ?>"><i class="fa-regular fa-eye"></i></a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <div class="list-foot">
    <button class="btn btn-sm btn-light" name="action" value="read"><i class="fa-regular fa-envelope-open"></i> Mark read</button>
    <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete selected enquiries?')"><i class="fa-solid fa-trash"></i> Delete selected</button>
  </div>
  <?php endif; ?>
</form>
<?php admin_footer();
