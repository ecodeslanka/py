<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$question_id = intval($_POST['question_id'] ?? 0);
$quiz_id     = intval($_POST['quiz_id'] ?? 0);
$new_no      = intval($_POST['new_number'] ?? 0);

if ($question_id <= 0 || $quiz_id <= 0 || $new_no <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please enter a question number of 1 or more']);
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUser();

// Make sure the quiz belongs to this user
$stmt = $conn->prepare("SELECT id FROM quizzes WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $quiz_id, $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'Quiz not found']);
    exit;
}

// Save exactly the number the user typed. Other questions are not changed.
$stmt = $conn->prepare("UPDATE questions SET order_number = ? WHERE id = ? AND quiz_id = ?");
$stmt->bind_param("iii", $new_no, $question_id, $quiz_id);
$stmt->execute();

if ($stmt->affected_rows >= 0) {
    echo json_encode(['success' => true, 'new_number' => $new_no]);
} else {
    echo json_encode(['success' => false, 'message' => 'Question not found']);
}

$stmt->close();
$conn->close();
