<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$pageTitle = "Members";
$active = 'members';

$search = trim($_GET['q'] ?? '');
$members = getMembersForAdmin($search);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head" style="flex-wrap:wrap; gap:10px;">
    <h3>Registered Members <span class="muted-text">(<?= count($members) ?>)</span></h3>
    <form method="get" class="admin-inline-form">
      <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Search name, NIC, phone or email…" class="admin-search">
      <button type="submit" class="btn btn-ghost btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
      <?php if ($search !== ''): ?>
        <a href="<?= SITE_URL ?>/admin/members" class="btn btn-ghost btn-sm"><i class="fa-solid fa-xmark"></i> Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Name</th><th>On Behalf Of</th><th>NIC</th><th>Phone</th><th>Email</th><th>Ads</th><th>Registered</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
        <tr><td colspan="8" style="text-align:center; color:var(--ink-soft);">No members found.</td></tr>
        <?php else: foreach ($members as $m): ?>
        <tr>
          <td><?= sanitize($m['first_name'] . ' ' . $m['last_name']) ?></td>
          <td><?= sanitize($m['on_behalf']) ?></td>
          <td><?= sanitize($m['nic']) ?></td>
          <td><a href="tel:<?= sanitize($m['phone']) ?>" class="admin-link"><?= sanitize($m['phone']) ?></a></td>
          <td>
            <?php if (!empty($m['email'])): ?><a href="mailto:<?= sanitize($m['email']) ?>" class="admin-link"><?= sanitize($m['email']) ?></a><?php else: ?><span class="muted-text">—</span><?php endif; ?>
            <div class="verify-mini">
              <span class="<?= !empty($m['phone_verified']) ? 'ok' : '' ?>" title="Mobile verified"><i class="fa-solid fa-mobile-screen"></i></span>
              <span class="<?= !empty($m['email_verified']) ? 'ok' : '' ?>" title="Email verified"><i class="fa-regular fa-envelope"></i></span>
            </div>
          </td>
          <td>
            <?php if ((int)$m['ad_count'] > 0): ?>
              <a href="<?= SITE_URL ?>/admin/member-view?id=<?= (int)$m['id'] ?>" class="admin-link"><?= (int)$m['ad_count'] ?></a>
            <?php else: ?>
              0
            <?php endif; ?>
          </td>
          <td><?= date('d M Y', strtotime($m['created_at'])) ?></td>
          <td class="admin-actions">
            <a href="<?= SITE_URL ?>/admin/member-view?id=<?= (int)$m['id'] ?>" title="View"><i class="fa-solid fa-eye"></i></a>
            <a href="<?= SITE_URL ?>/admin/member-form?id=<?= (int)$m['id'] ?>" title="Edit Details"><i class="fa-solid fa-pen"></i></a>
            <a href="<?= SITE_URL ?>/admin/member-form?id=<?= (int)$m['id'] ?>#reset-password" title="Reset Password" class="text-orange"><i class="fa-solid fa-key"></i></a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
