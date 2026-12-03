<?php
$page_title = "Add Color Test Questions";
require_once 'config.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();

// Get paper_id from URL
$paper_id = isset($_GET['paper_id']) ? intval($_GET['paper_id']) : 0;

// Verify paper belongs to user
$paper_sql = "SELECT * FROM color_test_papers WHERE id = ? AND user_id = ?";
$paper_stmt = $conn->prepare($paper_sql);
$paper_stmt->bind_param("ii", $paper_id, $user_id);
$paper_stmt->execute();
$paper_result = $paper_stmt->get_result();
$paper = $paper_result->fetch_assoc();

if (!$paper) {
    echo "<script>alert('Paper not found!'); window.location.href='color_test_papers.php';</script>";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Add new question
    if ($action === 'add') {
        $correct_answer = trim($_POST['correct_answer']);
        
        // Validate answer is not empty
        if (empty($correct_answer)) {
            echo "<script>alert('Please enter the correct answer!'); history.back();</script>";
            exit;
        }
        
        // Handle image upload
        if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
            $image_tmp = $_FILES['question_image']['tmp_name'];
            $image_data = file_get_contents($image_tmp);
            $image_type = $_FILES['question_image']['type'];
            
            // Insert question with text answer
            $insert_sql = "INSERT INTO color_test_questions (paper_id, question_image, image_type, correct_answer, created_at) 
                          VALUES (?, ?, ?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("isss", $paper_id, $image_data, $image_type, $correct_answer);
            
            if ($insert_stmt->execute()) {
                echo "<script>alert('Question added successfully!'); window.location.href='add_color_test_questions.php?paper_id={$paper_id}';</script>";
            } else {
                echo "<script>alert('Error adding question!');</script>";
            }
            $insert_stmt->close();
        } else {
            echo "<script>alert('Please upload an image!');</script>";
        }
    }
    
    // Delete question
    elseif ($action === 'delete') {
        $question_id = intval($_POST['question_id']);
        
        $delete_sql = "DELETE FROM color_test_questions WHERE id = ? AND paper_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ii", $question_id, $paper_id);
        
        if ($delete_stmt->execute()) {
            echo "<script>alert('Question deleted successfully!'); window.location.href='add_color_test_questions.php?paper_id={$paper_id}';</script>";
        }
        $delete_stmt->close();
    }
}

// Get all questions for this paper
$questions_sql = "SELECT * FROM color_test_questions WHERE paper_id = ? ORDER BY created_at ASC";
$questions_stmt = $conn->prepare($questions_sql);
$questions_stmt->bind_param("i", $paper_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();
$questions = $questions_result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="breadcrumb">
            <a href="color.php"><i class="fas fa-arrow-left"></i> Back to Papers</a>
        </div>

        <div class="dashboard-header">
            <div>
                <h1>Add Questions to: <?php echo htmlspecialchars($paper['paper_name']); ?></h1>
                <p>Upload image questions with correct answer</p>
            </div>
            <button class="btn btn-primary" id="addQuestionBtn">
                <i class="fas fa-plus"></i> Add Question
            </button>
        </div>

        <!-- Questions Grid -->
        <div class="questions-grid">
            <?php if (empty($questions)): ?>
                <div class="empty-state">
                    <i class="fas fa-question-circle"></i>
                    <h3>No Questions Yet</h3>
                    <p>Add your first question to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('addQuestionBtn').click()">
                        <i class="fas fa-plus"></i> Add Question
                    </button>
                </div>
            <?php else: ?>
                <?php foreach($questions as $index => $question): ?>
                <div class="question-card">
                    <div class="question-header">
                        <span class="question-number">Question #<?php echo $index + 1; ?></span>
                        <button class="delete-btn" onclick="deleteQuestion(<?php echo $question['id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    
                    <div class="question-image">
                        <img src="display_color_image.php?id=<?php echo $question['id']; ?>" alt="Question Image">
                    </div>
                    
                    <div class="question-answer">
                        <span class="answer-label">Correct Answer:</span>
                        <span class="answer-value"><?php echo htmlspecialchars($question['correct_answer']); ?></span>
                    </div>
                    
                    <div class="question-date">
                        <i class="fas fa-calendar"></i>
                        <?php echo formatDate($question['created_at']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add Question Modal -->
<div class="modal" id="addQuestionModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle"></i> Add New Question</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="addQuestionForm" method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label for="questionImage">Upload Question Image *</label>
                <div class="image-upload-area" id="imageUploadArea">
                    <input type="file" id="questionImage" name="question_image" accept="image/*" required onchange="previewImage(this)">
                    <div class="upload-placeholder" id="uploadPlaceholder">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click or drag image here</p>
                        <small>Supported: JPG, PNG, GIF (Max 5MB)</small>
                    </div>
                    <div class="image-preview" id="imagePreview" style="display: none;">
                        <img id="previewImg" src="" alt="Preview">
                        <button type="button" class="remove-image" onclick="removeImage()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="correctAnswer">Correct Answer *</label>
                <input type="text" id="correctAnswer" name="correct_answer" required placeholder="Enter the correct answer (e.g., 5, Red, Circle, etc.)" maxlength="100">
                <small class="text-muted">Enter any text as the correct answer</small>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Question
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form -->
<form id="deleteForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="question_id" id="deleteQuestionId">
</form>

<style>
.breadcrumb {
    margin-bottom: 1.5rem;
}

.breadcrumb a {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 500;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.questions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.question-card {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.question-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--light);
}

.question-number {
    font-weight: 600;
    color: var(--primary-color);
    font-size: 1rem;
}

.delete-btn {
    background: #fee2e2;
    border: none;
    color: var(--danger-color);
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    cursor: pointer;
    transition: var(--transition);
}

.delete-btn:hover {
    background: var(--danger-color);
    color: white;
}

.question-image {
    width: 100%;
    height: 200px;
    background: var(--light);
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.question-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.question-answer {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    padding: 1rem;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.answer-label {
    color: #15803d;
    font-weight: 500;
    font-size: 0.9rem;
}

.answer-value {
    background: #16a34a;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-weight: 700;
    font-size: 1rem;
    word-break: break-word;
    max-width: 100%;
}

.question-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray);
    font-size: 0.85rem;
}

.question-date i {
    color: var(--primary-color);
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

/* Image Upload Area */
.image-upload-area {
    position: relative;
    min-height: 250px;
}

.image-upload-area input[type="file"] {
    position: absolute;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

.upload-placeholder {
    border: 2px dashed var(--gray-light);
    border-radius: 12px;
    padding: 3rem 2rem;
    text-align: center;
    transition: var(--transition);
    background: var(--light);
}

.image-upload-area:hover .upload-placeholder {
    border-color: var(--primary-color);
    background: #f0f9ff;
}

.upload-placeholder i {
    font-size: 3rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.upload-placeholder p {
    color: var(--dark);
    font-weight: 500;
    margin-bottom: 0.5rem;
}

.upload-placeholder small {
    color: var(--gray);
    font-size: 0.85rem;
}

.image-preview {
    position: relative;
    border: 2px solid var(--primary-color);
    border-radius: 12px;
    overflow: hidden;
    background: var(--light);
}

.image-preview img {
    width: 100%;
    height: 250px;
    object-fit: contain;
    display: block;
}

.remove-image {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    background: var(--danger-color);
    color: white;
    border: none;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    z-index: 3;
}

.remove-image:hover {
    background: #dc2626;
    transform: scale(1.1);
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
    max-width: 600px;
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

#addQuestionForm {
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

.form-group input[type="text"] {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--transition);
}

.form-group input[type="text"]:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.85rem;
}

.text-muted {
    color: var(--gray);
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
    .questions-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Modal handling
document.getElementById('addQuestionBtn').addEventListener('click', function() {
    document.getElementById('addQuestionModal').classList.add('show');
    document.body.style.overflow = 'hidden';
});

function closeModal() {
    document.getElementById('addQuestionModal').classList.remove('show');
    document.body.style.overflow = 'auto';
    
    // Reset form
    document.getElementById('addQuestionForm').reset();
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('uploadPlaceholder').style.display = 'block';
}

// Close modal when clicking outside
document.getElementById('addQuestionModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Image preview
function previewImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Check file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('uploadPlaceholder').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
}

// Remove image
function removeImage() {
    document.getElementById('questionImage').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('uploadPlaceholder').style.display = 'block';
}

// Delete question
function deleteQuestion(questionId) {
    if (confirm('Are you sure you want to delete this question?')) {
        document.getElementById('deleteQuestionId').value = questionId;
        document.getElementById('deleteForm').submit();
    }
}

// Form validation
document.getElementById('addQuestionForm').addEventListener('submit', function(e) {
    const imageInput = document.getElementById('questionImage');
    const answerInput = document.getElementById('correctAnswer');
    
    if (!imageInput.files || !imageInput.files[0]) {
        e.preventDefault();
        alert('Please upload an image');
        return;
    }
    
    if (!answerInput.value.trim()) {
        e.preventDefault();
        alert('Please enter the correct answer');
        return;
    }
});
</script>

<?php
$paper_stmt->close();
$questions_stmt->close();
$conn->close();
include 'footer.php';
?>