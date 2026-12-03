<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$quiz_id = intval($_POST['quiz_id'] ?? 0);
$amount  = intval($_POST['amount'] ?? 0);
$scope   = $_POST['scope'] ?? 'all';

if ($quiz_id <= 0 || $amount === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

if (!in_array($scope, ['all', 'Reading', 'Listening'], true)) {
    $scope = 'all';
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

// When subtracting, make sure no number goes below 1
if ($amount < 0) {
    if ($scope === 'all') {
        $stmt = $conn->prepare("SELECT MIN(order_number) AS min_no FROM questions WHERE quiz_id = ?");
        $stmt->bind_param("i", $quiz_id);
    } else {
        $stmt = $conn->prepare("SELECT MIN(order_number) AS min_no FROM questions WHERE quiz_id = ? AND question_type = ?");
        $stmt->bind_param("is", $quiz_id, $scope);
    }
    $stmt->execute();
    $min_no = intval($stmt->get_result()->fetch_assoc()['min_no']);

    if ($min_no + $amount < 1) {
        echo json_encode([
            'success' => false,
            'message' => "Can't subtract " . abs($amount) . ": the smallest question number is $min_no, and numbers must stay 1 or more."
        ]);
        exit;
    }
}

// One update for all matching questions
if ($scope === 'all') {
    $stmt = $conn->prepare("UPDATE questions SET order_number = order_number + ? WHERE quiz_id = ?");
    $stmt->bind_param("ii", $amount, $quiz_id);
} else {
    $stmt = $conn->prepare("UPDATE questions SET order_number = order_number + ? WHERE quiz_id = ? AND question_type = ?");
    $stmt->bind_param("iis", $amount, $quiz_id, $scope);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'updated' => $stmt->affected_rows]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$stmt->close();
$conn->close();
