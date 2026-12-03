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
    // Get POST data
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    $payment_amount = isset($_POST['payment_amount']) ? floatval($_POST['payment_amount']) : 0;
    $payment_date = isset($_POST['payment_date']) ? $_POST['payment_date'] : '';
    $payment_month = isset($_POST['payment_month']) ? $_POST['payment_month'] : '';
    $payment_year = isset($_POST['payment_year']) ? intval($_POST['payment_year']) : 0;
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    
    // Validate required fields
    if ($student_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
        exit;
    }
    
    if ($payment_amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Payment amount must be greater than zero']);
        exit;
    }
    
    if (empty($payment_date)) {
        echo json_encode(['success' => false, 'message' => 'Payment date is required']);
        exit;
    }
    
    if (empty($payment_month)) {
        echo json_encode(['success' => false, 'message' => 'Payment month is required']);
        exit;
    }
    
    if ($payment_year <= 0) {
        echo json_encode(['success' => false, 'message' => 'Payment year is required']);
        exit;
    }
    
    // Verify student exists
    $check_sql = "SELECT id FROM students WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param('i', $student_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    $check_stmt->close();
    
    // Handle payment slip upload
    $payment_slip_blob = null;
    $payment_slip_type = null;
    
    if (isset($_FILES['payment_slip']) && $_FILES['payment_slip']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['payment_slip']['tmp_name'];
        $file_type = $_FILES['payment_slip']['type'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file_type, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
            exit;
        }
        
        // Read file as blob
        $payment_slip_blob = file_get_contents($file_tmp);
        $payment_slip_type = $file_type;
        
        if ($payment_slip_blob === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to read payment slip file']);
            exit;
        }
    }
    
    // Insert payment record
    $sql = "
    INSERT INTO payments (
        student_id,
        payment_amount,
        payment_date,
        payment_month,
        payment_year,
        payment_slip,
        payment_slip_type,
        notes,
        created_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        'idssisbsi',
        $student_id,
        $payment_amount,
        $payment_date,
        $payment_month,
        $payment_year,
        $payment_slip_blob,
        $payment_slip_type,
        $notes,
        $user_id
    );
    
    if ($stmt->execute()) {
        $payment_id = $stmt->insert_id;
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment saved successfully',
            'payment_id' => $payment_id
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save payment: ' . $stmt->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>