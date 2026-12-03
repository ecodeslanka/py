<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$paper_id = intval($_POST['paper_id']);
$quiz_id = intval($_POST['quiz_id']);
$answers = json_decode($_POST['answers'], true);
$time_taken = intval($_POST['time_taken']);
$attempt_id = intval($_POST['attempt_id']);

// Determine student type
$is_public_student = isset($_POST['public_student_id']);

if ($is_public_student) {
    $student_identifier = intval($_POST['public_student_id']);
    $student_type = 'public';
} else {
    $student_identifier = intval($_POST['student_id']);
    $student_type = 'registered';
}

if (!$paper_id || !$student_identifier) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$conn = getDBConnection();

try {
    // Get paper details
    $paper_sql = "SELECT * FROM color_test_papers WHERE id = ?";
    $paper_stmt = $conn->prepare($paper_sql);
    $paper_stmt->bind_param("i", $paper_id);
    $paper_stmt->execute();
    $paper = $paper_stmt->get_result()->fetch_assoc();
    $paper_stmt->close();

    if (!$paper) {
        throw new Exception('Paper not found');
    }

    // Get all questions with correct answers
    $questions_sql = "SELECT id, correct_answer FROM color_test_questions WHERE paper_id = ?";
    $questions_stmt = $conn->prepare($questions_sql);
    $questions_stmt->bind_param("i", $paper_id);
    $questions_stmt->execute();
    $questions = $questions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $questions_stmt->close();

    $total_questions = count($questions);
    $correct_answers = 0;

    // Calculate score
    foreach ($questions as $question) {
        $question_id = $question['id'];
        $correct_answer = $question['correct_answer'];
        
        if (!isset($answers[$question_id])) {
            continue; // Unanswered question
        }
        
        $user_answer = trim($answers[$question_id]);
        
        // Check if answer is correct (case-insensitive)
        if (strcasecmp($user_answer, $correct_answer) === 0) {
            $correct_answers++;
        }
    }

    // Calculate percentage score
    $score = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;

    // Insert color test attempt
    if ($is_public_student) {
        $color_attempt_sql = "INSERT INTO color_test_attempts 
                            (paper_id, public_student_id, student_id, student_type, score, total_questions, correct_answers, time_taken, attempt_id) 
                            VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)";
        $color_attempt_stmt = $conn->prepare($color_attempt_sql);
        $color_attempt_stmt->bind_param("iisdiiii", 
            $paper_id,
            $student_identifier,
            $student_type,
            $score, 
            $total_questions, 
            $correct_answers, 
            $time_taken,
            $attempt_id
        );
    } else {
        // For registered students, save their student_id
        $color_attempt_sql = "INSERT INTO color_test_attempts 
                            (paper_id, public_student_id, student_id, student_type, score, total_questions, correct_answers, time_taken, attempt_id) 
                            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)";
        $color_attempt_stmt = $conn->prepare($color_attempt_sql);
        $color_attempt_stmt->bind_param("iisdiiii", 
            $paper_id,
            $student_identifier,
            $student_type,
            $score, 
            $total_questions, 
            $correct_answers, 
            $time_taken,
            $attempt_id
        );
    }

    if (!$color_attempt_stmt->execute()) {
        throw new Exception("Execute failed: " . $color_attempt_stmt->error);
    }

    $color_attempt_id = $conn->insert_id;
    $color_attempt_stmt->close();

    // Save user answers
    foreach ($answers as $question_id => $answer) {
        $q_id = intval($question_id);
        $user_answer = trim($answer);
        
        // Find correct answer
        $correct = '';
        $is_correct = 0;
        foreach ($questions as $q) {
            if ($q['id'] == $q_id) {
                $correct = $q['correct_answer'];
                $is_correct = (strcasecmp($user_answer, $correct) === 0) ? 1 : 0;
                break;
            }
        }
        
        $ans_sql = "INSERT INTO color_test_attempt_answers (attempt_id, question_id, user_answer, correct_answer, is_correct, created_at) 
                   VALUES (?, ?, ?, ?, ?, NOW())";
        $ans_stmt = $conn->prepare($ans_sql);
        $ans_stmt->bind_param("iissi", $color_attempt_id, $q_id, $user_answer, $correct, $is_correct);
        $ans_stmt->execute();
        $ans_stmt->close();
    }

    echo json_encode([
        'success' => true,
        'attempt_id' => $color_attempt_id,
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