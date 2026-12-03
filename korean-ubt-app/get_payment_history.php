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
    // Get student ID from query parameter
    $student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
    
    // Validate student ID
    if ($student_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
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
    
    // Fetch payment history for the student
    $sql = "
    SELECT 
        id,
        payment_amount,
        payment_date,
        payment_month,
        payment_year,
        notes,
        created_at,
        CASE WHEN payment_slip IS NOT NULL THEN 1 ELSE 0 END as has_slip
    FROM payments
    WHERE student_id = ?
    ORDER BY payment_year DESC, 
             FIELD(payment_month, 'December', 'November', 'October', 'September', 'August', 'July', 'June', 'May', 'April', 'March', 'February', 'January'),
             payment_date DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = [
            'id' => $row['id'],
            'payment_amount' => $row['payment_amount'],
            'payment_date' => $row['payment_date'],
            'payment_month' => $row['payment_month'],
            'payment_year' => $row['payment_year'],
            'notes' => $row['notes'],
            'has_slip' => (bool)$row['has_slip'],
            'created_at' => $row['created_at']
        ];
    }
    
    $stmt->close();
    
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
