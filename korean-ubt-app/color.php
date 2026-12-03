<?php
$page_title = "Color Test Papers";
require_once 'config.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Create new paper
        if ($action === 'create') {
            $paper_name = trim($_POST['paper_name']);
            $quiz_ids = isset($_POST['quiz_ids']) && is_array($_POST['quiz_ids']) ? $_POST['quiz_ids'] : [];
            
            // Filter valid quiz IDs
            $quiz_ids = array_filter(array_map('intval', $quiz_ids));
            
            if (empty($quiz_ids)) {
                echo "<script>alert('Please select at least one quiz'); history.back();</script>";
                exit;
            }
            
            // Insert paper
            $insert_sql = "INSERT INTO color_test_papers (user_id, paper_name, created_at) VALUES (?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("is", $user_id, $paper_name);
            
            if ($insert_stmt->execute()) {
                $paper_id = $insert_stmt->insert_id;
                
                // Assign multiple quizzes to paper
                $assign_sql = "INSERT INTO color_test_paper_quizzes (paper_id, quiz_id, created_at) VALUES (?, ?, NOW())";
                $assign_stmt = $conn->prepare($assign_sql);
                
                foreach ($quiz_ids as $quiz_id) {
                    $assign_stmt->bind_param("ii", $paper_id, $quiz_id);
                    $assign_stmt->execute();
                }
                $assign_stmt->close();
                
                echo "<script>alert('Paper created successfully!'); window.location.href='color.php';</script>";
            }
            $insert_stmt->close();
        }
        
        // Update paper
        elseif ($action === 'update') {
            $paper_id = intval($_POST['paper_id']);
            $paper_name = trim($_POST['paper_name']);
            $quiz_ids = isset($_POST['quiz_ids']) && is_array($_POST['quiz_ids']) ? $_POST['quiz_ids'] : [];
            
            // Filter valid quiz IDs
            $quiz_ids = array_filter(array_map('intval', $quiz_ids));
            
            if (empty($quiz_ids)) {
                echo "<script>alert('Please select at least one quiz'); history.back();</script>";
                exit;
            }
            
            // Update paper name
            $update_sql = "UPDATE color_test_papers SET paper_name = ? WHERE id = ? AND user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sii", $paper_name, $paper_id, $user_id);
            
            if ($update_stmt->execute()) {
                // Delete old quiz assignments
                $delete_sql = "DELETE FROM color_test_paper_quizzes WHERE paper_id = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("i", $paper_id);
                $delete_stmt->execute();
                $delete_stmt->close();
                
                // Assign new quizzes
                $assign_sql = "INSERT INTO color_test_paper_quizzes (paper_id, quiz_id, created_at) VALUES (?, ?, NOW())";
                $assign_stmt = $conn->prepare($assign_sql);
                
                foreach ($quiz_ids as $quiz_id) {
                    $assign_stmt->bind_param("ii", $paper_id, $quiz_id);
                    $assign_stmt->execute();
                }
                $assign_stmt->close();
                
                echo "<script>alert('Paper updated successfully!'); window.location.href='color.php';</script>";
            }
            $update_stmt->close();
        }
        
        // Delete paper
        elseif ($action === 'delete') {
            $paper_id = intval($_POST['paper_id']);
            
            // Delete quiz assignments first
            $delete_quizzes_sql = "DELETE FROM color_test_paper_quizzes WHERE paper_id = ?";
            $delete_quizzes_stmt = $conn->prepare($delete_quizzes_sql);
            $delete_quizzes_stmt->bind_param("i", $paper_id);
            $delete_quizzes_stmt->execute();
            $delete_quizzes_stmt->close();
            
            // Delete paper
            $delete_paper_sql = "DELETE FROM color_test_papers WHERE id = ? AND user_id = ?";
            $delete_paper_stmt = $conn->prepare($delete_paper_sql);
            $delete_paper_stmt->bind_param("ii", $paper_id, $user_id);
            
            if ($delete_paper_stmt->execute()) {
                echo "<script>alert('Paper deleted successfully!'); window.location.href='color.php';</script>";
            }
            $delete_paper_stmt->close();
        }
    }
}

// Get all color test papers for current user with quiz info
$sql = "SELECT ctp.*, 
        (SELECT COUNT(*) FROM color_test_paper_quizzes WHERE paper_id = ctp.id) as quiz_count,
        (SELECT GROUP_CONCAT(q.title SEPARATOR ', ') 
         FROM color_test_paper_quizzes ctpq 
         JOIN quizzes q ON ctpq.quiz_id = q.id 
         WHERE ctpq.paper_id = ctp.id) as quiz_titles,
        (SELECT GROUP_CONCAT(quiz_id SEPARATOR ',') FROM color_test_paper_quizzes WHERE paper_id = ctp.id) as assigned_quiz_ids
        FROM color_test_papers ctp 
        WHERE ctp.user_id = ? 
        ORDER BY ctp.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$papers = $result->fetch_all(MYSQLI_ASSOC);

// Get all available quizzes for the dropdown
$quiz_sql = "SELECT id, title FROM quizzes WHERE user_id = ? AND status = 'active' ORDER BY title ASC";
$quiz_stmt = $conn->prepare($quiz_sql);
$quiz_stmt->bind_param("i", $user_id);
$quiz_stmt->execute();
$quiz_result = $quiz_stmt->get_result();
$available_quizzes = $quiz_result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Color Test Papers</h1>
                <p>Create and manage color-coded test paper sets</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="color_share_report.php" class="btn btn-secondary">
                    <i class="fas fa-chart-bar"></i> Attempts Report
                </a>
                <button class="btn btn-primary" id="createPaperBtn">
                    <i class="fas fa-plus"></i> Create New Paper
                </button>
            </div>
        </div>

        <!-- Papers Grid -->
        <div class="papers-grid">
            <?php if (empty($papers)): ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h3>No Test Papers Yet</h3>
                    <p>Create your first color test paper to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('createPaperBtn').click()">
                        <i class="fas fa-plus"></i> Create Paper
                    </button>
                </div>
            <?php else: ?>
                <?php foreach($papers as $paper): ?>
                <div class="paper-card">
                    <div class="paper-header">
                        <h3><?php echo htmlspecialchars($paper['paper_name']); ?></h3>
                        <div class="paper-actions">
                            <button onclick="togglePaperMenu(<?php echo $paper['id']; ?>)">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="paper-dropdown" id="paper-menu-<?php echo $paper['id']; ?>">
                                <a href="add_color_test_questions.php?paper_id=<?php echo $paper['id']; ?>">
                                    <i class="fas fa-plus-circle"></i> Add Questions
                                </a>
                                <a href="#" onclick="copyShareLink(<?php echo $paper['id']; ?>); togglePaperMenu(<?php echo $paper['id']; ?>);">
                                    <i class="fas fa-share-alt"></i> Share Link (Public)
                                </a>
                                <a href="#" onclick="editPaper(<?php echo $paper['id']; ?>, '<?php echo addslashes($paper['paper_name']); ?>', [<?php echo $paper['assigned_quiz_ids']; ?>])">
                                    <i class="fas fa-edit"></i> Edit Paper
                                </a>
                                <a href="#" onclick="deletePaper(<?php echo $paper['id']; ?>)" class="text-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="paper-quiz-info">
                        <div class="quiz-label">
                            <i class="fas fa-clipboard-list"></i>
                            <strong>Assigned Quizzes (<?php echo $paper['quiz_count']; ?>):</strong>
                        </div>
                        <div class="quiz-name">
                            <?php echo $paper['quiz_titles'] ? htmlspecialchars($paper['quiz_titles']) : 'No quizzes assigned'; ?>
                        </div>
                    </div>
                    
                    <div class="paper-info">
                        <div class="info-item">
                            <i class="fas fa-calendar"></i>
                            <span>Created: <?php echo formatDate($paper['created_at']); ?></span>
                        </div>
                    </div>

                    <div class="paper-footer">
                        <a href="add_color_test_questions.php?paper_id=<?php echo $paper['id']; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus-circle"></i> Add Questions
                        </a>
                        <button class="btn btn-sm btn-success" onclick="copyShareLink(<?php echo $paper['id']; ?>)">
                            <i class="fas fa-share-alt"></i> Share Link
                        </button>
                        <button class="btn btn-sm btn-secondary" onclick="editPaper(<?php echo $paper['id']; ?>, '<?php echo addslashes($paper['paper_name']); ?>', [<?php echo $paper['assigned_quiz_ids']; ?>])">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Create/Edit Paper Modal -->
<div class="modal" id="paperModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle"><i class="fas fa-file-alt"></i> Create New Color Test Paper</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="paperForm" method="POST" action="">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="paper_id" id="paperId" value="">
            
            <div class="form-group">
                <label for="paperName">Paper Name *</label>
                <input type="text" id="paperName" name="paper_name" required placeholder="e.g., Final Exam - Set A">
            </div>

            <div class="form-group">
                <label for="quizSelect">Select Quizzes *</label>
                <div class="quiz-select-container">
                    <?php if (empty($available_quizzes)): ?>
                        <small class="text-danger">
                            <i class="fas fa-info-circle"></i> 
                            No active quizzes available. Please create a quiz first.
                        </small>
                    <?php else: ?>
                        <div class="quiz-checkboxes">
                            <?php foreach($available_quizzes as $quiz): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="quiz_ids[]" value="<?php echo $quiz['id']; ?>" class="quiz-checkbox">
                                    <span><?php echo htmlspecialchars($quiz['title']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <small class="text-info">
                            <i class="fas fa-info-circle"></i> 
                            You can select multiple quizzes
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn" <?php echo empty($available_quizzes) ? 'disabled' : ''; ?>>
                    <i class="fas fa-save"></i> <span id="submitBtnText">Create Paper</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form (Hidden) -->
<form id="deleteForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="paper_id" id="deletePaperId">
</form>

<style>
.btn-success {
    background: #16a34a;
    color: #fff;
    border: none;
}
.btn-success:hover {
    background: #15803d;
}
.papers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.paper-card {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
    border-left: 5px solid var(--primary-color);
}

.paper-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
}

.paper-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--light);
}

.paper-header h3 {
    font-size: 1.25rem;
    color: var(--dark);
    margin: 0;
    flex: 1;
}

.paper-actions {
    position: relative;
}

.paper-actions button {
    background: none;
    border: none;
    color: var(--gray);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: var(--transition);
}

.paper-actions button:hover {
    background: var(--light);
    color: var(--dark);
}

.paper-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--white);
    border-radius: 8px;
    box-shadow: var(--shadow-lg);
    min-width: 180px;
    display: none;
    z-index: 100;
    margin-top: 0.5rem;
}

.paper-dropdown.show {
    display: block;
}

.paper-dropdown a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--dark);
    text-decoration: none;
    transition: var(--transition);
    font-size: 0.9rem;
}

.paper-dropdown a:hover {
    background: var(--light);
}

.paper-dropdown a.text-danger {
    color: var(--danger-color);
}

.paper-dropdown a.text-danger:hover {
    background: #fee2e2;
}

.paper-quiz-info {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
}

.quiz-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--primary-color);
    font-size: 0.85rem;
    margin-bottom: 0.5rem;
}

.quiz-name {
    color: var(--dark);
    font-size: 1rem;
    font-weight: 500;
}

.paper-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin: 1rem 0;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray);
    font-size: 0.85rem;
}

.info-item i {
    color: var(--primary-color);
}

.paper-footer {
    display: flex;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--gray-light);
}

.empty-state {
    grid-column: 1 / -1;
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

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    background: var(--white);
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid var(--gray-light);
}

.modal-header h2 {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin: 0;
    font-size: 1.5rem;
    color: var(--dark);
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--gray);
    cursor: pointer;
    padding: 0.25rem 0.5rem;
    line-height: 1;
}

.close-modal:hover {
    color: var(--dark);
}

#paperForm {
    padding: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--dark);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--transition);
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.85rem;
}

.quiz-select-container {
    background: var(--light);
    padding: 1rem;
    border-radius: 8px;
    border: 1px solid var(--gray-light);
}

.quiz-checkboxes {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    max-height: 300px;
    overflow-y: auto;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: var(--transition);
    user-select: none;
}

.checkbox-label:hover {
    background: rgba(99, 102, 241, 0.1);
}

.quiz-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--primary-color);
}

.checkbox-label span {
    color: var(--dark);
    font-size: 0.95rem;
}

.text-danger {
    color: var(--danger-color);
}

.text-info {
    color: #0284c7;
}

.modal-footer {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    padding: 1.5rem;
    border-top: 1px solid var(--gray-light);
}

/* Responsive */
@media (max-width: 768px) {
    .papers-grid {
        grid-template-columns: 1fr;
    }
    
    .paper-footer {
        flex-direction: column;
    }
    
    .btn-sm {
        width: 100%;
    }
}
</style>

<script>
// Modal handling - Create
document.getElementById('createPaperBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-file-alt"></i> Create New Color Test Paper';
    document.getElementById('formAction').value = 'create';
    document.getElementById('paperId').value = '';
    document.getElementById('paperName').value = '';
    
    // Clear all checkboxes
    document.querySelectorAll('.quiz-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    document.getElementById('submitBtnText').textContent = 'Create Paper';
    document.getElementById('paperModal').classList.add('show');
    document.body.style.overflow = 'hidden';
});

// Edit paper
function editPaper(paperId, paperName, quizIds) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Color Test Paper';
    document.getElementById('formAction').value = 'update';
    document.getElementById('paperId').value = paperId;
    document.getElementById('paperName').value = paperName;
    
    // Clear all checkboxes first
    document.querySelectorAll('.quiz-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    // Check the assigned quizzes
    if (Array.isArray(quizIds)) {
        quizIds.forEach(quizId => {
            const checkbox = document.querySelector(`.quiz-checkbox[value="${quizId}"]`);
            if (checkbox) {
                checkbox.checked = true;
            }
        });
    }
    
    document.getElementById('submitBtnText').textContent = 'Update Paper';
    document.getElementById('paperModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Close dropdown
    document.querySelectorAll('.paper-dropdown').forEach(dropdown => {
        dropdown.classList.remove('show');
    });
}

function closeModal() {
    document.getElementById('paperModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
document.getElementById('paperModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Paper menu toggle
// Build and copy the public shareable color-test link (no login / main paper needed)
function getShareLink(paperId) {
    const base = window.location.href.substring(0, window.location.href.lastIndexOf('/') + 1);
    return base + 'color_share.php?paper_id=' + paperId;
}

function copyShareLink(paperId) {
    const link = getShareLink(paperId);

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(link).then(function () {
            alert('Public link copied to clipboard!\n\n' + link);
        }).catch(function () {
            prompt('Copy this link:', link);
        });
    } else {
        prompt('Copy this link:', link);
    }
}

function togglePaperMenu(paperId) {
    const menu = document.getElementById('paper-menu-' + paperId);
    document.querySelectorAll('.paper-dropdown').forEach(dropdown => {
        if (dropdown !== menu) {
            dropdown.classList.remove('show');
        }
    });
    menu.classList.toggle('show');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.paper-actions')) {
        document.querySelectorAll('.paper-dropdown').forEach(dropdown => {
            dropdown.classList.remove('show');
        });
    }
});

// Delete paper
function deletePaper(paperId) {
    if (confirm('Are you sure you want to delete this paper? This will also remove all quiz assignments.')) {
        document.getElementById('deletePaperId').value = paperId;
        document.getElementById('deleteForm').submit();
    }
    
    // Close dropdown
    document.querySelectorAll('.paper-dropdown').forEach(dropdown => {
        dropdown.classList.remove('show');
    });
}

// Form validation
document.getElementById('paperForm').addEventListener('submit', function(e) {
    const paperName = document.getElementById('paperName').value.trim();
    const selectedQuizzes = document.querySelectorAll('.quiz-checkbox:checked');
    
    if (!paperName) {
        e.preventDefault();
        alert('Please enter a paper name');
        return;
    }
    
    if (selectedQuizzes.length === 0) {
        e.preventDefault();
        alert('Please select at least one quiz');
        return;
    }
});
</script>

<?php
$stmt->close();
$quiz_stmt->close();
$conn->close();
include 'footer.php';
?>