<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pageTitle = "Review Ad";
$active = 'all';

$conn = db();
$stmt = $conn->prepare(
    "SELECT ads.*, users.first_name, users.last_name, users.nic, users.phone AS account_phone, users.email AS account_email, users.on_behalf
     FROM ads JOIN users ON users.id = ads.user_id WHERE ads.id = ? LIMIT 1"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$ad = $result ? $result->fetch_assoc() : null;

if (!$ad) {
    include __DIR__ . '/includes/admin-header.php';
    echo '<div class="admin-panel"><p>Ad not found.</p></div>';
    include __DIR__ . '/includes/admin-footer.php';
    exit;
}

$age = calculateAge($ad['dob']);
$adNo = $ad['ad_no'] ?: formatAdNo($ad['id']);
$viewCount = getAdViewCount($ad['id']);
$viewers = getAdViewers($ad['id']);
include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-profile-review">
    <div class="admin-review-photo">
      <div class="profile-photo-placeholder">
        <img src="<?= sanitize(!empty($ad['profile_photo']) ? PHOTO_URL . rawurlencode($ad['profile_photo']) : adAvatarUrl($ad['looking_for'])) ?>" alt="<?= sanitize(adAdvertiserLabel($ad['looking_for'])) ?>">
      </div>
      <span class="ad-no-chip ad-no-chip--lg"><?= sanitize($adNo) ?></span>
      <span class="status-badge status-<?= $ad['status'] ?>"><?= ucfirst($ad['status']) ?></span>
      <span class="status-badge" style="background:#EAF2FB; color:#1B4F72;"><i class="fa-regular fa-eye"></i> <?= (int)$viewCount ?> view<?= $viewCount === 1 ? '' : 's' ?></span>
    </div>

    <div class="admin-review-info">
      <h2><?= sanitize($ad['looking_for']) ?> Ad &middot; <?= sanitize(adAdvertiserLabel($ad['looking_for'])) ?>, <?= (int)$age ?></h2>

      <h4 class="admin-subheading">Applicant Account</h4>
      <div class="profile-detail-table">
        <div><span>On Behalf Of</span><strong><?= sanitize($ad['on_behalf']) ?></strong></div>
        <div><span>Name</span><strong><?= sanitize($ad['first_name'] . ' ' . $ad['last_name']) ?></strong></div>
        <div><span>NIC</span><strong><?= sanitize($ad['nic']) ?></strong></div>
        <div><span>Account Phone</span><strong><?= sanitize($ad['account_phone']) ?></strong></div>
        <div><span>Account Email</span><strong><?= !empty($ad['account_email']) ? sanitize($ad['account_email']) : '—' ?></strong></div>
      </div>

      <h4 class="admin-subheading">Ad Details <span class="muted-text" style="font-weight:600;">(admin sees every field — <i class="fa-solid fa-lock"></i> marks details hidden from the public site)</span></h4>
      <div class="profile-detail-table">
        <div><span>Looking For</span><strong><?= sanitize($ad['looking_for']) ?></strong></div>
        <div><span>Age</span><strong><?= (int)$age ?> years</strong></div>
        <div><span>Submitted</span><strong><?= date('d M Y, h:i A', strtotime($ad['created_at'])) ?></strong></div>
      </div>
      <?php renderAdDetails($ad, 'admin'); ?>

      <h4 class="admin-subheading">Contact to Receive Proposal</h4>
      <div class="profile-detail-table">
        <div>
          <span>Receive Call</span>
          <strong>
            <?php if (!empty($ad['receive_call']) && !empty($ad['call_phone'])): ?>
              <a href="<?= telLink($ad['call_country_code'], $ad['call_phone']) ?>" class="admin-link"><i class="fa-solid fa-phone"></i> +<?= sanitize($ad['call_country_code']) ?> <?= sanitize($ad['call_phone']) ?></a>
            <?php else: ?>
              Not enabled
            <?php endif; ?>
          </strong>
        </div>
        <div>
          <span>Receive WhatsApp</span>
          <strong>
            <?php if (!empty($ad['receive_whatsapp']) && !empty($ad['whatsapp_phone'])): ?>
              <a href="<?= whatsappLink(fullPhoneE164($ad['whatsapp_country_code'], $ad['whatsapp_phone']), $adNo) ?>" target="_blank" rel="noopener" class="admin-link"><i class="fa-brands fa-whatsapp"></i> +<?= sanitize($ad['whatsapp_country_code']) ?> <?= sanitize($ad['whatsapp_phone']) ?></a>
              <?= $ad['whatsapp_same_as_call'] ? ' <span class="muted-text">(same as call)</span>' : '' ?>
            <?php else: ?>
              Not enabled
            <?php endif; ?>
          </strong>
        </div>
      </div>

      <?php if (!empty($ad['birth_horoscope']) || !empty($ad['navamsam_horoscope'])): ?>
        <div class="profile-about">
          <h4>Horoscope Files</h4>
          <div class="horoscope-links">
            <?php if (!empty($ad['birth_horoscope'])): ?>
              <a href="<?= HOROSCOPE_URL . rawurlencode($ad['birth_horoscope']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="fa-solid fa-scroll"></i> Horoscope Chart</a>
            <?php endif; ?>
            <?php if (!empty($ad['navamsam_horoscope'])): ?>
              <a href="<?= HOROSCOPE_URL . rawurlencode($ad['navamsam_horoscope']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="fa-solid fa-scroll"></i> Navamsam Horoscope</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="admin-review-actions">
        <a href="<?= SITE_URL ?>/admin/generate-creative?id=<?= (int)$ad['id'] ?>" class="btn btn-ghost" title="Download a square JPG of this ad, branded with the Varan.lk logo, ready to post on Facebook or send on WhatsApp"><i class="fa-solid fa-image"></i> Download Creative (JPG)</a>
        <a href="<?= SITE_URL ?>/admin/ad-form?id=<?= (int)$ad['id'] ?>" class="btn btn-ghost"><i class="fa-solid fa-pen"></i> Edit</a>
        <?php if ($ad['status'] !== 'approved'): ?>
          <a href="<?= SITE_URL ?>/admin/ads?action=approve&id=<?= (int)$ad['id'] ?>" class="btn btn-primary"><i class="fa-solid fa-check"></i> Approve</a>
        <?php endif; ?>
        <?php if ($ad['status'] !== 'rejected'): ?>
          <a href="<?= SITE_URL ?>/admin/ads?action=reject&id=<?= (int)$ad['id'] ?>" class="btn btn-ghost"><i class="fa-solid fa-ban"></i> Reject</a>
        <?php endif; ?>
        <a href="<?= SITE_URL ?>/admin/ads?action=delete&id=<?= (int)$ad['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this ad permanently? This cannot be undone.');"><i class="fa-solid fa-trash"></i> Delete</a>
      </div>
    </div>
  </div>
</div>

<div class="admin-panel" id="viewers" style="margin-top:20px;">
  <div class="admin-panel-head">
    <h3>Viewer Details <span class="muted-text">(<?= (int)$viewCount ?> total view<?= $viewCount === 1 ? '' : 's' ?>)</span></h3>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Date &amp; Time</th><th>Viewer</th><th>IP Address</th><th>Browser / Device</th></tr>
      </thead>
      <tbody>
        <?php if (empty($viewers)): ?>
        <tr><td colspan="4" style="text-align:center; color:var(--ink-soft);">No views recorded yet.</td></tr>
        <?php else: foreach ($viewers as $vw): ?>
        <tr>
          <td><?= date('d M Y, h:i A', strtotime($vw['viewed_at'])) ?></td>
          <td>
            <?php if (!empty($vw['viewer_user_id'])): ?>
              <?= sanitize(trim(($vw['first_name'] ?? '') . ' ' . ($vw['last_name'] ?? ''))) ?: 'Registered Member' ?>
              <span class="muted-text">(Member #<?= (int)$vw['viewer_user_id'] ?>)</span>
            <?php else: ?>
              <span class="muted-text">Guest (not logged in)</span>
            <?php endif; ?>
          </td>
          <td><?= sanitize($vw['ip_address'] ?: '—') ?></td>
          <td style="max-width:320px; overflow-wrap:anywhere;"><?= sanitize($vw['user_agent'] ?: '—') ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
