<?php
require_once 'config.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo "Error: User not authenticated";
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo "Error: Database connection failed";
    exit;
}

try {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="students_list_' . date('Y-m-d_His') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add CSV headers
    fputcsv($output, [
        'Student Code',
        'Full Name',
        'Mobile Number',
        'Birthday',
        'Has Photo',
        'Registration Date'
    ]);
    
    // Fetch all students
    $sql = "
    SELECT 
        student_code,
        student_name,
        mobile_no,
        birthday,
        student_image,
        created_at
    FROM public_students
    ORDER BY created_at DESC, id DESC";
    
    $result = $conn->query($sql);
    
    while ($row = $result->fetch_assoc()) {
        // Format birthday
        $birthday = $row['birthday'];
        if (strlen($birthday) === 8) {
            $birthday = substr($birthday, 0, 4) . '-' . substr($birthday, 4, 2) . '-' . substr($birthday, 6, 2);
        }
        
        // Format registration date
        $reg_date = date('Y-m-d H:i:s', strtotime($row['created_at']));
        
        // Has photo
        $has_photo = (!empty($row['student_image']) && $row['student_image'] != '') ? 'Yes' : 'No';
        
        fputcsv($output, [
            $row['student_code'],
            $row['student_name'],
            $row['mobile_no'],
            $birthday,
            $has_photo,
            $reg_date
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

$conn->close();
exit;
?>
