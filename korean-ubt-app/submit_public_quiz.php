<?php
require_once 'config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$quiz_id = intval($_POST['quiz_id']);
$public_student_id = intval($_POST['public_student_id']);
$answers = json_decode($_POST['answers'], true);
$time_taken = intval($_POST['time_taken']);

if (!$quiz_id || !$public_student_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$conn = getDBConnection();

try {
    // Get quiz details
    $quiz_sql = "SELECT * FROM quizzes WHERE id = ?";
    $quiz_stmt = $conn->prepare($quiz_sql);
    $quiz_stmt->bind_param("i", $quiz_id);
    $quiz_stmt->execute();
    $quiz = $quiz_stmt->get_result()->fetch_assoc();
    $quiz_stmt->close();

    if (!$quiz) {
        throw new Exception('Quiz not found');
    }

    // Get public student details
    $student_sql = "SELECT id, mobile, name FROM public_students WHERE id = ?";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("i", $public_student_id);
    $student_stmt->execute();
    $student_result = $student_stmt->get_result()->fetch_assoc();
    $student_stmt->close();

    if (!$student_result) {
        throw new Exception('Student not found');
    }

    $student_mobile = $student_result['mobile'];
    $student_name = $student_result['name'];

    // Get all questions with correct answers
    $questions_sql = "SELECT q.id, q.question_type, q.points 
                      FROM questions q 
                      WHERE q.quiz_id = ?";
    $questions_stmt = $conn->prepare($questions_sql);
    $questions_stmt->bind_param("i", $quiz_id);
    $questions_stmt->execute();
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
        
        // Multiple choice, Reading, or Listening
        $answer_option_id = intval($answers[$question_id]);
        
        // Check if answer is correct
        $check_sql = "SELECT is_correct FROM options WHERE id = ? AND question_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $answer_option_id, $question_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_row = $check_result->fetch_assoc()) {
            if ($check_row['is_correct'] == 1) {
                $correct_answers++;
                $earned_points += $points;
            }
        }
        $check_stmt->close();
    }

    // Calculate percentage score
    $score = $total_points > 0 ? ($earned_points / $total_points) * 100 : 0;

    // Insert quiz attempt for public student
    $attempt_sql = "INSERT INTO quiz_attempts 
                    (quiz_id, student_id, public_student_id, student_type, student_code, student_name, score, total_questions, correct_answers, time_taken, completed_at, status, submitted_at) 
                    VALUES (?, NULL, ?, 'public', ?, ?, ?, ?, ?, ?, NOW(), 'completed', NOW())";
    $attempt_stmt = $conn->prepare($attempt_sql);
    
    if (!$attempt_stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $attempt_stmt->bind_param("iissdiii", 
        $quiz_id, 
        $public_student_id, 
        $student_mobile, 
        $student_name, 
        $score, 
        $total_questions, 
        $correct_answers, 
        $time_taken
    );

    if (!$attempt_stmt->execute()) {
        throw new Exception("Execute failed: " . $attempt_stmt->error);
    }

    $attempt_id = $conn->insert_id;
    $attempt_stmt->close();

    // Save user answers
    foreach ($answers as $question_id => $answer) {
        $q_id = intval($question_id);
        $option_id = intval($answer);
        
        // Check if correct
        $check_sql = "SELECT is_correct FROM options WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $option_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $is_correct = 0;
        if ($check_row = $check_result->fetch_assoc()) {
            $is_correct = $check_row['is_correct'];
        }
        $check_stmt->close();
        
        $ans_sql = "INSERT INTO user_answers (attempt_id, question_id, option_id, is_correct, created_at) 
                   VALUES (?, ?, ?, ?, NOW())";
        $ans_stmt = $conn->prepare($ans_sql);
        $ans_stmt->bind_param("iiii", $attempt_id, $q_id, $option_id, $is_correct);
        $ans_stmt->execute();
        $ans_stmt->close();
    }

    // Clear session
    unset($_SESSION['public_quiz_id']);
    unset($_SESSION['public_student_id']);
    unset($_SESSION['public_student_mobile']);
    unset($_SESSION['public_student_name']);
    unset($_SESSION['is_public_quiz']);

    echo json_encode([
        'success' => true,
        'attempt_id' => $attempt_id,
        'score' => round($score, 2),
        'correct_answers' => $correct_answers,
        'total_questions' => $total_questions
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>