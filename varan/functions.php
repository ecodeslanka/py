<?php
/**
 * functions.php
 * Shared helper functions used across the public site and admin panel.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/sms.php';
require_once __DIR__ . '/includes/lang.php';

/* ============================================================
   Generic helpers
   ============================================================ */

/** Escape a string for safe HTML output. */
function sanitize($str) {
    return htmlspecialchars(trim((string)($str ?? '')), ENT_QUOTES, 'UTF-8');
}

/** Redirect to a path relative to SITE_URL and stop execution. */
function redirect($path) {
    header('Location: ' . SITE_URL . '/' . ltrim($path, '/'));
    exit;
}

/** Calculate age in whole years from a date of birth string. */
function calculateAge($dob) {
    try {
        $birth = new DateTime($dob);
        $today = new DateTime('today');
        return $birth->diff($today)->y;
    } catch (Throwable $e) {
        return null;
    }
}

/** One-time flash message stored in the session (e.g. "Welcome back!"). */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Normalise a country calling code + local number into E.164 digits (no +). */
function fullPhoneE164($countryCode, $localNumber) {
    $countryCode = preg_replace('/\D/', '', (string)$countryCode);
    $localNumber = preg_replace('/\D/', '', (string)$localNumber);
    $localNumber = ltrim($localNumber, '0');
    return $countryCode . $localNumber;
}

/**
 * Build a wa.me deep link that opens a pre-filled WhatsApp chat referencing
 * the Ad No. The pre-filled message includes both an English paragraph and
 * a Tamil (தமிழ்) paragraph, so either the sender or the recipient can read
 * it comfortably regardless of their preferred language.
 */
function whatsappLink($e164Phone, $adNo = '') {
    $phone = preg_replace('/\D/', '', (string)$e164Phone);
    $adTagEn = $adNo ? ' (' . $adNo . ')' : '';
    $adTagTa = $adNo ? ' (' . $adNo . ')' : '';

    $english = 'Hello, I came across your matrimonial profile' . $adTagEn . ' on '
             . SITE_NAME . '. We are interested in knowing more details and would '
             . 'like to connect with you. Please feel free to reply.';

    $tamil = 'வணக்கம், ' . SITE_NAME . '-ல் உங்கள் திருமண சுயவிவரம்' . $adTagTa
           . ' பார்த்தோம். உங்கள் சுயவிவரம் எங்களுக்கு விருப்பமாக உள்ளது. மேலும் சில '
           . 'தகவல்களை அறிந்துகொள்ள விரும்புகிறோம். உங்களுக்கும் விருப்பம் இருந்தால், '
           . 'தயவுசெய்து எங்களுக்கு பதிலளிக்கவும். நன்றி.';

    $msg = $english . "\n\n" . $tamil;
    return 'https://wa.me/' . $phone . '?text=' . urlencode($msg);
}

/** Build a tel: link from a country calling code + local number. */
function telLink($countryCode, $localNumber) {
    return 'tel:+' . fullPhoneE164($countryCode, $localNumber);
}

/* ============================================================
   Ad photo / label — based on "Looking For" (Bride or Groom),
   not a separate Male/Female field. An ad looking for a Groom
   means the advertiser is the bride (show bride.jpeg), and an ad
   looking for a Bride means the advertiser is the groom (show
   groom.jpeg).
   ============================================================ */
function adAvatarUrl($lookingFor) {
    return ($lookingFor === 'Groom')
        ? SITE_URL . '/assets/images/bride.jpeg'
        : SITE_URL . '/assets/images/groom.jpeg';
}

/**
 * Homepage-only variant of adAvatarUrl(), used just for the "Latest ads"
 * boxes on index.php — uses the groomh.jpeg / brideh.jpeg images instead.
 * ads.php (Browse Ads) and view-ad.php are unaffected and keep using
 * groom.jpeg / bride.jpeg via adAvatarUrl() above.
 */
function adAvatarUrlHome($lookingFor) {
    return ($lookingFor === 'Groom')
        ? SITE_URL . '/assets/images/brideh.jpeg'
        : SITE_URL . '/assets/images/groomh.jpeg';
}

/** Who the advertiser is (the opposite of who they're looking for). */
function adAdvertiserLabel($lookingFor) {
    return ($lookingFor === 'Groom') ? 'Bride' : 'Groom';
}

/* ============================================================
   Sri Lanka NIC validation (old 9-digit + V/X and new 12-digit formats)
   ============================================================ */
function validateNIC($nic) {
    $nic = strtoupper(trim((string)$nic));

    // Old format: 9 digits followed by V or X, e.g. 903456789V
    if (preg_match('/^(\d{9})([VX])$/', $nic, $m)) {
        $dayOfYear = (int)substr($m[1], 2, 3);
        if ($dayOfYear > 500) $dayOfYear -= 500; // female offset
        return $dayOfYear >= 1 && $dayOfYear <= 366;
    }

    // New format: 12 digits, e.g. 199912345678 (YYYY + DDD + serial + check digit)
    if (preg_match('/^(\d{4})(\d{3})(\d{5})$/', $nic, $m)) {
        $year = (int)$m[1];
        $dayOfYear = (int)$m[2];
        if ($dayOfYear > 500) $dayOfYear -= 500;
        if ($dayOfYear < 1 || $dayOfYear > 366) return false;
        return $year >= 1900 && $year <= (int)date('Y');
    }

    return false;
}

/** Normalise a NIC to uppercase, no spaces, for consistent storage/lookup. */
function normalizeNIC($nic) {
    return strtoupper(preg_replace('/\s+/', '', trim((string)$nic)));
}

/* ============================================================
   Option lists used across the register / post-ad forms
   (kept as functions so the same list renders the <select> AND
   validates the submitted value server-side)
   ============================================================ */

function optionsOnBehalf() {
    return ['Self', 'Son', 'Daughter', 'Brother', 'Sister', 'Friend', 'Relative'];
}

function optionsMaritalStatus() {
    return ['Single', 'Divorced', 'Widowed', 'Widower', 'Single Mother', 'Single Father'];
}

function optionsAncestralOrigin() {
    return ['Sri Lankan North Origin', 'Sri Lankan Tamil Origin', 'Indian Tamil Origin', 'Other'];
}

function optionsZodiac() {
    return [
        'Aries (மேஷம்)', 'Taurus (ரிஷபம்)', 'Gemini (மிதுனம்)', 'Cancer (கடகம்)',
        'Leo (சிம்மம்)', 'Virgo (கன்னி)', 'Libra (துலாம்)', 'Scorpio (விருச்சிகம்)',
        'Sagittarius (தனுசு)', 'Capricorn (மகரம்)', 'Aquarius (கும்பம்)', 'Pisces (மீனம்)',
        'Not Applicable',
    ];
}

function optionsStar() {
    return [
        'Aswini (அசுவினி)', 'Bharani (பரணி)', 'Karthigai (கார்த்திகை)', 'Rohini (ரோகிணி)',
        'Mirugasiridam (மிருகசீரிடம்)', 'Thiruvathirai (திருவாதிரை)', 'Punarpoosam (புனர்பூசம்)',
        'Poosam (பூசம்)', 'Ayilyam (ஆயில்யம்)', 'Magham (மகம்)', 'Pooram (பூரம்)',
        'Uthiram (உத்திரம்)', 'Hastham (ஹஸ்தம்)', 'Chithirai (சித்திரை)', 'Swathi (சுவாதி)',
        'Visakam (விசாகம்)', 'Anusham (அனுஷம்)', 'Kettai (கேட்டை)', 'Moolam (மூலம்)',
        'Pooradam (பூராடம்)', 'Uthiradam (உத்திராடம்)', 'Thiruvonam (திருவோணம்)',
        'Avittam (அவிட்டம்)', 'Sathayam (சதயம்)', 'Poorattathi (பூரட்டாதி)',
        'Uthirattathi (உத்திரட்டாதி)', 'Revathi (ரேவதி)', 'Not Applicable',
    ];
}

function optionsEducation() {
    return [
        'Doctorate / PhD', 'Master Degree', 'Bachelor Degree / Undergraduate Degree',
        'Higher Diploma', 'Diploma', 'Certificate', 'A/L', 'O/L', 'Other',
    ];
}

/**
 * Career Designation options — admin-manageable (see admin/manage-options.php).
 * The list below is only the ORIGINAL default set, used purely to auto-seed
 * the `custom_options` table the very first time it's created. Once seeded,
 * the live list always comes from the database via getCustomOptions().
 */
function optionsCareerDefaults() {
    return [
        'Doctor', 'Engineer', 'Lawyer', 'IT Professional', 'Teacher', 'Lecturer / Professor',
        'Business Owner / Entrepreneur', 'Manager / Executive', 'Government Employee',
        'Private Sector Employee', 'Banking & Finance Professional', 'Healthcare Professional',
        'Skilled Professional', 'Self Employed', 'Prefer Not to Say', 'Other',
    ];
}

/** Career Designation options shown on the forms — admin-manageable, DB-backed. */
function optionsCareer() {
    $opts = getCustomOptions('career_designation');
    return !empty($opts) ? $opts : optionsCareerDefaults();
}

function optionsComplexion() {
    return [
        'Very Fair', 'Fair', 'Wheatish', 'Wheatish Brown', 'Brown', 'Dark Brown', 'Dark',
        'Prefer Not to Say',
    ];
}

function optionsReligion() {
    return [
        'Hindu', 'Buddhist', 'Islam / Muslim', 'Christianity', 'Roman Catholic', 'Other',
        'Prefer Not to Say',
    ];
}

/** "Yes" pairs with a free-text detail field on the form, so only the status itself is validated here. */
function optionsDisabilityStatus() {
    return ['No', 'Yes', 'Prefer Not to Say'];
}

/** செவ்வாய் தோஷம் (Sevvai/Mars Dosham) status, with house detail options. */
function optionsSevvaiDosham() {
    return [
        'No', 'Yes', 'Yes – 2nd House', 'Yes – 4th House', 'Yes – 7th House',
        'Yes – 8th House', 'Yes – 12th House', 'Not Preferred',
    ];
}

/**
 * Field of Study options — admin-manageable (see admin/manage-options.php).
 * The list below is only the ORIGINAL default set, used purely to auto-seed
 * the `custom_options` table the very first time it's created. Once seeded,
 * the live list always comes from the database via getCustomOptions().
 */
function optionsFieldOfStudyDefaults() {
    return [
        'Arts & Humanities', 'Management', 'Accounting & Finance', 'Information Technology',
        'Engineering', 'Medicine (Doctor)', 'Healthcare & Allied Health Sciences', 'Science / B.Sc.',
        'Law', 'Teaching & Education', 'Agriculture', 'Hospitality & Tourism',
        'Media & Communication', 'Design & Creative Arts', 'Other',
    ];
}

/** Field of Study options shown on the forms — admin-manageable, DB-backed. */
function optionsFieldOfStudy() {
    $opts = getCustomOptions('field_of_study');
    return !empty($opts) ? $opts : optionsFieldOfStudyDefaults();
}

/** Looking for Partner From — country preference for the prospective partner. */
function optionsPartnerFrom() {
    return ['Sri Lanka', 'Abroad', 'Both', 'No Preference', 'Other'];
}

/** Country name => international calling code (no +), Sri Lanka first/default. */
function optionsCountries() {
    return [
        'Sri Lanka' => '94', 'Australia' => '61', 'Canada' => '1', 'United Kingdom' => '44',
        'United States' => '1', 'New Zealand' => '64', 'United Arab Emirates' => '971',
        'Qatar' => '974', 'Kuwait' => '965', 'Saudi Arabia' => '966', 'Oman' => '968',
        'Bahrain' => '973', 'Italy' => '39', 'France' => '33', 'Germany' => '49',
        'Switzerland' => '41', 'Norway' => '47', 'Sweden' => '46', 'Netherlands' => '31',
        'Singapore' => '65', 'Malaysia' => '60', 'Japan' => '81', 'South Korea' => '82',
    ];
}

/* ============================================================
   Public member authentication (separate from the admin panel)
   ============================================================ */

function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireUser() {
    if (!isUserLoggedIn()) {
        redirect('login');
    }
}

/** Fetch the currently logged-in member's row (or null). */
function currentUser() {
    static $cached = null;
    if (!isUserLoggedIn()) return null;
    if ($cached !== null) return $cached;
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $cached = $result ? $result->fetch_assoc() : null;
    return $cached;
}

/* ============================================================
   Admin authentication
   ============================================================ */

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login');
        exit;
    }
}

/* ============================================================
   File uploads
   ============================================================ */

/**
 * Validate + move an uploaded horoscope file (image or PDF).
 * Returns the stored filename on success, null if no file was sent,
 * or false if the file failed validation.
 */
function uploadHoroscopeFile($file) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    try {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    } catch (Throwable $e) {
        $mime = $file['type'] ?? '';
    }

    if (!in_array($mime, $allowed, true)) {
        return false;
    }
    if ($file['size'] > 6 * 1024 * 1024) {
        return false;
    }

    if (!is_dir(HOROSCOPE_DIR)) {
        mkdir(HOROSCOPE_DIR, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
        $ext = $mime === 'application/pdf' ? 'pdf' : 'jpg';
    }
    $filename = 'horo_' . uniqid('', true) . '.' . $ext;
    $dest = HOROSCOPE_DIR . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return false;
}

/* ============================================================
   Self-healing schema migration — adds the Sevvai Dosham, Field of
   Study and Looking for Partner From columns to `ads` if they don't
   already exist yet, so this works on any existing database without
   a manual SQL import. Safe to call repeatedly (runs once per request).
   ============================================================ */
function ensureAdsExtraColumns() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $existing = [];
    $res = $conn->query("SHOW COLUMNS FROM ads");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $existing[$row['Field']] = true;
        }
    }

    $alters = [];
    if (!isset($existing['sevvai_dosham'])) {
        $alters[] = "ADD COLUMN sevvai_dosham VARCHAR(30) DEFAULT NULL AFTER star_nakshatram";
    }
    if (!isset($existing['field_of_study'])) {
        $alters[] = "ADD COLUMN field_of_study VARCHAR(60) DEFAULT NULL AFTER education";
    }
    if (!isset($existing['partner_from'])) {
        $alters[] = "ADD COLUMN partner_from VARCHAR(30) DEFAULT NULL AFTER living_place";
    }
    if (!isset($existing['otp_verified'])) {
        $alters[] = "ADD COLUMN otp_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER status";
    }
    if (!isset($existing['partner_from_country'])) {
        $alters[] = "ADD COLUMN partner_from_country VARCHAR(60) DEFAULT NULL AFTER partner_from";
    }
    if (!isset($existing['has_children'])) {
        $alters[] = "ADD COLUMN has_children VARCHAR(3) DEFAULT NULL AFTER marital_status";
    }
    if (!isset($existing['children_count'])) {
        $alters[] = "ADD COLUMN children_count TINYINT UNSIGNED DEFAULT NULL AFTER has_children";
    }

    if (!empty($alters)) {
        try {
            $conn->query("ALTER TABLE ads " . implode(', ', $alters));
        } catch (Throwable $e) {
            // Another request may have already applied it — ignore.
        }
    }
}
ensureAdsExtraColumns();

require_once __DIR__ . '/includes/profile-fields.php';
ensureProfileColumns();

/* ============================================================
   Self-healing: email + verification columns on `users`
   (added for email registration / OTP verification).
   ============================================================ */
function ensureUsersExtraColumns() {
    static $done = false;
    if ($done) return;
    $done = true;
    $conn = db();
    $existing = [];
    $res = $conn->query("SHOW COLUMNS FROM users");
    if ($res) {
        while ($row = $res->fetch_assoc()) $existing[$row['Field']] = true;
    }
    $alters = [];
    if (!isset($existing['email']))          $alters[] = "ADD COLUMN email VARCHAR(190) DEFAULT NULL AFTER phone";
    if (!isset($existing['email_verified'])) $alters[] = "ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER email";
    if (!isset($existing['phone_verified'])) $alters[] = "ADD COLUMN phone_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER email_verified";
    if (!empty($alters)) {
        try {
            $conn->query("ALTER TABLE users " . implode(', ', $alters));
            if (!isset($existing['email'])) {
                $conn->query("ALTER TABLE users ADD UNIQUE KEY uniq_email (email)");
            }
        } catch (Throwable $e) {
            // Already applied by a concurrent request — ignore.
        }
    }
}
ensureUsersExtraColumns();

/** Is this email already used by another account? */
function emailTaken($email, $exceptUserId = 0) {
    $email = strtolower(trim($email));
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $stmt->bind_param('si', $email, $exceptUserId);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_assoc();
}

/* ============================================================
   "Families who found their match" success stories — admin
   manageable version of what used to be hard-coded on the homepage.
   ============================================================ */
function ensureSuccessStoriesTable() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $conn->query(
        "CREATE TABLE IF NOT EXISTS success_stories (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            couple_names  VARCHAR(150) NOT NULL,
            subtitle      VARCHAR(150) DEFAULT NULL,
            quote         TEXT NOT NULL,
            initials      VARCHAR(10)  DEFAULT NULL,
            sort_order    INT NOT NULL DEFAULT 0,
            is_active     TINYINT(1) NOT NULL DEFAULT 1,
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Seed the three stories that used to be hard-coded on the homepage —
    // only the very first time the table is created, so the homepage
    // keeps looking the same until the admin edits/adds their own.
    $countRes = $conn->query("SELECT COUNT(*) AS c FROM success_stories");
    $count = $countRes ? (int)$countRes->fetch_assoc()['c'] : 0;
    if ($count === 0) {
        $seed = $conn->prepare(
            "INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order) VALUES (?,?,?,?,?)"
        );
        $rows = [
            ['Kasun & Tharushi', 'Married 2026', 'We connected on WhatsApp within a week using the Ad No, and our families met soon after.', 'K&T', 1],
            ['Mrs. Perera', 'Mother of the bride', 'The horoscope matching and admin review gave our family real peace of mind.', 'S.M', 2],
            ['Ashan & Nimna', 'Married 2026', 'Registering took two minutes and our ad was live the same day. Highly recommend.', 'A&N', 3],
        ];
        foreach ($rows as $r) {
            $seed->bind_param('ssssi', $r[0], $r[1], $r[2], $r[3], $r[4]);
            $seed->execute();
        }
    }

    // One-time repair for stories saved while the admin form incorrectly
    // HTML-escaped text before storing it (e.g. "Kasun & Tharushi" got saved
    // as "Kasun &amp; Tharushi", which then displayed as "K&amp;T" once
    // escaped again on output). Safe to run every request — it only touches
    // rows that still contain leftover HTML entities, so it becomes a no-op
    // once everything is clean.
    $needsRepair = $conn->query(
        "SELECT COUNT(*) AS c FROM success_stories WHERE
            couple_names LIKE '%&amp;%' OR couple_names LIKE '%&#039;%' OR couple_names LIKE '%&quot;%' OR couple_names LIKE '%&lt;%' OR couple_names LIKE '%&gt;%' OR
            subtitle LIKE '%&amp;%' OR subtitle LIKE '%&#039;%' OR subtitle LIKE '%&quot;%' OR subtitle LIKE '%&lt;%' OR subtitle LIKE '%&gt;%' OR
            quote LIKE '%&amp;%' OR quote LIKE '%&#039;%' OR quote LIKE '%&quot;%' OR quote LIKE '%&lt;%' OR quote LIKE '%&gt;%' OR
            initials LIKE '%&amp;%' OR initials LIKE '%&#039;%' OR initials LIKE '%&quot;%' OR initials LIKE '%&lt;%' OR initials LIKE '%&gt;%'"
    );
    $repairCount = $needsRepair ? (int)$needsRepair->fetch_assoc()['c'] : 0;
    if ($repairCount > 0) {
        $rows = $conn->query("SELECT id, couple_names, subtitle, quote, initials FROM success_stories");
        $fix = $conn->prepare("UPDATE success_stories SET couple_names=?, subtitle=?, quote=?, initials=? WHERE id=?");
        while ($row = $rows->fetch_assoc()) {
            $cn = htmlspecialchars_decode($row['couple_names'] ?? '', ENT_QUOTES);
            $st = htmlspecialchars_decode($row['subtitle'] ?? '', ENT_QUOTES);
            $qt = htmlspecialchars_decode($row['quote'] ?? '', ENT_QUOTES);
            $in = htmlspecialchars_decode($row['initials'] ?? '', ENT_QUOTES);
            $fix->bind_param('ssssi', $cn, $st, $qt, $in, $row['id']);
            $fix->execute();
        }
    }
}

/** Fetch success stories for display (active only by default), in display order. */
function getSuccessStories($onlyActive = true) {
    ensureSuccessStoriesTable();
    $conn = db();
    $where = $onlyActive ? 'WHERE is_active = 1' : '';
    $result = $conn->query("SELECT * FROM success_stories $where ORDER BY sort_order ASC, id ASC");
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/** Fetch one success story by id (for the admin edit form). */
function getSuccessStoryById($id) {
    ensureSuccessStoriesTable();
    $conn = db();
    $stmt = $conn->prepare('SELECT * FROM success_stories WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_assoc() : null;
}

/* ============================================================
   Admin-manageable option lists — currently used for "Field of Study"
   and "Career Designation" on the register/post-ad forms (see
   admin/manage-options.php). Stored generically as (option_type,
   option_value) rows so more lists can reuse the same table/UI later.
   The first time each type's table rows are needed, we auto-seed it
   from the option's original hard-coded default list (see
   optionsFieldOfStudyDefaults() / optionsCareerDefaults() above) so
   nothing changes for existing installs until the admin edits the list.
   ============================================================ */
function ensureCustomOptionsTable() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $conn->query(
        "CREATE TABLE IF NOT EXISTS custom_options (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            option_type   VARCHAR(40) NOT NULL,
            option_value  VARCHAR(150) NOT NULL,
            sort_order    INT NOT NULL DEFAULT 0,
            is_active     TINYINT(1) NOT NULL DEFAULT 1,
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_type_value (option_type, option_value)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $seedMap = [
        'field_of_study'     => 'optionsFieldOfStudyDefaults',
        'career_designation' => 'optionsCareerDefaults',
    ];

    foreach ($seedMap as $type => $defaultsFn) {
        $countStmt = $conn->prepare("SELECT COUNT(*) AS c FROM custom_options WHERE option_type = ?");
        $countStmt->bind_param('s', $type);
        $countStmt->execute();
        $count = (int)($countStmt->get_result()->fetch_assoc()['c'] ?? 0);

        if ($count === 0) {
            $defaults = function_exists($defaultsFn) ? $defaultsFn() : [];
            $seed = $conn->prepare(
                "INSERT IGNORE INTO custom_options (option_type, option_value, sort_order) VALUES (?, ?, ?)"
            );
            foreach ($defaults as $i => $value) {
                $seed->bind_param('ssi', $type, $value, $i);
                $seed->execute();
            }
        }
    }
}

/** Fetch option values for a given type (e.g. 'field_of_study'), in display order. */
function getCustomOptions($type, $onlyActive = true) {
    ensureCustomOptionsTable();
    $conn = db();
    $sql = "SELECT option_value FROM custom_options WHERE option_type = ?" . ($onlyActive ? " AND is_active = 1" : "") . " ORDER BY sort_order ASC, id ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $type);
    $stmt->execute();
    $result = $stmt->get_result();
    $values = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $values[] = $row['option_value'];
        }
    }
    return $values;
}

/** Fetch full rows (id, value, sort_order, is_active) for a type — used by the admin CRUD page. */
function getCustomOptionRows($type) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("SELECT * FROM custom_options WHERE option_type = ? ORDER BY sort_order ASC, id ASC");
    $stmt->bind_param('s', $type);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/** Fetch one custom option row by id (for the admin edit form). */
function getCustomOptionById($id) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("SELECT * FROM custom_options WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_assoc() : null;
}

/** Add a new option value under a given type. Returns true on success, false on failure (e.g. duplicate). */
function addCustomOption($type, $value, $sortOrder = 0) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("INSERT INTO custom_options (option_type, option_value, sort_order) VALUES (?, ?, ?)");
    $stmt->bind_param('ssi', $type, $value, $sortOrder);
    return @$stmt->execute();
}

/** Update an existing option's value/sort order. */
function updateCustomOption($id, $value, $sortOrder) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("UPDATE custom_options SET option_value = ?, sort_order = ? WHERE id = ?");
    $stmt->bind_param('sii', $value, $sortOrder, $id);
    return @$stmt->execute();
}

/** Toggle an option's active status (hides it from forms without deleting it). */
function toggleCustomOptionActive($id) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("UPDATE custom_options SET is_active = 1 - is_active WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

/** Permanently delete an option. */
function deleteCustomOption($id) {
    ensureCustomOptionsTable();
    $conn = db();
    $stmt = $conn->prepare("DELETE FROM custom_options WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

/* ============================================================
   Admin — member account management (list / edit / reset password)
   ============================================================ */

/** Fetch member accounts for the admin Members list, with ad counts, newest first. Supports a simple search across name/NIC/phone. */
function getMembersForAdmin($search = '') {
    $conn = db();
    $sql = "SELECT users.*, COUNT(ads.id) AS ad_count
            FROM users LEFT JOIN ads ON ads.user_id = users.id";
    $params = [];
    $types = '';
    if ($search !== '') {
        $sql .= " WHERE users.first_name LIKE ? OR users.last_name LIKE ? OR users.nic LIKE ? OR users.phone LIKE ? OR users.email LIKE ?";
        $like = '%' . $search . '%';
        $params = [$like, $like, $like, $like, $like];
        $types = 'sssss';
    }
    $sql .= " GROUP BY users.id ORDER BY users.created_at DESC";

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/** Fetch one member account by id (for the admin edit form). */
function getMemberById($id) {
    $conn = db();
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_assoc() : null;
}

/** Fetch the ads belonging to one member (for the admin member detail view). */
function getAdsByUserId($id) {
    $conn = db();
    $stmt = $conn->prepare('SELECT * FROM ads WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/* ============================================================
   Ad view tracking — records a view each time someone opens an
   approved ad's detail page, so the admin panel can show a view
   count and a list of who viewed it.
   ============================================================ */
function ensureAdViewsTable() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $conn->query(
        "CREATE TABLE IF NOT EXISTS ad_views (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            ad_id           INT NOT NULL,
            viewer_user_id  INT DEFAULT NULL,
            ip_address      VARCHAR(45) DEFAULT NULL,
            user_agent      VARCHAR(255) DEFAULT NULL,
            viewed_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ad_id (ad_id),
            INDEX idx_viewed_at (viewed_at),
            CONSTRAINT fk_ad_views_ad FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Record a view of an ad — once per browser session per ad, so refreshing
 * or navigating back and forth doesn't inflate the count. Safe to call on
 * every page load of view-ad.php; it silently no-ops on repeat views within
 * the same session.
 */
function recordAdView($adId) {
    ensureAdViewsTable();
    $adId = (int)$adId;
    if ($adId <= 0) return;

    if (!isset($_SESSION['viewed_ads']) || !is_array($_SESSION['viewed_ads'])) {
        $_SESSION['viewed_ads'] = [];
    }
    if (!empty($_SESSION['viewed_ads'][$adId])) {
        return; // already logged this session
    }
    $_SESSION['viewed_ads'][$adId] = true;

    $viewerUserId = isUserLoggedIn() ? (int)$_SESSION['user_id'] : null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null;

    try {
        $conn = db();
        $stmt = $conn->prepare('INSERT INTO ad_views (ad_id, viewer_user_id, ip_address, user_agent) VALUES (?,?,?,?)');
        $stmt->bind_param('iiss', $adId, $viewerUserId, $ip, $ua);
        $stmt->execute();
    } catch (Throwable $e) {
        // Non-critical — never let view tracking break the page.
    }
}

/** Total view count for one ad. */
function getAdViewCount($adId) {
    ensureAdViewsTable();
    $conn = db();
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM ad_views WHERE ad_id = ?');
    $stmt->bind_param('i', $adId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? (int)$result->fetch_assoc()['c'] : 0;
}

/** View counts for every ad in one query — ad_id => count. Used by the admin ads list to avoid N+1 queries. */
function getAllAdViewCounts() {
    ensureAdViewsTable();
    $conn = db();
    $result = $conn->query('SELECT ad_id, COUNT(*) AS c FROM ad_views GROUP BY ad_id');
    $counts = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $counts[(int)$row['ad_id']] = (int)$row['c'];
        }
    }
    return $counts;
}

/** Individual viewer log for one ad (most recent first), with member name if the viewer was logged in. */
function getAdViewers($adId, $limit = 200) {
    ensureAdViewsTable();
    $conn = db();
    $limit = (int)$limit;
    $stmt = $conn->prepare(
        "SELECT ad_views.*, users.first_name, users.last_name
         FROM ad_views LEFT JOIN users ON users.id = ad_views.viewer_user_id
         WHERE ad_views.ad_id = ?
         ORDER BY ad_views.viewed_at DESC
         LIMIT $limit"
    );
    $stmt->bind_param('i', $adId);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/* SMS gateway (Dialog eSMS) code lives in includes/sms.php */

/* ============================================================
   OTP verification — generic, used for both new-member registration
   and (optionally) confirming a newly posted ad's contact number.
   Only ever invoked when the SMS gateway + the relevant checkbox are
   both enabled in admin/sms-settings.php.
   ============================================================ */
function ensureOtpTable() {
    static $done = false;
    if ($done) return;
    $done = true;

    $conn = db();
    $conn->query(
        "CREATE TABLE IF NOT EXISTS otp_verifications (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            mobile      VARCHAR(190) NOT NULL,
            purpose     VARCHAR(40) NOT NULL,
            otp         VARCHAR(10) NOT NULL,
            verified    TINYINT(1) NOT NULL DEFAULT 0,
            expires_at  DATETIME NOT NULL,
            created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mobile_purpose (mobile, purpose)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    // Older installs created `mobile` as VARCHAR(20) — widen it so the same
    // table can also hold email addresses for email OTP verification.
    $col = $conn->query("SHOW COLUMNS FROM otp_verifications LIKE 'mobile'");
    if ($col && ($c = $col->fetch_assoc()) && stripos($c['Type'], 'varchar(20)') !== false) {
        $conn->query("ALTER TABLE otp_verifications MODIFY mobile VARCHAR(190) NOT NULL");
    }
}

/** Generate + send a 6-digit OTP for a given local 9-digit mobile + purpose. Returns true if the SMS send succeeded. */
function createAndSendOtp($mobile9digit, $purpose) {
    ensureOtpTable();
    $conn = db();
    $otp = storeNewOtp($mobile9digit, $purpose);
    $mins = otpExpiryMinutes();
    $message = 'Your ' . SITE_NAME . ' verification code is ' . $otp . '. Valid for ' . $mins . ' minutes. Do not share it with anyone.';
    return esmsSendSms($mobile9digit, $message, 'OTP ' . $purpose);
}

/** Create + store a fresh 6-digit OTP for any target (mobile or email). Returns the code. */
function storeNewOtp($target, $purpose) {
    ensureOtpTable();
    $conn = db();
    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    // Use MySQL's clock for expiry so PHP/MySQL timezone differences can't break codes.
    $mins = otpExpiryMinutes();
    $stmt = $conn->prepare('INSERT INTO otp_verifications (mobile, purpose, otp, expires_at) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL ? MINUTE))');
    $stmt->bind_param('sssi', $target, $purpose, $otp, $mins);
    $stmt->execute();
    return $otp;
}

/** Generate + email a 6-digit OTP. Returns true if the email was sent. */
function createAndSendEmailOtp($email, $purpose) {
    $email = strtolower(trim($email));
    $otp = storeNewOtp($email, $purpose);
    $mins = otpExpiryMinutes();
    $body = '<p>Hello,</p><p>Use the verification code below to confirm your email address on <strong>' . sanitize(SITE_NAME) . '</strong>.</p>'
          . emailOtpBlock($otp, $mins)
          . '<p style="font-size:13px;color:#7A5A5D;">If you did not request this, you can safely ignore this email. Never share this code with anyone.</p>';
    return sendMail($email, $otp . ' is your ' . SITE_NAME . ' verification code', emailTemplate('Verify your email', $body));
}

/**
 * Simple resend throttle stored in the session. Returns the number of
 * seconds the visitor must still wait before another code can be sent
 * for $key (0 = can send now). Call otpMarkSent($key) after sending.
 */
function otpCooldownRemaining($key) {
    $last = $_SESSION['otp_sent_at'][$key] ?? 0;
    $left = ($last + otpResendCooldown()) - time();
    return $left > 0 ? $left : 0;
}
function otpMarkSent($key) {
    $_SESSION['otp_sent_at'][$key] = time();
}

/** Mask an email for display, e.g. ka****@gmail.com */
function maskEmail($email) {
    $parts = explode('@', (string)$email, 2);
    if (count($parts) !== 2) return $email;
    $name = $parts[0];
    $shown = mb_substr($name, 0, min(2, mb_strlen($name)));
    return $shown . str_repeat('*', max(2, mb_strlen($name) - 2)) . '@' . $parts[1];
}

/** Verify a submitted OTP against the most recent unverified, unexpired code for this mobile + purpose. */
function verifyOtpCode($mobile9digit, $purpose, $submittedOtp) {
    ensureOtpTable();
    $conn = db();
    $submittedOtp = preg_replace('/\D/', '', (string)$submittedOtp);
    if ($submittedOtp === '') return false;

    $stmt = $conn->prepare(
        "SELECT id FROM otp_verifications
         WHERE mobile = ? AND purpose = ? AND otp = ? AND verified = 0 AND expires_at > NOW()
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->bind_param('sss', $mobile9digit, $purpose, $submittedOtp);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return false;

    $upd = $conn->prepare('UPDATE otp_verifications SET verified = 1 WHERE id = ?');
    $upd->bind_param('i', $row['id']);
    $upd->execute();
    return true;
}

/**
 * Pick which contact number a newly posted ad's OTP should be sent to:
 * the Call number if enabled, else the WhatsApp number if enabled, else
 * null (both channels off, or the chosen number isn't Sri Lankan so this
 * local gateway can't reach it — caller should skip OTP in that case).
 */
function getAdOtpMobile($ad) {
    if (!empty($ad['receive_call']) && !empty($ad['call_phone'])) {
        $m = toEsmsMsisdn($ad['call_country_code'], $ad['call_phone']);
        if ($m !== null) return $m;
    }
    if (!empty($ad['receive_whatsapp']) && !empty($ad['whatsapp_phone'])) {
        $m = toEsmsMsisdn($ad['whatsapp_country_code'], $ad['whatsapp_phone']);
        if ($m !== null) return $m;
    }
    return null;
}

/* ============================================================
   Ad number generation & lookups
   ============================================================ */

/** Build a display Ad No like VRN-000123 from a numeric ad id. */
function formatAdNo($id) {
    return AD_NO_PREFIX . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

/** Fetch approved ads for the public site, with optional filters. */
function getApprovedAds($filters = []) {
    $conn = db();
    $where = ["status = 'approved'"];
    $params = [];
    $types = '';

    if (!empty($filters['looking_for'])) {
        // IMPORTANT: `looking_for` stored on the ad is the partner the ADVERTISER is
        // seeking (e.g. a bride's family posts an ad with looking_for='Groom'). The
        // search filter instead represents which PROFILE the visitor wants to browse
        // (Bride profiles or Groom profiles) — the opposite value — so we invert it
        // here. Without this inversion, selecting "Bride" would incorrectly return
        // groom profiles and vice versa.
        $where[] = 'looking_for = ?';
        $params[] = ($filters['looking_for'] === 'Bride') ? 'Groom' : 'Bride';
        $types .= 's';
    }
    if (!empty($filters['marital_status'])) {
        $where[] = 'marital_status = ?';
        $params[] = $filters['marital_status'];
        $types .= 's';
    }
    if (!empty($filters['living_country'])) {
        $where[] = 'living_country = ?';
        $params[] = $filters['living_country'];
        $types .= 's';
    }
    if (!empty($filters['age_min'])) {
        $where[] = 'TIMESTAMPDIFF(YEAR, dob, CURDATE()) >= ?';
        $params[] = (int)$filters['age_min'];
        $types .= 'i';
    }
    if (!empty($filters['age_max'])) {
        $where[] = 'TIMESTAMPDIFF(YEAR, dob, CURDATE()) <= ?';
        $params[] = (int)$filters['age_max'];
        $types .= 'i';
    }
    if (!empty($filters['sevvai_dosham'])) {
        $where[] = 'sevvai_dosham = ?';
        $params[] = $filters['sevvai_dosham'];
        $types .= 's';
    }
    if (!empty($filters['field_of_study'])) {
        $where[] = 'field_of_study = ?';
        $params[] = $filters['field_of_study'];
        $types .= 's';
    }
    if (!empty($filters['partner_from'])) {
        $where[] = 'partner_from = ?';
        $params[] = $filters['partner_from'];
        $types .= 's';
    }

    $sql = 'SELECT * FROM ads WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';

    try {
        if ($params) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }
        $ads = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $ads[] = $row;
            }
        }
        return $ads;
    } catch (Throwable $e) {
        return [];
    }
}

/** Fetch a single ad by id (any status). */
function getAdById($id) {
    $conn = db();
    try {
        $stmt = $conn->prepare('SELECT * FROM ads WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    } catch (Throwable $e) {
        return null;
    }
}

/** Fetch all ads belonging to one member account, newest first. */
function getAdsByUser($userId) {
    $conn = db();
    try {
        $stmt = $conn->prepare('SELECT * FROM ads WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $ads = [];
        while ($row = $result->fetch_assoc()) {
            $ads[] = $row;
        }
        return $ads;
    } catch (Throwable $e) {
        return [];
    }
}

/* ============================================================
   Homepage counters (animated stats strip)
   ============================================================ */
function getSiteStats() {
    $conn = db();
    $one = function ($sql) use ($conn) {
        try {
            $r = $conn->query($sql);
            return $r ? (int)($r->fetch_row()[0] ?? 0) : 0;
        } catch (Throwable $e) {
            return 0;
        }
    };
    return [
        'ads'       => $one("SELECT COUNT(*) FROM ads WHERE status = 'approved'"),
        'members'   => $one("SELECT COUNT(*) FROM users"),
        'countries' => max(1, $one("SELECT COUNT(DISTINCT living_country) FROM ads WHERE status = 'approved'")),
        'brides'    => $one("SELECT COUNT(*) FROM ads WHERE status = 'approved' AND looking_for = 'Groom'"),
        'grooms'    => $one("SELECT COUNT(*) FROM ads WHERE status = 'approved' AND looking_for = 'Bride'"),
    ];
}
