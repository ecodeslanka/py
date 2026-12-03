<?php
require_once 'config.php';

// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get and validate inputs
$quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
$mobile = isset($_POST['mobile']) ? trim($_POST['mobile']) : '';
$name = isset($_POST['name']) ? trim($_POST['name']) : '';

// Validate
if (!$quiz_id || !$mobile || !$name) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $mobile)) {
    echo json_encode(['success' => false, 'message' => 'Invalid mobile number format']);
    exit;
}

if (strlen($name) < 3) {
    echo json_encode(['success' => false, 'message' => 'Name must be at least 3 characters']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if quiz exists and is active
    $quiz_sql = "SELECT * FROM quizzes WHERE id = ? AND status = 'active'";
    $quiz_stmt = $conn->prepare($quiz_sql);
    
    if (!$quiz_stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $quiz_stmt->bind_param("i", $quiz_id);
    $quiz_stmt->execute();
    $quiz = $quiz_stmt->get_result()->fetch_assoc();
    $quiz_stmt->close();
    
    if (!$quiz) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Quiz not found or inactive']);
        exit;
    }
    
    // Insert or get public student
    $student_check_sql = "SELECT id FROM public_students WHERE mobile = ?";
    $student_check_stmt = $conn->prepare($student_check_sql);
    $student_check_stmt->bind_param("s", $mobile);
    $student_check_stmt->execute();
    $student_result = $student_check_stmt->get_result()->fetch_assoc();
    $student_check_stmt->close();
    
    if ($student_result) {
        // Update name if changed
        $public_student_id = $student_result['id'];
        $update_sql = "UPDATE public_students SET name = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $name, $public_student_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new public student
        $insert_sql = "INSERT INTO public_students (mobile, name) VALUES (?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ss", $mobile, $name);
        $insert_stmt->execute();
        $public_student_id = $conn->insert_id;
        $insert_stmt->close();
    }
    
    // Check attempts limit for this public student
    $attempts_sql = "SELECT COUNT(*) as cnt FROM quiz_attempts 
                     WHERE quiz_id = ? AND public_student_id = ? AND student_type = 'public'";
    $attempts_stmt = $conn->prepare($attempts_sql);
    
    if (!$attempts_stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $attempts_stmt->bind_param("ii", $quiz_id, $public_student_id);
    $attempts_stmt->execute();
    $attempts_data = $attempts_stmt->get_result()->fetch_assoc();
    $attempts_stmt->close();
    $conn->close();
    
    if ($attempts_data['cnt'] >= $quiz['can_do_paper']) {
        echo json_encode([
            'success' => false, 
            'message' => 'You have already used all ' . $quiz['can_do_paper'] . ' attempts for this quiz'
        ]);
        exit;
    }
    
    // Store in session
    $_SESSION['public_quiz_id'] = $quiz_id;
    $_SESSION['public_student_id'] = $public_student_id;
    $_SESSION['public_student_mobile'] = $mobile;
    $_SESSION['public_student_name'] = $name;
    $_SESSION['is_public_quiz'] = true;
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit;
?>