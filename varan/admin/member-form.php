<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$conn = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$member = $id ? getMemberById($id) : null;

if (!$member) {
    include __DIR__ . '/includes/admin-header.php';
    echo '<div class="admin-panel"><p>Member not found.</p></div>';
    include __DIR__ . '/includes/admin-footer.php';
    exit;
}

$pageTitle = "Edit Member";
$active = 'members';
$errors = [];
$passwordErrors = [];
$notice = null;
$passwordNotice = null;

// --------- Save account details ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_details'])) {
    $onBehalf  = $_POST['on_behalf'] ?? 'Self';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $nic       = normalizeNIC($_POST['nic'] ?? '');
    $phone     = preg_replace('/[^0-9+]/', '', $_POST['phone'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $emailVerified = isset($_POST['email_verified']) ? 1 : 0;
    $phoneVerified = isset($_POST['phone_verified']) ? 1 : 0;

    if ($firstName === '') $errors[] = 'First name is required.';
    if ($lastName === '') $errors[] = 'Last name is required.';
    if (!validateNIC($nic)) $errors[] = 'Please enter a valid Sri Lankan NIC number.';
    if ($phone === '' || strlen(preg_replace('/\D/', '', $phone)) < 9) $errors[] = 'Please enter a valid phone number.';
    if (!in_array($onBehalf, optionsOnBehalf(), true)) $errors[] = 'Invalid "On Behalf Of" value.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($email !== '' && emailTaken($email, $id)) $errors[] = 'Another account already uses this email address.';

    // NIC must stay unique across other accounts.
    if (empty($errors)) {
        $dupStmt = $conn->prepare('SELECT id FROM users WHERE nic = ? AND id != ? LIMIT 1');
        $dupStmt->bind_param('si', $nic, $id);
        $dupStmt->execute();
        if ($dupStmt->get_result()->fetch_assoc()) {
            $errors[] = 'Another account already uses this NIC number.';
        }
    }

    if (empty($errors)) {
        $emailValue = $email !== '' ? $email : null;
        if ($emailValue === null) $emailVerified = 0;
        $stmt = $conn->prepare('UPDATE users SET on_behalf=?, first_name=?, last_name=?, nic=?, phone=?, email=?, email_verified=?, phone_verified=? WHERE id=?');
        $stmt->bind_param('ssssssiii', $onBehalf, $firstName, $lastName, $nic, $phone, $emailValue, $emailVerified, $phoneVerified, $id);
        $stmt->execute();
        $member = getMemberById($id);
        $notice = 'Member details updated successfully.';
    }
}

// --------- Reset password ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 6) {
        $passwordErrors[] = 'New password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordErrors[] = 'Passwords do not match.';
    }

    if (empty($passwordErrors)) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password=? WHERE id=?');
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $passwordNotice = 'Password reset successfully. Please share the new password with the member securely.';
    }
}

$v = function ($field) use ($member) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_details']) && isset($_POST[$field])) {
        return $_POST[$field];
    }
    return $member[$field] ?? '';
};

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3>Edit Member &middot; <?= sanitize($member['first_name'] . ' ' . $member['last_name']) ?></h3>
    <a href="<?= SITE_URL ?>/admin/members" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Members</a>
  </div>

  <?php if ($notice): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($notice) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" class="admin-form-grid">
    <input type="hidden" name="save_details" value="1">
    <div class="field">
      <label>On Behalf Of</label>
      <select name="on_behalf">
        <?php foreach (optionsOnBehalf() as $ob): ?>
          <option <?= $v('on_behalf') === $ob ? 'selected' : '' ?>><?= sanitize($ob) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"></div>
    <div class="field">
      <label>First Name <span class="req">*</span></label>
      <input type="text" name="first_name" required value="<?= sanitize($v('first_name')) ?>">
    </div>
    <div class="field">
      <label>Last Name <span class="req">*</span></label>
      <input type="text" name="last_name" required value="<?= sanitize($v('last_name')) ?>">
    </div>
    <div class="field">
      <label>NIC <span class="req">*</span></label>
      <input type="text" name="nic" required value="<?= sanitize($v('nic')) ?>">
    </div>
    <div class="field">
      <label>Phone <span class="req">*</span></label>
      <input type="tel" name="phone" required value="<?= sanitize($v('phone')) ?>">
    </div>
    <div class="field">
      <label>Email</label>
      <input type="email" name="email" value="<?= sanitize($v('email')) ?>" placeholder="name@gmail.com">
    </div>
    <div class="field" style="display:flex; flex-direction:column; gap:8px; justify-content:flex-end;">
      <label class="checkbox-inline"><input type="checkbox" name="phone_verified" value="1" <?= ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_details'])) ? (isset($_POST['phone_verified']) ? 'checked' : '') : (!empty($member['phone_verified']) ? 'checked' : '') ?>> Mobile verified</label>
      <label class="checkbox-inline"><input type="checkbox" name="email_verified" value="1" <?= ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_details'])) ? (isset($_POST['email_verified']) ? 'checked' : '') : (!empty($member['email_verified']) ? 'checked' : '') ?>> Email verified</label>
    </div>
    <div class="field field-wide">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
    </div>
  </form>
</div>

<div class="admin-panel" id="reset-password" style="margin-top:20px;">
  <div class="admin-panel-head">
    <h3><i class="fa-solid fa-key"></i> Reset Password</h3>
  </div>

  <?php if ($passwordNotice): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($passwordNotice) ?></div>
  <?php endif; ?>
  <?php if (!empty($passwordErrors)): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <ul><?php foreach ($passwordErrors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <p class="muted-text" style="margin-top:-4px;">Set a new password for this member's account. They will need to use this new password the next time they log in — members can also reset it themselves from the "Forgot password" page when email or SMS is enabled.</p>

  <form method="post" class="admin-form-grid">
    <input type="hidden" name="reset_password" value="1">
    <div class="field">
      <label>New Password <span class="req">*</span></label>
      <input type="password" name="new_password" required minlength="6" placeholder="Minimum 6 characters">
    </div>
    <div class="field">
      <label>Confirm New Password <span class="req">*</span></label>
      <input type="password" name="confirm_password" required minlength="6">
    </div>
    <div class="field field-wide">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-key"></i> Reset Password</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
