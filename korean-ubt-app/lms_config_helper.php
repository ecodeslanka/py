<?php
/**
 * LMS Configuration Helper Functions
 * Include this file where you need to access LMS configuration data
 */

/**
 * Get LMS configuration
 *
 * IMPORTANT: This site has a single LMS configuration (set by the admin),
 * but it used to be looked up by "current user" (getCurrentUser()), which
 * reads $_SESSION['user_id']. That session variable is only ever set when
 * an ADMIN is logged in — student-facing pages use $_SESSION['student_id']
 * instead, so getCurrentUser() silently fell back to a default of 1 and
 * often missed the real config row (e.g. saved under the admin's actual
 * user_id). That made settings like "Show This Month Only" work when an
 * admin was logged in, but not on student pages.
 *
 * Fix: ignore the session entirely unless a specific $user_id is passed in
 * on purpose, and just fetch the one configuration row that exists.
 *
 * @param int|null $user_id Optional: look up a specific admin's config.
 *                          Leave null (recommended) to get the site's config
 *                          regardless of who (if anyone) is logged in.
 * @return array|null Configuration data or null if not found
 */
function getLMSConfiguration($user_id = null) {
    $conn = getDBConnection();

    if ($user_id !== null) {
        // Explicit user_id requested - look up that specific admin's config
        $sql = "SELECT * FROM lms_configuration WHERE user_id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $config = $result->fetch_assoc();
        $stmt->close();
        return $config;
    }

    // No specific user_id given: this site has one configuration row,
    // so just grab it regardless of whether an admin or a student (or nobody)
    // is currently logged in.
    $sql = "SELECT * FROM lms_configuration ORDER BY id ASC LIMIT 1";
    $result = $conn->query($sql);
    $config = $result ? $result->fetch_assoc() : null;

    return $config;
}

/**
 * Get a specific configuration value
 * @param string $key Configuration key
 * @param mixed $default Default value if key not found
 * @param int|null $user_id User ID (defaults to current user)
 * @return mixed Configuration value or default
 */
function getConfigValue($key, $default = null, $user_id = null) {
    $config = getLMSConfiguration($user_id);
    
    if ($config && isset($config[$key])) {
        return $config[$key];
    }
    
    return $default;
}

/**
 * Check if LMS configuration exists
 * @param int|null $user_id User ID (defaults to current user)
 * @return bool True if configuration exists
 */
function hasLMSConfiguration($user_id = null) {
    $config = getLMSConfiguration($user_id);
    return $config !== null && !empty($config);
}

/**
 * Get website name
 * @param string $default Default name if not configured
 * @return string Website name
 */
function getWebsiteName($default = 'My LMS') {
    return getConfigValue('website_name', $default);
}

/**
 * Get website email
 * @param string $default Default email if not configured
 * @return string Email address
 */
function getWebsiteEmail($default = '') {
    return getConfigValue('email', $default);
}

/**
 * Get website address
 * @param string $default Default address if not configured
 * @return string Address
 */
function getWebsiteAddress($default = '') {
    return getConfigValue('address', $default);
}

/**
 * Get main contact number
 * @param string $default Default number if not configured
 * @return string Contact number
 */
function getMainContactNumber($default = '') {
    return getConfigValue('contact_no', $default);
}

/**
 * Get all contact numbers
 * @return array Array of contact numbers
 */
function getAllContactNumbers() {
    $config = getLMSConfiguration();
    $contacts = [];
    
    if ($config) {
        if (!empty($config['contact_no'])) {
            $contacts[] = $config['contact_no'];
        }
        if (!empty($config['contact_no_1'])) {
            $contacts[] = $config['contact_no_1'];
        }
        if (!empty($config['contact_no_2'])) {
            $contacts[] = $config['contact_no_2'];
        }
    }
    
    return $contacts;
}

/**
 * Get WhatsApp number
 * @param bool $formatted If true, returns formatted for WhatsApp URL
 * @return string WhatsApp number
 */
function getWhatsAppNumber($formatted = false) {
    $number = getConfigValue('whatsapp_no', '');
    
    if ($formatted && !empty($number)) {
        // Remove spaces, hyphens, and parentheses for WhatsApp URL
        return preg_replace('/[^0-9+]/', '', $number);
    }
    
    return $number;
}

/**
 * Generate WhatsApp chat URL
 * @param string $message Pre-filled message (optional)
 * @return string|null WhatsApp URL or null if not configured
 */
function getWhatsAppURL($message = '') {
    $number = getWhatsAppNumber(true);
    
    if (empty($number)) {
        return null;
    }
    
    $url = "https://wa.me/" . $number;
    
    if (!empty($message)) {
        $url .= "?text=" . urlencode($message);
    }
    
    return $url;
}

/**
 * Get social media links
 * @return array Array of social media links
 */
function getSocialMediaLinks() {
    $config = getLMSConfiguration();
    $links = [];
    
    if ($config) {
        if (!empty($config['telegram_link'])) {
            $links['telegram'] = [
                'url' => $config['telegram_link'],
                'icon' => 'fab fa-telegram',
                'name' => 'Telegram'
            ];
        }
        if (!empty($config['facebook_link'])) {
            $links['facebook'] = [
                'url' => $config['facebook_link'],
                'icon' => 'fab fa-facebook',
                'name' => 'Facebook'
            ];
        }
        if (!empty($config['youtube_link'])) {
            $links['youtube'] = [
                'url' => $config['youtube_link'],
                'icon' => 'fab fa-youtube',
                'name' => 'YouTube'
            ];
        }
    }
    
    return $links;
}

/**
 * Display contact information HTML
 * @param bool $include_social Include social media links
 * @return string HTML output
 */
function displayContactInfo($include_social = true) {
    $config = getLMSConfiguration();
    
    if (!$config) {
        return '<p>No configuration found. <a href="lms_configuration.php">Configure now</a></p>';
    }
    
    $html = '<div class="contact-info">';
    
    // Address
    if (!empty($config['address'])) {
        $html .= '<div class="contact-item">';
        $html .= '<i class="fas fa-map-marker-alt"></i>';
        $html .= '<span>' . nl2br(htmlspecialchars($config['address'])) . '</span>';
        $html .= '</div>';
    }
    
    // Email
    if (!empty($config['email'])) {
        $html .= '<div class="contact-item">';
        $html .= '<i class="fas fa-envelope"></i>';
        $html .= '<a href="mailto:' . htmlspecialchars($config['email']) . '">' . htmlspecialchars($config['email']) . '</a>';
        $html .= '</div>';
    }
    
    // Contact numbers
    $contacts = getAllContactNumbers();
    foreach ($contacts as $contact) {
        $html .= '<div class="contact-item">';
        $html .= '<i class="fas fa-phone"></i>';
        $html .= '<a href="tel:' . htmlspecialchars($contact) . '">' . htmlspecialchars($contact) . '</a>';
        $html .= '</div>';
    }
    
    // WhatsApp
    $whatsapp = getWhatsAppURL();
    if ($whatsapp) {
        $html .= '<div class="contact-item">';
        $html .= '<i class="fab fa-whatsapp"></i>';
        $html .= '<a href="' . $whatsapp . '" target="_blank">Chat on WhatsApp</a>';
        $html .= '</div>';
    }
    
    // Social Media
    if ($include_social) {
        $social = getSocialMediaLinks();
        if (!empty($social)) {
            $html .= '<div class="social-links">';
            foreach ($social as $platform => $link) {
                $html .= '<a href="' . htmlspecialchars($link['url']) . '" target="_blank" class="social-link" title="' . $link['name'] . '">';
                $html .= '<i class="' . $link['icon'] . '"></i>';
                $html .= '</a>';
            }
            $html .= '</div>';
        }
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Example CSS for contact info display
 * Add this to your stylesheet or in a <style> tag
 */
function getContactInfoCSS() {
    return '
    <style>
    .contact-info {
        padding: 1rem;
    }
    
    .contact-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
        font-size: 0.95rem;
    }
    
    .contact-item i {
        color: #6366f1;
        width: 20px;
        font-size: 1.1rem;
    }
    
    .contact-item a {
        color: #1e293b;
        text-decoration: none;
        transition: color 0.3s;
    }
    
    .contact-item a:hover {
        color: #6366f1;
    }
    
    .social-links {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e2e8f0;
    }
    
    .social-link {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f1f5f9;
        border-radius: 50%;
        color: #6366f1;
        font-size: 1.25rem;
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .social-link:hover {
        background: #6366f1;
        color: white;
        transform: translateY(-3px);
    }
    </style>
    ';
}

// Usage Examples:
/*

// Example 1: Display website name in header
echo '<h1>' . getWebsiteName() . '</h1>';

// Example 2: Display full contact information
echo displayContactInfo();

// Example 3: Get specific value
$email = getWebsiteEmail();
echo '<a href="mailto:' . $email . '">' . $email . '</a>';

// Example 4: Generate WhatsApp button
$whatsappURL = getWhatsAppURL('Hello, I need help with...');
if ($whatsappURL) {
    echo '<a href="' . $whatsappURL . '" class="whatsapp-btn">Contact us on WhatsApp</a>';
}

// Example 5: Check if configuration exists
if (!hasLMSConfiguration()) {
    echo '<div class="alert alert-warning">Please configure your LMS settings</div>';
}

// Example 6: Display social media links
$socialLinks = getSocialMediaLinks();
foreach ($socialLinks as $platform => $link) {
    echo '<a href="' . $link['url'] . '" target="_blank">';
    echo '<i class="' . $link['icon'] . '"></i> ' . $link['name'];
    echo '</a>';
}

*/
?>