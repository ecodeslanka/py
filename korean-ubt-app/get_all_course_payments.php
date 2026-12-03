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
    // Fetch all course payments with student and package details
    $sql = "
    SELECT
        cp.id,
        cp.student_id,
        cp.package_id,
        cp.payment_amount,
        cp.payment_date,
        cp.payment_month,
        cp.payment_year,
        cp.payment_slip,
        cp.payment_slip_type,
        cp.notes,
        cp.created_by,
        cp.created_at,
        s.student_code,
        s.student_name,
        s.mobile_no,
        s.image_filename,
        pk.package_name,
        u.username as created_by_name,
        CASE WHEN cp.payment_slip IS NOT NULL THEN 1 ELSE 0 END as has_slip
    FROM course_payments cp
    INNER JOIN students s ON cp.student_id = s.id
    LEFT JOIN course_packages pk ON cp.package_id = pk.id
    LEFT JOIN users u ON cp.created_by = u.id
    WHERE pk.user_id = ? OR pk.user_id IS NULL
    ORDER BY cp.payment_date DESC, cp.created_at DESC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Query prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = [
            'id' => $row['id'],
            'student_id' => $row['student_id'],
            'package_id' => $row['package_id'],
            'student_code' => $row['student_code'],
            'student_name' => $row['student_name'],
            'mobile_no' => $row['mobile_no'],
            'image_filename' => $row['image_filename'],
            'package_name' => $row['package_name'],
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
