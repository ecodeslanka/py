<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();
$pageTitle = "Dashboard";
$active = "dashboard";

$conn = db();

function countAdsByStatus($status) {
    $stmt = db()->prepare("SELECT COUNT(*) AS c FROM ads WHERE status = ?");
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return (int)$r['c'];
}

$pending  = countAdsByStatus('pending');
$approved = countAdsByStatus('approved');
$rejected = countAdsByStatus('rejected');

$totalAdsResult = $conn->query("SELECT COUNT(*) AS c FROM ads");
$totalAds = $totalAdsResult ? (int)$totalAdsResult->fetch_assoc()['c'] : 0;

$totalUsersResult = $conn->query("SELECT COUNT(*) AS c FROM users");
$totalUsers = $totalUsersResult ? (int)$totalUsersResult->fetch_assoc()['c'] : 0;

$recent = $conn->query(
    "SELECT ads.*, users.first_name, users.last_name FROM ads
     JOIN users ON users.id = ads.user_id
     ORDER BY ads.created_at DESC LIMIT 8"
);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-stats-grid">
  <div class="admin-stat-card">
    <div class="admin-stat-icon icon-blue"><i class="fa-solid fa-bullhorn"></i></div>
    <div><strong><?= $totalAds ?></strong><span>Total Ads</span></div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-icon icon-orange"><i class="fa-regular fa-clock"></i></div>
    <div><strong><?= $pending ?></strong><span>Pending Approval</span></div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-icon icon-green"><i class="fa-solid fa-check"></i></div>
    <div><strong><?= $approved ?></strong><span>Approved</span></div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-icon icon-red"><i class="fa-solid fa-xmark"></i></div>
    <div><strong><?= $rejected ?></strong><span>Rejected</span></div>
  </div>
</div>

<div class="admin-stats-grid admin-stats-grid--secondary">
  <div class="admin-stat-card">
    <div class="admin-stat-icon icon-blue"><i class="fa-solid fa-users"></i></div>
    <div><strong><?= $totalUsers ?></strong><span>Registered Members</span></div>
  </div>
</div>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3>Recent Ads</h3>
    <a href="<?= SITE_URL ?>/admin/ads">View all &rarr;</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Ad No</th><th>Applicant</th><th>Looking For</th><th>Living Country</th><th>Status</th><th>Submitted</th><th></th></tr>
      </thead>
      <tbody>
        <?php if ($recent && $recent->num_rows > 0): while ($row = $recent->fetch_assoc()): ?>
        <tr>
          <td><span class="ad-no-chip"><?= sanitize($row['ad_no'] ?: formatAdNo($row['id'])) ?></span></td>
          <td><?= sanitize($row['first_name'] . ' ' . $row['last_name']) ?></td>
          <td><?= sanitize($row['looking_for']) ?></td>
          <td><?= sanitize($row['living_country']) ?></td>
          <td><span class="status-badge status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
          <td><a href="<?= SITE_URL ?>/admin/view-ad?id=<?= (int)$row['id'] ?>" class="admin-link">Review</a></td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="7" style="text-align:center; color:var(--ink-soft);">No ads submitted yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
