<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$member = $id ? getMemberById($id) : null;

if (!$member) {
    include __DIR__ . '/includes/admin-header.php';
    echo '<div class="admin-panel"><p>Member not found.</p></div>';
    include __DIR__ . '/includes/admin-footer.php';
    exit;
}

$pageTitle = "Member Details";
$active = 'members';
$ads = getAdsByUserId($id);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3><?= sanitize($member['first_name'] . ' ' . $member['last_name']) ?></h3>
    <div style="display:flex; gap:8px;">
      <a href="<?= SITE_URL ?>/admin/member-form?id=<?= (int)$member['id'] ?>" class="btn btn-ghost btn-sm"><i class="fa-solid fa-pen"></i> Edit / Reset Password</a>
      <a href="<?= SITE_URL ?>/admin/members" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Members</a>
    </div>
  </div>

  <div class="profile-detail-table">
    <div><span>On Behalf Of</span><strong><?= sanitize($member['on_behalf']) ?></strong></div>
    <div><span>Name</span><strong><?= sanitize($member['first_name'] . ' ' . $member['last_name']) ?></strong></div>
    <div><span>NIC</span><strong><?= sanitize($member['nic']) ?></strong></div>
    <div><span>Phone</span><strong><a href="tel:<?= sanitize($member['phone']) ?>" class="admin-link"><?= sanitize($member['phone']) ?></a></strong></div>
    <div><span>Email</span><strong><?= !empty($member['email']) ? '<a href="mailto:' . sanitize($member['email']) . '" class="admin-link">' . sanitize($member['email']) . '</a>' : '—' ?></strong></div>
    <div><span>Verification</span><strong>
      <span class="status-badge <?= !empty($member['phone_verified']) ? 'status-approved' : 'status-pending' ?>">Mobile <?= !empty($member['phone_verified']) ? 'verified' : 'not verified' ?></span>
      <span class="status-badge <?= !empty($member['email_verified']) ? 'status-approved' : 'status-pending' ?>">Email <?= !empty($member['email_verified']) ? 'verified' : 'not verified' ?></span>
    </strong></div>
    <div><span>Registered</span><strong><?= date('d M Y, h:i A', strtotime($member['created_at'])) ?></strong></div>
  </div>
</div>

<div class="admin-panel" style="margin-top:20px;">
  <div class="admin-panel-head">
    <h3>Ads Posted <span class="muted-text">(<?= count($ads) ?>)</span></h3>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Ad No</th><th>Looking For</th><th>Status</th><th>Submitted</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($ads)): ?>
        <tr><td colspan="5" style="text-align:center; color:var(--ink-soft);">No ads posted yet.</td></tr>
        <?php else: foreach ($ads as $a): ?>
        <tr>
          <td><span class="ad-no-chip"><?= sanitize($a['ad_no'] ?: formatAdNo($a['id'])) ?></span></td>
          <td><?= sanitize($a['looking_for']) ?></td>
          <td><span class="status-badge status-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($a['created_at'])) ?></td>
          <td class="admin-actions">
            <a href="<?= SITE_URL ?>/admin/view-ad?id=<?= (int)$a['id'] ?>" title="View"><i class="fa-solid fa-eye"></i></a>
            <a href="<?= SITE_URL ?>/admin/ad-form?id=<?= (int)$a['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
