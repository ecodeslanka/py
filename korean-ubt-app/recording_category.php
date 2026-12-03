<?php
$page_title = "Recording Categories";
require_once 'config.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $category_name = trim($_POST['category_name']);
            
            if (!empty($category_name)) {
                $sql = "INSERT INTO recording_categories (category_name, user_id, created_at) VALUES (?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $category_name, $user_id);
                
                if ($stmt->execute()) {
                    $success_message = "Category added successfully!";
                } else {
                    $error_message = "Error adding category.";
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] === 'update') {
            $category_id = $_POST['category_id'];
            $category_name = trim($_POST['category_name']);
            
            if (!empty($category_name)) {
                $sql = "UPDATE recording_categories SET category_name = ?, updated_at = NOW() WHERE id = ? AND user_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $category_name, $category_id, $user_id);
                
                if ($stmt->execute()) {
                    $success_message = "Category updated successfully!";
                } else {
                    $error_message = "Error updating category.";
                }
                $stmt->close();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    
    // Check if category is being used by recordings
    $check_sql = "SELECT COUNT(*) as count FROM recordings WHERE category_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $check_row = $check_result->fetch_assoc();
    
    if ($check_row['count'] > 0) {
        $error_message = "Cannot delete category. It is being used by " . $check_row['count'] . " recording(s).";
    } else {
        $sql = "DELETE FROM recording_categories WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $category_id, $user_id);
        
        if ($stmt->execute()) {
            $success_message = "Category deleted successfully!";
        } else {
            $error_message = "Error deleting category.";
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Get all categories for current user with recording count
$sql = "SELECT rc.*, 
        (SELECT COUNT(*) FROM recordings WHERE category_id = rc.id) as recording_count
        FROM recording_categories rc 
        WHERE rc.user_id = ? 
        ORDER BY rc.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$categories = $result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Recording Categories</h1>
                <p>Organize your recordings with categories</p>
            </div>
            <button class="btn btn-primary" id="addCategoryBtn">
                <i class="fas fa-plus"></i> Add New Category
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

        <!-- Categories Grid -->
        <div class="category-grid">
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h3>No Categories Yet</h3>
                    <p>Create your first recording category to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('addCategoryBtn').click()">
                        <i class="fas fa-plus"></i> Add Category
                    </button>
                </div>
            <?php else: ?>
                <?php foreach($categories as $category): ?>
                <div class="category-card">
                    <div class="category-icon">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="category-info">
                        <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                        <div class="category-meta">
                            <span class="recording-count">
                                <i class="fas fa-video"></i> 
                                <?php echo $category['recording_count']; ?> Recording(s)
                            </span>
                            <span class="created-date">
                                <i class="fas fa-calendar"></i> 
                                <?php echo formatDate($category['created_at']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="category-actions">
                        <button class="btn-icon btn-edit" onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars(addslashes($category['category_name'])); ?>')" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-delete" onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars(addslashes($category['category_name'])); ?>', <?php echo $category['recording_count']; ?>)" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add Category Modal -->
<div class="modal" id="categoryModal">
    <div class="modal-content modal-small">
        <div class="modal-header">
            <h2><i class="fas fa-folder-plus"></i> <span id="modalTitle">Add New Category</span></h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="categoryForm" method="POST">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="category_id" id="categoryId" value="">
            
            <div class="form-group">
                <label for="categoryName">Category Name *</label>
                <input type="text" id="categoryName" name="category_name" required placeholder="Enter category name" maxlength="100">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <span id="submitBtnText">Add Category</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.category-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.category-card {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: var(--transition);
    border: 2px solid transparent;
}

.category-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-color);
}

.category-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.category-icon i {
    font-size: 1.75rem;
    color: white;
}

.category-info {
    flex: 1;
    min-width: 0;
}

.category-info h3 {
    font-size: 1.1rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
    word-break: break-word;
}

.category-meta {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}

.category-meta span {
    font-size: 0.85rem;
    color: var(--gray);
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.recording-count i,
.created-date i {
    color: var(--primary-color);
    font-size: 0.8rem;
}

.category-actions {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
}

.btn-edit {
    background: #10b981 !important;
}

.btn-edit:hover {
    background: #059669 !important;
}

.btn-delete {
    background: var(--danger-color) !important;
}

.btn-delete:hover {
    background: #dc2626 !important;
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

.modal-small {
    max-width: 500px;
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

.alert i {
    font-size: 1.25rem;
}

@media (max-width: 768px) {
    .category-grid {
        grid-template-columns: 1fr;
    }
    
    .category-card {
        flex-direction: column;
        text-align: center;
    }
    
    .category-meta {
        align-items: center;
    }
}
</style>

<script>
// Open add modal
document.getElementById('addCategoryBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').textContent = 'Add New Category';
    document.getElementById('formAction').value = 'add';
    document.getElementById('categoryId').value = '';
    document.getElementById('categoryName').value = '';
    document.getElementById('submitBtnText').textContent = 'Add Category';
    document.getElementById('categoryModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    document.getElementById('categoryName').focus();
});

// Edit category
function editCategory(id, name) {
    document.getElementById('modalTitle').textContent = 'Edit Category';
    document.getElementById('formAction').value = 'update';
    document.getElementById('categoryId').value = id;
    document.getElementById('categoryName').value = name;
    document.getElementById('submitBtnText').textContent = 'Update Category';
    document.getElementById('categoryModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    document.getElementById('categoryName').focus();
}

// Close modal
function closeModal() {
    document.getElementById('categoryModal').classList.remove('show');
    document.body.style.overflow = 'auto';
    document.getElementById('categoryForm').reset();
}

// Delete category
function deleteCategory(id, name, recordingCount) {
    if (recordingCount > 0) {
        if (confirm(`Category "${name}" has ${recordingCount} recording(s). Are you sure you want to delete it? This may affect your recordings.`)) {
            window.location.href = '?delete=' + id;
        }
    } else {
        if (confirm(`Are you sure you want to delete category "${name}"?`)) {
            window.location.href = '?delete=' + id;
        }
    }
}

// Close modal on outside click
document.getElementById('categoryModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Auto-hide alerts after 5 seconds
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

<?php
$stmt->close();
$conn->close();
include 'footer.php';
?>

<!-- SQL Table Creation Script -->
<!--
CREATE TABLE IF NOT EXISTS recording_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: Create recordings table if needed
CREATE TABLE IF NOT EXISTS recordings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    user_id INT NOT NULL,
    recording_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_id (category_id),
    INDEX idx_user_id (user_id),
    FOREIGN KEY (category_id) REFERENCES recording_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-->