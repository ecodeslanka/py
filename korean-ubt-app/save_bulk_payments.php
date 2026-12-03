<?php
header('Content-Type: application/json');
require_once 'config.php';

// Authentication check
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    // Get JSON data
    $json_input = file_get_contents('php://input');
    $data = json_decode($json_input, true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit;
    }
    
    // Validate required fields
    $student_ids = isset($data['student_ids']) ? $data['student_ids'] : [];
    $payment_amount = isset($data['payment_amount']) ? floatval($data['payment_amount']) : 0;
    $payment_date = isset($data['payment_date']) ? $data['payment_date'] : '';
    $payment_month = isset($data['payment_month']) ? $data['payment_month'] : '';
    $payment_year = isset($data['payment_year']) ? intval($data['payment_year']) : 0;
    $notes = isset($data['notes']) ? trim($data['notes']) : '';
    
    // Validation
    if (empty($student_ids) || !is_array($student_ids)) {
        echo json_encode(['success' => false, 'message' => 'No students selected']);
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
    
    // Check for already paid students BEFORE starting transaction
    $already_paid_students = [];
    $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
    
    $check_paid_sql = "
        SELECT s.id, s.student_name, s.student_code 
        FROM students s
        INNER JOIN payments p ON s.id = p.student_id
        WHERE s.id IN ($placeholders) 
        AND p.payment_month = ? 
        AND p.payment_year = ?
    ";
    
    $check_stmt = $conn->prepare($check_paid_sql);
    
    if ($check_stmt) {
        // Bind parameters: student_ids + month + year
        $types = str_repeat('i', count($student_ids)) . 'si';
        $params = array_merge($student_ids, [$payment_month, $payment_year]);
        $check_stmt->bind_param($types, ...$params);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $already_paid_students[] = [
                'id' => $row['id'],
                'name' => $row['student_name'],
                'code' => $row['student_code']
            ];
        }
        $check_stmt->close();
    }
    
    // If any students already paid, return error with details
    if (!empty($already_paid_students)) {
        $student_list = array_map(function($s) {
            return $s['name'] . ' (' . $s['code'] . ')';
        }, $already_paid_students);
        
        echo json_encode([
            'success' => false,
            'message' => 'Some students have already paid for ' . $payment_month . ' ' . $payment_year,
            'already_paid' => $already_paid_students,
            'already_paid_names' => $student_list,
            'count' => count($already_paid_students)
        ]);
        exit;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Prepare insert statement
        $sql = "
        INSERT INTO payments (
            student_id,
            payment_amount,
            payment_date,
            payment_month,
            payment_year,
            notes,
            created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Failed to prepare statement: ' . $conn->error);
        }
        
        $saved_count = 0;
        $failed_students = [];
        
        // Insert payment for each student
        foreach ($student_ids as $student_id) {
            $student_id = intval($student_id);
            
            // Verify student exists
            $check_sql = "SELECT id, student_name FROM students WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param('i', $student_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                $failed_students[] = "Student ID {$student_id} not found";
                $check_stmt->close();
                continue;
            }
            
            $student = $check_result->fetch_assoc();
            $check_stmt->close();
            
            // Insert payment
            $stmt->bind_param(
                'idssssi',
                $student_id,
                $payment_amount,
                $payment_date,
                $payment_month,
                $payment_year,
                $notes,
                $user_id
            );
            
            if ($stmt->execute()) {
                $saved_count++;
            } else {
                $failed_students[] = "{$student['student_name']} (ID: {$student_id})";
            }
        }
        
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        $response = [
            'success' => true,
            'message' => "Successfully saved {$saved_count} payments",
            'saved_count' => $saved_count,
            'total_requested' => count($student_ids)
        ];
        
        if (!empty($failed_students)) {
            $response['warning'] = 'Some payments failed: ' . implode(', ', $failed_students);
            $response['failed_count'] = count($failed_students);
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>