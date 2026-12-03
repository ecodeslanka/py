<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update Profile
    if (isset($_POST['update_profile'])) {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $username = sanitizeInput($_POST['username']);
        
        if (empty($name) || empty($username)) {
            $_SESSION['error_message'] = "Name and username are required!";
        } else {
            // Check if username already exists for another user
            $check_sql = "SELECT id FROM users WHERE username = ? AND id != ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("si", $username, $user_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $_SESSION['error_message'] = "Username already exists!";
            } else {
                $update_sql = "UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("sssi", $name, $username, $email, $user_id);
                
                if ($update_stmt->execute()) {
                    $_SESSION['user_name'] = $name;
                    $_SESSION['username'] = $username;
                    $_SESSION['success_message'] = "Profile updated successfully!";
                } else {
                    $_SESSION['error_message'] = "Error updating profile!";
                }
                $update_stmt->close();
            }
            $check_stmt->close();
        }
        header('Location: users.php');
        exit;
    }
    
    // Change Password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $_SESSION['error_message'] = "All password fields are required!";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error_message'] = "New passwords do not match!";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error_message'] = "Password must be at least 6 characters!";
        } else {
            // Verify current password
            $verify_sql = "SELECT password FROM users WHERE id = ?";
            $verify_stmt = $conn->prepare($verify_sql);
            $verify_stmt->bind_param("i", $user_id);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            $user_data = $verify_result->fetch_assoc();
            
            if (password_verify($current_password, $user_data['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pwd_sql = "UPDATE users SET password = ? WHERE id = ?";
                $update_pwd_stmt = $conn->prepare($update_pwd_sql);
                $update_pwd_stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($update_pwd_stmt->execute()) {
                    $_SESSION['success_message'] = "Password changed successfully!";
                } else {
                    $_SESSION['error_message'] = "Error changing password!";
                }
                $update_pwd_stmt->close();
            } else {
                $_SESSION['error_message'] = "Current password is incorrect!";
            }
            $verify_stmt->close();
        }
        header('Location: users.php');
        exit;
    }
}

// Get user details
$user_sql = "SELECT name, username,  created_at FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

// Get user statistics
$stats_sql = "SELECT 
    COUNT(DISTINCT q.id) as total_quizzes,
    COUNT(DISTINCT qa.id) as total_attempts,
    IFNULL(AVG(qa.score), 0) as avg_score
    FROM users u
    LEFT JOIN quizzes q ON u.id = q.user_id
    LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id
    WHERE u.id = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

include 'header.php';
?>

</br></br></br></br>

<style>
    .profile-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .profile-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: var(--white);
        padding: 3rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        text-align: center;
    }

    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: var(--white);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        margin: 0 auto 1rem;
        border: 5px solid rgba(255, 255, 255, 0.3);
    }

    .profile-header h1 {
        margin: 0 0 0.5rem 0;
        font-size: 2rem;
    }

    .profile-header p {
        margin: 0;
        opacity: 0.9;
    }

    .profile-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--white);
        padding: 1.5rem;
        border-radius: 15px;
        box-shadow: var(--shadow);
        text-align: center;
        border-top: 4px solid var(--primary-color);
    }

    .stat-card i {
        font-size: 2rem;
        color: var(--primary-color);
        margin-bottom: 0.5rem;
    }

    .stat-card .stat-value {
        font-size: 2rem;
        font-weight: bold;
        color: var(--dark);
        margin: 0.5rem 0;
    }

    .stat-card .stat-label {
        color: var(--gray);
        font-size: 0.9rem;
    }

    .profile-sections {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }

    .section-card {
        background: var(--white);
        padding: 2rem;
        border-radius: 15px;
        box-shadow: var(--shadow);
    }

    .section-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--gray-light);
    }

    .section-header i {
        font-size: 1.5rem;
        color: var(--primary-color);
    }

    .section-header h2 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--dark);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--dark);
        font-weight: 600;
        font-size: 0.9rem;
    }

    .form-group label .required {
        color: var(--danger-color);
    }

    .input-group {
        position: relative;
    }

    .input-group i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray);
    }

    .input-group input {
        width: 100%;
        padding: 0.9rem 1rem 0.9rem 3rem;
        border: 2px solid var(--gray-light);
        border-radius: 10px;
        font-size: 1rem;
        transition: var(--transition);
    }

    .input-group input:focus {
        outline: none;
        border-color: var(--primary-color);
    }

    .password-toggle {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--gray);
        cursor: pointer;
        font-size: 1.1rem;
    }

    .password-toggle:hover {
        color: var(--primary-color);
    }

    .btn-update {
        width: 100%;
        padding: 1rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: var(--white);
        border: none;
        border-radius: 10px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
    }

    .alert {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.9rem;
    }

    .alert-error {
        background: #fee2e2;
        color: var(--danger-color);
        border: 1px solid var(--danger-color);
    }

    .alert-success {
        background: #d1fae5;
        color: var(--success-color);
        border: 1px solid var(--success-color);
    }

    .info-group {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--gray-light);
    }

    .info-group:last-child {
        border-bottom: none;
    }

    .info-label {
        color: var(--gray);
        font-size: 0.9rem;
    }

    .info-value {
        color: var(--dark);
        font-weight: 600;
    }

    .password-requirements {
        background: #f0f9ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 1rem;
        margin-top: 1rem;
    }

    .password-requirements h4 {
        margin: 0 0 0.5rem 0;
        color: #1e40af;
        font-size: 0.9rem;
    }

    .password-requirements ul {
        margin: 0;
        padding-left: 1.5rem;
    }

    .password-requirements li {
        color: #1e40af;
        font-size: 0.85rem;
        margin-bottom: 0.25rem;
    }

    @media (max-width: 968px) {
        .profile-sections {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .profile-header {
            padding: 2rem 1rem;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            font-size: 2.5rem;
        }

        .profile-stats {
            grid-template-columns: 1fr;
        }

        .section-card {
            padding: 1.5rem;
        }
    }
</style>

<div class="profile-container">
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php 
                echo $_SESSION['error_message']; 
                unset($_SESSION['error_message']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php 
                echo $_SESSION['success_message']; 
                unset($_SESSION['success_message']);
            ?>
        </div>
    <?php endif; ?>

    <div class="profile-header">
        <div class="profile-avatar">
            <i class="fas fa-user"></i>
        </div>
        <h1><?php echo htmlspecialchars($user['name']); ?></h1>
        <p><i class="fas fa-at"></i> <?php echo htmlspecialchars($user['username']); ?></p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem;">
            <i class="fas fa-calendar-alt"></i> Member since <?php echo date('F Y', strtotime($user['created_at'])); ?>
        </p>
    </div>

    <div class="profile-stats">
        <div class="stat-card">
            <i class="fas fa-clipboard-list"></i>
            <div class="stat-value"><?php echo $stats['total_quizzes']; ?></div>
            <div class="stat-label">Total Quizzes</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-pen"></i>
            <div class="stat-value"><?php echo $stats['total_attempts']; ?></div>
            <div class="stat-label">Total Attempts</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-chart-line"></i>
            <div class="stat-value"><?php echo round($stats['avg_score'], 1); ?>%</div>
            <div class="stat-label">Average Score</div>
        </div>
    </div>

    <div class="profile-sections">
        <!-- Profile Information Section -->
        <div class="section-card">
            <div class="section-header">
                <i class="fas fa-user-edit"></i>
                <h2>Profile Information</h2>
            </div>

            <form method="POST" action="users.php" id="profileForm">
                <div class="form-group">
                    <label for="name">Full Name <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="username">Username <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-at"></i>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="your.email@example.com">
                    </div>
                </div>

                <button type="submit" name="update_profile" class="btn-update">
                    <i class="fas fa-save"></i>
                    Update Profile
                </button>
            </form>
        </div>

        <!-- Change Password Section -->
        <div class="section-card">
            <div class="section-header">
                <i class="fas fa-key"></i>
                <h2>Change Password</h2>
            </div>

            <form method="POST" action="users.php" id="passwordForm">
                <div class="form-group">
                    <label for="current_password">Current Password <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="current_password" name="current_password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('current_password', 'toggleIcon1')">
                            <i class="fas fa-eye" id="toggleIcon1"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="new_password" name="new_password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('new_password', 'toggleIcon2')">
                            <i class="fas fa-eye" id="toggleIcon2"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', 'toggleIcon3')">
                            <i class="fas fa-eye" id="toggleIcon3"></i>
                        </button>
                    </div>
                </div>

                <div class="password-requirements">
                    <h4><i class="fas fa-info-circle"></i> Password Requirements:</h4>
                    <ul>
                        <li>Minimum 6 characters long</li>
                        <li>Use a unique password</li>
                        <li>Mix of letters and numbers recommended</li>
                    </ul>
                </div>

                <button type="submit" name="change_password" class="btn-update" style="margin-top: 1rem;">
                    <i class="fas fa-key"></i>
                    Change Password
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function togglePassword(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const toggleIcon = document.getElementById(iconId);
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }

    // Form validation for password change
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New passwords do not match!');
            return false;
        }
        
        if (newPassword.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long!');
            return false;
        }
    });

    // Add loading state on form submit
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        const btn = this.querySelector('.btn-update');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        btn.disabled = true;
    });

    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const btn = this.querySelector('.btn-update');
        if (!btn.disabled) {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing...';
            btn.disabled = true;
        }
    });
</script>

<?php
$user_stmt->close();
$stats_stmt->close();
$conn->close();
include 'footer.php';
?>