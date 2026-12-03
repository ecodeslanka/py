<?php
$page_title = "Course Packages";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

$user_id = getCurrentUser();
$conn    = getDBConnection();

// ============================================================
// Auto-create required tables (safe if they already exist)
// ============================================================
$conn->query("CREATE TABLE IF NOT EXISTS course_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS course_package_papers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    package_id INT NOT NULL,
    paper_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_package (package_id),
    KEY idx_paper (paper_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS course_package_recordings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    package_id INT NOT NULL,
    recording_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_package (package_id),
    KEY idx_recording (recording_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

ensureBatchSchema($conn);

$success_message = '';
$error_message   = '';

// ============================================================
// Handle form submissions
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ---------- Create ----------
    if ($action === 'create') {
        $package_name = trim($_POST['package_name'] ?? '');
        $price        = isset($_POST['price']) ? (float)$_POST['price'] : 0.00;
        $description  = trim($_POST['description'] ?? '');
        $paper_ids      = isset($_POST['paper_ids'])      && is_array($_POST['paper_ids'])      ? array_filter(array_map('intval', $_POST['paper_ids']))      : [];
        $recording_ids  = isset($_POST['recording_ids'])  && is_array($_POST['recording_ids'])  ? array_filter(array_map('intval', $_POST['recording_ids'])) : [];

        if ($package_name === '') {
            echo "<script>alert('Please enter a package name'); history.back();</script>";
            exit;
        }
        if (empty($paper_ids) && empty($recording_ids)) {
            echo "<script>alert('Please select at least one paper or recording'); history.back();</script>";
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO course_packages (user_id, package_name, price, description, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("isds", $user_id, $package_name, $price, $description);

        if ($stmt->execute()) {
            $package_id = $stmt->insert_id;
            $stmt->close();

            // Batches (multi-select). Nothing ticked -> default batch 2026
            setItemBatches($conn, 'package', $package_id, readBatchIdsFromPost($conn));

            if (!empty($paper_ids)) {
                $ps = $conn->prepare("INSERT INTO course_package_papers (package_id, paper_id, created_at) VALUES (?, ?, NOW())");
                foreach ($paper_ids as $pid) {
                    $ps->bind_param("ii", $package_id, $pid);
                    $ps->execute();
                }
                $ps->close();
            }

            if (!empty($recording_ids)) {
                $rs = $conn->prepare("INSERT INTO course_package_recordings (package_id, recording_id, created_at) VALUES (?, ?, NOW())");
                foreach ($recording_ids as $rid) {
                    $rs->bind_param("ii", $package_id, $rid);
                    $rs->execute();
                }
                $rs->close();
            }

            echo "<script>alert('Course package created successfully!'); window.location.href='course_packages.php';</script>";
            exit;
        } else {
            $error_message = "Error creating package.";
            $stmt->close();
        }
    }

    // ---------- Update ----------
    elseif ($action === 'update') {
        $package_id   = (int)($_POST['package_id'] ?? 0);
        $package_name = trim($_POST['package_name'] ?? '');
        $price        = isset($_POST['price']) ? (float)$_POST['price'] : 0.00;
        $description  = trim($_POST['description'] ?? '');
        $paper_ids      = isset($_POST['paper_ids'])      && is_array($_POST['paper_ids'])      ? array_filter(array_map('intval', $_POST['paper_ids']))      : [];
        $recording_ids  = isset($_POST['recording_ids'])  && is_array($_POST['recording_ids'])  ? array_filter(array_map('intval', $_POST['recording_ids'])) : [];

        if ($package_id <= 0 || $package_name === '') {
            echo "<script>alert('Please enter a package name'); history.back();</script>";
            exit;
        }
        if (empty($paper_ids) && empty($recording_ids)) {
            echo "<script>alert('Please select at least one paper or recording'); history.back();</script>";
            exit;
        }

        $stmt = $conn->prepare("UPDATE course_packages SET package_name = ?, price = ?, description = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sdsii", $package_name, $price, $description, $package_id, $user_id);

        if ($stmt->execute()) {
            $stmt->close();

            setItemBatches($conn, 'package', $package_id, readBatchIdsFromPost($conn));

            $del1 = $conn->prepare("DELETE FROM course_package_papers WHERE package_id = ?");
            $del1->bind_param("i", $package_id);
            $del1->execute();
            $del1->close();

            $del2 = $conn->prepare("DELETE FROM course_package_recordings WHERE package_id = ?");
            $del2->bind_param("i", $package_id);
            $del2->execute();
            $del2->close();

            if (!empty($paper_ids)) {
                $ps = $conn->prepare("INSERT INTO course_package_papers (package_id, paper_id, created_at) VALUES (?, ?, NOW())");
                foreach ($paper_ids as $pid) {
                    $ps->bind_param("ii", $package_id, $pid);
                    $ps->execute();
                }
                $ps->close();
            }

            if (!empty($recording_ids)) {
                $rs = $conn->prepare("INSERT INTO course_package_recordings (package_id, recording_id, created_at) VALUES (?, ?, NOW())");
                foreach ($recording_ids as $rid) {
                    $rs->bind_param("ii", $package_id, $rid);
                    $rs->execute();
                }
                $rs->close();
            }

            echo "<script>alert('Course package updated successfully!'); window.location.href='course_packages.php';</script>";
            exit;
        } else {
            $error_message = "Error updating package.";
            $stmt->close();
        }
    }

    // ---------- Toggle active ----------
    elseif ($action === 'toggle_active') {
        $package_id = (int)($_POST['package_id'] ?? 0);
        $is_active  = (int)($_POST['is_active'] ?? 0);
        $stmt = $conn->prepare("UPDATE course_packages SET is_active = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $is_active, $package_id, $user_id);
        $stmt->execute();
        $stmt->close();
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        $conn->close();
        exit;
    }

    // ---------- Delete ----------
    elseif ($action === 'delete') {
        $package_id = (int)($_POST['package_id'] ?? 0);

        $del1 = $conn->prepare("DELETE FROM course_package_papers WHERE package_id = ?");
        $del1->bind_param("i", $package_id);
        $del1->execute();
        $del1->close();

        $del2 = $conn->prepare("DELETE FROM course_package_recordings WHERE package_id = ?");
        $del2->bind_param("i", $package_id);
        $del2->execute();
        $del2->close();

        $stmt = $conn->prepare("DELETE FROM course_packages WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $package_id, $user_id);

        if ($stmt->execute()) {
            echo "<script>alert('Course package deleted successfully!'); window.location.href='course_packages.php';</script>";
            exit;
        } else {
            $error_message = "Error deleting package.";
        }
        $stmt->close();
    }
}

// ============================================================
// Fetch data
// ============================================================

// All packages for this user, with paper/recording counts + names
$pkg_sql = "SELECT cp.*,
        (SELECT COUNT(*) FROM course_package_papers WHERE package_id = cp.id) AS paper_count,
        (SELECT COUNT(*) FROM course_package_recordings WHERE package_id = cp.id) AS recording_count,
        (SELECT GROUP_CONCAT(q.title SEPARATOR ', ')
            FROM course_package_papers cpp
            JOIN quizzes q ON cpp.paper_id = q.id
            WHERE cpp.package_id = cp.id) AS paper_names,
        (SELECT GROUP_CONCAT(r.recording_name SEPARATOR ', ')
            FROM course_package_recordings cpr
            JOIN recordings r ON cpr.recording_id = r.id
            WHERE cpr.package_id = cp.id) AS recording_names,
        (SELECT GROUP_CONCAT(paper_id SEPARATOR ',') FROM course_package_papers WHERE package_id = cp.id) AS assigned_paper_ids,
        (SELECT GROUP_CONCAT(recording_id SEPARATOR ',') FROM course_package_recordings WHERE package_id = cp.id) AS assigned_recording_ids
        FROM course_packages cp
        WHERE cp.user_id = ?
        ORDER BY cp.created_at DESC";
$stmt = $conn->prepare($pkg_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$packages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Batches per package
$package_batches = getBatchMap($conn, 'package');
foreach ($packages as &$__p) {
    $__p['batch_ids'] = $package_batches[(int)$__p['id']]['ids'] ?? [];
}
unset($__p);

// Available papers (quizzes) for this user
$paper_stmt = $conn->prepare("SELECT id, title FROM quizzes WHERE user_id = ? ORDER BY title ASC");
$paper_stmt->bind_param("i", $user_id);
$paper_stmt->execute();
$available_papers = $paper_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$paper_stmt->close();

// Available recordings for this user (with category name)
$rec_stmt = $conn->prepare("SELECT r.id, r.recording_name, rc.category_name
        FROM recordings r
        LEFT JOIN recording_categories rc ON r.category_id = rc.id
        WHERE r.user_id = ?
        ORDER BY r.recording_name ASC");
$rec_stmt->bind_param("i", $user_id);
$rec_stmt->execute();
$available_recordings = $rec_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$rec_stmt->close();

function formatPrice($price) {
    return 'Rs. ' . number_format((float)$price, 2);
}
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Course Packages</h1>
                <p>Bundle color test papers and recordings into a priced course package</p>
            </div>
            <button class="btn btn-primary" id="createPackageBtn">
                <i class="fas fa-plus"></i> Create New Package
            </button>
        </div>

        <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="package-stats-bar">
            <div class="package-stat">
                <i class="fas fa-box-open"></i>
                <div>
                    <strong><?php echo count($packages); ?></strong>
                    <span>Total Packages</span>
                </div>
            </div>
            <div class="package-stat">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong><?php echo count(array_filter($packages, fn($p) => (int)$p['is_active'] === 1)); ?></strong>
                    <span>Active</span>
                </div>
            </div>
            <div class="package-stat">
                <i class="fas fa-file-alt"></i>
                <div>
                    <strong><?php echo count($available_papers); ?></strong>
                    <span>Papers Available</span>
                </div>
            </div>
            <div class="package-stat">
                <i class="fas fa-video"></i>
                <div>
                    <strong><?php echo count($available_recordings); ?></strong>
                    <span>Recordings Available</span>
                </div>
            </div>
        </div>

        <!-- Packages Grid -->
        <div class="packages-grid">
            <?php if (empty($packages)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No Course Packages Yet</h3>
                    <p>Create your first course package by combining papers and recordings</p>
                    <button class="btn btn-primary" onclick="document.getElementById('createPackageBtn').click()">
                        <i class="fas fa-plus"></i> Create Package
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($packages as $pkg): ?>
                <div class="package-card <?php echo (int)$pkg['is_active'] === 0 ? 'is-inactive' : ''; ?>">
                    <div class="package-card-header">
                        <div>
                            <h3><?php echo htmlspecialchars($pkg['package_name']); ?></h3>
                            <span class="package-status-badge <?php echo (int)$pkg['is_active'] === 1 ? 'active' : 'inactive'; ?>">
                                <?php echo (int)$pkg['is_active'] === 1 ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        <div class="package-actions">
                            <button onclick="togglePackageMenu(<?php echo $pkg['id']; ?>)">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="package-dropdown" id="package-menu-<?php echo $pkg['id']; ?>">
                                <a href="#" onclick="editPackage(<?php echo htmlspecialchars(json_encode($pkg), ENT_QUOTES); ?>); return false;">
                                    <i class="fas fa-edit"></i> Edit Package
                                </a>
                                <a href="#" onclick="toggleActive(<?php echo $pkg['id']; ?>, <?php echo (int)$pkg['is_active'] === 1 ? 0 : 1; ?>)">
                                    <i class="fas fa-power-off"></i> <?php echo (int)$pkg['is_active'] === 1 ? 'Deactivate' : 'Activate'; ?>
                                </a>
                                <a href="#" onclick="deletePackage(<?php echo $pkg['id']; ?>)" class="text-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="package-price-tag">
                        <i class="fas fa-tag"></i> <?php echo formatPrice($pkg['price']); ?>
                    </div>
                    <div style="margin:.4rem 0;"><?php echo renderBatchBadges($package_batches[(int)$pkg['id']]['names'] ?? []); ?></div>

                    <?php if (!empty($pkg['description'])): ?>
                    <p class="package-description"><?php echo htmlspecialchars($pkg['description']); ?></p>
                    <?php endif; ?>

                    <div class="package-content-info">
                        <div class="content-block">
                            <div class="content-label">
                                <i class="fas fa-file-alt"></i>
                                <strong>Papers (<?php echo (int)$pkg['paper_count']; ?>)</strong>
                            </div>
                            <div class="content-names">
                                <?php echo $pkg['paper_names'] ? htmlspecialchars($pkg['paper_names']) : 'No papers assigned'; ?>
                            </div>
                        </div>
                        <div class="content-block">
                            <div class="content-label">
                                <i class="fas fa-video"></i>
                                <strong>Recordings (<?php echo (int)$pkg['recording_count']; ?>)</strong>
                            </div>
                            <div class="content-names">
                                <?php echo $pkg['recording_names'] ? htmlspecialchars($pkg['recording_names']) : 'No recordings assigned'; ?>
                            </div>
                        </div>
                    </div>

                    <div class="package-info">
                        <div class="info-item">
                            <i class="fas fa-calendar"></i>
                            <span>Created: <?php echo formatDate($pkg['created_at']); ?></span>
                        </div>
                    </div>

                    <div class="package-footer">
                        <button class="btn btn-sm btn-secondary" onclick='editPackage(<?php echo json_encode($pkg, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deletePackage(<?php echo $pkg['id']; ?>)">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Create/Edit Package Modal -->
<div class="modal" id="packageModal">
    <div class="modal-content package-modal-content">
        <div class="modal-header">
            <h2 id="modalTitle"><i class="fas fa-box-open"></i> Create New Course Package</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="packageForm" method="POST" action="">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="package_id" id="packageId" value="">

            <div class="form-row">
                <div class="form-group">
                    <label for="packageName">Package Name *</label>
                    <input type="text" id="packageName" name="package_name" required placeholder="e.g., Complete Color Vision Mastery Bundle">
                </div>
                <div class="form-group form-group-narrow">
                    <label for="packagePrice">Price (Rs.) *</label>
                    <input type="number" id="packagePrice" name="price" step="0.01" min="0" required placeholder="0.00">
                </div>
            </div>

            <div class="form-group">
                <label for="packageDescription">Description</label>
                <textarea id="packageDescription" name="description" rows="2" placeholder="Optional short description of this package"></textarea>
            </div>

            <div class="form-group">
                <?php echo renderBatchPicker($conn, [], 'batch_ids', 'packageBatchPicker'); ?>
            </div>

            <div class="form-row form-row-split">
                <div class="form-group">
                    <label><i class="fas fa-file-alt"></i> Select Papers (Quizzes)</label>
                    <div class="select-search">
                        <i class="fas fa-search"></i>
                        <input type="text" class="select-search-input" data-target="paperCheckboxes" placeholder="Search papers...">
                    </div>
                    <div class="item-select-container" id="paperCheckboxes">
                        <?php if (empty($available_papers)): ?>
                            <small class="text-danger">
                                <i class="fas fa-info-circle"></i> No quizzes available yet.
                            </small>
                        <?php else: ?>
                            <?php foreach ($available_papers as $paper): ?>
                                <label class="checkbox-label item-select-row">
                                    <input type="checkbox" name="paper_ids[]" value="<?php echo $paper['id']; ?>" class="paper-checkbox">
                                    <span><?php echo htmlspecialchars($paper['title']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-video"></i> Select Recordings</label>
                    <div class="select-search">
                        <i class="fas fa-search"></i>
                        <input type="text" class="select-search-input" data-target="recordingCheckboxes" placeholder="Search recordings...">
                    </div>
                    <div class="item-select-container" id="recordingCheckboxes">
                        <?php if (empty($available_recordings)): ?>
                            <small class="text-danger">
                                <i class="fas fa-info-circle"></i> No recordings available yet.
                            </small>
                        <?php else: ?>
                            <?php foreach ($available_recordings as $rec): ?>
                                <label class="checkbox-label item-select-row">
                                    <input type="checkbox" name="recording_ids[]" value="<?php echo $rec['id']; ?>" class="recording-checkbox">
                                    <span>
                                        <?php echo htmlspecialchars($rec['recording_name']); ?>
                                        <?php if (!empty($rec['category_name'])): ?>
                                            <em class="cat-tag"><?php echo htmlspecialchars($rec['category_name']); ?></em>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <small class="text-info">
                <i class="fas fa-info-circle"></i> Select at least one paper or recording for this package.
            </small>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> <span id="submitBtnText">Create Package</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form (Hidden) -->
<form id="deleteForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="package_id" id="deletePackageId">
</form>

<!-- Toggle Active Form (Hidden) -->
<form id="toggleForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="toggle_active">
    <input type="hidden" name="package_id" id="togglePackageId">
    <input type="hidden" name="is_active" id="toggleIsActive">
</form>

<style>
.package-stats-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin: 1.5rem 0;
}

.package-stat {
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.package-stat i {
    font-size: 1.5rem;
    color: var(--primary-color);
    background: #eef2ff;
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.package-stat strong {
    display: block;
    font-size: 1.4rem;
    color: var(--dark);
}

.package-stat span {
    font-size: 0.85rem;
    color: var(--gray);
}

.packages-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 1.5rem;
    margin-top: 1.5rem;
}

.package-card {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
    border-left: 5px solid var(--secondary-color);
}

.package-card.is-inactive {
    opacity: 0.65;
    border-left-color: var(--gray);
}

.package-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
}

.package-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.75rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--light);
}

.package-card-header h3 {
    font-size: 1.2rem;
    color: var(--dark);
    margin: 0 0 0.4rem 0;
}

.package-status-badge {
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.package-status-badge.active {
    background: #dcfce7;
    color: var(--success-color);
}

.package-status-badge.inactive {
    background: #f1f5f9;
    color: var(--gray);
}

.package-actions {
    position: relative;
}

.package-actions button {
    background: none;
    border: none;
    color: var(--gray);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: var(--transition);
}

.package-actions button:hover {
    background: var(--light);
    color: var(--dark);
}

.package-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--white);
    border-radius: 8px;
    box-shadow: var(--shadow-lg);
    min-width: 190px;
    display: none;
    z-index: 100;
    margin-top: 0.5rem;
}

.package-dropdown.show { display: block; }

.package-dropdown a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--dark);
    text-decoration: none;
    transition: var(--transition);
    font-size: 0.9rem;
}

.package-dropdown a:hover { background: var(--light); }
.package-dropdown a.text-danger { color: var(--danger-color); }
.package-dropdown a.text-danger:hover { background: #fee2e2; }

.package-price-tag {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: linear-gradient(135deg, #ede9fe 0%, #e0e7ff 100%);
    color: var(--secondary-color);
    font-weight: 700;
    font-size: 1.1rem;
    padding: 0.4rem 0.9rem;
    border-radius: 8px;
    margin-bottom: 0.75rem;
}

.package-description {
    color: var(--gray);
    font-size: 0.9rem;
    margin: 0 0 1rem 0;
}

.package-content-info {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.content-block {
    background: var(--light);
    padding: 0.85rem 1rem;
    border-radius: 8px;
}

.content-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--primary-color);
    font-size: 0.85rem;
    margin-bottom: 0.35rem;
}

.content-names {
    color: var(--dark);
    font-size: 0.88rem;
    line-height: 1.4;
}

.package-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.package-info .info-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.82rem;
    color: var(--gray);
}

.package-footer {
    display: flex;
    gap: 0.5rem;
    padding-top: 1rem;
    border-top: 2px solid var(--light);
}

.btn-danger {
    background: var(--danger-color);
    color: var(--white);
    border: none;
}

.btn-danger:hover { background: #dc2626; }

/* Modal form layout */
.package-modal-content {
    max-width: 980px;
    max-height: 92vh;
    overflow-y: auto;
}

.form-row {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.form-row .form-group { flex: 1; }
.form-group-narrow { max-width: 200px; }

.form-row-split {
    flex-wrap: wrap;
}

.form-row-split .form-group {
    min-width: 260px;
}

.select-search {
    position: relative;
    margin-bottom: 0.5rem;
}

.select-search i {
    position: absolute;
    left: 0.7rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
    font-size: 0.85rem;
}

.select-search-input {
    width: 100%;
    padding: 0.5rem 0.75rem 0.5rem 2rem;
    border: 1px solid var(--gray-light);
    border-radius: 6px;
    font-size: 0.85rem;
}

.item-select-container {
    max-height: 220px;
    overflow-y: auto;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    padding: 0.5rem;
    background: var(--light);
}

.item-select-row {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 0.45rem 0.5rem;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.88rem;
}

.item-select-row:hover { background: var(--white); }

.item-select-row input { margin-top: 0.2rem; }

.cat-tag {
    display: inline-block;
    margin-left: 0.4rem;
    font-style: normal;
    font-size: 0.7rem;
    color: var(--info-color);
    background: #dbeafe;
    padding: 0.05rem 0.45rem;
    border-radius: 999px;
}

@media (max-width: 640px) {
    .form-row { flex-direction: column; }
    .form-group-narrow { max-width: none; }
}
</style>

<script>
const createBtn   = document.getElementById('createPackageBtn');
const modal       = document.getElementById('packageModal');
const form        = document.getElementById('packageForm');
const modalTitle  = document.getElementById('modalTitle');
const formAction  = document.getElementById('formAction');
const packageId   = document.getElementById('packageId');
const submitBtnText = document.getElementById('submitBtnText');

createBtn.addEventListener('click', function () {
    form.reset();
    formAction.value = 'create';
    packageId.value = '';
    setBatchPicker('packageBatchPicker', ['<?php echo getDefaultBatchId($conn); ?>']);
    modalTitle.innerHTML = '<i class="fas fa-box-open"></i> Create New Course Package';
    submitBtnText.textContent = 'Create Package';
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
});

function closeModal() {
    modal.classList.remove('show');
    document.body.style.overflow = 'auto';
}

function editPackage(pkg) {
    form.reset();
    formAction.value = 'update';
    packageId.value = pkg.id;
    document.getElementById('packageName').value = pkg.package_name;
    document.getElementById('packagePrice').value = pkg.price;
    document.getElementById('packageDescription').value = pkg.description || '';

    const assignedPapers = (pkg.assigned_paper_ids || '').toString().split(',').filter(Boolean);
    const assignedRecordings = (pkg.assigned_recording_ids || '').toString().split(',').filter(Boolean);

    document.querySelectorAll('.paper-checkbox').forEach(cb => {
        cb.checked = assignedPapers.includes(cb.value);
    });
    document.querySelectorAll('.recording-checkbox').forEach(cb => {
        cb.checked = assignedRecordings.includes(cb.value);
    });
    setBatchPicker('packageBatchPicker', pkg.batch_ids || []);

    modalTitle.innerHTML = '<i class="fas fa-edit"></i> Edit Course Package';
    submitBtnText.textContent = 'Update Package';
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function deletePackage(id) {
    if (confirm('Are you sure you want to delete this course package? This cannot be undone.')) {
        document.getElementById('deletePackageId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function toggleActive(id, newState) {
    document.getElementById('togglePackageId').value = id;
    document.getElementById('toggleIsActive').value = newState;
    fetch('course_packages.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=toggle_active&package_id=' + id + '&is_active=' + newState
    }).then(() => window.location.reload());
}

function togglePackageMenu(id) {
    document.querySelectorAll('.package-dropdown').forEach(d => {
        if (d.id !== 'package-menu-' + id) d.classList.remove('show');
    });
    document.getElementById('package-menu-' + id).classList.toggle('show');
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.package-actions')) {
        document.querySelectorAll('.package-dropdown').forEach(d => d.classList.remove('show'));
    }
});

// Live search inside checkbox lists
document.querySelectorAll('.select-search-input').forEach(input => {
    input.addEventListener('input', function () {
        const term = this.value.toLowerCase();
        const container = document.getElementById(this.dataset.target);
        container.querySelectorAll('.item-select-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? 'flex' : 'none';
        });
    });
});

</script>
<?php echo renderBatchAssets(); ?>

<?php include 'footer.php'; ?>