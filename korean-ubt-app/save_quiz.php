<?php
require_once 'config.php';
require_once 'batch_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $user_id = getCurrentUser();
    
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
    $terms_conditions = isset($_POST['terms_conditions']) ? sanitizeInput($_POST['terms_conditions']) : '';
    
    // Settings
    $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
    $show_results = isset($_POST['show_results']) ? 1 : 0;
    $allow_retake = isset($_POST['allow_retake']) ? 1 : 0;
    
    // Status
    $status = isset($_POST['save_as']) && $_POST['save_as'] === 'active' ? 'active' : 'draft';
    
    // Insert quiz
    $sql = "INSERT INTO quizzes (user_id, title, description, category, difficulty, time_limit, 
            passing_score, valid_from, valid_to, terms_conditions, shuffle_questions, show_results, 
            allow_retake, can_do_paper, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssiisssiiiis", $user_id, $title, $description, $category, $difficulty, 
                      $time_limit, $passing_score, $valid_from, $valid_to, $terms_conditions,
                      $shuffle_questions, $show_results, $allow_retake, $can_do_paper, $status);
    
    if ($stmt->execute()) {
        $quiz_id = $conn->insert_id;

        // Batches (multi-select). Nothing ticked -> default batch 2026
        setItemBatches($conn, 'paper', $quiz_id, readBatchIdsFromPost($conn));
        
        // Create audio folder for this quiz
        $audio_folder = UPLOAD_DIR . 'quiz_' . $quiz_id;
        if (!file_exists($audio_folder)) {
            mkdir($audio_folder, 0777, true);
        }
        
        $_SESSION['success_message'] = "Quiz created successfully!";
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
    } else {
        $_SESSION['error_message'] = "Error creating quiz: " . $conn->error;
        header("Location: quizzes.php");
        exit;
    }
    
    $stmt->close();
    $conn->close();
} else {
    header("Location: quizzes.php");
    exit;
}
?>