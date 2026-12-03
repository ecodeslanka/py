<?php
$page_title = "LMS Configuration";
require_once 'config.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();

// ---------------------------------------------------------------------
// AUTO DB MIGRATION: add "show_current_month_only" column if it doesn't
// already exist on the lms_configuration table. This lets the page work
// without you having to manually run an ALTER TABLE query yourself.
// ---------------------------------------------------------------------
$col_check = $conn->query("SHOW COLUMNS FROM lms_configuration LIKE 'show_current_month_only'");
if ($col_check && $col_check->num_rows == 0) {
    $conn->query("ALTER TABLE lms_configuration 
                  ADD COLUMN show_current_month_only TINYINT(1) NOT NULL DEFAULT 0 
                  AFTER youtube_link");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $website_name = trim($_POST['website_name']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);
    $contact_no = trim($_POST['contact_no']);
    $contact_no_1 = trim($_POST['contact_no_1']);
    $contact_no_2 = trim($_POST['contact_no_2']);
    $whatsapp_no = trim($_POST['whatsapp_no']);
    $telegram_link = trim($_POST['telegram_link']);
    $facebook_link = trim($_POST['facebook_link']);
    $youtube_link = trim($_POST['youtube_link']);

    // Checkbox: "Show This Month Only" for Papers & Classes
    // Checkboxes only appear in $_POST when checked, so we must use isset()
    $show_current_month_only = isset($_POST['show_current_month_only']) ? 1 : 0;

    // Check if configuration already exists
    $check_sql = "SELECT id FROM lms_configuration WHERE user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        // Update existing configuration
        $config_row = $check_result->fetch_assoc();
        $config_id = $config_row['id'];

        $sql = "UPDATE lms_configuration SET 
                website_name = ?, 
                address = ?, 
                email = ?, 
                contact_no = ?, 
                contact_no_1 = ?, 
                contact_no_2 = ?, 
                whatsapp_no = ?, 
                telegram_link = ?, 
                facebook_link = ?, 
                youtube_link = ?, 
                show_current_month_only = ?,
                updated_at = NOW() 
                WHERE id = ? AND user_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssiii",
            $website_name, $address, $email, $contact_no,
            $contact_no_1, $contact_no_2, $whatsapp_no,
            $telegram_link, $facebook_link, $youtube_link,
            $show_current_month_only, $config_id, $user_id
        );

        if ($stmt->execute()) {
            $success_message = "Configuration updated successfully!";
        } else {
            $error_message = "Error updating configuration.";
        }
    } else {
        // Insert new configuration
        $sql = "INSERT INTO lms_configuration 
                (website_name, address, email, contact_no, contact_no_1, contact_no_2, 
                whatsapp_no, telegram_link, facebook_link, youtube_link, 
                show_current_month_only, user_id, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssiii",
            $website_name, $address, $email, $contact_no,
            $contact_no_1, $contact_no_2, $whatsapp_no,
            $telegram_link, $facebook_link, $youtube_link,
            $show_current_month_only, $user_id
        );

        if ($stmt->execute()) {
            $success_message = "Configuration saved successfully!";
        } else {
            $error_message = "Error saving configuration.";
        }
    }

    $check_stmt->close();
    if (isset($stmt)) {
        $stmt->close();
    }
}

// Get existing configuration
$config_sql = "SELECT * FROM lms_configuration WHERE user_id = ? LIMIT 1";
$config_stmt = $conn->prepare($config_sql);
$config_stmt->bind_param("i", $user_id);
$config_stmt->execute();
$config_result = $config_stmt->get_result();
$config = $config_result->fetch_assoc();
$config_stmt->close();
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1><i class="fas fa-cog"></i> LMS Configuration</h1>
                <p>Manage your Learning Management System settings</p>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- Configuration Form -->
        <div class="config-container">
            <form method="POST" class="config-form">
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h2><i class="fas fa-info-circle"></i> Basic Information</h2>
                    
                    <div class="form-group">
                        <label for="websiteName">
                            <i class="fas fa-globe"></i> Website Name *
                        </label>
                        <input type="text" id="websiteName" name="website_name" 
                               value="<?php echo htmlspecialchars($config['website_name'] ?? ''); ?>" 
                               required placeholder="Enter your website name" maxlength="255">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">
                            <i class="fas fa-map-marker-alt"></i> Address *
                        </label>
                        <textarea id="address" name="address" rows="3" required 
                                  placeholder="Enter your complete address"><?php echo htmlspecialchars($config['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email Address *
                        </label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($config['email'] ?? ''); ?>" 
                               required placeholder="info@example.com" maxlength="255">
                    </div>
                </div>

                <!-- Contact Information Section -->
                <div class="form-section">
                    <h2><i class="fas fa-phone-alt"></i> Contact Information</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactNo">
                                <i class="fas fa-phone"></i> Main Contact Number *
                            </label>
                            <input type="tel" id="contactNo" name="contact_no" 
                                   value="<?php echo htmlspecialchars($config['contact_no'] ?? ''); ?>" 
                                   required placeholder="+1 234 567 8900" maxlength="20">
                        </div>
                        
                        <div class="form-group">
                            <label for="contactNo1">
                                <i class="fas fa-phone"></i> Contact Number 1
                            </label>
                            <input type="tel" id="contactNo1" name="contact_no_1" 
                                   value="<?php echo htmlspecialchars($config['contact_no_1'] ?? ''); ?>" 
                                   placeholder="+1 234 567 8901" maxlength="20">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactNo2">
                                <i class="fas fa-phone"></i> Contact Number 2
                            </label>
                            <input type="tel" id="contactNo2" name="contact_no_2" 
                                   value="<?php echo htmlspecialchars($config['contact_no_2'] ?? ''); ?>" 
                                   placeholder="+1 234 567 8902" maxlength="20">
                        </div>
                        
                        <div class="form-group">
                            <label for="whatsappNo">
                                <i class="fab fa-whatsapp"></i> WhatsApp Number
                            </label>
                            <input type="tel" id="whatsappNo" name="whatsapp_no" 
                                   value="<?php echo htmlspecialchars($config['whatsapp_no'] ?? ''); ?>" 
                                   placeholder="+1 234 567 8900" maxlength="20">
                            <small>Include country code (e.g., +1 234 567 8900)</small>
                        </div>
                    </div>
                </div>

                <!-- Social Media Section -->
                <div class="form-section">
                    <h2><i class="fas fa-share-alt"></i> Social Media Links</h2>
                    
                    <div class="form-group">
                        <label for="telegramLink">
                            <i class="fab fa-telegram"></i> Telegram Link
                        </label>
                        <input type="url" id="telegramLink" name="telegram_link" 
                               value="<?php echo htmlspecialchars($config['telegram_link'] ?? ''); ?>" 
                               placeholder="https://t.me/yourchannel">
                    </div>
                    
                    <div class="form-group">
                        <label for="facebookLink">
                            <i class="fab fa-facebook"></i> Facebook Page Link
                        </label>
                        <input type="url" id="facebookLink" name="facebook_link" 
                               value="<?php echo htmlspecialchars($config['facebook_link'] ?? ''); ?>" 
                               placeholder="https://facebook.com/yourpage">
                    </div>
                    
                    <div class="form-group">
                        <label for="youtubeLink">
                            <i class="fab fa-youtube"></i> YouTube Page Link
                        </label>
                        <input type="url" id="youtubeLink" name="youtube_link" 
                               value="<?php echo htmlspecialchars($config['youtube_link'] ?? ''); ?>" 
                               placeholder="https://youtube.com/@yourchannel">
                    </div>
                </div>

                <!-- Display Settings Section -->
                <div class="form-section">
                    <h2><i class="fas fa-sliders-h"></i> Display Settings</h2>

                    <div class="form-group checkbox-group">
                        <label class="checkbox-label" for="showCurrentMonthOnly">
                            <input type="checkbox" id="showCurrentMonthOnly" name="show_current_month_only"
                                   value="1"
                                   <?php echo (!empty($config['show_current_month_only'])) ? 'checked' : ''; ?>>
                            <span class="checkbox-text">
                                <i class="fas fa-calendar-alt"></i> Show This Month Only (Papers &amp; Classes)
                            </span>
                        </label>
                        <small>When enabled, only Papers and Classes belonging to the current month will be displayed on the site.</small>
                    </div>
                </div>

                <!-- Preview Section -->
                <?php if ($config): ?>
                <div class="form-section preview-section">
                    <h2><i class="fas fa-eye"></i> Current Configuration Preview</h2>
                    <div class="preview-grid">
                        <div class="preview-item">
                            <span class="preview-label">Website Name:</span>
                            <span class="preview-value"><?php echo htmlspecialchars($config['website_name']); ?></span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Email:</span>
                            <span class="preview-value"><?php echo htmlspecialchars($config['email']); ?></span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Main Contact:</span>
                            <span class="preview-value"><?php echo htmlspecialchars($config['contact_no']); ?></span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Show This Month Only:</span>
                            <span class="preview-value"><?php echo (!empty($config['show_current_month_only'])) ? 'Yes' : 'No'; ?></span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Last Updated:</span>
                            <span class="preview-value"><?php echo formatDate($config['updated_at'] ?? $config['created_at']); ?></span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Submit Button -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> 
                        <?php echo $config ? 'Update Configuration' : 'Save Configuration'; ?>
                    </button>
                    <?php if ($config): ?>
                    <button type="button" class="btn btn-secondary btn-lg" onclick="window.location.reload()">
                        <i class="fas fa-undo"></i> Reset Form
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
:root {
    --primary-color: #6366f1;
    --secondary-color: #8b5cf6;
    --success-color: #10b981;
    --danger-color: #ef4444;
    --dark: #1e293b;
    --gray: #64748b;
    --gray-light: #e2e8f0;
    --white: #ffffff;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.15);
    --transition: all 0.3s ease;
}

.config-container {
    background: var(--white);
    border-radius: 12px;
    box-shadow: var(--shadow-md);
    padding: 2rem;
    margin-top: 2rem;
}

.config-form {
    max-width: 100%;
}

.form-section {
    background: #f8fafc;
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: 2px solid var(--gray-light);
}

.form-section h2 {
    font-size: 1.25rem;
    color: var(--dark);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--primary-color);
}

.form-section h2 i {
    color: var(--primary-color);
}

.form-group {
    margin-bottom: 1.25rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 0.5rem;
    font-size: 0.95rem;
}

.form-group label i {
    color: var(--primary-color);
    width: 18px;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="tel"],
.form-group input[type="url"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: var(--transition);
    font-family: inherit;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    color: var(--gray);
    font-size: 0.85rem;
}

.checkbox-group {
    background: var(--white);
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    padding: 1rem 1.25rem;
}

.checkbox-label {
    display: flex !important;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    margin-bottom: 0 !important;
    font-weight: 600;
}

.checkbox-label input[type="checkbox"] {
    width: 20px;
    height: 20px;
    accent-color: var(--primary-color);
    cursor: pointer;
    flex-shrink: 0;
}

.checkbox-text {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--dark);
}

.checkbox-text i {
    color: var(--primary-color);
}

.preview-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
}

.preview-section h2 {
    color: white;
    border-bottom-color: rgba(255, 255, 255, 0.3);
}

.preview-section h2 i {
    color: white;
}

.preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.preview-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 1rem;
    border-radius: 8px;
    backdrop-filter: blur(10px);
}

.preview-label {
    display: block;
    font-size: 0.85rem;
    opacity: 0.9;
    margin-bottom: 0.25rem;
    font-weight: 500;
}

.preview-value {
    display: block;
    font-size: 1rem;
    font-weight: 600;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid var(--gray-light);
}

.btn {
    padding: 0.75rem 2rem;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-lg {
    padding: 1rem 2.5rem;
    font-size: 1.1rem;
}

.btn-primary {
    background: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background: #4f46e5;
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.btn-secondary {
    background: var(--gray);
    color: white;
}

.btn-secondary:hover {
    background: #475569;
    transform: translateY(-2px);
}

.alert {
    padding: 1rem 1.25rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.alert i {
    font-size: 1.25rem;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.dashboard-header h1 {
    font-size: 2rem;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.5rem;
}

.dashboard-header h1 i {
    color: var(--primary-color);
}

.dashboard-header p {
    color: var(--gray);
    font-size: 1rem;
}

@media (max-width: 768px) {
    .config-container {
        padding: 1.25rem;
    }
    
    .form-section {
        padding: 1rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .preview-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .dashboard-header h1 {
        font-size: 1.5rem;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        font-size: 16px; /* Prevents zoom on iOS */
    }
}
</style>

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.transition = 'opacity 0.3s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 300);
    });
}, 5000);

// Form validation
document.querySelector('.config-form').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Please enter a valid email address');
        document.getElementById('email').focus();
        return false;
    }
    
    // Validate URLs if provided
    const urlFields = ['telegramLink', 'facebookLink', 'youtubeLink'];
    for (let fieldId of urlFields) {
        const field = document.getElementById(fieldId);
        if (field.value && !field.value.startsWith('http://') && !field.value.startsWith('https://')) {
            e.preventDefault();
            alert(`Please enter a valid URL for ${field.previousElementSibling.textContent} (must start with http:// or https://)`);
            field.focus();
            return false;
        }
    }
});

// Real-time preview update
const formInputs = document.querySelectorAll('.config-form input, .config-form textarea');
formInputs.forEach(input => {
    input.addEventListener('input', function() {
        // Add visual feedback for filled fields
        if (this.value.trim()) {
            this.style.borderColor = 'var(--success-color)';
        } else if (this.required) {
            this.style.borderColor = 'var(--gray-light)';
        }
    });
});
</script>

<?php
$conn->close();
include 'footer.php';
?>