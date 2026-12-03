<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$studentCode = sanitizeInput($_POST['studentCode'] ?? '');
$birthday = sanitizeInput($_POST['birthday'] ?? '');

// Validation
if (empty($studentCode)) {
    echo json_encode(['success' => false, 'message' => 'Student code is required']);
    exit;
}

if (empty($birthday) || strlen($birthday) !== 8 || !is_numeric($birthday)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format. Use YYYYMMDD']);
    exit;
}

// Convert YYYYMMDD to YYYY-MM-DD for database comparison
$formattedBirthday = substr($birthday, 0, 4) . '-' . substr($birthday, 4, 2) . '-' . substr($birthday, 6, 2);

// Validate the date
if (!checkdate(substr($birthday, 4, 2), substr($birthday, 6, 2), substr($birthday, 0, 4))) {
    echo json_encode(['success' => false, 'message' => 'Invalid date. Please check your birthday']);
    exit;
}

$conn = getDBConnection();

// Check if student exists with matching code and birthday
$stmt = $conn->prepare("SELECT id, student_code, student_name, mobile_no, birthday, image_filename FROM students WHERE student_code = ? AND birthday = ?");
$stmt->bind_param("ss", $studentCode, $formattedBirthday);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
    
    // Store student information in session
    $_SESSION['student_id'] = $student['id'];
    $_SESSION['student_code'] = $student['student_code'];
    $_SESSION['student_name'] = $student['student_name'];
    $_SESSION['student_mobile'] = $student['mobile_no'];
    $_SESSION['student_birthday'] = $student['birthday'];
    $_SESSION['student_image'] = $student['image_filename'];
    $_SESSION['login_time'] = time();
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'student_name' => $student['student_name']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => '❌ Invalid student code or date of birth. Please check your credentials.'
    ]);
}

$stmt->close();
$conn->close();
?>