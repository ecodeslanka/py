<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$conn = getDBConnection();

// Sanitize input
$mobileNo = sanitizeInput($_POST['mobileNo'] ?? '');

// Validation
if (empty($mobileNo)) {
    echo json_encode(['success' => false, 'message' => '❌ Mobile number is required']);
    $conn->close();
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $mobileNo)) {
    echo json_encode(['success' => false, 'message' => '❌ Please enter a valid 10-digit mobile number']);
    $conn->close();
    exit;
}

// Search for student
$stmt = $conn->prepare("SELECT student_code, student_name, mobile_no, birthday, image_filename, image_size_kb, created_at FROM students WHERE mobile_no = ?");
$stmt->bind_param("s", $mobileNo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'message' => 'Student found',
        'student' => $student
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => '❌ No student found with this mobile number'
    ]);
}

$stmt->close();
$conn->close();
?>