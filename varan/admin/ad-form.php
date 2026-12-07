<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$conn = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;
$errors = [];
$notice = null;

// --------- Load the ad + its account (edit mode) ---------
$ad = null;
if ($isEdit) {
    $stmt = $conn->prepare(
        "SELECT ads.*, users.on_behalf, users.first_name, users.last_name, users.nic, users.phone AS account_phone
         FROM ads JOIN users ON users.id = ads.user_id WHERE ads.id = ? LIMIT 1"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $ad = $stmt->get_result()->fetch_assoc();
    if (!$ad) {
        include __DIR__ . '/includes/admin-header.php';
        echo '<div class="admin-panel"><p>Ad not found.</p></div>';
        include __DIR__ . '/includes/admin-footer.php';
        exit;
    }
}

$pageTitle = $isEdit ? 'Edit Ad' : 'Add New Ad';
$active = 'all';

// A single source of values: submitted POST data on validation failure,
// otherwise the existing ad/account (edit mode), otherwise blank (add mode).
$v = function ($field, $default = '') use ($ad) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$field])) {
        return $_POST[$field];
    }
    if ($ad && array_key_exists($field, $ad)) {
        return $ad[$field];
    }
    return $default;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- Account fields ----
    $onBehalf     = $_POST['on_behalf'] ?? 'Self';
    $firstName    = trim($_POST['first_name'] ?? '');
    $lastName     = trim($_POST['last_name'] ?? '');
    $nic          = normalizeNIC($_POST['nic'] ?? '');
    $accountPhone = preg_replace('/[^0-9+]/', '', $_POST['account_phone'] ?? '');

    // ---- Ad fields (shared definition: includes/profile-fields.php) ----
    $input = adCollectInput(true);
    $contactIn = adCollectContact();
    $status = $_POST['status'] ?? 'approved';

    // --------- Validation ---------
    if ($firstName === '') $errors[] = 'First name is required.';
    if ($lastName === '')  $errors[] = 'Last name is required.';
    if ($nic === '') {
        $errors[] = 'NIC number is required.';
    } elseif (!validateNIC($nic)) {
        $errors[] = 'That NIC number does not look valid (old 9 digits + V/X, or new 12 digit format).';
    }
    $errors = array_merge($errors, $input['errors'], $contactIn['errors']);
    if (!in_array($status, ['pending', 'approved', 'rejected'], true)) $errors[] = 'Invalid status selected.';

    // --------- Resolve user_id (account) ---------
    $userId = $isEdit ? (int)$ad['user_id'] : 0;
    if (empty($errors)) {
        $existingUserStmt = $conn->prepare('SELECT id FROM users WHERE nic = ? LIMIT 1');
        $existingUserStmt->bind_param('s', $nic);
        $existingUserStmt->execute();
        $existingUserRow = $existingUserStmt->get_result()->fetch_assoc();

        if ($isEdit) {
            // Editing: only block if the NIC was changed to one that belongs to a DIFFERENT member.
            if ($existingUserRow && (int)$existingUserRow['id'] !== $userId) {
                $errors[] = 'That NIC belongs to a different member account already. Change it back, or edit that ad instead.';
            } else {
                $upd = $conn->prepare('UPDATE users SET on_behalf=?, first_name=?, last_name=?, nic=?, phone=? WHERE id=?');
                $upd->bind_param('sssssi', $onBehalf, $firstName, $lastName, $nic, $accountPhone, $userId);
                $upd->execute();
            }
        } else {
            if ($existingUserRow) {
                // NIC already registered — link this new ad to that existing member.
                $userId = (int)$existingUserRow['id'];
                $notice = 'Linked to the existing member account for this NIC.';
            } else {
                // Create a fresh member account (admin-created; random password, not used for public login yet).
                $randomPassword = password_hash(bin2hex(random_bytes(6)), PASSWORD_DEFAULT);
                $ins = $conn->prepare('INSERT INTO users (on_behalf, first_name, last_name, nic, phone, password) VALUES (?,?,?,?,?,?)');
                $ins->bind_param('ssssss', $onBehalf, $firstName, $lastName, $nic, $accountPhone, $randomPassword);
                $ins->execute();
                $userId = $ins->insert_id;
            }
        }
    }

    // --------- File uploads (keep existing files in edit mode unless replaced / removed) ---------
    $files = [];
    if (empty($errors)) {
        $up = adHandleUploads($isEdit ? $ad : [], true);
        $files = $up['files'];
        $errors = array_merge($errors, $up['errors']);
    }

    if (empty($errors)) {
        try {
            $cols = array_merge(adBuildColumns($input, $files), $contactIn['cols'], ['status' => $status]);
            if ($isEdit) {
                adSaveRow($cols, $id);
                setFlash('success', 'Ad ' . ($ad['ad_no'] ?: formatAdNo($id)) . ' updated.');
                redirect('admin/view-ad?id=' . $id);
            } else {
                $newId = adSaveRow(array_merge(['user_id' => (int)$userId], $cols));
                $adNo = formatAdNo($newId);
                $upd = $conn->prepare('UPDATE ads SET ad_no = ? WHERE id = ?');
                $upd->bind_param('si', $adNo, $newId);
                $upd->execute();
                setFlash('success', 'Ad ' . $adNo . ' created.');
                redirect('admin/view-ad?id=' . $newId);
            }
        } catch (Throwable $e) {
            error_log('admin ad save failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while saving this ad. Please try again.';
        }
    }
}

// Values for the form: what was just submitted (validation failed), else the saved ad, else blank.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values  = $input['values'];
    $contact = $contactIn['cols'];
} elseif ($isEdit) {
    $values  = adFormValues($ad);
    $contact = $ad;
} else {
    $values  = [];
    $contact = ['call_country_code' => '94', 'whatsapp_country_code' => '94'];
}
$existingFiles = $isEdit ? $ad : [];

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3><?= $isEdit ? 'Edit Ad — ' . sanitize($ad['ad_no'] ?: formatAdNo($ad['id'])) : 'Add New Ad' ?></h3>
    <a href="<?= SITE_URL ?>/admin/ads" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Ads</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <?php if ($notice): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($notice) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" novalidate>
    <div class="form-grid admin-ad-form-grid" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">

      <div class="form-section-title" style="grid-column:1/-1;"><i class="fa-solid fa-id-card"></i> Applicant Account</div>

      <div class="field">
        <label>On Behalf Of <span class="req">*</span></label>
        <select name="on_behalf">
          <?php foreach (optionsOnBehalf() as $ob): ?>
            <option value="<?= sanitize($ob) ?>" <?= $v('on_behalf', 'Self') === $ob ? 'selected' : '' ?>><?= sanitize($ob) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <?php foreach (['approved', 'pending', 'rejected'] as $st): ?>
            <option value="<?= $st ?>" <?= $v('status', 'approved') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>First Name <span class="req">*</span></label>
        <input type="text" name="first_name" required value="<?= sanitize($v('first_name')) ?>">
      </div>
      <div class="field">
        <label>Last Name <span class="req">*</span></label>
        <input type="text" name="last_name" required value="<?= sanitize($v('last_name')) ?>">
      </div>
      <div class="field">
        <label>NIC Number <span class="req">*</span></label>
        <input type="text" name="nic" required value="<?= sanitize($v('nic')) ?>" maxlength="12" placeholder="e.g. 991234567V or 199912345678">
        <?php if (!$isEdit): ?><small class="field-hint">If this NIC already has an account, the ad links to that member instead of creating a new one.</small><?php endif; ?>
      </div>
      <div class="field">
        <label>Account Phone <span class="req">*</span></label>
        <input type="tel" name="account_phone" required value="<?= sanitize($v('account_phone')) ?>">
      </div>

<?php $ctx = 'admin'; include __DIR__ . '/../includes/ad-form-body.php'; ?>

      <div class="field field-wide" style="grid-column:1/-1;">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Save Changes' : 'Create Ad' ?></button>
      </div>

    </div>
  </form>
</div>

<script>
(function () {
  // Call / WhatsApp toggles (the member site does this in assets/js/main.js).
  var waSame = document.getElementById('whatsappSame');
  var waCountry = document.getElementById('whatsappCountrySelect');
  var waPhone = document.getElementById('whatsappPhone');
  function syncWaSame() {
    var same = !!(waSame && waSame.checked);
    if (waCountry) { waCountry.disabled = same; if (window.jQuery) jQuery(waCountry).prop('disabled', same).trigger('change.select2'); }
    if (waPhone) waPhone.readOnly = same;
  }
  if (waSame) { waSame.addEventListener('change', syncWaSame); syncWaSame(); }
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () { if (waCountry) waCountry.disabled = false; });
  });
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
