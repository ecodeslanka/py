<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$conn = db();
ensureCustomOptionsTable();

$typeMap = [
    'field_of_study'     => 'Field of Study',
    'career_designation' => 'Career Designation',
];

$type = $_GET['type'] ?? 'field_of_study';
if (!isset($typeMap[$type])) {
    $type = 'field_of_study';
}

$pageTitle = "Manage " . $typeMap[$type] . " Options";
$active = 'manage-options';
$errors = [];

// --------- Handle delete / toggle-active (simple GET actions) ---------
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'delete') {
        deleteCustomOption($id);
    } elseif ($action === 'toggle') {
        toggleCustomOptionActive($id);
    }

    redirect('admin/manage-options?type=' . urlencode($type));
}

// --------- Handle add / edit submit ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postType  = $_POST['option_type'] ?? $type;
    if (!isset($typeMap[$postType])) $postType = $type;

    $editId    = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $value     = trim($_POST['option_value'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($value === '') {
        $errors[] = 'Option text is required.';
    }

    if (empty($errors)) {
        $ok = true;
        if ($editId > 0) {
            $ok = updateCustomOption($editId, $value, $sortOrder);
        } else {
            $ok = addCustomOption($postType, $value, $sortOrder);
        }
        if (!$ok) {
            $errors[] = 'Could not save — that option value may already exist in this list.';
        } else {
            redirect('admin/manage-options?type=' . urlencode($postType));
        }
    }
    $type = $postType;
}

// --------- Load the option being edited (if any) so the form can pre-fill ---------
$editingId = isset($_GET['edit']) ? $_GET['edit'] : null; // 'new', a numeric id, or null
$editingOption = null;
if ($editingId !== null && $editingId !== 'new') {
    $editingOption = getCustomOptionById((int)$editingId);
}
$showForm = ($editingId !== null);

$rows = getCustomOptionRows($type);

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head" style="flex-wrap:wrap; gap:10px;">
    <h3>Select Options — <?= sanitize($typeMap[$type]) ?></h3>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <?php foreach ($typeMap as $tKey => $tLabel): ?>
        <a href="<?= SITE_URL ?>/admin/manage-options?type=<?= urlencode($tKey) ?>" class="btn btn-sm <?= $tKey === $type ? 'btn-primary' : 'btn-ghost' ?>"><?= sanitize($tLabel) ?></a>
      <?php endforeach; ?>
      <a href="<?= SITE_URL ?>/admin/manage-options?type=<?= urlencode($type) ?>&edit=new" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add Option</a>
    </div>
  </div>

  <p class="muted-text" style="margin:-4px 0 16px;">These options power the "<?= sanitize($typeMap[$type]) ?>" dropdown on the Post Ad / Edit Ad forms. Your current selectable list was auto-created below from the site's existing options — add, edit, hide or delete as needed.</p>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($showForm): ?>
    <div class="admin-panel" style="margin-bottom:20px; border:1.5px solid rgba(122,31,42,.12);">
      <div class="admin-panel-head">
        <h3><?= $editingOption ? 'Edit Option' : 'Add New Option' ?></h3>
        <a href="<?= SITE_URL ?>/admin/manage-options?type=<?= urlencode($type) ?>" class="btn btn-ghost btn-sm"><i class="fa-solid fa-xmark"></i> Cancel</a>
      </div>
      <form method="post" class="form-grid" style="display:grid; gap:14px; grid-template-columns:2fr 1fr;">
        <input type="hidden" name="id" value="<?= (int)($editingOption['id'] ?? 0) ?>">
        <input type="hidden" name="option_type" value="<?= sanitize($type) ?>">
        <div class="field field-wide">
          <label>Option Text <span class="req">*</span></label>
          <input type="text" name="option_value" required maxlength="150" value="<?= sanitize($editingOption['option_value'] ?? '') ?>" placeholder="e.g. Aviation & Aeronautical Studies">
        </div>
        <div class="field">
          <label>Display Order</label>
          <input type="number" name="sort_order" value="<?= (int)($editingOption['sort_order'] ?? 0) ?>" placeholder="0">
        </div>
        <div class="field field-wide">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editingOption ? 'Save Changes' : 'Add Option' ?></button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Order</th><th>Option Text</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
        <tr><td colspan="4" style="text-align:center; color:var(--ink-soft);">No options yet. Click "Add Option" to create the first one.</td></tr>
        <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['sort_order'] ?></td>
          <td><?= sanitize($r['option_value']) ?></td>
          <td><span class="status-badge status-<?= $r['is_active'] ? 'approved' : 'rejected' ?>"><?= $r['is_active'] ? 'Shown' : 'Hidden' ?></span></td>
          <td class="admin-actions">
            <a href="<?= SITE_URL ?>/admin/manage-options?type=<?= urlencode($type) ?>&edit=<?= (int)$r['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
            <a href="?type=<?= urlencode($type) ?>&action=toggle&id=<?= (int)$r['id'] ?>" title="<?= $r['is_active'] ? 'Hide from forms' : 'Show on forms' ?>" class="text-orange"><i class="fa-solid fa-eye<?= $r['is_active'] ? '-slash' : '' ?>"></i></a>
            <a href="?type=<?= urlencode($type) ?>&action=delete&id=<?= (int)$r['id'] ?>" title="Delete" class="text-red" onclick="return confirm('Delete this option permanently?');"><i class="fa-solid fa-trash"></i></a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
