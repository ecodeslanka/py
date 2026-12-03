<?php
require_once 'config.php';
require_once 'batch_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (brand('registration_open', '1') !== '1') {
    echo json_encode(['success' => false, 'message' => 'Registration is currently closed. Please contact the institute.']);
    exit;
}

$conn = getDBConnection();

// Sanitize input data
$studentCode = sanitizeInput($_POST['studentCode'] ?? '');
$studentCode = preg_replace('/\s+/u', '', $studentCode); // no spaces in student codes
$studentName = sanitizeInput($_POST['studentName'] ?? '');
$mobileNo = sanitizeInput($_POST['mobileNo'] ?? '');
$birthday = sanitizeInput($_POST['birthday'] ?? '');

// Batch from the registration link (?batch=ID). Missing / invalid / inactive -> default batch (2026)
$batchId   = resolveBatchId($conn, $_POST['batch_id'] ?? ($_POST['category'] ?? ''), true);
$batchRow  = getBatchById($conn, $batchId);
$batchName = $batchRow ? $batchRow['batch_name'] : DEFAULT_BATCH_NAME;

// Validation
$errors = [];

if (empty($studentCode)) {
    $errors[] = 'Student code is required';
}

if (empty($studentName)) {
    $errors[] = 'Student name is required';
}

if (empty($mobileNo)) {
    $errors[] = 'Mobile number is required';
} elseif (!preg_match('/^[0-9]{10}$/', $mobileNo)) {
    $errors[] = 'Mobile number must be 10 digits';
}

if (empty($birthday)) {
    $errors[] = 'Birthday is required';
}

// Check if student code already exists
$stmt = $conn->prepare("SELECT id FROM students WHERE student_code = ?");
$stmt->bind_param("s", $studentCode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => '❌ Student code already exists! Please use a different code.']);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Check if mobile number already exists
$stmt = $conn->prepare("SELECT id, student_code, student_name FROM students WHERE mobile_no = ?");
$stmt->bind_param("s", $mobileNo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $existingStudent = $result->fetch_assoc();
    echo json_encode([
        'success' => false, 
        'message' => '❌ Mobile number already registered! This number is already used by ' . $existingStudent['student_name'] . ' (Code: ' . $existingStudent['student_code'] . ')'
    ]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Check for other validation errors
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    $conn->close();
    exit;
}

// Handle image upload
$imageFilename = null;
$imageSizeKB = null;

if (isset($_FILES['studentImage']) && $_FILES['studentImage']['error'] !== UPLOAD_ERR_NO_FILE) {
    $uploadResult = uploadStudentImage($_FILES['studentImage']);
    
    if (!$uploadResult['success']) {
        echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
        $conn->close();
        exit;
    }
    
    $imageFilename = $uploadResult['filename'];
    $imageSizeKB = $uploadResult['size_kb'];
}

// Insert student data
$stmt = $conn->prepare("INSERT INTO students (student_code, student_name, mobile_no, birthday, image_filename, image_size_kb, batch_id, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssdis", $studentCode, $studentName, $mobileNo, $birthday, $imageFilename, $imageSizeKB, $batchId, $batchName);

if ($stmt->execute()) {
    $studentId = $conn->insert_id;
    
    echo json_encode([
        'success' => true,
        'message' => '✅ Student registered successfully! Redirecting...',
        'student_id' => $studentId,
        'batch_id' => $batchId,
        'batch_name' => $batchName,
        'image_size_kb' => $imageSizeKB
    ]);
} else {
    // If database insert fails, delete uploaded image
    if ($imageFilename) {
        deleteStudentImage($imageFilename);
    }
    
    echo json_encode([
        'success' => false,
        'message' => '❌ Failed to register student: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>