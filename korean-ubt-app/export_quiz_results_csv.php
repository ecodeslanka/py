<?php
// export_quiz_results_csv.php - Fast CSV export

require_once 'config.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    exit('Not authenticated');
}

$conn = getDBConnection();
if (!$conn) {
    exit('DB connection failed');
}

$quiz_id = intval($_GET['quiz_id'] ?? 0);

try {
    // Verify quiz belongs to user
    $verify_sql = "SELECT title FROM quizzes WHERE id = ? AND user_id = ?";
    $verify_stmt = $conn->prepare($verify_sql);
    $verify_stmt->bind_param("ii", $quiz_id, $user_id);
    $verify_stmt->execute();
    $quiz_info = $verify_stmt->get_result()->fetch_assoc();
    $verify_stmt->close();

    if (!$quiz_info) {
        exit('Unauthorized');
    }

    // Get all results for export
    $export_sql = "
    WITH latest_attempts AS (
        SELECT 
            qa.id,
            qa.quiz_id,
            qa.public_student_id,
            ROW_NUMBER() OVER (PARTITION BY qa.public_student_id ORDER BY qa.id DESC) as rn,
            qa.score,
            qa.correct_answers,
            qa.total_questions,
            qa.time_taken,
            qa.submitted_at,
            ps.name,
            ps.mobile,
            COUNT(*) OVER (PARTITION BY qa.public_student_id) as total_student_attempts
        FROM quiz_attempts qa
        JOIN public_students ps ON qa.public_student_id = ps.id
        WHERE qa.quiz_id = ?
    )
    SELECT 
        ROW_NUMBER() OVER (ORDER BY score DESC, name ASC) as rank,
        name,
        mobile,
        score,
        correct_answers,
        total_questions,
        time_taken,
        total_student_attempts,
        submitted_at
    FROM latest_attempts 
    WHERE rn = 1
    ORDER BY score DESC, name ASC";

    // Fallback for MySQL < 8.0
    if (mysqli_get_server_info($conn) < '8.0') {
        $export_sql = "
        SELECT 
            @row:=@row+1 as rank,
            ps.name,
            ps.mobile,
            qa.score,
            qa.correct_answers,
            qa.total_questions,
            qa.time_taken,
            (SELECT COUNT(*) FROM quiz_attempts qa_count 
             WHERE qa_count.quiz_id = qa.quiz_id 
             AND qa_count.public_student_id = qa.public_student_id) as total_student_attempts,
            DATE_FORMAT(qa.submitted_at, '%Y-%m-%d %H:%i') as submitted_at
        FROM quiz_attempts qa
        JOIN public_students ps ON qa.public_student_id = ps.id
        CROSS JOIN (SELECT @row:=0) r
        WHERE qa.quiz_id = ?
        AND qa.id = (
            SELECT MAX(id) FROM quiz_attempts qa2 
            WHERE qa2.quiz_id = qa.quiz_id 
            AND qa2.public_student_id = qa.public_student_id
        )
        ORDER BY qa.score DESC, ps.name ASC";
    }

    $export_stmt = $conn->prepare($export_sql);
    $export_stmt->bind_param("i", $quiz_id);
    $export_stmt->execute();
    $results = $export_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $export_stmt->close();

    // Send CSV headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="quiz_results_' . date('Y-m-d_H-i-s') . '.csv"');

    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, [
        'Rank',
        'Student Name',
        'Mobile',
        'Score %',
        'Correct Answers',
        'Total Questions',
        'Time Taken (seconds)',
        'Total Attempts',
        'Last Submitted'
    ]);

    // Data rows
    foreach ($results as $row) {
        fputcsv($output, [
            $row['rank'],
            $row['name'],
            $row['mobile'],
            round($row['score'], 2),
            $row['correct_answers'],
            $row['total_questions'],
            $row['time_taken'],
            $row['total_student_attempts'],
            $row['submitted_at']
        ]);
    }

    fclose($output);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} finally {
    $conn->close();
}
?>