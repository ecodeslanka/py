<?php
header('Content-Type: application/json');
require_once 'config.php';

// Authentication check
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
    // Fetch all students
    $sql = "
    SELECT 
        id,
        student_code,
        student_name,
        mobile_no,
        birthday,
        image_filename
    FROM students
    ORDER BY student_name ASC
    ";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'Query failed: ' . $conn->error]);
        exit;
    }
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = [
            'id' => (int)$row['id'],
            'student_code' => $row['student_code'],
            'student_name' => $row['student_name'],
            'mobile_no' => $row['mobile_no'],
            'birthday' => $row['birthday'],
            'image_filename' => $row['image_filename']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'students' => $students,
        'total' => count($students)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
