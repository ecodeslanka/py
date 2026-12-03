<?php
/**
 * exam_login.php
 * Handles student login only (credentials check). The monthly payment
 * check was moved out of login and is now done separately on the Exams
 * page (exam_list.php) and the Recordings page (student_recordings.php),
 * each showing its own "not paid" notification dialog at the point of
 * access, in English + Sinhala, with an OK button.
 *
 * POST params:
 *   studentCode  – student test number / code
 *   birthday     – date of birth in YYYYMMDD format (8 digits)
 *
 * JSON responses:
 *   Success  : { "success": true, "student_name": "..." }
 *   Auth fail: { "success": false, "error_type": "auth",    "message": "..." }
 *   Other err: { "success": false, "error_type": "server",  "message": "..." }
 */

session_start();
require_once 'config.php';
header('Content-Type: application/json');

/* ── Only allow POST ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error_type' => 'auth', 'message' => 'Invalid request method']);
    exit;
}

/* ── Sanitize & validate inputs ── */
$studentCode = sanitizeInput($_POST['studentCode'] ?? '');
$birthday    = sanitizeInput($_POST['birthday']    ?? '');

// Spaces are ignored: "DK 123" and "DK123" are treated as the same test number
$studentCode = preg_replace('/\s+/u', '', $studentCode);
// Birthday: keep digits only (allows 2005 05 05, 2005-05-05, 2005/05/05)
$birthday    = preg_replace('/\D+/', '', $birthday);

if (empty($studentCode)) {
    echo json_encode(['success' => false, 'error_type' => 'auth', 'message' => 'Student code is required']);
    exit;
}

if (empty($birthday) || strlen($birthday) !== 8 || !is_numeric($birthday)) {
    echo json_encode(['success' => false, 'error_type' => 'auth', 'message' => 'Invalid date format. Use YYYYMMDD']);
    exit;
}

/* ── Convert YYYYMMDD to YYYY-MM-DD ── */
$year  = substr($birthday, 0, 4);
$month = substr($birthday, 4, 2);
$day   = substr($birthday, 6, 2);

if (!checkdate((int)$month, (int)$day, (int)$year)) {
    echo json_encode(['success' => false, 'error_type' => 'auth', 'message' => 'Invalid date. Please check your birthday']);
    exit;
}

$formattedBirthday = $year . '-' . $month . '-' . $day;

/* ── Connect to DB ── */
$conn = getDBConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'error_type' => 'server', 'message' => 'Database connection failed. Please try again later.']);
    exit;
}

/* ── Step 1: Verify student credentials ──
 * Test number is compared with all spaces removed on BOTH sides, so a
 * code saved as "DK 123" still logs in with "DK123" (and vice versa).
 * An exact match is preferred if two codes only differ by spaces.
 * Birthday matches whether it is stored as a DATE or as YYYYMMDD text. */
$stmt = $conn->prepare(
    "SELECT id, student_code, student_name, mobile_no, birthday, image_filename
       FROM students
      WHERE REPLACE(REPLACE(REPLACE(REPLACE(TRIM(student_code), ' ', ''), CHAR(9), ''), CHAR(10), ''), CHAR(13), '') = ?
        AND (birthday = ? OR REPLACE(birthday, '-', '') = ?)
      ORDER BY (student_code = ?) DESC, id ASC
      LIMIT 1"
);

if (!$stmt) {
    $conn->close();
    echo json_encode(['success' => false, 'error_type' => 'server', 'message' => 'Server error. Please try again later.']);
    exit;
}

$stmt->bind_param('ssss', $studentCode, $formattedBirthday, $birthday, $studentCode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    echo json_encode([
        'success'    => false,
        'error_type' => 'auth',
        'message'    => 'Invalid student code or date of birth. Please check your credentials.'
    ]);
    exit;
}

$student = $result->fetch_assoc();
$stmt->close();
$conn->close();

/* ── Step 2: Login no longer blocks on monthly payment status.
 *   Payment is now checked separately, at the point of access, on the
 *   Exams page and the Recordings page (each shows its own "not paid"
 *   notification dialog with an OK button, in English + Sinhala).
 *   Every student who enters valid credentials can log in. ── */

/* ── Step 3: All checks passed — create session ── */
session_regenerate_id(true);

$_SESSION['student_id']       = $student['id'];
$_SESSION['student_code']     = $student['student_code'];
$_SESSION['student_name']     = $student['student_name'];
$_SESSION['student_mobile']   = $student['mobile_no'];
$_SESSION['student_birthday'] = $student['birthday'];
$_SESSION['student_image']    = $student['image_filename'];
$_SESSION['login_time']       = time();
$_SESSION['exam_logged_in']   = true;

echo json_encode([
    'success'      => true,
    'message'      => 'Login successful',
    'student_name' => $student['student_name']
]);
exit;
?>