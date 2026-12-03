<?php
require_once 'config.php';
require_once 'batch_helper.php';

$user_id = getCurrentUser();
$conn    = getDBConnection();

// ============================================================
// AJAX: toggle active — must be FIRST, before ANY output
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'toggle_active'
) {
    // No output at all before this point — safe to send JSON header
    header('Content-Type: application/json; charset=utf-8');

    $recording_id = (int)($_POST['recording_id'] ?? 0);
    $is_active    = (int)($_POST['is_active']    ?? 0);

    if ($recording_id > 0) {
        // Ensure column exists
        $conn->query("ALTER TABLE recordings ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1");

        $stmt = $conn->prepare("UPDATE recordings SET is_active = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $is_active, $recording_id, $user_id);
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
// Normal page — include header only after AJAX check
// ============================================================
$page_title = "Recordings";
include 'header.php';

// Encryption helpers
function encryptYouTubeLink($url) {
    $key = 'YourSecretKey123!@#';
    $iv  = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    return base64_encode(openssl_encrypt($url, 'aes-256-cbc', $key, 0, $iv) . '::' . $iv);
}
function decryptYouTubeLink($enc) {
    $key = 'YourSecretKey123!@#';
    list($data, $iv) = explode('::', base64_decode($enc), 2);
    return openssl_decrypt($data, 'aes-256-cbc', $key, 0, $iv);
}

// Ensure column exists
$conn->query("ALTER TABLE recordings ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1");
ensureBatchSchema($conn);
$batches          = getAllBatches($conn);
$default_batch_id = getDefaultBatchId($conn);
$rec_batches      = getBatchMap($conn, 'recording');

// ── Add / Update ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add') {
        $name     = trim($_POST['recording_name'] ?? '');
        $link     = trim($_POST['youtube_link']   ?? '');
        $cat_id   = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $desc     = trim($_POST['description']    ?? '');
        $batch_ids = readBatchIdsFromPost($conn);
        $batch_id  = $batch_ids[0];

        if ($name !== '' && $link !== '') {
            $enc  = encryptYouTubeLink($link);
            $stmt = $conn->prepare("INSERT INTO recordings (recording_name, youtube_link, category_id, description, user_id, batch_id, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->bind_param("ssisii", $name, $enc, $cat_id, $desc, $user_id, $batch_id);
            if ($stmt->execute()) { setItemBatches($conn, 'recording', $stmt->insert_id, $batch_ids); $success_message = "Recording added successfully!"; }
            else                  { $error_message   = "Error adding recording."; }
            $stmt->close();
        }

    } elseif ($action === 'update') {
        $rec_id = (int)($_POST['recording_id']  ?? 0);
        $name   = trim($_POST['recording_name'] ?? '');
        $link   = trim($_POST['youtube_link']   ?? '');
        $cat_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $desc   = trim($_POST['description']    ?? '');
        $batch_ids = readBatchIdsFromPost($conn);
        $batch_id  = $batch_ids[0];

        if ($rec_id > 0 && $name !== '' && $link !== '') {
            $enc  = encryptYouTubeLink($link);
            $stmt = $conn->prepare("UPDATE recordings SET recording_name=?, youtube_link=?, category_id=?, description=?, batch_id=?, updated_at=NOW() WHERE id=? AND user_id=?");
            $stmt->bind_param("ssisiii", $name, $enc, $cat_id, $desc, $batch_id, $rec_id, $user_id);
            if ($stmt->execute()) { setItemBatches($conn, 'recording', $rec_id, $batch_ids); $success_message = "Recording updated successfully!"; }
            else                  { $error_message   = "Error updating recording."; }
            $stmt->close();
        }
    }
}

// ── Delete ──────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $rec_id = (int)$_GET['delete'];
    $stmt   = $conn->prepare("DELETE FROM recordings WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $rec_id, $user_id);
    if ($stmt->execute()) { $success_message = "Recording deleted successfully!"; }
    else                  { $error_message   = "Error deleting recording."; }
    $stmt->close();
}

// ── Categories ──────────────────────────────────────────────
$cs = $conn->prepare("SELECT id, category_name FROM recording_categories WHERE user_id=? ORDER BY category_name ASC");
$cs->bind_param("i", $user_id);
$cs->execute();
$categories = $cs->get_result()->fetch_all(MYSQLI_ASSOC);
$cs->close();

// ── Recordings ──────────────────────────────────────────────
$rs = $conn->prepare("SELECT r.*, rc.category_name, b.batch_name FROM recordings r LEFT JOIN recording_categories rc ON r.category_id=rc.id LEFT JOIN batches b ON b.id = r.batch_id WHERE r.user_id=? ORDER BY r.created_at DESC");
$rs->bind_param("i", $user_id);
$rs->execute();
$recordings = $rs->get_result()->fetch_all(MYSQLI_ASSOC);
$rs->close();
?>

<main class="main-content">
<div class="container">

    <div class="dashboard-header">
        <div>
            <h1>Recordings</h1>
            <p>Manage your video recordings and tutorials</p>
        </div>
        <button class="btn btn-primary" id="addRecordingBtn">
            <i class="fas fa-plus"></i> Add New Recording
        </button>
    </div>

    <?php if (!empty($success_message)): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="filter-section">
        <div class="filter-group">
            <label><i class="fas fa-filter"></i> Category:</label>
            <select id="categoryFilter" class="filter-select">
                <option value="all">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                <?php endforeach; ?>
                <option value="uncategorized">Uncategorized</option>
            </select>
        </div>
        <div class="filter-group">
            <label><i class="fas fa-layer-group"></i> Batch:</label>
            <select id="batchFilter" class="filter-select">
                <option value="all">All Batches</option>
                <?php $sel_batch = $_GET['batch'] ?? 'all'; foreach ($batches as $b): ?>
                <option value="<?php echo $b['id']; ?>" <?php echo ((string)$sel_batch === (string)$b['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($b['batch_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label><i class="fas fa-toggle-on"></i> Status:</label>
            <select id="statusFilter" class="filter-select">
                <option value="all">All</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div class="filter-stats">
            <span id="visibleCount"><?php echo count($recordings); ?></span> recording<?php echo count($recordings) !== 1 ? 's' : ''; ?>
        </div>
    </div>

    <!-- Grid -->
    <div class="recordings-grid">
        <?php if (empty($recordings)): ?>
        <div class="empty-state">
            <i class="fas fa-video"></i>
            <h3>No Recordings Yet</h3>
            <p>Add your first recording to get started</p>
            <button class="btn btn-primary" id="emptyAddBtn"><i class="fas fa-plus"></i> Add Recording</button>
        </div>
        <?php else: ?>
        <?php foreach ($recordings as $rec):
            $link      = decryptYouTubeLink($rec['youtube_link']);
            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $link, $m);
            $vid       = $m[1] ?? null;
            $thumb     = $vid ? "https://img.youtube.com/vi/{$vid}/mqdefault.jpg" : '';
            $active    = isset($rec['is_active']) ? (int)$rec['is_active'] : 1;
            $cat_id    = $rec['category_id'] ?? '';
            $safe_name = htmlspecialchars($rec['recording_name']);
            $safe_link = htmlspecialchars($link);
            $safe_desc = htmlspecialchars($rec['description'] ?? '');
            // JSON-encode for JS — 100% safe, no escaping issues
            $js_data   = htmlspecialchars(json_encode([
                'id'    => $rec['id'],
                'name'  => $rec['recording_name'],
                'link'  => $link,
                'catId' => $rec['category_id'],
                'desc'  => $rec['description'] ?? '',
                'batchIds' => $rec_batches[(int)$rec['id']]['ids'] ?? [$default_batch_id]
            ]), ENT_QUOTES);
        ?>
        <div class="recording-card <?php echo $active ? 'is-active' : 'is-inactive'; ?>"
             data-category="<?php echo $cat_id !== '' ? $cat_id : 'uncategorized'; ?>"
             data-status="<?php echo $active ? 'active' : 'inactive'; ?>"
             data-batches=",<?php echo implode(',', $rec_batches[(int)$rec['id']]['ids'] ?? []); ?>,">

            <div class="recording-thumbnail">
                <?php if ($thumb): ?>
                <img src="<?php echo $thumb; ?>" alt="<?php echo $safe_name; ?>" loading="lazy" decoding="async" width="320" height="180" onerror="this.src='https://via.placeholder.com/320x180?text=No+Thumbnail'">
                <?php else: ?>
                <div class="no-thumb"><i class="fas fa-video"></i></div>
                <?php endif; ?>
                <div class="play-overlay"><i class="fas fa-play-circle"></i></div>
                <?php if (!empty($rec['category_name'])): ?>
                <span class="category-badge"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($rec['category_name']); ?></span>
                <?php endif; ?>
                <span class="status-badge <?php echo $active ? 'badge-active' : 'badge-inactive'; ?>">
                    <i class="fas fa-circle"></i> <?php echo $active ? 'Active' : 'Inactive'; ?>
                </span>
            </div>

            <div class="recording-content">
                <h3><?php echo $safe_name; ?></h3>
                <?php if (!empty($rec['description'])): ?>
                <p class="recording-description"><?php echo htmlspecialchars(mb_substr($rec['description'], 0, 120)) . (mb_strlen($rec['description']) > 120 ? '…' : ''); ?></p>
                <?php endif; ?>

                <div class="recording-meta">
                    <span><i class="fas fa-calendar"></i> <?php echo formatDate($rec['created_at']); ?></span>
                    <span><?php echo renderBatchBadges($rec_batches[(int)$rec['id']]['names'] ?? []); ?></span>
                </div>

                <!-- Active toggle -->
                <div class="toggle-row">
                    <span class="toggle-label">Status</span>
                    <label class="toggle-switch">
                        <input type="checkbox" class="active-toggle" data-id="<?php echo $rec['id']; ?>" <?php echo $active ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                    <span class="toggle-text"><?php echo $active ? 'Active' : 'Inactive'; ?></span>
                </div>

                <div class="recording-actions">
                    <a href="<?php echo $safe_link; ?>" target="_blank" rel="noopener" class="btn-action btn-watch">
                        <i class="fas fa-play"></i> Watch
                    </a>
                    <button type="button" class="btn-action btn-edit" data-rec="<?php echo $js_data; ?>">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button type="button" class="btn-action btn-delete" data-id="<?php echo $rec['id']; ?>" data-name="<?php echo $safe_name; ?>">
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
<div id="recordingModal" class="rec-modal-overlay" aria-hidden="true">
    <div class="rec-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalHeading">
        <div class="rec-modal-header">
            <h2 id="modalHeading"><i class="fas fa-video"></i> <span id="modalTitle">Add New Recording</span></h2>
            <button type="button" id="modalCloseBtn" class="rec-close-btn" aria-label="Close">&times;</button>
        </div>
        <form id="recordingForm" method="POST" action="">
            <input type="hidden" name="action"       id="formAction"   value="add">
            <input type="hidden" name="recording_id" id="formRecId"    value="">

            <div class="form-group">
                <label for="formName">Recording Name *</label>
                <input type="text" id="formName" name="recording_name" required placeholder="Enter recording name" maxlength="255" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="formLink">YouTube Link *</label>
                <input type="url" id="formLink" name="youtube_link" required placeholder="https://www.youtube.com/watch?v=...">
                <small><i class="fas fa-lock"></i> Stored encrypted</small>
            </div>
            <div class="form-group">
                <?php echo renderBatchPicker($conn, [], 'batch_ids', 'recBatchPicker'); ?>
            </div>
            <div class="form-group">
                <label for="formCat">Category</label>
                <select id="formCat" name="category_id">
                    <option value="">Select category (optional)</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($categories)): ?>
                <small><i class="fas fa-info-circle"></i> No categories. <a href="recording_category.php">Create one</a></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="formDesc">Description</label>
                <textarea id="formDesc" name="description" rows="3" placeholder="Optional description…"></textarea>
            </div>

            <div class="rec-modal-footer">
                <button type="button" id="modalCancelBtn" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <span id="submitBtnText">Add Recording</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* ===== Layout ===== */
.dashboard-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem; }

/* ===== Filter ===== */
.filter-section { background:var(--white); padding:1rem 1.25rem; border-radius:10px; box-shadow:var(--shadow-sm); margin-bottom:1.5rem; display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap; }
.filter-group   { display:flex; align-items:center; gap:.6rem; }
.filter-group label { font-weight:600; color:var(--dark); font-size:.9rem; white-space:nowrap; }
.filter-select  { padding:.5rem .9rem; border:1px solid var(--gray-light); border-radius:8px; font-size:.9rem; cursor:pointer; min-width:160px; }
.filter-select:focus { outline:none; border-color:var(--primary-color); box-shadow:0 0 0 3px rgba(99,102,241,.12); }
.filter-stats   { margin-left:auto; font-size:.85rem; color:var(--gray); font-weight:500; }

/* ===== Grid ===== */
.recordings-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:1.5rem; }

/* ===== Card ===== */
.recording-card { background:var(--white); border-radius:14px; overflow:hidden; box-shadow:var(--shadow-sm); transition:transform .2s,box-shadow .2s,opacity .2s; display:flex; flex-direction:column; }
.recording-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
.recording-card.is-inactive { opacity:.55; }

/* Thumbnail */
.recording-thumbnail { position:relative; width:100%; padding-bottom:56.25%; background:#111; overflow:hidden; }
.recording-thumbnail img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.no-thumb { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#666; font-size:3rem; }
.play-overlay { position:absolute; inset:0; background:rgba(0,0,0,.3); display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity .2s; }
.recording-card:hover .play-overlay { opacity:1; }
.play-overlay i { font-size:3.5rem; color:#fff; }

/* Badges */
.category-badge { position:absolute; top:.75rem; left:.75rem; background:rgba(99,102,241,.88); color:#fff; padding:.3rem .7rem; border-radius:6px; font-size:.75rem; font-weight:600; }
.status-badge   { position:absolute; top:.75rem; right:.75rem; padding:.28rem .65rem; border-radius:6px; font-size:.72rem; font-weight:700; display:inline-flex; align-items:center; gap:.3rem; }
.status-badge i { font-size:.5rem; }
.badge-active   { background:rgba(16,185,129,.9);  color:#fff; }
.badge-inactive { background:rgba(107,114,128,.85); color:#fff; }

/* Content */
.recording-content { padding:1.1rem 1.2rem 1.2rem; flex:1; display:flex; flex-direction:column; gap:.5rem; }
.recording-content h3 { font-size:1.05rem; color:var(--dark); line-height:1.4; margin:0; }
.recording-description { color:var(--gray); font-size:.875rem; line-height:1.55; flex:1; margin:0; }
.recording-meta { font-size:.82rem; color:var(--gray); display:flex; gap:1rem; padding:.55rem 0; border-top:1px solid var(--gray-light); border-bottom:1px solid var(--gray-light); }
.recording-meta i { color:var(--primary-color); }

/* Toggle */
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

/* Actions */
.recording-actions { display:flex; gap:.45rem; margin-top:.2rem; }
.btn-action { flex:1; padding:.58rem .75rem; border:none; border-radius:7px; font-size:.855rem; font-weight:600; cursor:pointer; transition:background .15s,transform .1s; display:inline-flex; align-items:center; justify-content:center; gap:.4rem; text-decoration:none; white-space:nowrap; }
.btn-action:active { transform:scale(.97); }
.btn-watch  { background:var(--primary-color); color:#fff; }
.btn-watch:hover  { background:#4f46e5; }
.btn-edit   { background:#10b981; color:#fff; }
.btn-edit:hover   { background:#059669; }
.btn-delete { flex:0 0 auto; padding:.58rem .9rem; background:#ef4444; color:#fff; }
.btn-delete:hover { background:#dc2626; }

/* Alerts */
.alert { padding:.9rem 1.2rem; border-radius:8px; margin-bottom:1.5rem; display:flex; align-items:center; gap:.7rem; font-weight:500; }
.alert-success { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
.alert-danger  { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }

/* Empty */
.empty-state { grid-column:1/-1; text-align:center; padding:4rem 2rem; }
.empty-state i { font-size:4.5rem; color:var(--gray-light); margin-bottom:1rem; display:block; }
.empty-state h3 { font-size:1.4rem; color:var(--dark); margin-bottom:.5rem; }
.empty-state p  { color:var(--gray); margin-bottom:1.8rem; }

/* ===== MODAL ===== */
.rec-modal-overlay {
    display: none;          /* hidden by default */
    position: fixed;
    inset: 0;
    z-index: 99999;         /* highest possible */
    background: rgba(0,0,0,.55);
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.rec-modal-overlay.open {
    display: flex !important;   /* !important beats any theme rule */
}
.rec-modal-box {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(0,0,0,.3);
    animation: recSlideUp .2s ease;
    position: relative;
}
@keyframes recSlideUp { from { transform:translateY(20px); opacity:0; } to { transform:translateY(0); opacity:1; } }
.rec-modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid #e5e7eb; }
.rec-modal-header h2 { margin:0; font-size:1.15rem; display:flex; align-items:center; gap:.6rem; }
.rec-close-btn { background:none; border:none; font-size:1.75rem; line-height:1; cursor:pointer; color:#6b7280; padding:.1rem .3rem; border-radius:4px; }
.rec-close-btn:hover { color:#111; background:#f3f4f6; }
#recordingForm { padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:1rem; }
.form-group { display:flex; flex-direction:column; gap:.4rem; }
.form-group label { font-weight:600; font-size:.9rem; color:var(--dark,#111); }
.form-group input,
.form-group select,
.form-group textarea { width:100%; padding:.65rem .9rem; border:1px solid #d1d5db; border-radius:8px; font-size:.95rem; box-sizing:border-box; transition:border-color .2s; font-family:inherit; }
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { outline:none; border-color:var(--primary-color,#6366f1); box-shadow:0 0 0 3px rgba(99,102,241,.12); }
.form-group small { font-size:.82rem; color:#6b7280; }
.form-group small a { color:var(--primary-color,#6366f1); font-weight:600; text-decoration:none; }
.rec-modal-footer { display:flex; justify-content:flex-end; gap:.75rem; padding-top:.5rem; }
.btn { padding:.65rem 1.2rem; border:none; border-radius:8px; font-size:.9rem; font-weight:600; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:.4rem; }
.btn-primary   { background:var(--primary-color,#6366f1); color:#fff; }
.btn-primary:hover { background:#4f46e5; }
.btn-secondary { background:#e5e7eb; color:#111; }
.btn-secondary:hover { background:#d1d5db; }

/* Responsive */
@media (max-width:600px) {
    .recordings-grid { grid-template-columns:1fr; }
    .filter-section  { flex-direction:column; align-items:stretch; }
    .filter-select, .filter-stats { width:100%; }
    .recording-actions { flex-wrap:wrap; }
    .rec-modal-box { max-height:95vh; }
    .form-group input,
    .form-group select,
    .form-group textarea { font-size:16px; }
}
</style>

<script>
var DEFAULT_BATCH_ID = '<?php echo (int)$default_batch_id; ?>';
(function () {

    /* ── Elements ──────────────────────────────────── */
    var overlay    = document.getElementById('recordingModal');
    var form       = document.getElementById('recordingForm');
    var titleSpan  = document.getElementById('modalTitle');
    var submitTxt  = document.getElementById('submitBtnText');
    var closeBtn   = document.getElementById('modalCloseBtn');
    var cancelBtn  = document.getElementById('modalCancelBtn');

    /* ── Open / Close ──────────────────────────────── */
    function openModal(data) {
        form.reset();
        if (data) {
            titleSpan.textContent = 'Edit Recording';
            document.getElementById('formAction').value = 'update';
            document.getElementById('formRecId').value  = data.id;
            document.getElementById('formName').value   = data.name;
            document.getElementById('formLink').value   = data.link;
            document.getElementById('formCat').value    = (data.catId !== null && data.catId !== undefined) ? data.catId : '';
            document.getElementById('formDesc').value   = data.desc || '';
            setBatchPicker('recBatchPicker', data.batchIds || [DEFAULT_BATCH_ID]);
            submitTxt.textContent = 'Update Recording';
        } else {
            titleSpan.textContent = 'Add New Recording';
            document.getElementById('formAction').value = 'add';
            document.getElementById('formRecId').value  = '';
            var bf = document.getElementById('batchFilter').value;
            setBatchPicker('recBatchPicker', [(bf !== 'all') ? bf : DEFAULT_BATCH_ID]);
            submitTxt.textContent = 'Add Recording';
        }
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

    /* Buttons */
    closeBtn.addEventListener('click',  closeModal);
    cancelBtn.addEventListener('click', closeModal);

    /* Backdrop click */
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeModal();
    });

    /* Escape key */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('open')) closeModal();
    });

    /* Add button */
    document.getElementById('addRecordingBtn').addEventListener('click', function () {
        openModal(null);
    });

    /* Optional empty-state button */
    var emptyBtn = document.getElementById('emptyAddBtn');
    if (emptyBtn) emptyBtn.addEventListener('click', function () { openModal(null); });

    /* Edit buttons — use data-rec JSON attribute (no escaping nightmares) */
    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                var data = JSON.parse(this.getAttribute('data-rec'));
                openModal(data);
            } catch (e) {
                console.error('Edit parse error', e);
            }
        });
    });

    /* Delete buttons */
    document.querySelectorAll('.btn-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id   = this.dataset.id;
            var name = this.dataset.name;
            if (confirm('Delete "' + name + '"?')) {
                window.location.href = window.location.pathname + '?delete=' + id;
            }
        });
    });

    /* ── Active toggle (pure AJAX) ─────────────────── */
    document.querySelectorAll('.active-toggle').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var checkbox = this;
            var card     = checkbox.closest('.recording-card');
            var id       = checkbox.dataset.id;
            var active   = checkbox.checked ? 1 : 0;
            var textEl   = card.querySelector('.toggle-text');
            var badge    = card.querySelector('.status-badge');

            checkbox.disabled = true;

            var fd = new FormData();
            fd.append('action',       'toggle_active');
            fd.append('recording_id', id);
            fd.append('is_active',    active);

            fetch(window.location.pathname, { method: 'POST', body: fd })
                .then(function (res) {
                    // Read as text first so we can diagnose bad responses
                    return res.text();
                })
                .then(function (text) {
                    var json;
                    try { json = JSON.parse(text); }
                    catch (e) {
                        console.error('Toggle: server returned non-JSON:', text.substring(0, 300));
                        throw new Error('non-JSON response');
                    }

                    if (json.success) {
                        /* Card opacity */
                        card.classList.remove('is-active', 'is-inactive');
                        card.classList.add(active ? 'is-active' : 'is-inactive');
                        card.dataset.status = active ? 'active' : 'inactive';

                        /* Label */
                        if (textEl) textEl.textContent = active ? 'Active' : 'Inactive';

                        /* Badge */
                        if (badge) {
                            badge.className = 'status-badge ' + (active ? 'badge-active' : 'badge-inactive');
                            badge.innerHTML = '<i class="fas fa-circle"></i> ' + (active ? 'Active' : 'Inactive');
                        }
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
                    updateCount();
                });
        });
    });

    /* ── Filters ───────────────────────────────────── */
    var catFilter    = document.getElementById('categoryFilter');
    var statusFilter = document.getElementById('statusFilter');
    var batchFilter  = document.getElementById('batchFilter');
    var countEl      = document.getElementById('visibleCount');

    function applyFilters() {
        var cat    = catFilter.value;
        var status = statusFilter.value;
        var n      = 0;
        document.querySelectorAll('.recording-card').forEach(function (card) {
            var okCat =
                cat === 'all' ||
                (cat === 'uncategorized' && (card.dataset.category === 'uncategorized' || !card.dataset.category)) ||
                card.dataset.category === cat;
            var okStatus = status === 'all' || card.dataset.status === status;
            var okBatch  = batchFilter.value === 'all' || (card.dataset.batches || '').indexOf(',' + batchFilter.value + ',') !== -1;
            if (okCat && okStatus && okBatch) { card.style.display = ''; n++; }
            else                   { card.style.display = 'none'; }
        });
        if (countEl) countEl.textContent = n;
    }

    function updateCount() {
        if (!countEl) return;
        countEl.textContent = document.querySelectorAll('.recording-card:not([style*="none"])').length;
    }

    catFilter.addEventListener('change',    applyFilters);
    statusFilter.addEventListener('change', applyFilters);
    batchFilter.addEventListener('change',  applyFilters);
    applyFilters();

    /* ── Auto-hide alerts ──────────────────────────── */
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity    = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 4000);
    });

})();
</script>
<?php echo renderBatchAssets(); ?>

<?php
$conn->close();
include 'footer.php';
?>