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
    $input = json_decode(file_get_contents('php://input'), true);
    $search = isset($input['search']) ? trim($input['search']) : '';
    
    if (empty($search)) {
        echo json_encode(['success' => true, 'students' => []]);
        exit;
    }
    
    // Search by student_code, student_name, or mobile_no
    $sql = "
    SELECT 
        id,
        student_code,
        student_name,
        mobile_no,
        birthday,
        image_filename
    FROM students
    WHERE 
        student_code LIKE ? OR 
        student_name LIKE ? OR 
        mobile_no LIKE ?
    ORDER BY student_name ASC
    LIMIT 20";
    
    $search_param = "%{$search}%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = [
            'id' => $row['id'],
            'student_code' => $row['student_code'],
            'student_name' => $row['student_name'],
            'mobile_no' => $row['mobile_no'],
            'birthday' => $row['birthday'],
            'image_filename' => $row['image_filename']
        ];
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'students' => $students
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>