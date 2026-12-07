<?php
/**
 * includes/lang.php
 * English / Tamil (தமிழ்) language switching.
 *
 * - Visitors switch with ?lang=en or ?lang=ta (the EN | தமிழ் toggle in
 *   the header does this). The choice is remembered in the session and a
 *   1-year cookie.
 * - t('English text') returns the Tamil translation from lang/ta.php when
 *   Tamil is active, otherwise the English text unchanged. Missing
 *   translations safely fall back to English.
 * - Placeholders: t('Welcome, {name}!', ['name' => $n])
 * - Database values (Bride, Divorced, Engineer…) are always STORED in
 *   English; only their on-screen label is translated with t().
 */

function supportedLangs() {
    return ['en' => 'English', 'ta' => 'தமிழ்'];
}

function currentLang() {
    static $lang = null;
    if ($lang !== null) return $lang;

    $supported = supportedLangs();
    if (isset($_GET['lang']) && isset($supported[$_GET['lang']])) {
        $lang = $_GET['lang'];
        $_SESSION['lang'] = $lang;
        if (!headers_sent()) {
            setcookie('varan_lang', $lang, [
                'expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax',
            ]);
        }
        return $lang;
    }
    if (!empty($_SESSION['lang']) && isset($supported[$_SESSION['lang']])) {
        return $lang = $_SESSION['lang'];
    }
    if (!empty($_COOKIE['varan_lang']) && isset($supported[$_COOKIE['varan_lang']])) {
        return $lang = $_SESSION['lang'] = $_COOKIE['varan_lang'];
    }
    return $lang = 'en';
}

function isTamil() {
    return currentLang() === 'ta';
}

function langDictionary() {
    static $dict = null;
    if ($dict !== null) return $dict;
    $dict = [];
    if (isTamil()) {
        $file = __DIR__ . '/../lang/ta.php';
        if (is_file($file)) {
            $loaded = include $file;
            if (is_array($loaded)) $dict = $loaded;
        }
    }
    return $dict;
}

/** Translate a UI string. Output is NOT escaped — wrap in sanitize() where needed. */
function t($text, array $vars = []) {
    $dict = langDictionary();
    $out = $dict[$text] ?? $text;
    foreach ($vars as $k => $v) {
        $out = str_replace('{' . $k . '}', (string)$v, $out);
    }
    return $out;
}

/** Translate + HTML-escape in one go (most common use in templates). */
function te($text, array $vars = []) {
    return htmlspecialchars(t($text, $vars), ENT_QUOTES, 'UTF-8');
}

/** Current URL with ?lang= swapped, for the language toggle links. */
function langSwitchUrl($lang) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) parse_str($parts['query'], $query);
    $query['lang'] = $lang;
    return $path . '?' . http_build_query($query);
}

// Resolve the language early (sets the cookie before any output).
currentLang();
