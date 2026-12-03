<?php
$page_title = "Edit Quiz";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

if (!isset($_GET['id'])) {
    header("Location: quizzes.php");
    exit;
}

$quiz_id = intval($_GET['id']);
$user_id = getCurrentUser();
$conn = getDBConnection();

// Get quiz details
$sql = "SELECT * FROM quizzes WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $quiz_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$quiz = $result->fetch_assoc();

if (!$quiz) {
    $_SESSION['error_message'] = "Quiz not found!";
    header("Location: quizzes.php");
    exit;
}
?>

<main class="main-content">
    <div class="container">
        <div class="breadcrumb">
            <a href="quizzes.php"><i class="fas fa-arrow-left"></i> Back to Quizzes</a>
        </div>

        <div class="dashboard-header">
            <div>
                <h1>Edit Quiz</h1>
                <p>Update quiz details and settings</p>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    echo $_SESSION['success_message']; 
                    unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="update_quiz.php">
                <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
                
                <div class="form-group">
                    <label for="quizTitle">Quiz Title *</label>
                    <input type="text" id="quizTitle" name="title" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="quizDescription">Description *</label>
                    <textarea id="quizDescription" name="description" rows="3" required><?php echo htmlspecialchars($quiz['description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quizCategory">Category *</label>
                        <select id="quizCategory" name="category" required>
                            <option value="">Select category</option>
                            <option value="programming" <?php echo $quiz['category'] === 'programming' ? 'selected' : ''; ?>>Programming</option>
                            <option value="design" <?php echo $quiz['category'] === 'design' ? 'selected' : ''; ?>>Design</option>
                            <option value="marketing" <?php echo $quiz['category'] === 'marketing' ? 'selected' : ''; ?>>Marketing</option>
                            <option value="business" <?php echo $quiz['category'] === 'business' ? 'selected' : ''; ?>>Business</option>
                            <option value="science" <?php echo $quiz['category'] === 'science' ? 'selected' : ''; ?>>Science</option>
                            <option value="mathematics" <?php echo $quiz['category'] === 'mathematics' ? 'selected' : ''; ?>>Mathematics</option>
                            <option value="languages" <?php echo $quiz['category'] === 'languages' ? 'selected' : ''; ?>>Languages</option>
                            <option value="other" <?php echo $quiz['category'] === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quizDifficulty">Difficulty *</label>
                        <select id="quizDifficulty" name="difficulty" required>
                            <option value="">Select difficulty</option>
                            <option value="beginner" <?php echo $quiz['difficulty'] === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                            <option value="intermediate" <?php echo $quiz['difficulty'] === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                            <option value="advanced" <?php echo $quiz['difficulty'] === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="timeLimit">Time Limit *</label>
                       <select id="timeLimit" name="time_limit" required>
    <option value="">Select time limit</option>

    <!-- Newly Added -->
    <option value="1" <?php echo $quiz['time_limit'] == 1 ? 'selected' : ''; ?>>1 minute</option>
    <option value="25" <?php echo $quiz['time_limit'] == 25 ? 'selected' : ''; ?>>25 minutes</option>
    <option value="50" <?php echo $quiz['time_limit'] == 50 ? 'selected' : ''; ?>>50 minutes</option>
    <option value="60" <?php echo $quiz['time_limit'] == 60 ? 'selected' : ''; ?>>60 minutes</option>

    <!-- Existing -->
    <option value="15" <?php echo $quiz['time_limit'] == 15 ? 'selected' : ''; ?>>15 minutes</option>
    <option value="30" <?php echo $quiz['time_limit'] == 30 ? 'selected' : ''; ?>>30 minutes</option>
    <option value="45" <?php echo $quiz['time_limit'] == 45 ? 'selected' : ''; ?>>45 minutes</option>
    <option value="90" <?php echo $quiz['time_limit'] == 90 ? 'selected' : ''; ?>>1.5 hours</option>
    <option value="120" <?php echo $quiz['time_limit'] == 120 ? 'selected' : ''; ?>>2 hours</option>
    <option value="150" <?php echo $quiz['time_limit'] == 150 ? 'selected' : ''; ?>>2.5 hours</option>
    <option value="180" <?php echo $quiz['time_limit'] == 180 ? 'selected' : ''; ?>>3 hours</option>
</select>

                    </div>
                    
                    <div class="form-group">
                        <label for="passingScore">Passing Score (%) *</label>
                        <input type="number" id="passingScore" name="passing_score" min="0" max="100" value="<?php echo $quiz['passing_score']; ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="validFrom">Valid From *</label>
                        <input type="datetime-local" id="validFrom" name="valid_from" value="<?php echo date('Y-m-d\TH:i', strtotime($quiz['valid_from'])); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="validTo">Valid To *</label>
                        <input type="datetime-local" id="validTo" name="valid_to" value="<?php echo date('Y-m-d\TH:i', strtotime($quiz['valid_to'])); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="canDoPaper">Number of Attempts Allowed *</label>
                    <input type="number" id="canDoPaper" name="can_do_paper" min="1" value="<?php echo $quiz['can_do_paper']; ?>" required>
                    <small>How many times can a user attempt this quiz?</small>
                </div>

                <div class="form-group">
                    <?php echo renderBatchPicker($conn, getItemBatchIds($conn, 'paper', $quiz['id']), 'batch_ids', 'quizBatchPicker'); ?>
                </div>

                <div class="form-group">
                    <label for="quizStatus">Quiz Status *</label>
                    <select id="quizStatus" name="status" required>
                        <option value="draft" <?php echo $quiz['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="active" <?php echo $quiz['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="closed" <?php echo $quiz['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="termsConditions">Terms & Conditions</label>
                    <textarea id="termsConditions" name="terms_conditions" rows="4"><?php echo htmlspecialchars($quiz['terms_conditions']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Quiz Settings</label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="shuffle_questions" value="1" <?php echo $quiz['shuffle_questions'] ? 'checked' : ''; ?>>
                            <span>Shuffle questions order</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="show_results" value="1" <?php echo $quiz['show_results'] ? 'checked' : ''; ?>>
                            <span>Show results immediately after completion</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="allow_retake" value="1" <?php echo $quiz['allow_retake'] ? 'checked' : ''; ?>>
                            <span>Allow retakes (if attempts remaining)</span>
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="quizzes.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Quiz
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
.form-card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-md);
    max-width: 900px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    padding-top: 2rem;
    border-top: 2px solid var(--gray-light);
    margin-top: 2rem;
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>
<?php echo renderBatchAssets(); ?>

<?php
$stmt->close();
$conn->close();
include 'footer.php';
?>