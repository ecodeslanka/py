<?php
$page_title = "Add Questions";
require_once 'config.php';

$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

if ($quiz_id === 0) {
    header("Location: quizzes.php");
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUser();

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

// Include header AFTER redirects, so header() works
include 'header.php';

// Get existing questions with their types
$sql = "SELECT q.*, qi.id as image_id,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = ? AND question_type = 'Reading') as reading_count,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = ? AND question_type = 'Listening') as listening_count
        FROM questions q 
        LEFT JOIN question_images qi ON q.id = qi.question_id
        WHERE q.quiz_id = ? 
        ORDER BY q.order_number ASC, q.id ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $quiz_id, $quiz_id, $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
$questions = $result->fetch_all(MYSQLI_ASSOC);

// Get counts for display
$reading_count = !empty($questions) ? $questions[0]['reading_count'] : 0;
$listening_count = !empty($questions) ? $questions[0]['listening_count'] : 0;

// Next question number for the "Add Question" form
$sql = "SELECT COALESCE(MAX(order_number), 0) + 1 AS next_no FROM questions WHERE quiz_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$next_number = intval($stmt->get_result()->fetch_assoc()['next_no']);
$total_questions = count($questions);
?>

<main class="main-content">
    <div class="container">
        <div class="breadcrumb">
            <a href="quizzes.php"><i class="fas fa-arrow-left"></i> Back to Quizzes</a>
        </div>

        <div class="quiz-header-section">
            <div>
                <h1><?php echo htmlspecialchars($quiz['title']); ?></h1>
                <p>Add and manage questions for this quiz</p>
                <div class="quiz-meta-info">
                    <span><i class="fas fa-clock"></i> <?php echo $quiz['time_limit']; ?> minutes</span>
                    <span><i class="fas fa-certificate"></i> Pass: <?php echo $quiz['passing_score']; ?>%</span>
                    <span><i class="fas fa-redo"></i> <?php echo $quiz['can_do_paper']; ?> attempts</span>
                    <span><i class="fas fa-book-reader"></i> Reading: <?php echo $reading_count; ?></span>
                    <span><i class="fas fa-headphones"></i> Listening: <?php echo $listening_count; ?></span>
                </div>
            </div>
            <div style="display: flex; gap: 1rem;">
                <button class="btn btn-success" id="bulkImportBtn">
                    <i class="fas fa-file-import"></i> Bulk Import
                </button>
                <button class="btn btn-primary" id="addQuestionBtn">
                    <i class="fas fa-plus"></i> Add Question
                </button>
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

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($questions)): ?>
        <!-- Bulk question number update -->
        <div class="number-bulk-bar">
            <div class="number-bulk-title">
                <i class="fas fa-sort-numeric-up"></i> Change question numbers
            </div>
            <div class="number-bulk-controls">
                <label>
                    Add
                    <input type="number" id="bulkAddAmount" value="20" step="1">
                </label>
                <label>
                    to
                    <select id="bulkAddScope">
                        <option value="all">All questions</option>
                        <option value="Reading">Reading questions</option>
                        <option value="Listening">Listening questions</option>
                    </select>
                </label>
                <button type="button" class="btn btn-primary" id="bulkAddBtn" onclick="bulkAddToNumbers()">
                    <i class="fas fa-sync-alt"></i> Update numbers
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Questions List -->
        <div class="questions-list">
            <?php if (empty($questions)): ?>
                <div class="empty-state">
                    <i class="fas fa-question-circle"></i>
                    <h3>No Questions Added Yet</h3>
                    <p>Start adding questions to your quiz or use bulk import</p>
                    <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1rem;">
                        <button class="btn btn-success" onclick="document.getElementById('bulkImportBtn').click()">
                            <i class="fas fa-file-import"></i> Bulk Import
                        </button>
                        <button class="btn btn-primary" onclick="document.getElementById('addQuestionBtn').click()">
                            <i class="fas fa-plus"></i> Add First Question
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach($questions as $index => $question): 
                    // Get options for this question
                    $opt_sql = "SELECT * FROM options WHERE question_id = ?";
                    $opt_stmt = $conn->prepare($opt_sql);
                    $opt_stmt->bind_param("i", $question['id']);
                    $opt_stmt->execute();
                    $options_result = $opt_stmt->get_result();
                    $options = $options_result->fetch_all(MYSQLI_ASSOC);

                    $question_no = !empty($question['order_number']) ? intval($question['order_number']) : $index + 1;
                ?>
                <div class="question-card">
                    <div class="question-card-header">
                        <h3 class="question-no-edit">
                            Question
                            <input type="number"
                                   class="question-no-input"
                                   value="<?php echo $question_no; ?>"
                                   data-original="<?php echo $question_no; ?>"
                                   min="1"
                                   title="Type any question number and press Enter"
                                   onchange="saveQuestionNumber(this, <?php echo $question['id']; ?>)"
                                   onkeydown="if(event.key==='Enter'){event.preventDefault(); this.blur();}">
                        </h3>
                        <div class="question-actions">
                            <a href="edit_question.php?id=<?php echo $question['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="btn-icon" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button class="btn-icon" onclick="deleteQuestion(<?php echo $question['id']; ?>)" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="question-content">
                        <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>
                        
                        <?php if ($question['image_id']): ?>
                            <div class="question-media">
                                <img src="get_image.php?id=<?php echo $question['image_id']; ?>" alt="Question Image" class="question-image">
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($question['audio_path']): ?>
                            <div class="question-media">
                                <audio controls class="question-audio">
                                    <source src="<?php echo htmlspecialchars($question['audio_path']); ?>" type="audio/mpeg">
                                    Your browser does not support the audio element.
                                </audio>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($question['question_type'] !== 'short'): ?>
                            <div class="options-list">
                                <?php foreach($options as $option): ?>
                                    <div class="option-item <?php echo $option['is_correct'] ? 'correct' : ''; ?>">
                                        <span class="option-marker">
                                            <?php if ($option['is_correct']): ?>
                                                <i class="fas fa-check-circle"></i>
                                            <?php else: ?>
                                                <i class="far fa-circle"></i>
                                            <?php endif; ?>
                                        </span>
                                        <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="question-meta">
                            <span class="badge badge-<?php echo strtolower($question['question_type']); ?>">
                                <?php echo ucfirst(str_replace('-', ' ', $question['question_type'])); ?>
                            </span>
                            <span><?php echo number_format($question['points'], 2); ?> point(s)</span>
                        </div>
                    </div>
                </div>
                <?php 
                    $opt_stmt->close();
                endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="action-buttons">
            <a href="quizzes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Quizzes
            </a>
            <button class="btn btn-primary" onclick="document.getElementById('addQuestionBtn').click()">
                <i class="fas fa-plus"></i> Add Another Question
            </button>
        </div>
    </div>
</main>

<!-- Bulk Import Modal -->
<div class="modal" id="bulkImportModal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2><i class="fas fa-file-import"></i> Bulk Import Questions</h2>
            <button class="close-modal" id="closeBulkImportModal">&times;</button>
        </div>
        <form id="bulkImportForm" method="POST" action="bulk_import_questions.php">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            
            <div class="import-instructions">
                <h3><i class="fas fa-info-circle"></i> Instructions:</h3>
                <ul>
                    <li>Paste questions one per line</li>
                    <li>First 20 questions will be set as <strong>Reading</strong> type</li>
                    <li>Next 20 questions will be set as <strong>Listening</strong> type</li>
                    <li>Options will be automatically distributed (4 options per question by default)</li>
                    <li>You can change question types and add more options later</li>
                </ul>
            </div>

            <div class="form-group">
                <label for="bulkQuestions">
                    <i class="fas fa-clipboard-list"></i> Paste Questions (One per line) *
                </label>
                <textarea id="bulkQuestions" name="bulk_questions" rows="10" required 
                          placeholder="Question 1&#10;Question 2&#10;Question 3&#10;..."></textarea>
                <small id="questionCount">0 questions</small>
            </div>

            <div class="form-group">
                <label for="bulkOptions">
                    <i class="fas fa-list"></i> Paste Options (One per line) *
                </label>
                <textarea id="bulkOptions" name="bulk_options" rows="10" required 
                          placeholder="Option 1&#10;Option 2&#10;Option 3&#10;Option 4&#10;..."></textarea>
                <small id="optionCount">0 options</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="optionsPerQuestion">Options Per Question *</label>
                    <input type="number" id="optionsPerQuestion" name="options_per_question" 
                           min="2" max="6" value="4" required>
                    <small>Number of options for each question</small>
                </div>
                
                <div class="form-group">
                    <label for="defaultPoints">Points Per Question *</label>
                    <input type="number" id="defaultPoints" name="default_points" 
                           min="0.1" step="0.1" value="1" required>
                    <small>Supports decimal values (e.g., 0.5, 1.5, 2.25)</small>
                </div>
            </div>

            <div class="form-group">
                <label for="correctAnswerPattern">Correct Answer Pattern *</label>
                <input type="text" id="correctAnswerPattern" name="correct_answer_pattern" 
                       placeholder="e.g., 0,1,0,1 or 1,2,3,0" required>
                <small>Comma-separated indices (0-based) of correct options for each question. Example: "0,1,0" means 1st option correct for Q1, 2nd for Q2, 1st for Q3</small>
            </div>

            <div class="import-preview" id="importPreview" style="display: none;">
                <h3><i class="fas fa-eye"></i> Preview:</h3>
                <div id="previewContent"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBulkImport">Cancel</button>
                <button type="button" class="btn btn-info" id="previewImport">
                    <i class="fas fa-eye"></i> Preview
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-upload"></i> Import Questions
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Question Modal -->
<div class="modal" id="addQuestionModal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2><i class="fas fa-question-circle"></i> Add New Question</h2>
            <button class="close-modal" id="closeQuestionModal">&times;</button>
        </div>
        <form id="addQuestionForm" method="POST" action="save_question.php" enctype="multipart/form-data">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            
            <div class="form-group">
                <label for="questionText">Question Text *</label>
                <textarea id="questionText" name="question_text" rows="3" required placeholder="Enter your question here"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="questionNumber">Question No</label>
                    <input type="number" id="questionNumber" name="question_number"
                           min="1" placeholder="<?php echo $next_number; ?>">
                    <small>Type any number you like. Leave empty to use <?php echo $next_number; ?></small>
                </div>

                <div class="form-group">
                    <label for="questionType">Question Type *</label>
                    <select id="questionType" name="question_type" required onchange="handleQuestionTypeChange()">
                        <option value="Reading">Reading</option>
                        <option value="Listening">Listening</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="questionPoints">Points *</label>
                    <input type="number" id="questionPoints" name="points" min="0.1" step="0.1" value="1" required>
                    <small>Supports decimal values (e.g., 0.5, 1.5, 2.25)</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="questionImage">
                        <i class="fas fa-image"></i> Upload Image (Optional)
                    </label>
                    <input type="file" id="questionImage" name="question_image" accept="image/*" onchange="previewImage(this)">
                    <small>Max size: 10MB. Formats: JPG, PNG, GIF, WEBP</small>
                    <div id="imagePreview" class="file-preview"></div>
                </div>
                
                <div class="form-group">
                    <label for="questionAudio">
                        <i class="fas fa-music"></i> Upload Audio (Optional)
                    </label>
                    <input type="file" id="questionAudio" name="question_audio" accept="audio/*" onchange="previewAudio(this)">
                    <small>Max size: 10MB. Formats: MP3, WAV</small>
                    <div id="audioPreview" class="file-preview"></div>
                </div>
            </div>

            <div id="optionsSection">
                <div class="form-group">
                    <label>Answer Options *</label>
                    <div id="optionsContainer">
                        <!-- Default 4 options are generated by JavaScript (resetToDefaultOptions) -->
                    </div>
                    <button type="button" class="btn btn-secondary" id="addOptionBtn" onclick="addOptionInput()">
                        <i class="fas fa-plus"></i> Add Option
                    </button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelQuestion">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Question
                </button>
            </div>
        </form>
    </div>
</div>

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
    font-weight: 600;
    transition: var(--transition);
}

.breadcrumb a:hover {
    gap: 0.75rem;
}

.quiz-header-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 2px solid var(--gray-light);
}

.quiz-meta-info {
    display: flex;
    gap: 1.5rem;
    margin-top: 1rem;
    color: var(--gray);
    flex-wrap: wrap;
}

.quiz-meta-info span {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.quiz-meta-info i {
    color: var(--primary-color);
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: var(--border-radius);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.alert-success {
    background: #d1fae5;
    color: var(--success-color);
    border: 1px solid var(--success-color);
}

.alert-error {
    background: #fee2e2;
    color: var(--danger-color);
    border: 1px solid var(--danger-color);
}

.questions-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.question-card {
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: var(--transition);
}

.question-card:hover {
    box-shadow: var(--shadow-lg);
}

.question-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.25rem 1.5rem;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: var(--white);
}

.question-card-header h3 {
    margin: 0;
    font-size: 1.1rem;
}

/* Bulk question number bar */
.number-bulk-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    background: var(--white);
    border: 2px solid var(--gray-light);
    border-radius: var(--border-radius);
}

.number-bulk-title {
    font-weight: 600;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.number-bulk-title i {
    color: var(--primary-color);
}

.number-bulk-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.number-bulk-controls label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray);
    font-weight: 600;
}

.number-bulk-controls input,
.number-bulk-controls select {
    padding: 0.5rem 0.75rem;
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
}

.number-bulk-controls input {
    width: 80px;
    text-align: center;
}

.number-bulk-controls input:focus,
.number-bulk-controls select:focus {
    outline: none;
    border-color: var(--primary-color);
}

/* Editable question number */
.question-no-edit {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.question-no-input {
    width: 70px;
    padding: 0.25rem 0.5rem;
    font-size: 1rem;
    font-weight: 600;
    color: var(--white);
    background: rgba(255, 255, 255, 0.2);
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-radius: 6px;
    text-align: center;
    transition: var(--transition);
}

.question-no-input:hover {
    border-color: rgba(255, 255, 255, 0.7);
}

.question-no-input:focus {
    outline: none;
    background: rgba(255, 255, 255, 0.3);
    border-color: var(--white);
}

.question-no-input:disabled {
    opacity: 0.6;
    cursor: wait;
}

.question-actions {
    display: flex;
    gap: 0.5rem;
}

.question-actions .btn-icon {
    color: var(--white);
    background: rgba(255, 255, 255, 0.2);
}

.question-actions .btn-icon:hover {
    background: rgba(255, 255, 255, 0.3);
}

.question-content {
    padding: 1.5rem;
}

.question-text {
    font-size: 1.1rem;
    color: var(--dark);
    margin-bottom: 1rem;
    line-height: 1.6;
}

.question-media {
    margin: 1rem 0;
}

.question-image {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: var(--shadow-md);
}

.question-audio {
    width: 100%;
    max-width: 500px;
}

.options-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin: 1.5rem 0;
}

.option-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    background: var(--light);
    border-radius: 8px;
    border: 2px solid transparent;
    transition: var(--transition);
}

.option-item.correct {
    background: #d1fae5;
    border-color: var(--success-color);
}

.option-marker {
    font-size: 1.2rem;
}

.option-item.correct .option-marker {
    color: var(--success-color);
}

.option-item:not(.correct) .option-marker {
    color: var(--gray);
}

.question-meta {
    display: flex;
    gap: 1rem;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid var(--gray-light);
    color: var(--gray);
    font-size: 0.9rem;
}

.badge {
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.badge-multiple {
    background: #dbeafe;
    color: var(--info-color);
}

.badge-true-false {
    background: #fef3c7;
    color: var(--warning-color);
}

.badge-short {
    background: #e0e7ff;
    color: var(--secondary-color);
}

.badge-reading {
    background: #dbeafe;
    color: #1e40af;
}

.badge-listening {
    background: #fce7f3;
    color: #ec4899;
}

.action-buttons {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding-top: 2rem;
    border-top: 2px solid var(--gray-light);
}

.modal-large {
    max-width: 900px;
}

/* Bulk Import Styles */
.import-instructions {
    background: #e0f2fe;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    border-left: 4px solid var(--info-color);
}

.import-instructions h3 {
    margin-top: 0;
    color: var(--info-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1.1rem;
}

.import-instructions ul {
    margin: 1rem 0 0 0;
    padding-left: 1.5rem;
}

.import-instructions li {
    margin: 0.5rem 0;
    color: var(--dark);
    line-height: 1.6;
}

.import-preview {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 8px;
    margin-top: 1.5rem;
    max-height: 500px;
    overflow-y: auto;
    border: 2px solid var(--gray-light);
}

.import-preview h3 {
    margin-top: 0;
    margin-bottom: 1.5rem;
    color: var(--primary-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1.1rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--gray-light);
}

.preview-question {
    background: var(--white);
    padding: 1.25rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border-left: 4px solid var(--primary-color);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    transition: var(--transition);
}

.preview-question:hover {
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    transform: translateX(2px);
}

.preview-question-header {
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.preview-question-header span:first-child {
    flex: 1;
    line-height: 1.5;
}

.preview-question-type {
    font-size: 0.75rem;
    padding: 0.35rem 0.85rem;
    border-radius: 16px;
    background: #dbeafe;
    color: var(--info-color);
    font-weight: 600;
    text-transform: uppercase;
    white-space: nowrap;
    flex-shrink: 0;
}

.preview-question-type.type-reading {
    background: #dbeafe;
    color: #1e40af;
}

.preview-question-type.type-listening {
    background: #fce7f3;
    color: #ec4899;
}

.preview-question-type.type-multiple {
    background: #e0e7ff;
    color: #6366f1;
}

.preview-options {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-top: 1rem;
}

.preview-option {
    padding: 0.75rem 1rem;
    margin: 0;
    background: var(--light);
    border-radius: 6px;
    font-size: 0.9rem;
    color: var(--dark);
    border: 2px solid transparent;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.preview-option:hover {
    background: #e0f2fe;
    border-color: #bfdbfe;
}

.preview-option.correct {
    background: #d1fae5;
    color: var(--success-color);
    font-weight: 600;
    border-color: var(--success-color);
}

.btn-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: var(--white);
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(16, 185, 129, 0.3);
}

.btn-info {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: var(--white);
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
}

.btn-info:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(59, 130, 246, 0.3);
}

/* Scrollbar styling for preview */
.import-preview::-webkit-scrollbar {
    width: 8px;
}

.import-preview::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.import-preview::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

.import-preview::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Option input enhanced styles */
.option-input-group-enhanced {
    background: var(--light);
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border: 2px solid var(--gray-light);
    transition: var(--transition);
}

.option-input-group-enhanced:hover {
    border-color: var(--primary-color);
}

.option-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.option-header input[type="radio"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: var(--primary-color);
}

.option-number {
    font-weight: 600;
    color: var(--primary-color);
    flex: 1;
}

.option-text-input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
    margin-bottom: 1rem;
}

.option-text-input:focus {
    outline: none;
    border-color: var(--primary-color);
}

.option-media-upload {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.media-upload-item {
    background: var(--white);
    padding: 1rem;
    border-radius: 8px;
    border: 2px dashed var(--gray-light);
}

.media-upload-item label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--dark);
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    cursor: pointer;
}

.media-upload-item label i {
    color: var(--primary-color);
}

.media-upload-item input[type="file"] {
    width: 100%;
    padding: 0.5rem;
    border: none;
    font-size: 0.85rem;
    cursor: pointer;
}

.option-preview {
    margin-top: 0.75rem;
}

.option-preview img {
    max-width: 150px;
    max-height: 150px;
    border-radius: 8px;
    box-shadow: var(--shadow-md);
}

.option-preview audio {
    width: 100%;
    max-width: 250px;
}

.option-preview-item {
    position: relative;
    display: inline-block;
}

.remove-preview-btn {
    position: absolute;
    top: -8px;
    right: -8px;
    background: var(--danger-color);
    color: var(--white);
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
}

.remove-option-btn {
    color: var(--danger-color);
}

.remove-option-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.file-preview {
    margin-top: 0.75rem;
}

.file-preview img {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: var(--shadow-md);
}

.file-preview audio {
    width: 100%;
    max-width: 300px;
}

input[type="file"] {
    padding: 0.5rem;
    border: 2px dashed var(--gray-light);
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition);
}

input[type="file"]:hover {
    border-color: var(--primary-color);
}

@media (max-width: 768px) {
    .quiz-header-section {
        flex-direction: column;
        gap: 1rem;
    }

    .quiz-meta-info {
        flex-direction: column;
        gap: 0.5rem;
    }

    .action-buttons {
        flex-direction: column;
    }

    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
const QUIZ_ID = <?php echo $quiz_id; ?>;
let optionCounter = 0;

// Build the default 4 options when the page loads
document.addEventListener('DOMContentLoaded', resetToDefaultOptions);

// ============ Editable question number ============
function saveQuestionNumber(input, questionId) {
    const newNo = parseInt(input.value, 10);
    const oldNo = parseInt(input.dataset.original, 10);
    if (isNaN(newNo) || newNo < 1) {
        alert('Please enter a question number of 1 or more');
        input.value = oldNo;
        return;
    }
    if (newNo === oldNo) return;

    const formData = new FormData();
    formData.append('question_id', questionId);
    formData.append('quiz_id', QUIZ_ID);
    formData.append('new_number', newNo);

    input.disabled = true;
    fetch('update_question_number.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Could not update question number');
                input.value = oldNo;
                input.disabled = false;
            }
        })
        .catch(() => {
            alert('Network error. Please try again.');
            input.value = oldNo;
            input.disabled = false;
        });
}

// ============ Add +N to all question numbers (one click) ============
function bulkAddToNumbers() {
    const amount = parseInt(document.getElementById('bulkAddAmount').value, 10);
    const scope = document.getElementById('bulkAddScope').value;
    const scopeText = document.getElementById('bulkAddScope').selectedOptions[0].text.toLowerCase();

    if (isNaN(amount) || amount === 0) {
        alert('Enter a number other than 0 (for example 20, or -20 to go back)');
        return;
    }

    const sign = amount > 0 ? '+' : '';
    if (!confirm(`Change the numbers of ${scopeText} by ${sign}${amount}?\nExample: question 1 becomes ${1 + amount}.`)) {
        return;
    }

    const formData = new FormData();
    formData.append('quiz_id', QUIZ_ID);
    formData.append('amount', amount);
    formData.append('scope', scope);

    const btn = document.getElementById('bulkAddBtn');
    btn.disabled = true;
    fetch('bulk_update_question_numbers.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Could not update question numbers');
                btn.disabled = false;
            }
        })
        .catch(() => {
            alert('Network error. Please try again.');
            btn.disabled = false;
        });
}

// ============ Bulk Import Modal ============
document.getElementById('bulkImportBtn').addEventListener('click', function() {
    document.getElementById('bulkImportModal').classList.add('show');
    document.body.style.overflow = 'hidden';
});

document.getElementById('closeBulkImportModal').addEventListener('click', closeBulkImportModal);
document.getElementById('cancelBulkImport').addEventListener('click', closeBulkImportModal);

function closeBulkImportModal() {
    document.getElementById('bulkImportModal').classList.remove('show');
    document.body.style.overflow = 'auto';
    document.getElementById('bulkImportForm').reset();
    document.getElementById('importPreview').style.display = 'none';
    document.getElementById('questionCount').textContent = '0 questions';
    document.getElementById('optionCount').textContent = '0 options';
}

// Count questions and options
document.getElementById('bulkQuestions').addEventListener('input', function() {
    const questions = this.value.trim().split('\n').filter(q => q.trim() !== '');
    document.getElementById('questionCount').textContent = `${questions.length} questions`;
});

document.getElementById('bulkOptions').addEventListener('input', function() {
    const options = this.value.trim().split('\n').filter(o => o.trim() !== '');
    document.getElementById('optionCount').textContent = `${options.length} options`;
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Preview import
document.getElementById('previewImport').addEventListener('click', function() {
    const questions = document.getElementById('bulkQuestions').value.trim().split('\n').filter(q => q.trim() !== '');
    const options = document.getElementById('bulkOptions').value.trim().split('\n').filter(o => o.trim() !== '');
    const optionsPerQuestion = parseInt(document.getElementById('optionsPerQuestion').value);
    const correctPattern = document.getElementById('correctAnswerPattern').value.trim().split(',').map(x => parseInt(x.trim()));
    
    if (questions.length === 0 || options.length === 0) {
        alert('Please enter both questions and options');
        return;
    }
    
    if (options.length < questions.length * optionsPerQuestion) {
        alert(`You need at least ${questions.length * optionsPerQuestion} options for ${questions.length} questions with ${optionsPerQuestion} options each`);
        return;
    }
    
    let previewHTML = '';
    let optionIndex = 0;
    
    questions.forEach((question, qIndex) => {
        const questionType = qIndex < 20 ? 'Reading' : 'Listening';
        const correctIndex = correctPattern[qIndex % correctPattern.length] || 0;
        const shortText = question.substring(0, 50) + (question.length > 50 ? '...' : '');
        
        previewHTML += `
            <div class="preview-question">
                <div class="preview-question-header">
                    <span>Q${qIndex + 1}: ${escapeHtml(shortText)}</span>
                    <span class="preview-question-type type-${questionType.toLowerCase()}">${questionType}</span>
                </div>
                <div class="preview-options">
        `;
        
        for (let i = 0; i < optionsPerQuestion && optionIndex < options.length; i++) {
            const isCorrect = i === correctIndex;
            previewHTML += `
                <div class="preview-option ${isCorrect ? 'correct' : ''}">
                    ${isCorrect ? '✓ ' : '○ '}${escapeHtml(options[optionIndex])}
                </div>
            `;
            optionIndex++;
        }
        
        previewHTML += `
                </div>
            </div>
        `;
    });
    
    document.getElementById('previewContent').innerHTML = previewHTML;
    document.getElementById('importPreview').style.display = 'block';
});

// Close modal when clicking outside
document.getElementById('bulkImportModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBulkImportModal();
    }
});

// ============ Add Question Modal ============
document.getElementById('addQuestionBtn').addEventListener('click', function() {
    document.getElementById('addQuestionModal').classList.add('show');
    document.body.style.overflow = 'hidden';
});

document.getElementById('closeQuestionModal').addEventListener('click', closeQuestionModal);
document.getElementById('cancelQuestion').addEventListener('click', closeQuestionModal);

function closeQuestionModal() {
    document.getElementById('addQuestionModal').classList.remove('show');
    document.body.style.overflow = 'auto';
    document.getElementById('addQuestionForm').reset();
    document.getElementById('imagePreview').innerHTML = '';
    document.getElementById('audioPreview').innerHTML = '';
    resetToDefaultOptions();
}

document.getElementById('addQuestionModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeQuestionModal();
    }
});

// Handle question type change
function handleQuestionTypeChange() {
    const questionType = document.getElementById('questionType').value;
    const optionsSection = document.getElementById('optionsSection');
    const optionsContainer = document.getElementById('optionsContainer');
    
    if (questionType === 'short') {
        optionsSection.style.display = 'none';
    } else if (questionType === 'true-false') {
        optionsSection.style.display = 'block';
        optionsContainer.innerHTML = '';
        addOptionToContainer(0, 'True');
        addOptionToContainer(1, 'False');
        document.getElementById('addOptionBtn').style.display = 'none';
        optionCounter = 2;
    } else {
        optionsSection.style.display = 'block';
        if (optionsContainer.children.length < 4) {
            resetToDefaultOptions();
        }
        document.getElementById('addOptionBtn').style.display = 'inline-flex';
    }
}

function resetToDefaultOptions() {
    const container = document.getElementById('optionsContainer');
    container.innerHTML = '';
    for (let i = 0; i < 4; i++) {
        addOptionToContainer(i);
    }
    optionCounter = 4;
}

// fixedText: used for True/False (read-only option text)
function addOptionToContainer(index, fixedText = null) {
    const container = document.getElementById('optionsContainer');
    const newOption = document.createElement('div');
    newOption.className = 'option-input-group-enhanced';

    const label = fixedText ? fixedText : `Option ${index + 1}`;
    const textInput = fixedText
        ? `<input type="text" name="options[${index}][text]" value="${fixedText}" readonly required class="option-text-input">`
        : `<input type="text" name="options[${index}][text]" placeholder="Enter option text" required class="option-text-input">`;
    const removeBtn = fixedText ? '' : `
            <button type="button" class="btn-icon remove-option-btn" onclick="removeOptionInput(this)" ${index < 4 ? 'disabled' : ''}>
                <i class="fas fa-times"></i>
            </button>`;

    newOption.innerHTML = `
        <div class="option-header">
            <input type="radio" name="correct_option" value="${index}" required>
            <span class="option-number">${label}</span>
            ${removeBtn}
        </div>
        ${textInput}
        
        <div class="option-media-upload">
            <div class="media-upload-item">
                <label>
                    <i class="fas fa-image"></i> Option Image
                    <input type="file" name="options[${index}][image]" accept="image/*" onchange="previewOptionImage(this, ${index})" class="option-image-input">
                </label>
                <div id="optionImagePreview${index}" class="option-preview"></div>
            </div>
            
            <div class="media-upload-item">
                <label>
                    <i class="fas fa-music"></i> Option Audio
                    <input type="file" name="options[${index}][audio]" accept="audio/*" onchange="previewOptionAudio(this, ${index})" class="option-audio-input">
                </label>
                <div id="optionAudioPreview${index}" class="option-preview"></div>
            </div>
        </div>
    `;
    container.appendChild(newOption);
}

// Add option input
function addOptionInput() {
    addOptionToContainer(optionCounter);
    optionCounter++;
}

// Remove option input
function removeOptionInput(button) {
    const container = document.getElementById('optionsContainer');
    if (container.children.length > 4) {
        button.closest('.option-input-group-enhanced').remove();
        updateOptionNumbers();
        optionCounter = container.children.length;
    }
}

// Update option numbers and radio values
function updateOptionNumbers() {
    const container = document.getElementById('optionsContainer');
    Array.from(container.children).forEach((option, index) => {
        const radio = option.querySelector('input[type="radio"]');
        const numberSpan = option.querySelector('.option-number');
        const textInput = option.querySelector('.option-text-input');
        const removeBtn = option.querySelector('.remove-option-btn');
        const imageInput = option.querySelector('.option-image-input');
        const audioInput = option.querySelector('.option-audio-input');
        const imagePreview = option.querySelector('[id^="optionImagePreview"]');
        const audioPreview = option.querySelector('[id^="optionAudioPreview"]');
        
        radio.value = index;
        numberSpan.textContent = `Option ${index + 1}`;
        textInput.name = `options[${index}][text]`;
        
        if (imageInput) {
            imageInput.name = `options[${index}][image]`;
            imageInput.setAttribute('onchange', `previewOptionImage(this, ${index})`);
        }
        if (audioInput) {
            audioInput.name = `options[${index}][audio]`;
            audioInput.setAttribute('onchange', `previewOptionAudio(this, ${index})`);
        }
        if (imagePreview) imagePreview.id = `optionImagePreview${index}`;
        if (audioPreview) audioPreview.id = `optionAudioPreview${index}`;
        if (removeBtn) removeBtn.disabled = index < 4;
    });
}

// ============ File previews ============
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const AUDIO_TYPES = ['audio/mpeg', 'audio/mp3', 'audio/wav'];
const MAX_SIZE = 10485760; // 10MB

function validateFile(input, allowedTypes, kind) {
    const file = input.files[0];
    if (file.size > MAX_SIZE) {
        alert(`${kind} file size must be less than 10MB`);
        input.value = '';
        return false;
    }
    if (!allowedTypes.includes(file.type)) {
        alert(kind === 'Image'
            ? 'Invalid image format. Please use JPG, PNG, GIF, or WEBP'
            : 'Invalid audio format. Please use MP3 or WAV');
        input.value = '';
        return false;
    }
    return true;
}

// Preview option image
function previewOptionImage(input, index) {
    const preview = document.getElementById('optionImagePreview' + index);
    preview.innerHTML = '';
    if (!(input.files && input.files[0])) return;
    if (!validateFile(input, IMAGE_TYPES, 'Image')) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        const wrapper = document.createElement('div');
        wrapper.className = 'option-preview-item';

        const img = document.createElement('img');
        img.src = e.target.result;

        const removeBtn = document.createElement('button');
        removeBtn.className = 'remove-preview-btn';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        removeBtn.type = 'button';
        removeBtn.onclick = function() {
            input.value = '';
            preview.innerHTML = '';
        };

        wrapper.appendChild(img);
        wrapper.appendChild(removeBtn);
        preview.appendChild(wrapper);
    };
    reader.readAsDataURL(input.files[0]);
}

// Preview option audio
function previewOptionAudio(input, index) {
    const preview = document.getElementById('optionAudioPreview' + index);
    preview.innerHTML = '';
    if (!(input.files && input.files[0])) return;
    if (!validateFile(input, AUDIO_TYPES, 'Audio')) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        const wrapper = document.createElement('div');
        wrapper.className = 'option-preview-item';

        const audio = document.createElement('audio');
        audio.controls = true;
        audio.src = e.target.result;

        const removeBtn = document.createElement('button');
        removeBtn.className = 'remove-preview-btn';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        removeBtn.type = 'button';
        removeBtn.style.position = 'relative';
        removeBtn.style.top = '0';
        removeBtn.style.right = '0';
        removeBtn.style.marginTop = '0.5rem';
        removeBtn.onclick = function() {
            input.value = '';
            preview.innerHTML = '';
        };

        wrapper.appendChild(audio);
        wrapper.appendChild(removeBtn);
        preview.appendChild(wrapper);
    };
    reader.readAsDataURL(input.files[0]);
}

// Preview main question image
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    if (!(input.files && input.files[0])) return;
    if (!validateFile(input, IMAGE_TYPES, 'Image')) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.createElement('img');
        img.src = e.target.result;
        preview.appendChild(img);
    };
    reader.readAsDataURL(input.files[0]);
}

// Preview main question audio
function previewAudio(input) {
    const preview = document.getElementById('audioPreview');
    preview.innerHTML = '';
    if (!(input.files && input.files[0])) return;
    if (!validateFile(input, AUDIO_TYPES, 'Audio')) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        const audio = document.createElement('audio');
        audio.controls = true;
        audio.src = e.target.result;
        preview.appendChild(audio);
    };
    reader.readAsDataURL(input.files[0]);
}

// Delete question
function deleteQuestion(questionId) {
    if (confirm('Are you sure you want to delete this question? This action cannot be undone.')) {
        window.location.href = 'delete_question.php?id=' + questionId + '&quiz_id=' + QUIZ_ID;
    }
}
</script>

<?php
$stmt->close();
$conn->close();
include 'footer.php';
?>
