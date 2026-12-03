<?php
$page_title = "Live Classes";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();
ensureBatchSchema($conn);
$batches          = getAllBatches($conn);
$default_batch_id = getDefaultBatchId($conn);
$live_batches     = getBatchMap($conn, 'live');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $class_name = trim($_POST['class_name']);
            $class_date = $_POST['class_date'];
            $class_month = $_POST['class_month'];
            $time_from = $_POST['time_from'];
            $time_to = $_POST['time_to'];
            $class_type = $_POST['class_type'];
            $zoom_link = trim($_POST['zoom_link']);
            $youtube_link = trim($_POST['youtube_link']);
            $status = $_POST['status'];
            $batch_ids = readBatchIdsFromPost($conn);
            $batch_id  = $batch_ids[0];
            
            // Calculate duration in hours
            $from_time = new DateTime($time_from);
            $to_time = new DateTime($time_to);
            $duration = $from_time->diff($to_time);
            $duration_hours = $duration->h + ($duration->i / 60);
            
            if (!empty($class_name) && !empty($class_date) && !empty($time_from) && !empty($time_to)) {
                $sql = "INSERT INTO live_classes (class_name, class_date, class_month, time_from, time_to, duration_hours, class_type, zoom_link, youtube_link, status, user_id, batch_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssdssssii", $class_name, $class_date, $class_month, $time_from, $time_to, $duration_hours, $class_type, $zoom_link, $youtube_link, $status, $user_id, $batch_id);
                
                if ($stmt->execute()) {
                    setItemBatches($conn, 'live', $stmt->insert_id, $batch_ids);
                    $success_message = "Live class added successfully!";
                } else {
                    $error_message = "Error adding live class.";
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] === 'update') {
            $class_id = $_POST['class_id'];
            $class_name = trim($_POST['class_name']);
            $class_date = $_POST['class_date'];
            $class_month = $_POST['class_month'];
            $time_from = $_POST['time_from'];
            $time_to = $_POST['time_to'];
            $class_type = $_POST['class_type'];
            $zoom_link = trim($_POST['zoom_link']);
            $youtube_link = trim($_POST['youtube_link']);
            $status = $_POST['status'];
            $batch_ids = readBatchIdsFromPost($conn);
            $batch_id  = $batch_ids[0];
            
            // Calculate duration in hours
            $from_time = new DateTime($time_from);
            $to_time = new DateTime($time_to);
            $duration = $from_time->diff($to_time);
            $duration_hours = $duration->h + ($duration->i / 60);
            
            if (!empty($class_name) && !empty($class_date) && !empty($time_from) && !empty($time_to)) {
                $sql = "UPDATE live_classes SET class_name = ?, class_date = ?, class_month = ?, time_from = ?, time_to = ?, duration_hours = ?, class_type = ?, zoom_link = ?, youtube_link = ?, status = ?, batch_id = ?, updated_at = NOW() WHERE id = ? AND user_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssdssssiii", $class_name, $class_date, $class_month, $time_from, $time_to, $duration_hours, $class_type, $zoom_link, $youtube_link, $status, $batch_id, $class_id, $user_id);
                
                if ($stmt->execute()) {
                    setItemBatches($conn, 'live', $class_id, $batch_ids);
                    $success_message = "Live class updated successfully!";
                } else {
                    $error_message = "Error updating live class.";
                }
                $stmt->close();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $class_id = $_GET['delete'];
    
    $sql = "DELETE FROM live_classes WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $class_id, $user_id);
    
    if ($stmt->execute()) {
        $success_message = "Live class deleted successfully!";
    } else {
        $error_message = "Error deleting live class.";
    }
    $stmt->close();
}

// Get current month and year
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Get all live classes for selected month
$sql = "SELECT lc.*, b.batch_name FROM live_classes lc
        LEFT JOIN batches b ON b.id = lc.batch_id
        WHERE lc.user_id = ? 
        AND DATE_FORMAT(lc.class_date, '%Y-%m') = ?
        ORDER BY class_date ASC, time_from ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $current_month);
$stmt->execute();
$result = $stmt->get_result();
$live_classes = $result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1><i class="fas fa-broadcast-tower"></i> Live Classes</h1>
                <p>Manage your live classes and sessions</p>
            </div>
            <button class="btn btn-primary" id="addClassBtn">
                <i class="fas fa-plus"></i> Add New Class
            </button>
        </div>

        <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- Month Filter -->
        <div class="filter-section">
            <label><i class="fas fa-calendar-alt"></i> Select Month:</label>
            <select id="monthFilter" class="filter-select" onchange="filterByMonth()">
                <?php
                // Generate months for current year
                $current_year = date('Y');
                for ($m = 1; $m <= 12; $m++) {
                    $month_value = $current_year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
                    $month_name = date('F-Y', strtotime($month_value . '-01'));
                    $selected = ($month_value === $current_month) ? 'selected' : '';
                    echo "<option value='{$month_value}' {$selected}>{$month_name}</option>";
                }
                ?>
            </select>
            
            <div class="status-filter">
                <label><i class="fas fa-filter"></i> Status:</label>
                <select id="statusFilter" class="filter-select">
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="closed">Closed</option>
                </select>
            </div>

            <div class="status-filter">
                <label><i class="fas fa-layer-group"></i> Batch:</label>
                <select id="batchFilter" class="filter-select">
                    <option value="all">All Batches</option>
                    <?php $sel_batch = $_GET['batch'] ?? 'all'; foreach ($batches as $b): ?>
                    <option value="<?php echo $b['id']; ?>" <?php echo ((string)$sel_batch === (string)$b['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($b['batch_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Live Classes Table -->
        <div class="table-container">
            <?php if (empty($live_classes)): ?>
                <div class="empty-state">
                    <i class="fas fa-broadcast-tower"></i>
                    <h3>No Live Classes for <?php echo date('F Y', strtotime($current_month . '-01')); ?></h3>
                    <p>Add your first live class to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('addClassBtn').click()">
                        <i class="fas fa-plus"></i> Add Live Class
                    </button>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Batch</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Duration</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($live_classes as $class): ?>
                        <tr data-status="<?php echo $class['status']; ?>" data-batches=",<?php echo implode(',', $live_batches[(int)$class['id']]['ids'] ?? []); ?>,">
                            <td>
                                <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>
                            </td>
                            <td><?php echo renderBatchBadges($live_batches[(int)$class['id']]['names'] ?? []); ?></td>
                            <td>
                                <i class="fas fa-calendar"></i> 
                                <?php echo date('M d, Y', strtotime($class['class_date'])); ?>
                            </td>
                            <td>
                                <i class="fas fa-clock"></i> 
                                <?php echo date('h:i A', strtotime($class['time_from'])); ?> - 
                                <?php echo date('h:i A', strtotime($class['time_to'])); ?>
                            </td>
                            <td>
                                <span class="duration-badge">
                                    <i class="fas fa-hourglass-half"></i> 
                                    <?php echo number_format($class['duration_hours'], 2); ?> hrs
                                </span>
                            </td>
                            <td>
                                <?php if ($class['class_type'] === 'both'): ?>
                                    <span class="type-badge type-both">
                                        <i class="fas fa-video"></i> <i class="fab fa-youtube"></i> Both
                                    </span>
                                <?php elseif ($class['class_type'] === 'zoom'): ?>
                                    <span class="type-badge type-zoom">
                                        <i class="fas fa-video"></i> Zoom
                                    </span>
                                <?php else: ?>
                                    <span class="type-badge type-youtube">
                                        <i class="fab fa-youtube"></i> YouTube Live
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $class['status']; ?>">
                                    <?php 
                                    if ($class['status'] === 'active') {
                                        echo '<i class="fas fa-circle"></i> Active';
                                    } elseif ($class['status'] === 'pending') {
                                        echo '<i class="fas fa-clock"></i> Pending';
                                    } else {
                                        echo '<i class="fas fa-times-circle"></i> Closed';
                                    }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if (!empty($class['zoom_link'])): ?>
                                        <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn-action btn-join btn-zoom" title="Join Zoom">
                                            <i class="fas fa-video"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($class['youtube_link'])): ?>
                                        <a href="<?php echo htmlspecialchars($class['youtube_link']); ?>" target="_blank" class="btn-action btn-join btn-youtube" title="Watch YouTube">
                                            <i class="fab fa-youtube"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn-action btn-edit" onclick='editClass(<?php echo json_encode($class + ['batch_ids' => $live_batches[(int)$class['id']]['ids'] ?? []], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars(addslashes($class['class_name'])); ?>')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add/Edit Class Modal -->
<div class="modal" id="classModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-broadcast-tower"></i> <span id="modalTitle">Add New Live Class</span></h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="classForm" method="POST">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="class_id" id="classId" value="">
            
            <div class="form-group">
                <label for="className">Class Name *</label>
                <input type="text" id="className" name="class_name" required placeholder="Enter class name">
            </div>
            
            <div class="form-group">
                <?php echo renderBatchPicker($conn, [], 'batch_ids', 'liveBatchPicker'); ?>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="classDate">Date *</label>
                    <input type="date" id="classDate" name="class_date" required>
                </div>
                
                <div class="form-group">
                    <label for="classMonth">Month *</label>
                    <select id="classMonth" name="class_month" required>
                        <?php
                        // Generate months for current year
                        $current_year = date('Y');
                        $current_month_num = date('n');
                        for ($m = 1; $m <= 12; $m++) {
                            $month_value = $current_year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
                            $month_name = $current_year . '-' . date('F', mktime(0, 0, 0, $m, 1));
                            $selected = ($m == $current_month_num) ? 'selected' : '';
                            echo "<option value='{$month_value}' {$selected}>{$month_name}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="timeFrom">Time From *</label>
                    <input type="time" id="timeFrom" name="time_from" required onchange="calculateDuration()">
                </div>
                
                <div class="form-group">
                    <label for="timeTo">Time To *</label>
                    <input type="time" id="timeTo" name="time_to" required onchange="calculateDuration()">
                </div>
            </div>
            
            <div class="duration-display" id="durationDisplay" style="display: none;">
                <i class="fas fa-hourglass-half"></i>
                <span>Duration: <strong id="durationText">0.00 hours</strong></span>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="classType">Class Type *</label>
                    <select id="classType" name="class_type" required>
                        <option value="">Select Type</option>
                        <option value="both" selected>Both (Zoom & YouTube)</option>
                        <option value="zoom">Zoom Only</option>
                        <option value="youtube">YouTube Live Only</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="active">Active</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
            </div>
            
            <div class="links-section">
                <h3><i class="fas fa-link"></i> Meeting Links (Optional)</h3>
                <p class="links-note">You can add one or both links below</p>
                
                <div class="form-group">
                    <label for="zoomLink">
                        <i class="fas fa-video"></i> Zoom Link
                    </label>
                    <input type="url" id="zoomLink" name="zoom_link" placeholder="https://zoom.us/j/...">
                    <small><i class="fas fa-info-circle"></i> Enter the Zoom meeting link (optional)</small>
                </div>
                
                <div class="form-group">
                    <label for="youtubeLink">
                        <i class="fab fa-youtube"></i> YouTube Live Link
                    </label>
                    <input type="url" id="youtubeLink" name="youtube_link" placeholder="https://www.youtube.com/watch?v=...">
                    <small><i class="fas fa-info-circle"></i> Enter the YouTube live stream link (optional)</small>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <span id="submitBtnText">Add Class</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
:root {
    --primary-color: #6366f1;
    --success-color: #10b981;
    --warning-color: #f59e0b;
    --danger-color: #ef4444;
    --dark: #1e293b;
    --gray: #64748b;
    --gray-light: #e2e8f0;
    --white: #ffffff;
}

/* Form Input Styles */
#classForm input[type="text"],
#classForm input[type="date"],
#classForm input[type="month"],
#classForm input[type="time"],
#classForm input[type="url"],
#classForm select,
#classForm textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: all 0.3s;
    background: white;
}

#classForm input[type="text"]:focus,
#classForm input[type="date"]:focus,
#classForm input[type="month"]:focus,
#classForm input[type="time"]:focus,
#classForm input[type="url"]:focus,
#classForm select:focus,
#classForm textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

#classForm input[type="time"],
#classForm input[type="month"] {
    cursor: pointer;
}

#classForm small {
    display: block;
    margin-top: 0.5rem;
    color: var(--gray);
    font-size: 0.85rem;
}

#classForm small i {
    color: var(--primary-color);
}

.links-section {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 10px;
    margin: 1.5rem 0;
    border: 1px solid var(--gray-light);
}

.links-section h3 {
    font-size: 1.1rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.links-note {
    color: var(--gray);
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.links-section .form-group {
    margin-bottom: 1rem;
}

.links-section .form-group:last-child {
    margin-bottom: 0;
}

.links-section label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.filter-section {
    background: var(--white);
    padding: 1.25rem;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.filter-section label {
    font-weight: 600;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-select {
    padding: 0.6rem 1rem;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    font-size: 0.95rem;
    min-width: 200px;
    cursor: pointer;
    transition: all 0.3s;
}

.filter-select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.status-filter {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.table-container {
    background: var(--white);
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: #f8fafc;
}

.data-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: var(--dark);
    border-bottom: 2px solid var(--gray-light);
}

.data-table td {
    padding: 1rem;
    border-bottom: 1px solid var(--gray-light);
}

.data-table tbody tr:hover {
    background: #f8fafc;
}

.duration-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.8rem;
    background: #dbeafe;
    color: #1e40af;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 600;
}

.type-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 600;
}

.type-both {
    background: linear-gradient(135deg, #dbeafe 0%, #fee2e2 100%);
    color: #1e293b;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.type-zoom {
    background: #dbeafe;
    color: #1e40af;
}

.type-youtube {
    background: #fee2e2;
    color: #991b1b;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 600;
}

.status-active {
    background: #d1fae5;
    color: #065f46;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-closed {
    background: #fee2e2;
    color: #991b1b;
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-action {
    padding: 0.5rem 0.75rem;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s;
    color: white;
    font-size: 0.9rem;
}

.btn-join {
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-zoom {
    background: #2563eb;
}

.btn-zoom:hover {
    background: #1d4ed8;
}

.btn-youtube {
    background: #dc2626;
}

.btn-youtube:hover {
    background: #b91c1c;
}

.btn-edit {
    background: var(--success-color);
}

.btn-edit:hover {
    background: #059669;
}

.btn-delete {
    background: var(--danger-color);
}

.btn-delete:hover {
    background: #dc2626;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.duration-display {
    background: #f0f9ff;
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #0369a1;
    font-size: 0.95rem;
}

.duration-display i {
    font-size: 1.25rem;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-state i {
    font-size: 5rem;
    color: var(--gray-light);
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.5rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--gray);
    margin-bottom: 2rem;
}

.alert {
    padding: 1rem 1.25rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

@media (max-width: 768px) {
    .filter-section {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-select {
        width: 100%;
    }
    
    .status-filter {
        width: 100%;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    .data-table {
        min-width: 800px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    /* Prevent zoom on iOS */
    #classForm input[type="text"],
    #classForm input[type="date"],
    #classForm input[type="month"],
    #classForm input[type="time"],
    #classForm input[type="url"],
    #classForm select {
        font-size: 16px;
    }
}
</style>

<script>
// Open add modal
document.getElementById('addClassBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').textContent = 'Add New Live Class';
    document.getElementById('formAction').value = 'add';
    document.getElementById('classId').value = '';
    document.getElementById('classForm').reset();
    
    // Set current month
    document.getElementById('classMonth').value = '<?php echo date('Y-m'); ?>';
    var bf = document.getElementById('batchFilter').value;
    setBatchPicker('liveBatchPicker', [(bf !== 'all') ? bf : '<?php echo (int)$default_batch_id; ?>']);
    
    document.getElementById('submitBtnText').textContent = 'Add Class';
    document.getElementById('durationDisplay').style.display = 'none';
    document.getElementById('classModal').classList.add('show');
    document.body.style.overflow = 'hidden';
});

// Edit class
function editClass(classData) {
    document.getElementById('modalTitle').textContent = 'Edit Live Class';
    document.getElementById('formAction').value = 'update';
    document.getElementById('classId').value = classData.id;
    document.getElementById('className').value = classData.class_name;
    document.getElementById('classDate').value = classData.class_date;
    document.getElementById('classMonth').value = classData.class_month;
    document.getElementById('timeFrom').value = classData.time_from;
    document.getElementById('timeTo').value = classData.time_to;
    document.getElementById('classType').value = classData.class_type;
    document.getElementById('zoomLink').value = classData.zoom_link || '';
    document.getElementById('youtubeLink').value = classData.youtube_link || '';
    document.getElementById('status').value = classData.status;
    setBatchPicker('liveBatchPicker', classData.batch_ids && classData.batch_ids.length ? classData.batch_ids : ['<?php echo (int)$default_batch_id; ?>']);
    document.getElementById('submitBtnText').textContent = 'Update Class';
    
    calculateDuration();
    
    document.getElementById('classModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

// Close modal
function closeModal() {
    document.getElementById('classModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Delete class
function deleteClass(id, name) {
    if (confirm(`Are you sure you want to delete "${name}"?`)) {
        window.location.href = '?delete=' + id + '&month=<?php echo $current_month; ?>';
    }
}

// Filter by month
function filterByMonth() {
    const month = document.getElementById('monthFilter').value;
    window.location.href = '?month=' + month;
}

// Filter by status + batch
function applyRowFilters() {
    const selectedStatus = document.getElementById('statusFilter').value;
    const selectedBatch  = document.getElementById('batchFilter').value;
    document.querySelectorAll('.data-table tbody tr').forEach(row => {
        const okStatus = selectedStatus === 'all' || row.dataset.status === selectedStatus;
        const okBatch  = selectedBatch  === 'all' || (row.dataset.batches || '').indexOf(',' + selectedBatch + ',') !== -1;
        row.style.display = (okStatus && okBatch) ? '' : 'none';
    });
}
document.getElementById('statusFilter').addEventListener('change', applyRowFilters);
document.getElementById('batchFilter').addEventListener('change', applyRowFilters);
applyRowFilters();

// Calculate duration
function calculateDuration() {
    const timeFrom = document.getElementById('timeFrom').value;
    const timeTo = document.getElementById('timeTo').value;
    
    if (timeFrom && timeTo) {
        const from = new Date('2000-01-01 ' + timeFrom);
        const to = new Date('2000-01-01 ' + timeTo);
        
        if (to > from) {
            const diff = (to - from) / (1000 * 60 * 60); // Convert to hours
            document.getElementById('durationText').textContent = diff.toFixed(2) + ' hours';
            document.getElementById('durationDisplay').style.display = 'flex';
        } else {
            document.getElementById('durationDisplay').style.display = 'none';
        }
    }
}

// Close modal on outside click
document.getElementById('classModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Auto-hide alerts
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.transition = 'opacity 0.3s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 300);
    });
}, 5000);
</script>
<?php echo renderBatchAssets(); ?>

<?php
$stmt->close();
$conn->close();
include 'footer.php';
?>