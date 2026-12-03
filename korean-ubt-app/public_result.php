<?php
require_once 'config.php';
if (!isset($_GET['attempt_id'])) {
    die("Attempt ID required");
}
$attempt_id = intval($_GET['attempt_id']);
$color = intval($_GET['color_attempt']);
$conn = getDBConnection();
// Get attempt details from quiz_attempts
$attempt_sql = "SELECT qa.*, q.title as quiz_title, q.time_limit, ps.mobile, ps.name as student_name
                FROM quiz_attempts qa
                JOIN quizzes q ON qa.quiz_id = q.id
                LEFT JOIN public_students ps ON qa.public_student_id = ps.id
                WHERE qa.id = ? AND qa.student_type = 'public'";
$attempt_stmt = $conn->prepare($attempt_sql);
$attempt_stmt->bind_param("i", $attempt_id);
$attempt_stmt->execute();
$attempt = $attempt_stmt->get_result()->fetch_assoc();
$attempt_stmt->close();
if (!$attempt) {
    die("Result not found");
}
// Get user answers with question details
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
$user_answers = $answers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$answers_stmt->close();
// Get color test attempt details
$color_test_sql = "SELECT * FROM color_test_attempts WHERE id = ?";
$color_test_stmt = $conn->prepare($color_test_sql);
$color_test_stmt->bind_param("i", $color);
$color_test_stmt->execute();
$color_test = $color_test_stmt->get_result()->fetch_assoc();
$color_test_stmt->close();
$conn->close();

/**
 * Marking scheme:
 *  - 20-question quiz -> 5 marks per question   (total = 100)
 *  - 40-question quiz -> 2.5 marks per question (total = 100)
 *  - any other question count -> falls back to a flat 100 total, spread evenly
 */
function getMarksPerQuestion($total_questions) {
    if ($total_questions == 20) {
        return 5;
    } elseif ($total_questions == 40) {
        return 2.5;
    } elseif ($total_questions > 0) {
        return 100 / $total_questions;
    }
    return 0;
}

/**
 * Formats a marks value without a trailing ".0" for whole numbers,
 * but keeps one decimal place when the value is fractional (e.g. 2.5-mark questions).
 */
function formatMarks($value) {
    return (floor($value) == $value) ? number_format($value, 0) : number_format($value, 1);
}

// Calculate marks for the main quiz
$marks_per_question = getMarksPerQuestion($attempt['total_questions']);
$total_possible_marks = $attempt['total_questions'] * $marks_per_question;
$obtained_marks = $attempt['correct_answers'] * $marks_per_question;

// Pass/Fail based on 60% of the total possible marks
$pass_percentage = 0.60;
$pass_marks = $total_possible_marks * $pass_percentage;
$passed = $obtained_marks >= $pass_marks;

// Color Test - if color test failed, show color blindness message
$color_test_passed = false;
$color_obtained_marks = 0;
$color_total_possible_marks = 0;
if ($color_test && isset($color_test['score'])) {
    $color_marks_per_question = getMarksPerQuestion($color_test['total_questions']);
    $color_total_possible_marks = $color_test['total_questions'] * $color_marks_per_question;
    $color_obtained_marks = $color_test['correct_answers'] * $color_marks_per_question;
    $color_pass_marks = $color_total_possible_marks * $pass_percentage;
    $color_test_passed = $color_obtained_marks >= $color_pass_marks;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Quiz Result</title>
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Malgun Gothic', 'Apple SD Gothic Neo', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: <?php echo $passed ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)'; ?>;
            color: white;
            padding: 40px;
            text-align: center;
        }
        .result-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: scaleIn 0.5s ease;
        }
        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
        .result-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .result-subtitle {
            font-size: 18px;
            opacity: 0.9;
        }
        .content {
            padding: 40px;
        }
        .student-info {
            background: #f9fafb;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #6b7280;
            font-weight: 500;
        }
        .info-value {
            color: #111827;
            font-weight: 600;
        }
        .score-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .score-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
        }
        .score-card.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .score-card.fail {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .score-card-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        .score-card-value {
            font-size: 36px;
            font-weight: 700;
        }
        .color-blindness-warning {
            background: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            color: #dc2626;
            font-weight: 600;
        }
        .answers-section {
            margin-top: 40px;
        }
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #111827;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .answer-item {
            background: #f9fafb;
            border-left: 4px solid #d1d5db;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        .answer-item.correct {
            border-left-color: #10b981;
            background: #f0fdf4;
        }
        .answer-item.incorrect {
            border-left-color: #ef4444;
            background: #fef2f2;
        }
        .question-text {
            font-weight: 600;
            color: #111827;
            margin-bottom: 10px;
            font-size: 16px;
        }
        .answer-details {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 14px;
        }
        .answer-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .answer-row i {
            width: 20px;
        }
        .your-answer {
            color: #374151;
        }
        .correct-answer {
            color: #059669;
            font-weight: 600;
        }
        .incorrect-answer {
            color: #dc2626;
        }
        .buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
        }
        .btn {
            padding: 14px 32px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        .color-test-result {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 12px;
        }
        .color-test-icon {
            font-size: 48px;
            margin-bottom: 8px;
        }
        .btn-hide-score {
            background: #3b82f6;
            color: white;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-hide-score:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
        }
        .score-display-wrapper {
            margin-bottom: 30px;
        }
        .score-hidden .score-card-value {
            color: rgba(255, 255, 255, 0.3);
            font-size: 48px;
            letter-spacing: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="result-icon">
                <?php if ($passed): ?>
                    <i class="fas fa-check-circle"></i>
                <?php else: ?>
                    <i class="fas fa-times-circle"></i>
                <?php endif; ?>
            </div>
            <div class="result-title">
                <?php echo $passed ? 'Congratulations! You Passed!' : 'Result: Not Passed'; ?>
            </div>
            <div class="result-subtitle">
                <?php echo htmlspecialchars($attempt['quiz_title']); ?>
            </div>
        </div>

        <div class="content">
            <div class="student-info">
                <div class="info-row">
                    <span class="info-label">Student Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($attempt['student_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Mobile Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($attempt['mobile']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Submitted At</span>
                    <span class="info-value"><?php echo date('Y-m-d H:i:s', strtotime($attempt['submitted_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Time Taken</span>
                    <span class="info-value"><?php echo gmdate('H:i:s', $attempt['time_taken']); ?></span>
                </div>
            </div>

            <div class="score-display-wrapper">
                <div class="score-section" id="scoreSection">
                    <!-- Quiz Score Card - Marks/Total Format (total depends on question count) -->
                    <div class="score-card <?php echo $passed ? 'success' : 'fail'; ?>">
                        <div class="score-card-label">Quiz Score</div>
                        <div class="score-card-value"><?php echo formatMarks($obtained_marks); ?> / <?php echo formatMarks($total_possible_marks); ?></div>
                    </div>
                </div>

                <div style="text-align: center; margin: 20px 0;">
                    <button class="btn btn-hide-score" onclick="toggleScore()">
                        <i class="fas fa-eye-slash"></i> Hide score
                    </button>
                </div>
                <!-- Color Blindness Warning - Only if Color Test Failed -->
                <?php if ($color_test && !$color_test_passed): ?>
                    <div class="color-blindness-warning">
                        <i class="fas fa-exclamation-circle"></i> වර්ණ දුබලතාවයෙන් පෙළෙන පුද්ගලයෙකි.
                    </div>
                <?php endif; ?>
            </div>

            <div class="answers-section">
                <div class="section-title">
                    <i class="fas fa-list-check"></i> Detailed Answers
                </div>

                <?php if (count($user_answers) > 0): ?>
                    <?php foreach ($user_answers as $index => $answer): ?>
                        <div class="answer-item <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                            <div class="question-text">
                                <?php echo ($index + 1) . '. ' . htmlspecialchars($answer['question_text']); ?>
                            </div>
                            <div class="answer-details">
                                <div class="answer-row">
                                    <i class="fas fa-user"></i>
                                    <span class="your-answer">Your answer:
                                        <strong class="<?php echo $answer['is_correct'] ? 'correct-answer' : 'incorrect-answer'; ?>">
                                            <?php echo htmlspecialchars($answer['selected_option'] ?: 'Not answered'); ?>
                                        </strong>
                                    </span>
                                </div>
                                <?php if (!$answer['is_correct']): ?>
                                    <div class="answer-row">
                                        <i class="fas fa-check"></i>
                                        <span class="your-answer">Correct answer:
                                            <strong class="correct-answer">
                                                <?php echo htmlspecialchars($answer['correct_option']); ?>
                                            </strong>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #6b7280;">No answers recorded</p>
                <?php endif; ?>
            </div>

            <div class="buttons">
                <button class="btn btn-secondary" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Result
                </button>
            </div>
        </div>
    </div>

    <script>
        function toggleScore() {
            const scoreSection = document.getElementById('scoreSection');
            const button = event.target.closest('.btn-hide-score');

            scoreSection.classList.toggle('score-hidden');

            if (scoreSection.classList.contains('score-hidden')) {
                button.innerHTML = '<i class="fas fa-eye"></i> Show score';
            } else {
                button.innerHTML = '<i class="fas fa-eye-slash"></i> Hide score';
            }
        }
    </script>
</body>
</html>