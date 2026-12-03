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
    // Fetch all payments with student details
    $sql = "
    SELECT 
        p.id,
        p.student_id,
        p.payment_amount,
        p.payment_date,
        p.payment_month,
        p.payment_year,
        p.payment_slip,
        p.payment_slip_type,
        p.notes,
        p.created_by,
        p.created_at,
        s.student_code,
        s.student_name,
        s.mobile_no,
        s.image_filename,
        u.username as created_by_name,
        CASE WHEN p.payment_slip IS NOT NULL THEN 1 ELSE 0 END as has_slip
    FROM payments p
    INNER JOIN students s ON p.student_id = s.id
    LEFT JOIN users u ON p.created_by = u.id
    ORDER BY p.payment_date DESC, p.created_at DESC
    ";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'Query failed: ' . $conn->error]);
        exit;
    }
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = [
            'id' => $row['id'],
            'student_id' => $row['student_id'],
            'student_code' => $row['student_code'],
            'student_name' => $row['student_name'],
            'mobile_no' => $row['mobile_no'],
            'image_filename' => $row['image_filename'],
            'payment_amount' => $row['payment_amount'],
            'payment_date' => $row['payment_date'],
            'payment_month' => $row['payment_month'],
            'payment_year' => $row['payment_year'],
            'has_slip' => (bool)$row['has_slip'],
            'notes' => $row['notes'],
            'created_by' => $row['created_by'],
            'created_by_name' => $row['created_by_name'],
            'created_at' => $row['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'payments' => $payments,
        'total' => count($payments)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
