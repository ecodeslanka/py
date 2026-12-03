<?php
require_once 'config.php';

// Check if question ID and quiz ID are provided
if (!isset($_GET['id']) || !isset($_GET['quiz_id'])) {
    $_SESSION['error_message'] = "Invalid request!";
    header("Location: quizzes.php");
    exit;
}

$question_id = intval($_GET['id']);
$quiz_id = intval($_GET['quiz_id']);
$user_id = getCurrentUser();

$conn = getDBConnection();

// Verify ownership and get question details
$check_sql = "SELECT q.id, q.audio_path, qi.id as image_id
              FROM questions q 
              LEFT JOIN question_images qi ON q.id = qi.question_id
              JOIN quizzes qz ON q.quiz_id = qz.id 
              WHERE q.id = ? AND q.quiz_id = ? AND qz.user_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("iii", $question_id, $quiz_id, $user_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = "Question not found or unauthorized access!";
    $check_stmt->close();
    $conn->close();
    header("Location: quizzes.php");
    exit;
}

$question = $result->fetch_assoc();
$check_stmt->close();

// Start transaction for data integrity
$conn->begin_transaction();

try {
    // Get all options for this question (to delete their images and audio)
    $opt_sql = "SELECT id, audio_path FROM options WHERE question_id = ?";
    $opt_stmt = $conn->prepare($opt_sql);
    $opt_stmt->bind_param("i", $question_id);
    $opt_stmt->execute();
    $opt_result = $opt_stmt->get_result();
    $options = $opt_result->fetch_all(MYSQLI_ASSOC);
    $opt_stmt->close();
    
    // Delete option audio files
    foreach ($options as $option) {
        if ($option['audio_path'] && file_exists($option['audio_path'])) {
            unlink($option['audio_path']);
        }
    }
    
    // Delete option images from database
    $delete_opt_img_sql = "DELETE oi FROM option_images oi 
                           JOIN options o ON oi.option_id = o.id 
                           WHERE o.question_id = ?";
    $delete_opt_img_stmt = $conn->prepare($delete_opt_img_sql);
    $delete_opt_img_stmt->bind_param("i", $question_id);
    $delete_opt_img_stmt->execute();
    $delete_opt_img_stmt->close();
    
    // Delete options
    $delete_opt_sql = "DELETE FROM options WHERE question_id = ?";
    $delete_opt_stmt = $conn->prepare($delete_opt_sql);
    $delete_opt_stmt->bind_param("i", $question_id);
    $delete_opt_stmt->execute();
    $delete_opt_stmt->close();
    
    // Delete question image from database
    if ($question['image_id']) {
        $delete_img_sql = "DELETE FROM question_images WHERE question_id = ?";
        $delete_img_stmt = $conn->prepare($delete_img_sql);
        $delete_img_stmt->bind_param("i", $question_id);
        $delete_img_stmt->execute();
        $delete_img_stmt->close();
    }
    
    // Delete question audio file
    if ($question['audio_path'] && file_exists($question['audio_path'])) {
        unlink($question['audio_path']);
    }
    
    // Delete user answers related to this question
    $delete_answers_sql = "DELETE FROM user_answers WHERE question_id = ?";
    $delete_answers_stmt = $conn->prepare($delete_answers_sql);
    $delete_answers_stmt->bind_param("i", $question_id);
    $delete_answers_stmt->execute();
    $delete_answers_stmt->close();
    
    // Finally, delete the question
    $delete_question_sql = "DELETE FROM questions WHERE id = ?";
    $delete_question_stmt = $conn->prepare($delete_question_sql);
    $delete_question_stmt->bind_param("i", $question_id);
    $delete_question_stmt->execute();
    $delete_question_stmt->close();
    
    // Reorder remaining questions
    $reorder_sql = "SET @count = 0;
                    UPDATE questions 
                    SET order_number = (@count := @count + 1) 
                    WHERE quiz_id = ? 
                    ORDER BY order_number ASC";
    
    // Execute reordering (split into separate queries for MySQL compatibility)
    $conn->query("SET @count = 0");
    $reorder_stmt = $conn->prepare("UPDATE questions 
                                    SET order_number = (@count := @count + 1) 
                                    WHERE quiz_id = ? 
                                    ORDER BY order_number ASC");
    $reorder_stmt->bind_param("i", $quiz_id);
    $reorder_stmt->execute();
    $reorder_stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    $_SESSION['success_message'] = "Question deleted successfully!";
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    $_SESSION['error_message'] = "Error deleting question: " . $e->getMessage();
}

$conn->close();

header("Location: add_questions.php?quiz_id=" . $quiz_id);
exit;
?>