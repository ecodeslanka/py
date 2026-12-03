<?php
header('Content-Type: application/json');
require_once 'config.php';
require_once 'batch_helper.php';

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
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    $student_code = isset($_POST['student_code']) ? trim($_POST['student_code']) : '';
    $original_student_code = isset($_POST['original_student_code']) ? trim($_POST['original_student_code']) : '';
    $student_name = isset($_POST['student_name']) ? trim($_POST['student_name']) : '';
    $mobile_no = isset($_POST['mobile_no']) ? trim($_POST['mobile_no']) : '';
    $birthday = isset($_POST['birthday']) ? trim($_POST['birthday']) : null;
    $batch_id_in = isset($_POST['batch_id']) ? trim($_POST['batch_id']) : '';
    
    // Validation
    if ($student_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
        exit;
    }
    
    if (empty($student_code)) {
        echo json_encode(['success' => false, 'message' => 'Student code is required']);
        exit;
    }
    
    if (empty($student_name)) {
        echo json_encode(['success' => false, 'message' => 'Student name is required']);
        exit;
    }
    
    if (empty($mobile_no) || !preg_match('/^[0-9]{10}$/', $mobile_no)) {
        echo json_encode(['success' => false, 'message' => 'Valid 10-digit mobile number is required']);
        exit;
    }
    
    // Check if student exists
    $check_sql = "SELECT id, image_filename FROM students WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param('i', $student_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    $existing_student = $check_result->fetch_assoc();
    $current_image = $existing_student['image_filename'];
    $check_stmt->close();
    
    // Check for duplicate student code (only if code was changed)
    if ($student_code !== $original_student_code) {
        $code_check_sql = "SELECT id FROM students WHERE student_code = ? AND id != ?";
        $code_stmt = $conn->prepare($code_check_sql);
        $code_stmt->bind_param('si', $student_code, $student_id);
        $code_stmt->execute();
        $code_result = $code_stmt->get_result();
        
        if ($code_result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Student code already exists. Please use a different code.']);
            exit;
        }
        $code_stmt->close();
    }
    
    // Check for duplicate mobile number (excluding current student)
    $dup_sql = "SELECT id FROM students WHERE mobile_no = ? AND id != ?";
    $dup_stmt = $conn->prepare($dup_sql);
    $dup_stmt->bind_param('si', $mobile_no, $student_id);
    $dup_stmt->execute();
    $dup_result = $dup_stmt->get_result();
    
    if ($dup_result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Mobile number already exists for another student']);
        exit;
    }
    $dup_stmt->close();
    
    // Handle photo upload if new photo provided
    $new_image_filename = $current_image;
    
    if (isset($_FILES['new_photo']) && $_FILES['new_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/students/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_tmp = $_FILES['new_photo']['tmp_name'];
        $file_name = $_FILES['new_photo']['name'];
        $file_size = $_FILES['new_photo']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_ext, $allowed_extensions)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF allowed']);
            exit;
        }
        
        if ($file_size > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB allowed']);
            exit;
        }
        
        // Generate unique filename
        $new_filename = 'student_' . $student_id . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($file_tmp, $target_path)) {
            // Delete old photo if exists
            if ($current_image && file_exists($upload_dir . $current_image)) {
                unlink($upload_dir . $current_image);
            }
            $new_image_filename = $new_filename;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload new photo']);
            exit;
        }
    }
    
    // Batch: keep current one if not sent, otherwise validate (falls back to default 2026)
    ensureBatchSchema($conn);
    $batch_id   = ($batch_id_in === '') ? getStudentBatchId($conn, $student_id) : resolveBatchId($conn, $batch_id_in);
    $batch_row  = getBatchById($conn, $batch_id);
    $batch_name = $batch_row ? $batch_row['batch_name'] : DEFAULT_BATCH_NAME;

    // Update student record
    $update_sql = "UPDATE students 
                   SET student_code = ?,
                       student_name = ?, 
                       mobile_no = ?, 
                       birthday = ?,
                       image_filename = ?,
                       batch_id = ?,
                       category = ?
                   WHERE id = ?";
    
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param('sssssisi', $student_code, $student_name, $mobile_no, $birthday, $new_image_filename, $batch_id, $batch_name, $student_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Student updated successfully',
            'student_id' => $student_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update student: ' . $stmt->error]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>