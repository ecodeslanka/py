<?php
require_once 'config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Check if POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate session
if (!isset($_SESSION['public_student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired']);
    exit;
}

// Get POST data
$paper_id = isset($_POST['paper_id']) ? intval($_POST['paper_id']) : 0;
$public_student_id = intval($_SESSION['public_student_id']);
$student_name = $_SESSION['public_student_name'];
$student_mobile = $_SESSION['public_student_mobile'];
$answers_json = isset($_POST['answers']) ? $_POST['answers'] : '{}';
$time_taken = isset($_POST['time_taken']) ? intval($_POST['time_taken']) : 0;

// Validate input
if ($paper_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid paper ID']);
    exit;
}

$conn = getDBConnection();

// Get paper and questions
$paper_sql = "SELECT * FROM color_test_papers WHERE id = ?";
$paper_stmt = $conn->prepare($paper_sql);
$paper_stmt->bind_param("i", $paper_id);
$paper_stmt->execute();
$paper = $paper_stmt->get_result()->fetch_assoc();
$paper_stmt->close();

if (!$paper) {
    echo json_encode(['success' => false, 'message' => 'Paper not found']);
    exit;
}

// Get all questions for this paper
$q_sql = "SELECT id, correct_answer FROM color_test_questions WHERE paper_id = ? ORDER BY created_at ASC";
$q_stmt = $conn->prepare($q_sql);
$q_stmt->bind_param("i", $paper_id);
$q_stmt->execute();
$questions_result = $q_stmt->get_result();
$questions = $questions_result->fetch_all(MYSQLI_ASSOC);
$q_stmt->close();

$total_questions = count($questions);

// Decode answers
$answers = json_decode($answers_json, true);
if (!is_array($answers)) {
    $answers = array();
}

// Calculate scores
$correct_count = 0;
$incorrect_count = 0;
$skipped_count = 0;

$answer_details = array();

foreach ($questions as $question) {
    $qid = $question['id'];
    $correct_ans = trim($question['correct_answer']);
    $user_ans = isset($answers[$qid]) ? trim($answers[$qid]) : '';
    
    $is_correct = 0;
    
    if (empty($user_ans)) {
        // Skipped
        $skipped_count++;
    } else if (strtolower($user_ans) === strtolower($correct_ans)) {
        // Correct
        $correct_count++;
        $is_correct = 1;
    } else {
        // Incorrect
        $incorrect_count++;
    }
    
    $answer_details[] = array(
        'question_id' => $qid,
        'user_answer' => $user_ans,
        'correct_answer' => $correct_ans,
        'is_correct' => $is_correct
    );
}

// Calculate percentage
$score_percentage = $total_questions > 0 ? ($correct_count / $total_questions) * 100 : 0;

// Insert into color_test_attempts
$insert_sql = "INSERT INTO color_test_attempts 
               (paper_id, public_student_id, student_code, student_name, student_mobile, 
                correct_answers, incorrect_answers, skipped_answers, total_questions, 
                score_percentage, time_taken, answers_data, status, attempted_at) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW())";

$insert_stmt = $conn->prepare($insert_sql);
$insert_stmt->bind_param(
    "iisssiiiiids",
    $paper_id,
    $public_student_id,
    $student_mobile,
    $student_name,
    $student_mobile,
    $correct_count,
    $incorrect_count,
    $skipped_count,
    $total_questions,
    $score_percentage,
    $time_taken,
    $answers_json
);

if (!$insert_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to save attempt']);
    $insert_stmt->close();
    $conn->close();
    exit;
}

$attempt_id = $insert_stmt->insert_id;
$insert_stmt->close();

// Insert individual answers
$answer_sql = "INSERT INTO color_test_attempt_answers 
               (attempt_id, question_id, user_answer, correct_answer, is_correct) 
               VALUES (?, ?, ?, ?, ?)";

$answer_stmt = $conn->prepare($answer_sql);

foreach ($answer_details as $detail) {
    $answer_stmt->bind_param(
        "iissi",
        $attempt_id,
        $detail['question_id'],
        $detail['user_answer'],
        $detail['correct_answer'],
        $detail['is_correct']
    );
    
    if (!$answer_stmt->execute()) {
        // Log error but continue
        error_log("Failed to insert answer detail for attempt {$attempt_id}");
    }
}

$answer_stmt->close();
$conn->close();

// Return success
echo json_encode([
    'success' => true,
    'attempt_id' => $attempt_id,
    'message' => 'Test submitted successfully',
    'score' => $score_percentage,
    'correct' => $correct_count,
    'total' => $total_questions
]);
exit;
?>