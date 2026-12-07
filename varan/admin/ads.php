<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$conn = db();

$status = $_GET['status'] ?? 'all';
$active = in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'all';
$pageTitle = "Ads";

// --------- Handle moderation actions ---------
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE ads SET status='approved' WHERE id=? AND status <> 'approved'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            sendAdStatusEmail($id, 'approved');   // only if enabled in Email Settings
        }
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE ads SET status='rejected' WHERE id=? AND status <> 'rejected'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            sendAdStatusEmail($id, 'rejected');
        }
    } elseif ($action === 'delete') {
        $ad = getAdById($id);
        if ($ad) {
            foreach (['birth_horoscope', 'navamsam_horoscope'] as $field) {
                if (!empty($ad[$field])) {
                    $path = HOROSCOPE_DIR . $ad[$field];
                    if (file_exists($path)) {
                        @unlink($path);
                    }
                }
            }
        }
        $stmt = $conn->prepare("DELETE FROM ads WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }

    redirect('admin/ads' . ($active !== 'all' ? '?status=' . $active : ''));
}

// --------- Fetch list ---------
$where = '1=1';
$params = [];
$types = '';
if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $where = 'ads.status = ?';
    $params[] = $status;
    $types .= 's';
}

$sql = "SELECT ads.*, users.first_name, users.last_name, users.nic, users.phone AS account_phone
        FROM ads JOIN users ON users.id = ads.user_id
        WHERE $where ORDER BY ads.created_at DESC";

try {
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
} catch (Throwable $e) {
    $result = false;
}

$viewCounts = getAllAdViewCounts();

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3><?= $active === 'all' ? 'All Ads' : ucfirst($active) . ' Ads' ?></h3>
    <a href="<?= SITE_URL ?>/admin/ad-form" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add New Ad</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Ad No</th><th>Applicant</th><th>NIC</th><th>Looking For</th><th>Age</th><th>Views</th><th>Contact</th><th>Status</th><th>Submitted</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()):
          $age = calculateAge($row['dob']); ?>
        <tr>
          <td><span class="ad-no-chip"><?= sanitize($row['ad_no'] ?: formatAdNo($row['id'])) ?></span></td>
          <td><?= sanitize($row['first_name'] . ' ' . $row['last_name']) ?></td>
          <td><?= sanitize($row['nic']) ?></td>
          <td><?= sanitize($row['looking_for']) ?></td>
          <td><?= (int)$age ?></td>
          <td>
            <a href="<?= SITE_URL ?>/admin/view-ad?id=<?= (int)$row['id'] ?>#viewers" class="admin-link" title="See viewer details">
              <i class="fa-regular fa-eye"></i> <?= (int)($viewCounts[(int)$row['id']] ?? 0) ?>
            </a>
          </td>
          <td>
            <?php if (!empty($row['receive_call'])): ?><a href="<?= telLink($row['call_country_code'], $row['call_phone']) ?>" class="admin-link" title="Call"><i class="fa-solid fa-phone"></i></a><?php endif; ?>
            <?php if (!empty($row['receive_whatsapp'])): ?> <a href="<?= whatsappLink(fullPhoneE164($row['whatsapp_country_code'], $row['whatsapp_phone']), $row['ad_no'] ?: formatAdNo($row['id'])) ?>" target="_blank" rel="noopener" class="admin-link" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><?php endif; ?>
          </td>
          <td><span class="status-badge status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
          <td class="admin-actions">
            <a href="<?= SITE_URL ?>/admin/view-ad?id=<?= (int)$row['id'] ?>" title="View"><i class="fa-solid fa-eye"></i></a>
            <a href="<?= SITE_URL ?>/admin/ad-form?id=<?= (int)$row['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
            <a href="<?= SITE_URL ?>/admin/generate-creative?id=<?= (int)$row['id'] ?>" title="Download Creative (JPG) for Facebook"><i class="fa-solid fa-image"></i></a>
            <?php if ($row['status'] !== 'approved'): ?>
              <a href="?status=<?= $active ?>&action=approve&id=<?= (int)$row['id'] ?>" title="Approve" class="text-green"><i class="fa-solid fa-check"></i></a>
            <?php endif; ?>
            <?php if ($row['status'] !== 'rejected'): ?>
              <a href="?status=<?= $active ?>&action=reject&id=<?= (int)$row['id'] ?>" title="Reject" class="text-orange"><i class="fa-solid fa-ban"></i></a>
            <?php endif; ?>
            <a href="?status=<?= $active ?>&action=delete&id=<?= (int)$row['id'] ?>" title="Delete" class="text-red" onclick="return confirm('Delete this ad permanently? This cannot be undone.');"><i class="fa-solid fa-trash"></i></a>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="10" style="text-align:center; color:var(--ink-soft);">No ads found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
