<?php
header('Content-Type: application/json');
require_once 'config.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $student_id = isset($input['student_id']) ? intval($input['student_id']) : 0;
    
    if ($student_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
        exit;
    }
    
    // Get student info before deletion (to delete image file if exists)
    $select_sql = "SELECT student_image FROM public_students WHERE id = ?";
    $select_stmt = $conn->prepare($select_sql);
    $select_stmt->bind_param("i", $student_id);
    $select_stmt->execute();
    $result = $select_stmt->get_result();
    $student = $result->fetch_assoc();
    $select_stmt->close();
    
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    // Delete student record
    $delete_sql = "DELETE FROM public_students WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $student_id);
    
    if ($delete_stmt->execute()) {
        // Delete image file if exists
        if (!empty($student['student_image']) && file_exists($student['student_image'])) {
            unlink($student['student_image']);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Student deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete student'
        ]);
    }
    
    $delete_stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
