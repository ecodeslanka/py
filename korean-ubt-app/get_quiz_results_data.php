<?php
// get_quiz_results_data_fixed.php - AJAX endpoint for loading BOTH public and registered students
// With enhanced error reporting

error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly, only in JSON
ini_set('log_errors', 1);

require_once 'config.php';

header('Content-Type: application/json');

try {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
    if (!$user_id) {
        throw new Exception('Not authenticated');
    }

    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('DB connection failed: ' . mysqli_connect_error());
    }

    $data = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON input: ' . json_last_error_msg());
    }
    
    $quiz_id = intval($data['quiz_id'] ?? 0);
    $page = intval($data['page'] ?? 1);
    $page_size = intval($data['page_size'] ?? 25);

    if ($quiz_id === 0) {
        throw new Exception('Invalid quiz ID');
    }

    if ($page < 1) $page = 1;
    if ($page_size < 1 || $page_size > 100) $page_size = 25;

    $offset = ($page - 1) * $page_size;

    // Verify quiz belongs to user
    $verify_sql = "SELECT id FROM quizzes WHERE id = ? AND user_id = ?";
    $verify_stmt = $conn->prepare($verify_sql);
    
    if (!$verify_stmt) {
        throw new Exception('Prepare failed (verify): ' . $conn->error);
    }
    
    $verify_stmt->bind_param("ii", $quiz_id, $user_id);
    $verify_stmt->execute();
    
    if (!$verify_stmt->get_result()->fetch_assoc()) {
        $verify_stmt->close();
        throw new Exception('Unauthorized access or quiz not found');
    }
    $verify_stmt->close();

    // Get total count - Count unique students
    $count_sql = "
    SELECT COUNT(*) as total
    FROM quiz_attempts qa
    WHERE qa.quiz_id = ?
    AND qa.id IN (
        SELECT MAX(qa2.id)
        FROM quiz_attempts qa2
        WHERE qa2.quiz_id = ?
        GROUP BY 
            CASE 
                WHEN qa2.public_student_id IS NOT NULL THEN CONCAT('P', qa2.public_student_id)
                WHEN qa2.student_id IS NOT NULL THEN CONCAT('R', qa2.student_id)
                ELSE CONCAT('C', COALESCE(qa2.student_code, 'unknown'))
            END
    )";

    $count_stmt = $conn->prepare($count_sql);
    
    if (!$count_stmt) {
        throw new Exception('Prepare failed (count): ' . $conn->error);
    }
    
    $count_stmt->bind_param("ii", $quiz_id, $quiz_id);
    
    if (!$count_stmt->execute()) {
        throw new Exception('Execute failed (count): ' . $count_stmt->error);
    }
    
    $count_result = $count_stmt->get_result()->fetch_assoc();
    $total = $count_result['total'] ?? 0;
    $count_stmt->close();

    // Get paginated data - Simplified approach to get latest attempt per student
    $data_sql = "
    SELECT 
        qa.id,
        qa.quiz_id,
        qa.score,
        qa.correct_answers,
        qa.total_questions,
        qa.time_taken,
        DATE_FORMAT(qa.submitted_at, '%Y-%m-%d %H:%i') as submitted_at,
        COALESCE(ps.name, s.student_name, 'Unknown') as name,
        COALESCE(ps.mobile, s.mobile_no, qa.student_code, 'N/A') as mobile,
        COALESCE(s.student_code, ps.mobile, qa.student_code, 'N/A') as student_code,
        CASE 
            WHEN qa.public_student_id IS NOT NULL THEN 'public'
            WHEN qa.student_id IS NOT NULL THEN 'registered'
            ELSE 'other'
        END as student_type,
        (SELECT COUNT(*) 
         FROM quiz_attempts qa_count 
         WHERE qa_count.quiz_id = qa.quiz_id 
         AND (
             (qa.public_student_id IS NOT NULL AND qa_count.public_student_id = qa.public_student_id)
             OR (qa.student_id IS NOT NULL AND qa_count.student_id = qa.student_id)
             OR (qa.student_code IS NOT NULL AND COALESCE(qa_count.public_student_id, qa_count.student_id) IS NULL 
                 AND qa_count.student_code = qa.student_code)
         )
        ) as total_student_attempts
    FROM quiz_attempts qa
    LEFT JOIN public_students ps ON qa.public_student_id = ps.id
    LEFT JOIN students s ON qa.student_id = s.id
    WHERE qa.quiz_id = ?
    AND qa.id IN (
        SELECT MAX(qa2.id)
        FROM quiz_attempts qa2
        WHERE qa2.quiz_id = ?
        GROUP BY 
            CASE 
                WHEN qa2.public_student_id IS NOT NULL THEN CONCAT('P', qa2.public_student_id)
                WHEN qa2.student_id IS NOT NULL THEN CONCAT('R', qa2.student_id)
                ELSE CONCAT('C', COALESCE(qa2.student_code, 'unknown'))
            END
    )
    ORDER BY qa.score DESC, COALESCE(ps.name, s.student_name, 'Unknown') ASC
    LIMIT ? OFFSET ?";

    $data_stmt = $conn->prepare($data_sql);
    
    if (!$data_stmt) {
        throw new Exception('Prepare failed (data): ' . $conn->error);
    }
    
    $data_stmt->bind_param("iiii", $quiz_id, $quiz_id, $page_size, $offset);
    
    if (!$data_stmt->execute()) {
        throw new Exception('Execute failed (data): ' . $data_stmt->error);
    }
    
    $results = $data_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $data_stmt->close();

    echo json_encode([
        'success' => true,
        'results' => $results,
        'total' => $total,
        'page' => $page,
        'page_size' => $page_size,
        'start_rank' => $offset + 1
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'line' => $e->getLine(),
        'file' => basename($e->getFile())
    ], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn) && $conn) {
        $conn->close();
    }
}
?>