<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $user_id = getCurrentUser();
    
    $quiz_id = intval($_POST['quiz_id']);
    
    // Verify quiz ownership
    $check_sql = "SELECT id FROM quizzes WHERE id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $quiz_id, $user_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows === 0) {
        $_SESSION['error_message'] = "Unauthorized access!";
        header("Location: quizzes.php");
        exit;
    }
    $check_stmt->close();
    
    // Get bulk data
    $bulk_questions = $_POST['bulk_questions'];
    $bulk_options = $_POST['bulk_options'];
    $options_per_question = intval($_POST['options_per_question']);
    $default_points = intval($_POST['default_points']);
    $correct_answer_pattern = $_POST['correct_answer_pattern'];
    
    // Parse questions and options
    $questions = array_filter(array_map('trim', explode("\n", $bulk_questions)), function($q) {
        return !empty($q);
    });
    
    $options = array_filter(array_map('trim', explode("\n", $bulk_options)), function($o) {
        return !empty($o);
    });
    
    $correct_pattern = array_map('intval', array_map('trim', explode(',', $correct_answer_pattern)));
    
    // Validate
    if (count($questions) === 0) {
        $_SESSION['error_message'] = "No questions provided!";
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
    }
    
    if (count($options) < count($questions) * $options_per_question) {
        $_SESSION['error_message'] = "Not enough options! You need at least " . (count($questions) * $options_per_question) . " options.";
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
    }
    
    // Get next order number
    $order_sql = "SELECT COALESCE(MAX(order_number), 0) as max_order FROM questions WHERE quiz_id = ?";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("i", $quiz_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $order_number = $order_result->fetch_assoc()['max_order'] + 1;
    $order_stmt->close();
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        $option_index = 0;
        $questions_added = 0;
        
        foreach ($questions as $q_index => $question_text) {
            // Determine question type based on position
            // First 20 questions: Reading
            // Next 20 questions: Listening
            // After that: Multiple Choice
            if ($q_index < 20) {
                $question_type = 'Reading';
            } elseif ($q_index < 40) {
                $question_type = 'Listening';
            } else {
                $question_type = 'multiple';
            }
            
            // Insert question
            $q_sql = "INSERT INTO questions (quiz_id, question_text, question_type, points, order_number, audio_path) 
                      VALUES (?, ?, ?, ?, ?, NULL)";
            $q_stmt = $conn->prepare($q_sql);
            
            if ($q_stmt === false) {
                throw new Exception("Error preparing question statement: " . $conn->error);
            }
            
            $q_stmt->bind_param("issii", $quiz_id, $question_text, $question_type, $default_points, $order_number);
            
            if (!$q_stmt->execute()) {
                throw new Exception("Error inserting question: " . $q_stmt->error);
            }
            
            $question_id = $conn->insert_id;
            $q_stmt->close();
            
            // Insert options for this question
            $correct_index = $correct_pattern[$q_index % count($correct_pattern)];
            
            for ($opt_num = 0; $opt_num < $options_per_question && $option_index < count($options); $opt_num++) {
                $option_text = $options[$option_index];
                $is_correct = ($opt_num === $correct_index) ? 1 : 0;
                
                $opt_sql = "INSERT INTO options (question_id, option_text, is_correct, audio_path) 
                            VALUES (?, ?, ?, NULL)";
                $opt_stmt = $conn->prepare($opt_sql);
                
                if ($opt_stmt === false) {
                    throw new Exception("Error preparing option statement: " . $conn->error);
                }
                
                $opt_stmt->bind_param("isi", $question_id, $option_text, $is_correct);
                
                if (!$opt_stmt->execute()) {
                    throw new Exception("Error inserting option: " . $opt_stmt->error);
                }
                
                $opt_stmt->close();
                $option_index++;
            }
            
            $order_number++;
            $questions_added++;
        }
        
        // Commit transaction
        $conn->commit();
        
        $_SESSION['success_message'] = "Successfully imported {$questions_added} questions with options!";
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $_SESSION['error_message'] = "Error importing questions: " . $e->getMessage();
    }
    
    $conn->close();
    header("Location: add_questions.php?quiz_id=" . $quiz_id);
    exit;
    
} else {
    header("Location: quizzes.php");
    exit;
}
?>