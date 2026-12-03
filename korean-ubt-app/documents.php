<?php
require_once 'config.php';

$user_id = getCurrentUser();
$conn    = getDBConnection();

// ============================================================
// Storage setup
// ============================================================
define('DOCS_UPLOAD_DIR', UPLOAD_DIR . 'documents/');
if (!file_exists(DOCS_UPLOAD_DIR)) {
    mkdir(DOCS_UPLOAD_DIR, 0777, true);
}

// Make sure the table exists
$conn->query("CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ============================================================
// AJAX: toggle active — must be FIRST, before ANY output
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'toggle_active'
) {
    header('Content-Type: application/json; charset=utf-8');

    $doc_id   = (int)($_POST['document_id'] ?? 0);
    $is_active = (int)($_POST['is_active'] ?? 0);

    if ($doc_id > 0) {
        $stmt = $conn->prepare("UPDATE documents SET is_active = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $is_active, $doc_id, $user_id);
        $ok = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => (bool)$ok]);
    } else {
        echo json_encode(['success' => false, 'error' => 'invalid id']);
    }

    $conn->close();
    exit;
}

// ============================================================
// Helper: validate & move an uploaded PDF
// ============================================================
function handlePdfUpload($file) {
    $response = ['success' => false, 'message' => '', 'filename' => '', 'original' => '', 'size' => 0];

    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $response['message'] = 'No file uploaded';
        return $response;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $response['message'] = 'File upload error (code ' . $file['error'] . ')';
        return $response;
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        $response['message'] = 'File is too large. Maximum size is ' . round(MAX_FILE_SIZE / 1048576, 1) . 'MB';
        return $response;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        $response['message'] = 'Only PDF files are allowed';
        return $response;
    }

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if ($mimeType !== 'application/pdf') {
        $response['message'] = 'The uploaded file is not a valid PDF';
        return $response;
    }

    $newFilename = uniqid('doc_', true) . '.pdf';
    $targetFile  = DOCS_UPLOAD_DIR . $newFilename;

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        $response['success']  = true;
        $response['message']  = 'Uploaded successfully';
        $response['filename'] = $newFilename;
        $response['original'] = $file['name'];
        $response['size']     = $file['size'];
    } else {
        $response['message'] = 'Failed to save the uploaded file';
    }

    return $response;
}

function formatFileSize($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

// ============================================================
// Normal page — include header only after AJAX check
// ============================================================
$page_title = "Documents";
include 'header.php';

$success_message = '';
$error_message   = '';

// ── Add ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['document_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error_message = 'Document name is required.';
    } else {
        $upload = handlePdfUpload($_FILES['document_file'] ?? null);
        if (!$upload['success']) {
            $error_message = $upload['message'];
        } else {
            $stmt = $conn->prepare("INSERT INTO documents (document_name, description, file_name, original_name, file_size, user_id, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->bind_param("ssssii", $name, $desc, $upload['filename'], $upload['original'], $upload['size'], $user_id);
            if ($stmt->execute()) {
                $success_message = 'Document uploaded successfully!';
            } else {
                $error_message = 'Error saving document.';
            }
            $stmt->close();
        }
    }
}

// ── Update ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $doc_id = (int)($_POST['document_id'] ?? 0);
    $name   = trim($_POST['document_name'] ?? '');
    $desc   = trim($_POST['description'] ?? '');

    if ($doc_id > 0 && $name !== '') {
        // If a new file was provided, replace it
        if (!empty($_FILES['document_file']['name'])) {
            $upload = handlePdfUpload($_FILES['document_file']);
            if (!$upload['success']) {
                $error_message = $upload['message'];
            } else {
                $old = $conn->prepare("SELECT file_name FROM documents WHERE id = ? AND user_id = ?");
                $old->bind_param("ii", $doc_id, $user_id);
                $old->execute();
                $old_row = $old->get_result()->fetch_assoc();
                $old->close();

                $stmt = $conn->prepare("UPDATE documents SET document_name=?, description=?, file_name=?, original_name=?, file_size=?, updated_at=NOW() WHERE id=? AND user_id=?");
                $stmt->bind_param("ssssiii", $name, $desc, $upload['filename'], $upload['original'], $upload['size'], $doc_id, $user_id);
                if ($stmt->execute()) {
                    $success_message = 'Document updated successfully!';
                    if ($old_row && !empty($old_row['file_name']) && file_exists(DOCS_UPLOAD_DIR . $old_row['file_name'])) {
                        unlink(DOCS_UPLOAD_DIR . $old_row['file_name']);
                    }
                } else {
                    $error_message = 'Error updating document.';
                }
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare("UPDATE documents SET document_name=?, description=?, updated_at=NOW() WHERE id=? AND user_id=?");
            $stmt->bind_param("ssii", $name, $desc, $doc_id, $user_id);
            if ($stmt->execute()) {
                $success_message = 'Document updated successfully!';
            } else {
                $error_message = 'Error updating document.';
            }
            $stmt->close();
        }
    } else {
        $error_message = 'Document name is required.';
    }
}

// ── Delete ──────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $doc_id = (int)$_GET['delete'];

    $find = $conn->prepare("SELECT file_name FROM documents WHERE id=? AND user_id=?");
    $find->bind_param("ii", $doc_id, $user_id);
    $find->execute();
    $row = $find->get_result()->fetch_assoc();
    $find->close();

    $stmt = $conn->prepare("DELETE FROM documents WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $doc_id, $user_id);
    if ($stmt->execute()) {
        if ($row && !empty($row['file_name']) && file_exists(DOCS_UPLOAD_DIR . $row['file_name'])) {
            unlink(DOCS_UPLOAD_DIR . $row['file_name']);
        }
        $success_message = 'Document deleted successfully!';
    } else {
        $error_message = 'Error deleting document.';
    }
    $stmt->close();
}

// ── Fetch all documents ─────────────────────────────────────
$ds = $conn->prepare("SELECT * FROM documents WHERE user_id=? ORDER BY created_at DESC");
$ds->bind_param("i", $user_id);
$ds->execute();
$documents = $ds->get_result()->fetch_all(MYSQLI_ASSOC);
$ds->close();
?>

<main class="main-content">
<div class="container">

    <div class="dashboard-header">
        <div>
            <h1>Documents</h1>
            <p>Upload and manage PDF documents</p>
        </div>
        <button class="btn btn-primary" id="addDocumentBtn">
            <i class="fas fa-plus"></i> Upload New Document
        </button>
    </div>

    <?php if (!empty($success_message)): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="filter-section">
        <div class="filter-stats">
            <span id="visibleCount"><?php echo count($documents); ?></span> document<?php echo count($documents) !== 1 ? 's' : ''; ?>
        </div>
    </div>

    <div class="documents-grid">
        <?php if (empty($documents)): ?>
        <div class="empty-state">
            <i class="fas fa-file-pdf"></i>
            <h3>No Documents Yet</h3>
            <p>Upload your first PDF document to get started</p>
            <button class="btn btn-primary" id="emptyAddBtn"><i class="fas fa-plus"></i> Upload Document</button>
        </div>
        <?php else: ?>
        <?php foreach ($documents as $doc):
            $active    = (int)$doc['is_active'];
            $safe_name = htmlspecialchars($doc['document_name']);
            $safe_desc = htmlspecialchars($doc['description'] ?? '');
            $file_url  = 'uploads/documents/' . rawurlencode($doc['file_name']);
            $js_data   = htmlspecialchars(json_encode([
                'id'   => $doc['id'],
                'name' => $doc['document_name'],
                'desc' => $doc['description'] ?? ''
            ]), ENT_QUOTES);
        ?>
        <div class="document-card <?php echo $active ? 'is-active' : 'is-inactive'; ?>" data-status="<?php echo $active ? 'active' : 'inactive'; ?>">
            <div class="document-icon"><i class="fas fa-file-pdf"></i></div>
            <div class="document-content">
                <h3><?php echo $safe_name; ?></h3>
                <?php if (!empty($doc['description'])): ?>
                <p class="document-description"><?php echo htmlspecialchars(mb_substr($doc['description'], 0, 120)) . (mb_strlen($doc['description']) > 120 ? '…' : ''); ?></p>
                <?php endif; ?>

                <div class="document-meta">
                    <span><i class="fas fa-hdd"></i> <?php echo formatFileSize((int)$doc['file_size']); ?></span>
                    <span><i class="fas fa-calendar"></i> <?php echo formatDate($doc['created_at']); ?></span>
                </div>

                <div class="toggle-row">
                    <span class="toggle-label">Status</span>
                    <label class="toggle-switch">
                        <input type="checkbox" class="active-toggle" data-id="<?php echo $doc['id']; ?>" <?php echo $active ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                    <span class="toggle-text"><?php echo $active ? 'Active' : 'Inactive'; ?></span>
                </div>

                <div class="document-actions">
                    <a href="<?php echo $file_url; ?>" target="_blank" rel="noopener" class="btn-action btn-view">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="<?php echo $file_url; ?>" download="<?php echo htmlspecialchars($doc['original_name']); ?>" class="btn-action btn-download">
                        <i class="fas fa-download"></i> Download
                    </a>
                    <button type="button" class="btn-action btn-edit" data-doc="<?php echo $js_data; ?>">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn-action btn-delete" data-id="<?php echo $doc['id']; ?>" data-name="<?php echo $safe_name; ?>">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div><!-- .container -->
</main>

<!-- Modal — placed OUTSIDE main, at body level -->
<div id="documentModal" class="doc-modal-overlay" aria-hidden="true">
    <div class="doc-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalHeading">
        <div class="doc-modal-header">
            <h2 id="modalHeading"><i class="fas fa-file-pdf"></i> <span id="modalTitle">Upload New Document</span></h2>
            <button type="button" id="modalCloseBtn" class="doc-close-btn" aria-label="Close">&times;</button>
        </div>
        <form id="documentForm" method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action"      id="formAction" value="add">
            <input type="hidden" name="document_id" id="formDocId"  value="">

            <div class="form-group">
                <label for="formName">Document Name *</label>
                <input type="text" id="formName" name="document_name" required placeholder="Enter document name" maxlength="255" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="formDesc">Description</label>
                <textarea id="formDesc" name="description" rows="3" placeholder="Optional description…"></textarea>
            </div>
            <div class="form-group">
                <label for="formFile">PDF File <span id="fileRequiredMark">*</span></label>
                <input type="file" id="formFile" name="document_file" accept="application/pdf,.pdf">
                <small id="fileHint"><i class="fas fa-info-circle"></i> PDF only, max <?php echo round(MAX_FILE_SIZE / 1048576, 0); ?>MB</small>
            </div>

            <div class="doc-modal-footer">
                <button type="button" id="modalCancelBtn" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <span id="submitBtnText">Upload Document</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.dashboard-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem; }

.filter-section { background:var(--white); padding:1rem 1.25rem; border-radius:10px; box-shadow:var(--shadow-sm); margin-bottom:1.5rem; display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap; }
.filter-stats   { font-size:.85rem; color:var(--gray); font-weight:500; }

.documents-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:1.5rem; }

.document-card { background:var(--white); border-radius:14px; overflow:hidden; box-shadow:var(--shadow-sm); transition:transform .2s,box-shadow .2s,opacity .2s; display:flex; flex-direction:column; padding:0; }
.document-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
.document-card.is-inactive { opacity:.55; }

.document-icon { display:flex; align-items:center; justify-content:center; height:110px; background:linear-gradient(135deg,#fee2e2 0%,#fecaca 100%); color:#dc2626; font-size:3rem; }

.document-content { padding:1.1rem 1.2rem 1.2rem; flex:1; display:flex; flex-direction:column; gap:.5rem; }
.document-content h3 { font-size:1.05rem; color:var(--dark); line-height:1.4; margin:0; word-break:break-word; }
.document-description { color:var(--gray); font-size:.875rem; line-height:1.55; flex:1; margin:0; }
.document-meta { font-size:.82rem; color:var(--gray); display:flex; gap:1rem; padding:.55rem 0; border-top:1px solid var(--gray-light); border-bottom:1px solid var(--gray-light); flex-wrap:wrap; }
.document-meta i { color:var(--primary-color); }

.toggle-row   { display:flex; align-items:center; gap:.6rem; }
.toggle-label { font-size:.82rem; font-weight:600; color:var(--dark); }
.toggle-text  { font-size:.82rem; color:var(--gray); min-width:52px; }
.toggle-switch { position:relative; display:inline-block; width:42px; height:24px; flex-shrink:0; cursor:pointer; }
.toggle-switch input { opacity:0; width:0; height:0; position:absolute; }
.slider { position:absolute; inset:0; background:#d1d5db; border-radius:999px; transition:background .22s; }
.slider::before { content:''; position:absolute; width:18px; height:18px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:transform .22s; box-shadow:0 1px 3px rgba(0,0,0,.25); }
.toggle-switch input:checked + .slider { background:#10b981; }
.toggle-switch input:checked + .slider::before { transform:translateX(18px); }
.toggle-switch input:disabled + .slider { opacity:.5; cursor:wait; }

.document-actions { display:flex; gap:.4rem; margin-top:.2rem; flex-wrap:wrap; }
.btn-action { flex:1; padding:.55rem .6rem; border:none; border-radius:7px; font-size:.82rem; font-weight:600; cursor:pointer; transition:background .15s,transform .1s; display:inline-flex; align-items:center; justify-content:center; gap:.35rem; text-decoration:none; white-space:nowrap; min-width:0; }
.btn-action:active { transform:scale(.97); }
.btn-view     { background:var(--primary-color); color:#fff; }
.btn-view:hover     { background:#4f46e5; }
.btn-download { background:#0ea5e9; color:#fff; }
.btn-download:hover { background:#0284c7; }
.btn-edit     { background:#10b981; color:#fff; flex:0 0 auto; padding:.55rem .8rem; }
.btn-edit:hover     { background:#059669; }
.btn-delete   { background:#ef4444; color:#fff; flex:0 0 auto; padding:.55rem .8rem; }
.btn-delete:hover   { background:#dc2626; }

.alert { padding:.9rem 1.2rem; border-radius:8px; margin-bottom:1.5rem; display:flex; align-items:center; gap:.7rem; font-weight:500; }
.alert-success { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
.alert-danger  { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }

.empty-state { grid-column:1/-1; text-align:center; padding:4rem 2rem; }
.empty-state i { font-size:4.5rem; color:var(--gray-light); margin-bottom:1rem; display:block; }
.empty-state h3 { font-size:1.4rem; color:var(--dark); margin-bottom:.5rem; }
.empty-state p  { color:var(--gray); margin-bottom:1.8rem; }

.doc-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(0,0,0,.55);
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.doc-modal-overlay.open { display: flex !important; }
.doc-modal-box {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(0,0,0,.3);
    animation: docSlideUp .2s ease;
    position: relative;
}
@keyframes docSlideUp { from { transform:translateY(20px); opacity:0; } to { transform:translateY(0); opacity:1; } }
.doc-modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid #e5e7eb; }
.doc-modal-header h2 { margin:0; font-size:1.15rem; display:flex; align-items:center; gap:.6rem; }
.doc-close-btn { background:none; border:none; font-size:1.75rem; line-height:1; cursor:pointer; color:#6b7280; padding:.1rem .3rem; border-radius:4px; }
.doc-close-btn:hover { color:#111; background:#f3f4f6; }
#documentForm { padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:1rem; }
.form-group { display:flex; flex-direction:column; gap:.4rem; }
.form-group label { font-weight:600; font-size:.9rem; color:var(--dark,#111); }
.form-group input,
.form-group textarea { width:100%; padding:.65rem .9rem; border:1px solid #d1d5db; border-radius:8px; font-size:.95rem; box-sizing:border-box; transition:border-color .2s; font-family:inherit; }
.form-group input[type="file"] { padding:.5rem; }
.form-group input:focus,
.form-group textarea:focus { outline:none; border-color:var(--primary-color,#6366f1); box-shadow:0 0 0 3px rgba(99,102,241,.12); }
.form-group small { font-size:.82rem; color:#6b7280; }
.doc-modal-footer { display:flex; justify-content:flex-end; gap:.75rem; padding-top:.5rem; }
.btn { padding:.65rem 1.2rem; border:none; border-radius:8px; font-size:.9rem; font-weight:600; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:.4rem; }
.btn-primary   { background:var(--primary-color,#6366f1); color:#fff; }
.btn-primary:hover { background:#4f46e5; }
.btn-secondary { background:#e5e7eb; color:#111; }
.btn-secondary:hover { background:#d1d5db; }

@media (max-width:600px) {
    .documents-grid { grid-template-columns:1fr; }
    .filter-section  { flex-direction:column; align-items:stretch; }
    .document-actions { flex-wrap:wrap; }
    .doc-modal-box { max-height:95vh; }
    .form-group input,
    .form-group textarea { font-size:16px; }
}
</style>

<script>
(function () {

    var overlay    = document.getElementById('documentModal');
    var form       = document.getElementById('documentForm');
    var titleSpan  = document.getElementById('modalTitle');
    var submitTxt  = document.getElementById('submitBtnText');
    var closeBtn   = document.getElementById('modalCloseBtn');
    var cancelBtn  = document.getElementById('modalCancelBtn');
    var fileInput  = document.getElementById('formFile');
    var fileMark   = document.getElementById('fileRequiredMark');
    var fileHint   = document.getElementById('fileHint');

    function openModal(data) {
        form.reset();
        if (data) {
            titleSpan.textContent = 'Edit Document';
            document.getElementById('formAction').value = 'update';
            document.getElementById('formDocId').value  = data.id;
            document.getElementById('formName').value   = data.name;
            document.getElementById('formDesc').value   = data.desc || '';
            submitTxt.textContent = 'Update Document';
            fileMark.style.display = 'none';
            fileHint.innerHTML = '<i class="fas fa-info-circle"></i> Leave empty to keep the current file';
        } else {
            titleSpan.textContent = 'Upload New Document';
            document.getElementById('formAction').value = 'add';
            document.getElementById('formDocId').value  = '';
            submitTxt.textContent = 'Upload Document';
            fileMark.style.display = '';
            fileInput.setAttribute('required', 'required');
            fileHint.innerHTML = '<i class="fas fa-info-circle"></i> PDF only, max <?php echo round(MAX_FILE_SIZE / 1048576, 0); ?>MB';
        }
        if (data) fileInput.removeAttribute('required');
        overlay.setAttribute('aria-hidden', 'false');
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        setTimeout(function () { document.getElementById('formName').focus(); }, 60);
    }

    function closeModal() {
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        form.reset();
    }

    closeBtn.addEventListener('click',  closeModal);
    cancelBtn.addEventListener('click', closeModal);

    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('open')) closeModal();
    });

    document.getElementById('addDocumentBtn').addEventListener('click', function () {
        openModal(null);
    });

    var emptyBtn = document.getElementById('emptyAddBtn');
    if (emptyBtn) emptyBtn.addEventListener('click', function () { openModal(null); });

    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                var data = JSON.parse(this.getAttribute('data-doc'));
                openModal(data);
            } catch (e) {
                console.error('Edit parse error', e);
            }
        });
    });

    document.querySelectorAll('.btn-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id   = this.dataset.id;
            var name = this.dataset.name;
            if (confirm('Delete "' + name + '"? This will remove the file permanently.')) {
                window.location.href = window.location.pathname + '?delete=' + id;
            }
        });
    });

    document.querySelectorAll('.active-toggle').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var checkbox = this;
            var card     = checkbox.closest('.document-card');
            var id       = checkbox.dataset.id;
            var active   = checkbox.checked ? 1 : 0;
            var textEl   = card.querySelector('.toggle-text');

            checkbox.disabled = true;

            var fd = new FormData();
            fd.append('action',      'toggle_active');
            fd.append('document_id', id);
            fd.append('is_active',   active);

            fetch(window.location.pathname, { method: 'POST', body: fd })
                .then(function (res) { return res.text(); })
                .then(function (text) {
                    var json;
                    try { json = JSON.parse(text); }
                    catch (e) {
                        console.error('Toggle: server returned non-JSON:', text.substring(0, 300));
                        throw new Error('non-JSON response');
                    }

                    if (json.success) {
                        card.classList.remove('is-active', 'is-inactive');
                        card.classList.add(active ? 'is-active' : 'is-inactive');
                        card.dataset.status = active ? 'active' : 'inactive';
                        if (textEl) textEl.textContent = active ? 'Active' : 'Inactive';
                    } else {
                        checkbox.checked = !checkbox.checked;
                        alert('Could not save. Please try again.');
                    }
                })
                .catch(function (err) {
                    console.error('Toggle fetch error:', err);
                    checkbox.checked = !checkbox.checked;
                    alert('Save failed. Check console for details.');
                })
                .finally(function () {
                    checkbox.disabled = false;
                });
        });
    });

    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity    = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 4000);
    });

})();
</script>

<?php
$conn->close();
include 'footer.php';
?>
