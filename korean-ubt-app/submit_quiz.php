<?php
require_once 'config.php';

// Set longer execution time for handling many submissions
set_time_limit(120);
ini_set('max_execution_time', 120);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$quiz_id = intval($_POST['quiz_id']);
$student_code = isset($_POST['student_code']) ? $_POST['student_code'] : '';
$answers = json_decode($_POST['answers'], true);
$time_taken = intval($_POST['time_taken']);

if (!$quiz_id || !$student_code) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

// Retry logic for database connection
$max_retries = 3;
$retry_count = 0;
$conn = null;

while ($retry_count < $max_retries && !$conn) {
    try {
        $conn = getDBConnection();
        if ($conn && $conn->ping()) {
            break; // Connection successful
        }
    } catch (Exception $e) {
        $retry_count++;
        if ($retry_count < $max_retries) {
            usleep(500000); // Wait 0.5 seconds before retry
        }
    }
}

if (!$conn || !$conn->ping()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Please try again.']);
    exit;
}

// Start transaction for data consistency
$conn->begin_transaction();

try {
    // Get quiz details
    $quiz_sql = "SELECT * FROM quizzes WHERE id = ?";
    $quiz_stmt = $conn->prepare($quiz_sql);
    if (!$quiz_stmt) {
        throw new Exception('Failed to prepare quiz query: ' . $conn->error);
    }
    
    $quiz_stmt->bind_param("i", $quiz_id);
    if (!$quiz_stmt->execute()) {
        throw new Exception('Failed to execute quiz query: ' . $quiz_stmt->error);
    }
    
    $quiz = $quiz_stmt->get_result()->fetch_assoc();
    $quiz_stmt->close();

    if (!$quiz) {
        throw new Exception('Quiz not found');
    }

    // Get student details
    $student_sql = "SELECT id, student_name FROM students WHERE student_code = ?";
    $student_stmt = $conn->prepare($student_sql);
    if (!$student_stmt) {
        throw new Exception('Failed to prepare student query: ' . $conn->error);
    }
    
    $student_stmt->bind_param("s", $student_code);
    if (!$student_stmt->execute()) {
        throw new Exception('Failed to execute student query: ' . $student_stmt->error);
    }
    
    $student_result = $student_stmt->get_result()->fetch_assoc();
    $student_stmt->close();

    if (!$student_result) {
        throw new Exception('Student not found');
    }

    $student_id = $student_result['id'];
    $student_name = $student_result['student_name'];

    // Get all questions with correct answers
    $questions_sql = "SELECT q.id, q.question_type, q.points 
                      FROM questions q 
                      WHERE q.quiz_id = ?";
    $questions_stmt = $conn->prepare($questions_sql);
    if (!$questions_stmt) {
        throw new Exception('Failed to prepare questions query: ' . $conn->error);
    }
    
    $questions_stmt->bind_param("i", $quiz_id);
    if (!$questions_stmt->execute()) {
        throw new Exception('Failed to execute questions query: ' . $questions_stmt->error);
    }
    
    $questions = $questions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $questions_stmt->close();

    $total_questions = count($questions);
    $correct_answers = 0;
    $total_points = 0;
    $earned_points = 0;

    // Calculate score
    foreach ($questions as $question) {
        $question_id = $question['id'];
        $question_type = $question['question_type'];
        $points = $question['points'] ?: 1;
        $total_points += $points;
        
        if (!isset($answers[$question_id])) {
            continue; // Unanswered question
        }
        
        if ($question_type === 'short') {
            // For short answers, mark as correct (placeholder)
            $is_correct = true;
            if ($is_correct) {
                $correct_answers++;
                $earned_points += $points;
            }
        } else {
            // Multiple choice or True/False
            $answer_option_id = intval($answers[$question_id]);
            
            // Check if answer is correct
            $check_sql = "SELECT is_correct FROM options WHERE id = ? AND question_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            if (!$check_stmt) {
                throw new Exception('Failed to prepare check query: ' . $conn->error);
            }
            
            $check_stmt->bind_param("ii", $answer_option_id, $question_id);
            if (!$check_stmt->execute()) {
                throw new Exception('Failed to execute check query: ' . $check_stmt->error);
            }
            
            $check_result = $check_stmt->get_result();
            
            if ($check_row = $check_result->fetch_assoc()) {
                if ($check_row['is_correct'] == 1) {
                    $correct_answers++;
                    $earned_points += $points;
                }
            }
            $check_stmt->close();
        }
    }

    // Calculate percentage score
    $score = $total_points > 0 ? ($earned_points / $total_points) * 100 : 0;

    // Insert quiz attempt
    $attempt_sql = "INSERT INTO quiz_attempts 
                    (quiz_id, student_id, student_code, student_name, score, total_questions, correct_answers, time_taken, completed_at, status, submitted_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'completed', NOW())";
    $attempt_stmt = $conn->prepare($attempt_sql);
    
    if (!$attempt_stmt) {
        throw new Exception("Failed to prepare attempt insert: " . $conn->error);
    }

    $attempt_stmt->bind_param("iissdiii", $quiz_id, $student_id, $student_code, $student_name, $score, $total_questions, $correct_answers, $time_taken);

    if (!$attempt_stmt->execute()) {
        throw new Exception("Failed to execute attempt insert: " . $attempt_stmt->error);
    }

    $attempt_id = $conn->insert_id;

    // Save user answers in batches for better performance
    $batch_size = 50;
    $answer_batch = [];
    $batch_count = 0;
    
    foreach ($answers as $question_id => $answer) {
        $q_id = intval($question_id);
        
        // Get question type
        $type_sql = "SELECT question_type FROM questions WHERE id = ?";
        $type_stmt = $conn->prepare($type_sql);
        if (!$type_stmt) {
            throw new Exception('Failed to prepare type query: ' . $conn->error);
        }
        
        $type_stmt->bind_param("i", $q_id);
        if (!$type_stmt->execute()) {
            throw new Exception('Failed to execute type query: ' . $type_stmt->error);
        }
        
        $type_result = $type_stmt->get_result();
        $question_data = $type_result->fetch_assoc();
        $type_stmt->close();
        
        if ($question_data && $question_data['question_type'] === 'short') {
            // Short answer
            $answer_text = isset($answer) ? $answer : '';
            $ans_sql = "INSERT INTO user_answers (attempt_id, question_id, answer_text, created_at) 
                       VALUES (?, ?, ?, NOW())";
            $ans_stmt = $conn->prepare($ans_sql);
            if (!$ans_stmt) {
                throw new Exception('Failed to prepare answer insert: ' . $conn->error);
            }
            
            $ans_stmt->bind_param("iis", $attempt_id, $q_id, $answer_text);
            if (!$ans_stmt->execute()) {
                throw new Exception('Failed to execute answer insert: ' . $ans_stmt->error);
            }
            $ans_stmt->close();
        } else {
            // Multiple choice or True/False
            $option_id = intval($answer);
            
            // Check if correct
            $check_sql = "SELECT is_correct FROM options WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            if (!$check_stmt) {
                throw new Exception('Failed to prepare option check: ' . $conn->error);
            }
            
            $check_stmt->bind_param("i", $option_id);
            if (!$check_stmt->execute()) {
                throw new Exception('Failed to execute option check: ' . $check_stmt->error);
            }
            
            $check_result = $check_stmt->get_result();
            $is_correct = 0;
            if ($check_row = $check_result->fetch_assoc()) {
                $is_correct = $check_row['is_correct'];
            }
            $check_stmt->close();
            
            $ans_sql = "INSERT INTO user_answers (attempt_id, question_id, option_id, is_correct, created_at) 
                       VALUES (?, ?, ?, ?, NOW())";
            $ans_stmt = $conn->prepare($ans_sql);
            if (!$ans_stmt) {
                throw new Exception('Failed to prepare answer insert: ' . $conn->error);
            }
            
            $ans_stmt->bind_param("iiii", $attempt_id, $q_id, $option_id, $is_correct);
            if (!$ans_stmt->execute()) {
                throw new Exception('Failed to execute answer insert: ' . $ans_stmt->error);
            }
            $ans_stmt->close();
        }
        
        $batch_count++;
        
        // Commit batch periodically to avoid long transactions
        if ($batch_count >= $batch_size) {
            $conn->commit();
            $conn->begin_transaction();
            $batch_count = 0;
        }
    }

    $attempt_stmt->close();
    
    // Commit final transaction
    $conn->commit();

    echo json_encode([
        'success' => true,
        'attempt_id' => $attempt_id,
        'score' => round($score, 2),
        'correct_answers' => $correct_answers,
        'total_questions' => $total_questions
    ]);

} catch (Exception $e) {
    // Rollback transaction on error
    if ($conn) {
        $conn->rollback();
    }
    
    error_log("Quiz submission error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Submission failed. Please try again or contact the proctor.'
    ]);
}

if ($conn) {
    $conn->close();
}
?>