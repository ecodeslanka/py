<?php
header('Content-Type: application/json');
require_once 'config.php';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'User not authenticated']);
    exit;
}
$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}
try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $page      = isset($input['page'])      ? intval($input['page'])      : 1;
    $page_size = isset($input['page_size']) ? intval($input['page_size']) : 25;
    $filter    = isset($input['filter'])    ? $input['filter']            : 'all';
    $search    = isset($input['search'])    ? trim($input['search'])      : '';
    $category  = isset($input['category'])  ? trim($input['category'])    : 'all'; // NEW
    
    $offset = ($page - 1) * $page_size;
    
    // Build WHERE clause
    $where_conditions = [];
    $params      = [];
    $param_types = '';
    
    // Photo filter
    if ($filter === 'with_photo') {
        $where_conditions[] = "(image_filename IS NOT NULL AND image_filename != '')";
    } elseif ($filter === 'without_photo') {
        $where_conditions[] = "(image_filename IS NULL OR image_filename = '')";
    }
    
    // Category filter (NEW)
    if ($category !== 'all' && $category !== '') {
        $where_conditions[] = "category = ?";
        $params[]            = $category;
        $param_types        .= 's';
    }
    
    // Search filter
    if (!empty($search)) {
        $where_conditions[] = "(student_name LIKE ? OR student_code LIKE ? OR mobile_no LIKE ?)";
        $search_param = "%{$search}%";
        $params[]      = $search_param;
        $params[]      = $search_param;
        $params[]      = $search_param;
        $param_types  .= 'sss';
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM students $where_clause";
    
    if (!empty($params)) {
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param($param_types, ...$params);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $total = $count_result->fetch_assoc()['total'];
        $count_stmt->close();
    } else {
        $count_result = $conn->query($count_sql);
        $total = $count_result->fetch_assoc()['total'];
    }
    
    // Get students data — added `category` to SELECT
    $data_sql = "
    SELECT 
        id,
        student_code,
        student_name,
        mobile_no,
        birthday,
        image_filename,
        category,
        created_at
    FROM students
    $where_clause
    ORDER BY created_at DESC, id DESC
    LIMIT ? OFFSET ?";
    
    $params[]     = $page_size;
    $params[]     = $offset;
    $param_types .= 'ii';
    
    $data_stmt = $conn->prepare($data_sql);
    if (!empty($params)) {
        $data_stmt->bind_param($param_types, ...$params);
    }
    $data_stmt->execute();
    $result = $data_stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $image_path = null;
        if (!empty($row['image_filename'])) {
            $image_path = 'uploads/students/' . $row['image_filename'];
        }
        
        $students[] = [
            'id'            => $row['id'],
            'student_code'  => $row['student_code'],
            'student_name'  => $row['student_name'],
            'mobile_no'     => $row['mobile_no'],
            'birthday'      => $row['birthday'],
            'student_image' => $image_path,
            'category'      => $row['category'],  // NEW
            'created_at'    => $row['created_at']
        ];
    }
    
    $data_stmt->close();
    
    echo json_encode([
        'success'   => true,
        'students'  => $students,
        'total'     => intval($total),
        'page'      => $page,
        'page_size' => $page_size
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}
$conn->close();
?>