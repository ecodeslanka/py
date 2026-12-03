<?php
$page_title = "Quiz Result";
require_once 'config.php';
include 'header.php';

if (!isset($_GET['attempt_id'])) {
    header("Location: index.php");
    exit;
}

$attempt_id = intval($_GET['attempt_id']);
$user_id = getCurrentUser();
$conn = getDBConnection();

// Get attempt details
$attempt_sql = "SELECT qa.*, q.title, q.passing_score 
                FROM quiz_attempts qa 
                JOIN quizzes q ON qa.quiz_id = q.id 
                WHERE qa.id = ? AND qa.user_id = ?";
$attempt_stmt = $conn->prepare($attempt_sql);
$attempt_stmt->bind_param("ii", $attempt_id, $user_id);
$attempt_stmt->execute();
$attempt_result = $attempt_stmt->get_result();
$attempt = $attempt_result->fetch_assoc();

if (!$attempt) {
    $_SESSION['error_message'] = "Quiz attempt not found!";
    header("Location: index.php");
    exit;
}

$passed = $attempt['score'] >= $attempt['passing_score'];
$time_minutes = floor($attempt['time_taken'] / 60);
$time_seconds = $attempt['time_taken'] % 60;

// Get user answers details
$answers_sql = "SELECT ua.*, q.question_text, q.question_type, q.points,
                o.option_text as selected_option,
                (SELECT option_text FROM options WHERE question_id = q.id AND is_correct = 1 LIMIT 1) as correct_option
                FROM user_answers ua
                JOIN questions q ON ua.question_id = q.id
                LEFT JOIN options o ON ua.option_id = o.id
                WHERE ua.attempt_id = ?
                ORDER BY q.order_number";
$answers_stmt = $conn->prepare($answers_sql);
$answers_stmt->bind_param("i", $attempt_id);
$answers_stmt->execute();
$answers_result = $answers_stmt->get_result();
$user_answers = $answers_result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="result-header">
            <div class="result-icon <?php echo $passed ? 'success' : 'failed'; ?>">
                <i class="fas fa-<?php echo $passed ? 'check-circle' : 'times-circle'; ?>"></i>
            </div>
            <h1><?php echo $passed ? 'Congratulations!' : 'Quiz Completed'; ?></h1>
            <h2><?php echo htmlspecialchars($attempt['title']); ?></h2>
        </div>

        <div class="result-summary">
            <div class="summary-card <?php echo $passed ? 'pass' : 'fail'; ?>">
                <div class="summary-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="summary-content">
                    <h3>Final Score</h3>
                    <div class="score-display"><?php echo round($attempt['score'], 2); ?>%</div>
                    <p><?php echo $passed ? 'You Passed!' : 'Keep Practicing!'; ?></p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-item">
                    <i class="fas fa-check-circle"></i>
                    <div class="stat-value"><?php echo $attempt['correct_answers']; ?></div>
                    <div class="stat-label">Correct Answers</div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-question-circle"></i>
                    <div class="stat-value"><?php echo $attempt['total_questions']; ?></div>
                    <div class="stat-label">Total Questions</div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-clock"></i>
                    <div class="stat-value"><?php echo $time_minutes; ?>m <?php echo $time_seconds; ?>s</div>
                    <div class="stat-label">Time Taken</div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-percentage"></i>
                    <div class="stat-value"><?php echo $attempt['passing_score']; ?>%</div>
                    <div class="stat-label">Passing Score</div>
                </div>
            </div>
        </div>

        <div class="review-section">
            <h3><i class="fas fa-clipboard-check"></i> Answer Review</h3>
            
            <?php foreach ($user_answers as $index => $answer): ?>
            <div class="review-card <?php echo $answer['is_correct'] ? 'correct' : ($answer['question_type'] === 'short' ? 'neutral' : 'incorrect'); ?>">
                <div class="review-header">
                    <div class="review-number">Question <?php echo $index + 1; ?></div>
                    <div class="review-badge">
                        <?php if ($answer['question_type'] === 'short'): ?>
                            <span class="badge badge-info">Short Answer</span>
                        <?php elseif ($answer['is_correct']): ?>
                            <i class="fas fa-check-circle"></i> Correct
                        <?php else: ?>
                            <i class="fas fa-times-circle"></i> Incorrect
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="review-question">
                    <?php echo htmlspecialchars($answer['question_text']); ?>
                </div>
                
                <?php if ($answer['question_type'] === 'short'): ?>
                    <div class="review-answer">
                        <strong>Your Answer:</strong>
                        <p><?php echo htmlspecialchars($answer['answer_text']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="review-answers">
                        <div class="answer-row">
                            <strong>Your Answer:</strong>
                            <span class="answer-value <?php echo $answer['is_correct'] ? 'correct-answer' : 'wrong-answer'; ?>">
                                <?php echo htmlspecialchars($answer['selected_option']); ?>
                            </span>
                        </div>
                        
                        <?php if (!$answer['is_correct']): ?>
                        <div class="answer-row">
                            <strong>Correct Answer:</strong>
                            <span class="answer-value correct-answer">
                                <?php echo htmlspecialchars($answer['correct_option']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="review-points">
                    <?php echo $answer['points']; ?> point(s)
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="action-buttons">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Back to Dashboard
            </a>
            <a href="view_questions.php?quiz_id=<?php echo $attempt['quiz_id']; ?>" class="btn btn-primary">
                <i class="fas fa-redo"></i> Retake Quiz
            </a>
        </div>
    </div>
</main>

<style>
.result-header {
    text-align: center;
    padding: 3rem 0;
}

.result-icon {
    font-size: 5rem;
    margin-bottom: 1rem;
}

.result-icon.success {
    color: var(--success-color);
}

.result-icon.failed {
    color: var(--warning-color);
}

.result-header h1 {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
}

.result-header h2 {
    font-size: 1.5rem;
    color: var(--gray);
    font-weight: 500;
}

.result-summary {
    display: grid;
    gap: 2rem;
    margin-bottom: 3rem;
}

.summary-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-lg);
    display: flex;
    align-items: center;
    gap: 2rem;
    border-left: 6px solid var(--success-color);
}

.summary-card.fail {
    border-left-color: var(--warning-color);
}

.summary-icon {
    font-size: 4rem;
    color: var(--success-color);
}

.summary-card.fail .summary-icon {
    color: var(--warning-color);
}

.summary-content h3 {
    margin: 0 0 0.5rem 0;
    color: var(--dark);
}

.score-display {
    font-size: 3rem;
    font-weight: 700;
    color: var(--success-color);
    line-height: 1;
    margin: 0.5rem 0;
}

.summary-card.fail .score-display {
    color: var(--warning-color);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.stat-item {
    background: white;
    padding: 1.5rem;
    border-radius: var(--border-radius);
    text-align: center;
    box-shadow: var(--shadow);
}

.stat-item i {
    font-size: 2rem;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--dark);
    margin: 0.5rem 0;
}

.stat-label {
    color: var(--gray);
    font-size: 0.9rem;
}

.review-section {
    margin-bottom: 2rem;
}

.review-section h3 {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.5rem;
    color: var(--dark);
    margin-bottom: 1.5rem;
}

.review-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--shadow);
    border-left: 4px solid var(--gray-light);
}

.review-card.correct {
    border-left-color: var(--success-color);
    background: #f0fdf4;
}

.review-card.incorrect {
    border-left-color: var(--danger-color);
    background: #fef2f2;
}

.review-card.neutral {
    border-left-color: var(--info-color);
    background: #eff6ff;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.review-number {
    font-weight: 700;
    color: var(--primary-color);
}

.review-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
}

.review-badge .fa-check-circle {
    color: var(--success-color);
}

.review-badge .fa-times-circle {
    color: var(--danger-color);
}

.review-question {
    font-size: 1.1rem;
    line-height: 1.6;
    color: var(--dark);
    margin-bottom: 1rem;
}

.review-answer,
.review-answers {
    margin: 1rem 0;
}

.answer-row {
    display: flex;
    gap: 1rem;
    margin-bottom: 0.5rem;
    align-items: center;
}

.answer-value {
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-weight: 500;
}

.correct-answer {
    background: #d1fae5;
    color: var(--success-color);
}

.wrong-answer {
    background: #fee2e2;
    color: var(--danger-color);
}

.review-points {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--gray-light);
    color: var(--gray);
    font-size: 0.9rem;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    padding-top: 2rem;
    border-top: 2px solid var(--gray-light);
}

@media (max-width: 768px) {
    .summary-card {
        flex-direction: column;
        text-align: center;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-buttons .btn {
        width: 100%;
    }
}
</style>

<?php
$attempt_stmt->close();
$answers_stmt->close();
$conn->close();
include 'footer.php';
?>