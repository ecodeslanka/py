<?php
/**
 * Site branding & theme
 * ---------------------------------------------------------------
 * Everything students see (academy name, logo, teacher photo,
 * contact numbers, WhatsApp, social links, colours) is stored in the
 * `site_branding` table and edited from Admin > Branding & Theme
 * (branding_settings.php). The table is created automatically.
 *
 * Use in any page (config.php already loads this file):
 *   brand('site_name')         -> raw value
 *   be('site_name')            -> HTML-escaped value
 *   brand_head()               -> fonts + theme colours + favicon (put before </head>)
 *   brand_footer_lines()       -> contact / powered-by lines for student page footers
 */

function brand_defaults() {
    return [
        // Identity
        'site_name'        => 'Laksiri Rajapaksha Korean',
        'app_title'        => 'UBT Exam',
        'tagline'          => 'EPS-TOPIK UBT exam practice, classes & recordings in one app',
        'teacher_name'     => 'Laksiri Rajapaksha',
        'teacher_title'    => 'Korean Language Lecturer',
        'welcome_text'     => 'Laksiri Rajapaksha Korean ආයතනය වෙත ඔබ සාදරයෙන් පිළිගනිමු!',
        'hero_heading'     => 'Pass your EPS-TOPIK UBT with confidence',
        'hero_text'        => 'Real exam-style computer based tests with listening & reading sections, instant results and expert guidance.',
        // Images
        'logo'             => 'images/logo.svg',
        'teacher_photo'    => 'images/teacher.webp',
        // Contact
        'contact_name'     => 'Laksiri Rajapaksha',
        'contact_phone'    => '',
        'contact_phone_2'  => '',
        'whatsapp'         => '',
        'email'            => '',
        'address'          => '',
        // Social
        'facebook'         => '',
        'youtube'          => '',
        'tiktok'           => '',
        'telegram'         => '',
        // Links
        'papers_url'       => '',
        // Theme
        'color_primary'    => '#1d4ed8',
        'color_ink'        => '#0b1736',
        'color_accent'     => '#f5b301',
        // Footer
        'powered_by'       => 'ECODES',
        'powered_url'      => 'https://ecodes.lk',
        'footer_note'      => '',
        'registration_open'=> '1',
    ];
}

/** Create the settings table once. */
function brand_ensure_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS site_branding (
        setting_key   VARCHAR(64) NOT NULL PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** All branding values (DB values over defaults), cached per request. */
function brand_all($refresh = false) {
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;

    $values = brand_defaults();
    try {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn->connect_error) {
            $conn->set_charset('utf8mb4');
            brand_ensure_table($conn);
            $res = $conn->query("SELECT setting_key, setting_value FROM site_branding");
            if ($res) {
                // These must never be blank; everything else may be cleared to hide it
                $required = ['site_name', 'app_title', 'logo', 'teacher_photo', 'color_primary', 'color_ink', 'color_accent'];
                while ($row = $res->fetch_assoc()) {
                    $k = $row['setting_key'];
                    $v = (string)$row['setting_value'];
                    if (!array_key_exists($k, $values)) continue;
                    if ($v === '' && in_array($k, $required, true)) continue;
                    $values[$k] = $v;
                }
            }
            $conn->close();
        }
    } catch (Throwable $e) {
        // fall back to defaults silently
    }
    // Missing image files fall back to the bundled defaults
    $d = brand_defaults();
    foreach (['logo', 'teacher_photo'] as $img) {
        if (!preg_match('~^https?://~', $values[$img]) && !file_exists(__DIR__ . '/' . $values[$img])) {
            $values[$img] = $d[$img];
        }
    }
    $cache = $values;
    return $cache;
}

function brand($key, $default = '') {
    $all = brand_all();
    return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
}

function be($key, $default = '') {
    return htmlspecialchars(brand($key, $default), ENT_QUOTES, 'UTF-8');
}

/** Full display name e.g. "Laksiri Rajapaksha Korean UBT Exam" */
function brand_full_name() {
    return trim(brand('site_name') . ' ' . brand('app_title'));
}

/** Logo / photo URL with cache-busting version. */
function brand_img($key) {
    $path = brand($key);
    if (preg_match('~^https?://~', $path)) return htmlspecialchars($path, ENT_QUOTES);
    $file = __DIR__ . '/' . $path;
    $v = file_exists($file) ? filemtime($file) : 1;
    return htmlspecialchars($path . '?v=' . $v, ENT_QUOTES);
}

function brand_tel($key = 'contact_phone') {
    return preg_replace('/[^0-9+]/', '', brand($key));
}

/** wa.me link (Sri Lankan 07X numbers become 947X). */
function brand_whatsapp_url($message = '') {
    $n = preg_replace('/[^0-9]/', '', brand('whatsapp'));
    if ($n === '') return '';
    if (strlen($n) === 10 && $n[0] === '0') $n = '94' . substr($n, 1);
    return 'https://wa.me/' . $n . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

/** Simple colour helpers for building the palette. */
function brand_hex($hex, $fallback) {
    return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : $fallback;
}
function brand_shade($hex, $percent) {
    $hex = ltrim($hex, '#');
    $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    foreach ($rgb as &$c) {
        $c = $percent < 0 ? $c * (1 + $percent / 100) : $c + (255 - $c) * ($percent / 100);
        $c = max(0, min(255, (int)round($c)));
    }
    return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
}
function brand_rgb($hex) {
    $hex = ltrim($hex, '#');
    return hexdec(substr($hex, 0, 2)) . ',' . hexdec(substr($hex, 2, 2)) . ',' . hexdec(substr($hex, 4, 2));
}

/** CSS custom properties for the current theme. */
function brand_css_vars() {
    $p = brand_hex(brand('color_primary'), '#1d4ed8');
    $i = brand_hex(brand('color_ink'), '#0b1736');
    $a = brand_hex(brand('color_accent'), '#f5b301');
    return ":root{"
        . "--brand:$p;--brand-dark:" . brand_shade($p, -22) . ";--brand-light:" . brand_shade($p, 88) . ";--brand-rgb:" . brand_rgb($p) . ";"
        . "--brand-ink:$i;--brand-ink-rgb:" . brand_rgb($i) . ";"
        . "--brand-accent:$a;--brand-accent-dark:" . brand_shade($a, -20) . ";"
        // map onto the variables the existing student pages already use
        . "--ink:$i;--blue:$p;--blue-dark:" . brand_shade($p, -22) . ";"
        . "--gold:$a;--gold-dark:" . brand_shade($a, -20) . ";"
        // and the admin stylesheet
        . "--primary-color:$p;--secondary-color:" . brand_shade($p, -22) . ";"
        . "}";
}

/**
 * Shared <head> additions: fonts, theme colours, favicon, PWA-ish meta.
 * Call right before </head> so the theme overrides page defaults.
 */
function brand_head() {
    $ink = brand_hex(brand('color_ink'), '#0b1736');
    $out  = '<meta name="theme-color" content="' . $ink . '">' . "\n";
    $out .= '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
    $out .= '<meta name="mobile-web-app-capable" content="yes">' . "\n";
    $out .= '<meta name="apple-mobile-web-app-title" content="' . be('app_title') . '">' . "\n";
    $out .= '<link rel="icon" href="' . brand_img('logo') . '">' . "\n";
    $out .= '<link rel="apple-touch-icon" href="' . brand_img('logo') . '">' . "\n";
    $out .= '<style id="brand-theme">' . brand_css_vars() . '</style>' . "\n";
    return $out;
}

/** Footer lines for older student pages (keeps their .footer-text style). */
function brand_footer_lines($emoji = true) {
    $lines = [];
    $phone = brand('contact_phone');
    if ($phone !== '') {
        $who = brand('contact_name') !== '' ? be('contact_name') . ' - ' : '';
        $lines[] = ($emoji ? '📞 ' : '') . 'Contact: ' . $who . '<a href="tel:' . brand_tel() . '" class="footer-link">' . be('contact_phone') . '</a>';
    }
    $lines[] = ($emoji ? '🏫 ' : '') . 'Powered by ' . be('site_name');
    if (brand('powered_by') !== '') {
        $by = brand('powered_url') !== ''
            ? '<a href="' . be('powered_url') . '" class="footer-link" target="_blank" rel="noopener">' . be('powered_by') . '</a>'
            : be('powered_by');
        $lines[] = ($emoji ? '💻 ' : '') . 'Technology by ' . $by;
    }
    $html = '';
    foreach ($lines as $l) $html .= '<div class="footer-text">' . $l . "</div>\n";
    return $html;
}

/** Social / contact icon buttons (Font Awesome). */
function brand_social_links($class = 'brand-social') {
    $items = [];
    if (brand('contact_phone') !== '') $items[] = ['tel:' . brand_tel(), 'fa-solid fa-phone', 'Call'];
    if (brand_whatsapp_url() !== '')   $items[] = [brand_whatsapp_url(), 'fa-brands fa-whatsapp', 'WhatsApp'];
    if (brand('facebook') !== '')      $items[] = [brand('facebook'), 'fa-brands fa-facebook-f', 'Facebook'];
    if (brand('youtube') !== '')       $items[] = [brand('youtube'), 'fa-brands fa-youtube', 'YouTube'];
    if (brand('tiktok') !== '')        $items[] = [brand('tiktok'), 'fa-brands fa-tiktok', 'TikTok'];
    if (brand('telegram') !== '')      $items[] = [brand('telegram'), 'fa-brands fa-telegram', 'Telegram'];
    if (brand('email') !== '')         $items[] = ['mailto:' . brand('email'), 'fa-solid fa-envelope', 'Email'];
    if (!$items) return '';
    $html = '<div class="' . $class . '">';
    foreach ($items as $it) {
        $ext = preg_match('~^https?://~', $it[0]) ? ' target="_blank" rel="noopener"' : '';
        $html .= '<a href="' . htmlspecialchars($it[0], ENT_QUOTES) . '" aria-label="' . $it[2] . '" title="' . $it[2] . '"' . $ext . '><i class="' . $it[1] . '"></i></a>';
    }
    return $html . '</div>';
}

/** Save values (admin). */
function brand_save(array $values) {
    $conn = getDBConnection();
    brand_ensure_table($conn);
    $stmt = $conn->prepare("INSERT INTO site_branding (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $allowed = brand_defaults();
    foreach ($values as $k => $v) {
        if (!array_key_exists($k, $allowed)) continue;
        $v = (string)$v;
        $stmt->bind_param('ss', $k, $v);
        $stmt->execute();
    }
    $stmt->close();
    $conn->close();
    brand_all(true);
}

/**
 * Handle a branding image upload. Returns [ok, pathOrMessage].
 * Only raster images (png/jpg/webp/gif) are accepted.
 */
function brand_upload_image($file, $prefix) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return [false, ''];
    if ($file['error'] !== UPLOAD_ERR_OK) return [false, 'Upload failed (error ' . (int)$file['error'] . ').'];
    if ($file['size'] > 3 * 1024 * 1024) return [false, 'Image must be smaller than 3 MB.'];
    $info = @getimagesize($file['tmp_name']);
    $map = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($map[$info['mime']])) return [false, 'Please upload a PNG, JPG, WEBP or GIF image.'];
    $dir = __DIR__ . '/uploads/branding/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $map[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) return [false, 'Could not save the uploaded image.'];
    return [true, 'uploads/branding/' . $name];
}

/** Complete <head> contents for the modern student screens. */
function brand_student_head($title) {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $v = @filemtime(__DIR__ . '/assets/ubt-theme.css') ?: 1;
    return '<meta charset="UTF-8">' . "\n"
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">' . "\n"
        . '<title>' . $t . ' · ' . htmlspecialchars(brand_full_name(), ENT_QUOTES, 'UTF-8') . '</title>' . "\n"
        . '<meta name="description" content="' . be('tagline') . '">' . "\n"
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n"
        . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+KR:wght@700;900&family=Noto+Sans+Sinhala:wght@500;700&display=swap" rel="stylesheet">' . "\n"
        . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">' . "\n"
        . '<link rel="stylesheet" href="assets/ubt-theme.css?v=' . $v . '">' . "\n"
        . brand_head();
}

/** Brand logo + name block. */
function brand_mark($sub = null) {
    $sub = $sub === null ? brand('app_title') : $sub;
    return '<a href="exams.php" class="brand-mark"><img src="' . brand_img('logo') . '" alt="' . be('site_name') . ' logo">'
        . '<span class="bm-text"><span class="bm-name">' . be('site_name') . '</span><span class="bm-sub">' . htmlspecialchars($sub, ENT_QUOTES, 'UTF-8') . '</span></span></a>';
}

/** Small footer for the modern student screens. */
function brand_app_footer() {
    $html = '<footer class="app-footer">';
    $html .= '<div>&copy; ' . date('Y') . ' <strong>' . htmlspecialchars(brand_full_name(), ENT_QUOTES, 'UTF-8') . '</strong></div>';
    if (brand('footer_note') !== '') $html .= '<div>' . be('footer_note') . '</div>';
    if (brand('powered_by') !== '') {
        $by = brand('powered_url') !== '' ? '<a href="' . be('powered_url') . '" target="_blank" rel="noopener">' . be('powered_by') . '</a>' : be('powered_by');
        $html .= '<div>Technology by ' . $by . '</div>';
    }
    return $html . '</footer>';
}
