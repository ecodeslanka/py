<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();

$conn = db();
ensureSuccessStoriesTable();
$pageTitle = "Success Stories";
$active = 'success-stories';
$errors = [];

// --------- Handle delete / toggle-active (simple GET actions) ---------
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM success_stories WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    } elseif ($action === 'toggle') {
        $stmt = $conn->prepare("UPDATE success_stories SET is_active = 1 - is_active WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }

    redirect('admin/success-stories');
}

// --------- Handle add / edit submit ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $coupleNames  = trim($_POST['couple_names'] ?? '');
    $subtitle     = trim($_POST['subtitle'] ?? '');
    $quote        = trim($_POST['quote'] ?? '');
    $initials     = trim($_POST['initials'] ?? '');
    $sortOrder    = (int)($_POST['sort_order'] ?? 0);
    $isActive     = isset($_POST['is_active']) ? 1 : 0;

    if ($coupleNames === '') {
        $errors[] = 'Couple / Person Name(s) is required.';
    }
    if ($quote === '') {
        $errors[] = 'The story / quote is required.';
    }
    // Auto-derive initials (e.g. "Kasun & Tharushi" -> "K&T") if left blank.
    if ($initials === '' && $coupleNames !== '') {
        $parts = preg_split('/\s*&\s*|\s+and\s+/i', $coupleNames);
        $letters = array_map(function ($p) {
            $p = trim($p);
            return $p !== '' ? mb_substr($p, 0, 1) : '';
        }, $parts);
        $initials = implode('&', array_filter($letters));
        $initials = mb_substr($initials, 0, 10);
    }

    if (empty($errors)) {
        if ($editId > 0) {
            $stmt = $conn->prepare(
                "UPDATE success_stories SET couple_names=?, subtitle=?, quote=?, initials=?, sort_order=?, is_active=? WHERE id=?"
            );
            $stmt->bind_param('ssssiii', $coupleNames, $subtitle, $quote, $initials, $sortOrder, $isActive, $editId);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order, is_active) VALUES (?,?,?,?,?,?)"
            );
            $stmt->bind_param('ssssii', $coupleNames, $subtitle, $quote, $initials, $sortOrder, $isActive);
            $stmt->execute();
        }
        redirect('admin/success-stories');
    }
}

// --------- Load the story being edited (if any) so the form can pre-fill ---------
$editingId = isset($_GET['edit']) ? $_GET['edit'] : null; // 'new', a numeric id, or null
$editingStory = null;
if ($editingId !== null && $editingId !== 'new') {
    $editingStory = getSuccessStoryById((int)$editingId);
}
$showForm = ($editingId !== null);

$stories = getSuccessStories(false); // all, including inactive, for the admin list

include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3>Families who found their match — Homepage Success Stories</h3>
    <a href="<?= SITE_URL ?>/admin/success-stories?edit=new" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add Story</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($showForm): ?>
    <div class="admin-panel" style="margin-bottom:20px; border:1.5px solid rgba(122,31,42,.12);">
      <div class="admin-panel-head">
        <h3><?= $editingStory ? 'Edit Story' : 'Add New Story' ?></h3>
        <a href="<?= SITE_URL ?>/admin/success-stories" class="btn btn-ghost btn-sm"><i class="fa-solid fa-xmark"></i> Cancel</a>
      </div>
      <form method="post" class="form-grid" style="display:grid; gap:14px; grid-template-columns:1fr 1fr;">
        <input type="hidden" name="id" value="<?= (int)($editingStory['id'] ?? 0) ?>">
        <div class="field">
          <label>Couple / Person Name(s) <span class="req">*</span></label>
          <input type="text" name="couple_names" required value="<?= sanitize($editingStory['couple_names'] ?? '') ?>" placeholder="e.g. Kasun &amp; Tharushi">
        </div>
        <div class="field">
          <label>Subtitle (Optional)</label>
          <input type="text" name="subtitle" value="<?= sanitize($editingStory['subtitle'] ?? '') ?>" placeholder="e.g. Married 2026 / Mother of the bride">
        </div>
        <div class="field field-wide">
          <label>Story / Quote <span class="req">*</span></label>
          <textarea name="quote" rows="3" required placeholder="What the family said about finding their match..."><?= sanitize($editingStory['quote'] ?? '') ?></textarea>
        </div>
        <div class="field">
          <label>Initials (Optional — auto-generated if blank)</label>
          <input type="text" name="initials" maxlength="10" value="<?= sanitize($editingStory['initials'] ?? '') ?>" placeholder="e.g. K&amp;T">
        </div>
        <div class="field">
          <label>Display Order</label>
          <input type="number" name="sort_order" value="<?= (int)($editingStory['sort_order'] ?? 0) ?>" placeholder="0">
        </div>
        <div class="field field-wide">
          <label class="checkbox-inline">
            <input type="checkbox" name="is_active" value="1" <?= (!isset($editingStory['is_active']) || $editingStory['is_active']) ? 'checked' : '' ?>>
            Show on homepage
          </label>
        </div>
        <div class="field field-wide">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editingStory ? 'Save Changes' : 'Add Story' ?></button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Order</th><th>Couple / Person</th><th>Subtitle</th><th>Quote</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($stories)): ?>
        <tr><td colspan="6" style="text-align:center; color:var(--ink-soft);">No success stories yet. Click "Add Story" to create the first one.</td></tr>
        <?php else: foreach ($stories as $s): ?>
        <tr>
          <td><?= (int)$s['sort_order'] ?></td>
          <td><?= sanitize($s['couple_names']) ?> <span class="muted-text">(<?= sanitize($s['initials']) ?>)</span></td>
          <td><?= sanitize($s['subtitle']) ?: '—' ?></td>
          <td style="max-width:340px;"><?= sanitize(mb_strimwidth($s['quote'], 0, 90, '…')) ?></td>
          <td><span class="status-badge status-<?= $s['is_active'] ? 'approved' : 'rejected' ?>"><?= $s['is_active'] ? 'Shown' : 'Hidden' ?></span></td>
          <td class="admin-actions">
            <a href="<?= SITE_URL ?>/admin/success-stories?edit=<?= (int)$s['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
            <a href="?action=toggle&id=<?= (int)$s['id'] ?>" title="<?= $s['is_active'] ? 'Hide from homepage' : 'Show on homepage' ?>" class="text-orange"><i class="fa-solid fa-eye<?= $s['is_active'] ? '-slash' : '' ?>"></i></a>
            <a href="?action=delete&id=<?= (int)$s['id'] ?>" title="Delete" class="text-red" onclick="return confirm('Delete this success story permanently?');"><i class="fa-solid fa-trash"></i></a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
