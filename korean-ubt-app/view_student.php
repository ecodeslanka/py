<?php
$page_title = "Student Details";
require_once 'config.php';
include 'header.php';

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

$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($student_id <= 0) {
    echo "<script>alert('Invalid student ID'); window.location.href='students_list.php';</script>";
    exit;
}

try {
    // Get student details
    $sql = "SELECT * FROM students WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();
    
    if (!$student) {
        echo "<script>alert('Student not found'); window.location.href='students_list.php';</script>";
        exit;
    }
    
    // Build image path if exists
    $student_image_path = null;
    if (!empty($student['image_filename'])) {
        $student_image_path = 'uploads/students/' . $student['image_filename'];
    }
    
    // Initialize quiz stats
    $quiz_stats = ['total_quizzes' => 0];
    
} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
    exit;
}

function formatBirthday($birthday) {
    if (!$birthday) return '—';
    
    if (strlen($birthday) === 8) {
        $year = substr($birthday, 0, 4);
        $month = substr($birthday, 4, 2);
        $day = substr($birthday, 6, 2);
        $date = new DateTime("{$year}-{$month}-{$day}");
        return $date->format('F d, Y');
    }
    
    return $birthday;
}

function vsFormatDate($dateString) {
    if (!$dateString) return '—';
    $date = new DateTime($dateString);
    return $date->format('F d, Y - h:i A');
}

?>

<main class="main-content">
    <div class="container">
        <div class="page-header">
            <div class="header-left">
                <a href="students_list.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <h1>Student Profile</h1>
            </div>
            <div class="header-actions">
                <a href="edit_student.php?id=<?php echo $student_id; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
            </div>
        </div>

        <div class="profile-container">
            <!-- Student Card -->
            <div class="student-card">
                <div class="photo-section">
                    <?php if (!empty($student_image_path) && file_exists($student_image_path)): ?>
                        <img src="<?php echo htmlspecialchars($student_image_path); ?>" alt="Student Photo" class="profile-photo">
                    <?php else: ?>
                        <div class="profile-photo-placeholder">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="student-info-card">
                    <h2><?php echo htmlspecialchars($student['student_name']); ?></h2>
                    <div class="student-code">
                        <span class="code-badge"><?php echo htmlspecialchars($student['student_code']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Details Grid -->
            <div class="details-grid">
                <div class="detail-card">
                    <div class="detail-icon">📱</div>
                    <div class="detail-content">
                        <div class="detail-label">Mobile Number</div>
                        <div class="detail-value"><?php echo htmlspecialchars($student['mobile_no']); ?></div>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="detail-icon">🎂</div>
                    <div class="detail-content">
                        <div class="detail-label">Date of Birth</div>
                        <div class="detail-value"><?php echo formatBirthday($student['birthday']); ?></div>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="detail-icon">📅</div>
                    <div class="detail-content">
                        <div class="detail-label">Registration Date</div>
                        <div class="detail-value"><?php echo vsFormatDate($student['created_at']); ?></div>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="detail-icon">📝</div>
                    <div class="detail-content">
                        <div class="detail-label">Quizzes Attempted</div>
                        <div class="detail-value"><?php echo $quiz_stats['total_quizzes'] ?? 0; ?> Quizzes</div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-section">
                <a href="edit_student.php?id=<?php echo $student_id; ?>" class="action-btn edit-btn">
                    <i class="fas fa-edit"></i> Edit Student
                </a>
                <button onclick="deleteStudent()" class="action-btn delete-btn">
                    <i class="fas fa-trash"></i> Delete Student
                </button>
                <a href="students_list.php" class="action-btn secondary-btn">
                    <i class="fas fa-list"></i> View All Students
                </a>
            </div>
        </div>
    </div>
</main>

<style>
:root {
    --primary-color: #667eea;
    --dark: #2c3e50;
    --gray: #6b7280;
    --gray-light: #e5e7eb;
    --light: #f3f4f6;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.header-left {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray);
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.3s;
}

.back-btn:hover {
    color: var(--primary-color);
}

.page-header h1 {
    font-size: 2rem;
    color: var(--dark);
}

.header-actions {
    display: flex;
    gap: 0.75rem;
}

.profile-container {
    max-width: 900px;
    margin: 0 auto;
}

.student-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 3rem;
    text-align: center;
    color: white;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.photo-section {
    margin-bottom: 1.5rem;
}

.profile-photo {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid white;
    box-shadow: 0 5px 20px rgba(0,0,0,0.3);
}

.profile-photo-placeholder {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    color: white;
    border: 5px solid white;
}

.student-info-card h2 {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.code-badge {
    display: inline-block;
    background: white;
    color: var(--primary-color);
    padding: 0.5rem 1.5rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 1rem;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.detail-card {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.detail-icon {
    font-size: 2.5rem;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    flex-shrink: 0;
}

.detail-content {
    flex: 1;
}

.detail-label {
    font-size: 0.85rem;
    color: var(--gray);
    margin-bottom: 0.25rem;
}

.detail-value {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--dark);
}

.action-section {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.action-btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s;
    font-size: 0.95rem;
}

.edit-btn {
    background: #10b981;
    color: white;
}

.edit-btn:hover {
    background: #059669;
    transform: translateY(-2px);
}

.delete-btn {
    background: #ef4444;
    color: white;
}

.delete-btn:hover {
    background: #dc2626;
    transform: translateY(-2px);
}

.secondary-btn {
    background: #6b7280;
    color: white;
}

.secondary-btn:hover {
    background: #4b5563;
    transform: translateY(-2px);
}

.btn {
    padding: 0.75rem 1.5rem;
    background: var(--primary-color);
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn:hover {
    opacity: 0.9;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

@media (max-width: 768px) {
    .student-card {
        padding: 2rem 1rem;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .action-section {
        flex-direction: column;
        width: 100%;
    }
    
    .action-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
function deleteStudent() {
    if (confirm('Are you sure you want to delete this student?\n\nThis action cannot be undone and will remove all associated data.')) {
        fetch('delete_student.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ student_id: <?php echo $student_id; ?> })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Student deleted successfully');
                window.location.href = 'students_list.php';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete student');
        });
    }
}
</script>

<?php
$conn->close();
include 'footer.php';
?>