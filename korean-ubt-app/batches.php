<?php
$page_title = "Batches";
require_once 'config.php';
require_once 'batch_helper.php';
requireLogin(); // admin only — actions below run before header.php

$conn = getDBConnection();
ensureBatchSchema($conn);

$success_message = '';
$error_message   = '';

// ── Actions ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id     = (int)($_POST['batch_id'] ?? 0);
    $name   = trim($_POST['batch_name'] ?? '');
    $desc   = trim($_POST['description'] ?? '');

    if ($action === 'add') {
        if ($name === '') {
            $error_message = 'Batch name is required.';
        } else {
            $stmt = $conn->prepare("INSERT INTO batches (batch_name, description, is_active) VALUES (?, ?, 1)");
            $stmt->bind_param("ss", $name, $desc);
            if (@$stmt->execute()) $success_message = "Batch \"$name\" created.";
            else $error_message = ($conn->errno == 1062) ? "A batch named \"$name\" already exists." : 'Could not create batch.';
            $stmt->close();
        }

    } elseif ($action === 'update' && $id > 0) {
        if ($name === '') {
            $error_message = 'Batch name is required.';
        } else {
            $stmt = $conn->prepare("UPDATE batches SET batch_name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $desc, $id);
            if (@$stmt->execute()) {
                // keep students.category in sync with the new name
                $s2 = $conn->prepare("UPDATE students SET category = ? WHERE batch_id = ?");
                $s2->bind_param("si", $name, $id);
                $s2->execute();
                $s2->close();
                $success_message = 'Batch updated.';
            } else {
                $error_message = ($conn->errno == 1062) ? "A batch named \"$name\" already exists." : 'Could not update batch.';
            }
            $stmt->close();
        }

    } elseif ($action === 'toggle' && $id > 0) {
        $stmt = $conn->prepare("UPDATE batches SET is_active = 1 - is_active WHERE id = ? AND is_default = 0");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) $success_message = 'Batch status changed.';
        else $error_message = 'The default batch cannot be deactivated.';
        $stmt->close();

    } elseif ($action === 'set_default' && $id > 0) {
        if (getBatchById($conn, $id)) {
            $conn->query("UPDATE batches SET is_default = (id = $id), is_active = IF(id = $id, 1, is_active)");
            $success_message = 'Default batch changed. Students and videos without a batch will now go here.';
        }

    } elseif ($action === 'delete' && $id > 0) {
        $b = getBatchById($conn, $id);
        if (!$b) {
            $error_message = 'Batch not found.';
        } elseif ((int)$b['is_default'] === 1) {
            $error_message = 'The default batch cannot be deleted.';
        } else {
            $cnt = $conn->query("SELECT
                (SELECT COUNT(*) FROM students    WHERE batch_id = $id) +
                (SELECT COUNT(*) FROM batch_items WHERE batch_id = $id) AS n")->fetch_assoc()['n'];
            if ($cnt > 0) {
                $error_message = 'This batch still has students, papers, packages, recordings or live classes. Move them to another batch first, or deactivate it instead.';
            } else {
                $conn->query("DELETE FROM batch_items WHERE batch_id = $id");
                $conn->query("DELETE FROM batches WHERE id = $id");
                $success_message = 'Batch deleted.';
            }
        }
    }
}

// ── Data ───────────────────────────────────────────────────────
$batches = $conn->query("
    SELECT b.*,
        (SELECT COUNT(*) FROM students s WHERE s.batch_id = b.id) AS student_count,
        (SELECT COUNT(*) FROM batch_items i WHERE i.batch_id = b.id AND i.item_type = 'paper')     AS paper_count,
        (SELECT COUNT(*) FROM batch_items i WHERE i.batch_id = b.id AND i.item_type = 'package')   AS package_count,
        (SELECT COUNT(*) FROM batch_items i WHERE i.batch_id = b.id AND i.item_type = 'recording') AS recording_count,
        (SELECT COUNT(*) FROM batch_items i WHERE i.batch_id = b.id AND i.item_type = 'live')      AS live_count
    FROM batches b
    ORDER BY b.batch_name DESC")->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<main class="main-content">
<div class="container">

    <div class="dashboard-header">
        <div>
            <h1>Batches</h1>
            <p>Create batches (exam years), share a registration link for each, and assign papers, packages, videos and live classes to one or more batches.</p>
        </div>
        <button class="btn btn-primary" id="addBatchBtn"><i class="fas fa-plus"></i> New Batch</button>
    </div>

    <?php if ($success_message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="batch-grid">
        <?php foreach ($batches as $b):
            $link   = getBatchRegistrationLink($b['id']);
            $active = (int)$b['is_active'] === 1;
            $isDef  = (int)$b['is_default'] === 1;
            $js     = htmlspecialchars(json_encode(['id' => $b['id'], 'name' => $b['batch_name'], 'desc' => $b['description'] ?? '']), ENT_QUOTES);
        ?>
        <div class="batch-card <?php echo $active ? '' : 'is-inactive'; ?>">
            <div class="batch-top">
                <div>
                    <h3><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($b['batch_name']); ?></h3>
                    <?php if (!empty($b['description'])): ?>
                    <p class="batch-desc"><?php echo htmlspecialchars($b['description']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="batch-badges">
                    <?php if ($isDef): ?><span class="bbadge bbadge-default">Default</span><?php endif; ?>
                    <span class="bbadge <?php echo $active ? 'bbadge-on' : 'bbadge-off'; ?>"><?php echo $active ? 'Active' : 'Inactive'; ?></span>
                </div>
            </div>

            <div class="batch-stats">
                <a href="students_list.php?batch=<?php echo urlencode($b['batch_name']); ?>" class="bstat">
                    <strong><?php echo (int)$b['student_count']; ?></strong><span>Students</span>
                </a>
                <a href="quizzes.php" class="bstat">
                    <strong><?php echo (int)$b['paper_count']; ?></strong><span>Papers</span>
                </a>
                <a href="course_packages.php" class="bstat">
                    <strong><?php echo (int)$b['package_count']; ?></strong><span>Packages</span>
                </a>
                <a href="recordings.php?batch=<?php echo (int)$b['id']; ?>" class="bstat">
                    <strong><?php echo (int)$b['recording_count']; ?></strong><span>Recordings</span>
                </a>
                <a href="live_classes.php?batch=<?php echo (int)$b['id']; ?>" class="bstat">
                    <strong><?php echo (int)$b['live_count']; ?></strong><span>Live classes</span>
                </a>
            </div>

            <label class="link-label">Registration link</label>
            <div class="link-row">
                <input type="text" readonly value="<?php echo htmlspecialchars($link); ?>" class="link-input" onclick="this.select()">
                <button type="button" class="btn-icon copy-btn" data-link="<?php echo htmlspecialchars($link); ?>" title="Copy link"><i class="fas fa-copy"></i></button>
                <a class="btn-icon wa-btn" target="_blank" rel="noopener" title="Share on WhatsApp"
                   href="https://wa.me/?text=<?php echo urlencode('Register for batch ' . $b['batch_name'] . ': ' . $link); ?>"><i class="fab fa-whatsapp"></i></a>
            </div>
            <?php if (!$active): ?>
            <small class="muted"><i class="fas fa-info-circle"></i> Inactive batches don't accept new registrations — the link registers students into the default batch.</small>
            <?php endif; ?>

            <div class="batch-actions">
                <button type="button" class="btn-sm btn-edit" data-batch="<?php echo $js; ?>"><i class="fas fa-edit"></i> Rename</button>
                <?php if (!$isDef): ?>
                <form method="POST" class="inline">
                    <input type="hidden" name="action" value="toggle"><input type="hidden" name="batch_id" value="<?php echo $b['id']; ?>">
                    <button class="btn-sm btn-toggle"><i class="fas fa-power-off"></i> <?php echo $active ? 'Deactivate' : 'Activate'; ?></button>
                </form>
                <form method="POST" class="inline">
                    <input type="hidden" name="action" value="set_default"><input type="hidden" name="batch_id" value="<?php echo $b['id']; ?>">
                    <button class="btn-sm btn-default"><i class="fas fa-star"></i> Make default</button>
                </form>
                <form method="POST" class="inline" onsubmit="return confirm('Delete batch <?php echo htmlspecialchars(addslashes($b['batch_name']), ENT_QUOTES); ?>?');">
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="batch_id" value="<?php echo $b['id']; ?>">
                    <button class="btn-sm btn-del"><i class="fas fa-trash"></i></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</main>

<!-- Add / Edit modal -->
<div id="batchModal" class="b-modal-overlay" aria-hidden="true">
    <div class="b-modal-box" role="dialog" aria-modal="true">
        <div class="b-modal-header">
            <h2><i class="fas fa-layer-group"></i> <span id="bModalTitle">New Batch</span></h2>
            <button type="button" class="b-close" id="bClose">&times;</button>
        </div>
        <form method="POST" id="batchForm">
            <input type="hidden" name="action" id="bAction" value="add">
            <input type="hidden" name="batch_id" id="bId" value="">
            <div class="form-group">
                <label for="bName">Batch name *</label>
                <input type="text" id="bName" name="batch_name" required maxlength="100" placeholder="e.g. 2027" autocomplete="off">
                <small>Usually the exam year, e.g. 2027. You can rename it later.</small>
            </div>
            <div class="form-group">
                <label for="bDesc">Description</label>
                <input type="text" id="bDesc" name="description" maxlength="255" placeholder="Optional">
            </div>
            <div class="b-modal-footer">
                <button type="button" class="btn btn-secondary" id="bCancel">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <span id="bSubmit">Create Batch</span></button>
            </div>
        </form>
    </div>
</div>

<style>
.dashboard-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem; }
.batch-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:1.25rem; }
.batch-card { background:var(--white,#fff); border-radius:14px; box-shadow:var(--shadow-sm); padding:1.25rem; display:flex; flex-direction:column; gap:.8rem; }
.batch-card.is-inactive { opacity:.65; }
.batch-top { display:flex; justify-content:space-between; gap:.75rem; align-items:flex-start; }
.batch-top h3 { margin:0; font-size:1.25rem; color:var(--dark,#111); display:flex; gap:.5rem; align-items:center; }
.batch-top h3 i { color:var(--primary-color,#6366f1); }
.batch-desc { margin:.25rem 0 0; color:var(--gray,#6b7280); font-size:.88rem; }
.batch-badges { display:flex; gap:.35rem; flex-wrap:wrap; justify-content:flex-end; }
.bbadge { font-size:.72rem; font-weight:700; padding:.25rem .6rem; border-radius:6px; }
.bbadge-on { background:#d1fae5; color:#065f46; }
.bbadge-off { background:#e5e7eb; color:#374151; }
.bbadge-default { background:#ede9fe; color:#5b21b6; }
.batch-stats { display:grid; grid-template-columns:repeat(5,1fr); gap:.4rem; }
@media (max-width:420px) { .batch-stats { grid-template-columns:repeat(3,1fr); } }
.bstat { background:#f9fafb; border:1px solid #eef0f3; border-radius:10px; padding:.55rem .2rem; text-align:center; text-decoration:none; color:inherit; display:flex; flex-direction:column; }
.bstat:hover { border-color:var(--primary-color,#6366f1); }
.bstat strong { font-size:1.3rem; color:var(--dark,#111); }
.bstat span { font-size:.7rem; color:var(--gray,#6b7280); }
.link-label { font-size:.8rem; font-weight:600; color:var(--dark,#111); margin-bottom:-.4rem; }
.link-row { display:flex; gap:.4rem; }
.link-input { flex:1; min-width:0; padding:.55rem .7rem; border:1px solid #d1d5db; border-radius:8px; font-size:.82rem; background:#f9fafb; color:#374151; }
.btn-icon { border:none; border-radius:8px; width:40px; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; font-size:1rem; text-decoration:none; }
.copy-btn { background:var(--primary-color,#6366f1); color:#fff; }
.copy-btn.copied { background:#10b981; }
.wa-btn { background:#25d366; color:#fff; }
.muted { color:#6b7280; font-size:.78rem; }
.batch-actions { display:flex; gap:.4rem; flex-wrap:wrap; margin-top:.2rem; }
.batch-actions form.inline { display:inline; margin:0; }
.btn-sm { border:none; border-radius:7px; padding:.5rem .75rem; font-size:.82rem; font-weight:600; cursor:pointer; display:inline-flex; gap:.35rem; align-items:center; }
.btn-edit { background:#10b981; color:#fff; }
.btn-toggle { background:#f59e0b; color:#fff; }
.btn-default { background:#ede9fe; color:#5b21b6; }
.btn-del { background:#ef4444; color:#fff; }
.alert { padding:.9rem 1.2rem; border-radius:8px; margin-bottom:1.5rem; display:flex; align-items:center; gap:.7rem; font-weight:500; }
.alert-success { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
.alert-danger  { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
.b-modal-overlay { display:none; position:fixed; inset:0; z-index:99999; background:rgba(0,0,0,.55); align-items:center; justify-content:center; padding:1rem; }
.b-modal-overlay.open { display:flex !important; }
.b-modal-box { background:#fff; border-radius:14px; width:100%; max-width:460px; box-shadow:0 24px 64px rgba(0,0,0,.3); }
.b-modal-header { display:flex; justify-content:space-between; align-items:center; padding:1.1rem 1.4rem; border-bottom:1px solid #e5e7eb; }
.b-modal-header h2 { margin:0; font-size:1.1rem; display:flex; gap:.5rem; align-items:center; }
.b-close { background:none; border:none; font-size:1.7rem; cursor:pointer; color:#6b7280; }
#batchForm { padding:1.2rem 1.4rem; display:flex; flex-direction:column; gap:1rem; }
.form-group { display:flex; flex-direction:column; gap:.4rem; }
.form-group label { font-weight:600; font-size:.9rem; }
.form-group input { padding:.65rem .9rem; border:1px solid #d1d5db; border-radius:8px; font-size:.95rem; font-family:inherit; }
.form-group small { font-size:.8rem; color:#6b7280; }
.b-modal-footer { display:flex; justify-content:flex-end; gap:.6rem; }
.btn { padding:.65rem 1.2rem; border:none; border-radius:8px; font-size:.9rem; font-weight:600; cursor:pointer; display:inline-flex; gap:.4rem; align-items:center; }
.btn-primary { background:var(--primary-color,#6366f1); color:#fff; }
.btn-secondary { background:#e5e7eb; color:#111; }
@media (max-width:600px) { .batch-grid { grid-template-columns:1fr; } .form-group input { font-size:16px; } }
</style>

<script>
(function () {
    var overlay = document.getElementById('batchModal');
    function open(data) {
        document.getElementById('batchForm').reset();
        document.getElementById('bAction').value = data ? 'update' : 'add';
        document.getElementById('bId').value     = data ? data.id : '';
        document.getElementById('bName').value   = data ? data.name : '';
        document.getElementById('bDesc').value   = data ? (data.desc || '') : '';
        document.getElementById('bModalTitle').textContent = data ? 'Rename Batch' : 'New Batch';
        document.getElementById('bSubmit').textContent     = data ? 'Save' : 'Create Batch';
        overlay.classList.add('open');
        setTimeout(function () { document.getElementById('bName').focus(); }, 50);
    }
    function close() { overlay.classList.remove('open'); }
    document.getElementById('addBatchBtn').addEventListener('click', function () { open(null); });
    document.getElementById('bClose').addEventListener('click', close);
    document.getElementById('bCancel').addEventListener('click', close);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    document.querySelectorAll('.btn-edit').forEach(function (b) {
        b.addEventListener('click', function () { open(JSON.parse(this.getAttribute('data-batch'))); });
    });
    document.querySelectorAll('.copy-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            var btn = this, link = btn.getAttribute('data-link');
            function done() { btn.classList.add('copied'); btn.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(function () { btn.classList.remove('copied'); btn.innerHTML = '<i class="fas fa-copy"></i>'; }, 1500); }
            if (navigator.clipboard) navigator.clipboard.writeText(link).then(done, function () { fallback(); });
            else fallback();
            function fallback() { var i = btn.parentNode.querySelector('.link-input'); i.select(); document.execCommand('copy'); done(); }
        });
    });
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 400); }, 5000);
    });
})();
</script>

<?php
$conn->close();
include 'footer.php';
?>
