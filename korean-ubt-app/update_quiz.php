<?php
require_once 'config.php';
require_once 'batch_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $user_id = getCurrentUser();
    
    $quiz_id = intval($_POST['quiz_id']);
    
    // Verify ownership
    $check_sql = "SELECT id FROM quizzes WHERE id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $quiz_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $_SESSION['error_message'] = "Unauthorized access!";
        header("Location: quizzes.php");
        exit;
    }
    
    // Get form data
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $category = sanitizeInput($_POST['category']);
    $difficulty = sanitizeInput($_POST['difficulty']);
    $time_limit = intval($_POST['time_limit']);
    $passing_score = intval($_POST['passing_score']);
    $valid_from = $_POST['valid_from'];
    $valid_to = $_POST['valid_to'];
    $can_do_paper = intval($_POST['can_do_paper']);
    $status = sanitizeInput($_POST['status']);
    $terms_conditions = isset($_POST['terms_conditions']) ? sanitizeInput($_POST['terms_conditions']) : '';
    
    // Settings
    $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
    $show_results = isset($_POST['show_results']) ? 1 : 0;
    $allow_retake = isset($_POST['allow_retake']) ? 1 : 0;
    
    // Update quiz
    $sql = "UPDATE quizzes SET 
            title = ?, description = ?, category = ?, difficulty = ?, time_limit = ?, 
            passing_score = ?, valid_from = ?, valid_to = ?, terms_conditions = ?, 
            shuffle_questions = ?, show_results = ?, allow_retake = ?, can_do_paper = ?, status = ?
            WHERE id = ? AND user_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssiisssiiiisii", $title, $description, $category, $difficulty, 
                      $time_limit, $passing_score, $valid_from, $valid_to, $terms_conditions,
                      $shuffle_questions, $show_results, $allow_retake, $can_do_paper, 
                      $status, $quiz_id, $user_id);
    
    if ($stmt->execute()) {
        setItemBatches($conn, 'paper', $quiz_id, readBatchIdsFromPost($conn));
        $_SESSION['success_message'] = "Quiz updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating quiz: " . $conn->error;
    }
    
    $stmt->close();
    $check_stmt->close();
    $conn->close();
    
    header("Location: edit_quiz.php?id=" . $quiz_id);
    exit;
} else {
    header("Location: quizzes.php");
    exit;
}
?>