<?php
require_once 'config.php';

if (!isset($_GET['id']) || !isset($_GET['quiz_id'])) {
    header("Location: quizzes.php");
    exit;
}

$question_id = intval($_GET['id']);
$quiz_id = intval($_GET['quiz_id']);
$user_id = getCurrentUser();

$conn = getDBConnection();

// Verify ownership
$check_sql = "SELECT q.id, qu.audio_path 
              FROM questions q 
              JOIN quizzes qz ON q.quiz_id = qz.id 
              WHERE q.id = ? AND qz.user_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $question_id, $user_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    $question = $result->fetch_assoc();
    
    // Delete audio file if exists
    if ($question['audio_path'] && file_exists($question['audio_path'])) {
        unlink($question['audio_path']);
    }
    
    // Delete question (cascades to options and images)
    $delete_sql = "DELETE FROM questions WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $question_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_message'] = "Question deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting question!";
    }
    
    $delete_stmt->close();
} else {
    $_SESSION['error_message'] = "Unauthorized access!";
}

$check_stmt->close();
$conn->close();

header("Location: add_questions.php?quiz_id=" . $quiz_id);
exit;
?>