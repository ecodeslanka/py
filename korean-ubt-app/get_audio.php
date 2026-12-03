<?php
/**
 * get_audio.php (FIXED VERSION for Hostinger BUSINESS/SHARED HOSTING - LiteSpeed)
 * For the KVM VPS + Apache version, see get_audio_fixed_vps_apache.php instead.
 *
 * WHY THIS CHANGED:
 * The original version read the audio file byte-by-byte inside PHP
 * (readfile / fread + flush). That means the PHP worker that handles
 * the request stays BUSY for the entire duration the student is
 * listening to / downloading the audio file. On shared hosting the
 * number of PHP workers available to your account is small and fixed.
 * When many students play audio around the same time, all workers get
 * tied up streaming audio, and there are none left to handle other
 * students' logins, quiz submissions, or their own audio requests —
 * which is what shows up as "audio error" / timeouts / failed logins.
 *
 * THE FIX:
 * PHP still does the security check (valid ID, file exists, inside the
 * allowed folder) but does NOT stream the file itself anymore. Instead
 * it hands the job to LiteSpeed via the X-LiteSpeed-Location header.
 * LiteSpeed then serves the actual bytes directly and efficiently, and
 * the PHP worker is freed up again in milliseconds, so it's ready for
 * the next request instantly. This works on shared hosting with NO
 * server config changes and NO root access needed, because LiteSpeed
 * (which Hostinger Business Hosting runs on) already understands this
 * header out of the box.
 *
 * Also removed: ob_gzhandler on audio output — audio files (mp3/wav)
 * are already compressed formats, so gzip wastes CPU for no benefit.
 */

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Get audio file path
$audio_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'question'; // question or option

if (!$audio_id) {
    http_response_code(400);
    exit('Invalid audio ID');
}

// Database connection
require_once 'config.php';
$conn = getDBConnection();

// Get audio file path based on type
if ($type === 'option') {
    $sql = "SELECT audio_path FROM options WHERE id = ?";
} else {
    $sql = "SELECT audio_path FROM questions WHERE id = ?";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $audio_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row || !$row['audio_path']) {
    $stmt->close();
    $conn->close();
    http_response_code(404);
    exit('Audio not found');
}

$audio_file = $row['audio_path'];
$stmt->close();
$conn->close();

// Security: Ensure file is within allowed directory
// NOTE: audio_path in the DB is stored like:
//   uploads/quiz_109/options/opt_audio_....mp3
// i.e. relative to the app root, in a PER-QUIZ subfolder - not inside
// a fixed "uploads/audio/" folder. So we:
//  1) resolve it relative to THIS script's folder explicitly (don't
//     rely on realpath() guessing the working directory), and
//  2) only check that it stays inside the general "uploads/" folder
//     (blocks path traversal like ../../etc/passwd) rather than a
//     specific subfolder that doesn't actually exist.
$allowed_dir = realpath(__DIR__ . '/uploads/');
$file_path = realpath(__DIR__ . '/' . ltrim($audio_file, '/'));

if (!$file_path || !$allowed_dir || strpos($file_path, $allowed_dir) !== 0) {
    http_response_code(403);
    exit('Access denied');
}

if (!file_exists($file_path)) {
    http_response_code(404);
    exit('File not found');
}

// Get file info for caching headers
$file_size = filesize($file_path);
$file_time = filemtime($file_path);
$etag = md5($file_path . $file_time . $file_size);

// Set caching headers (7 days) - unchanged, still valuable
header('Cache-Control: public, max-age=604800, immutable');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 604800) . ' GMT');
header('ETag: "' . $etag . '"');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $file_time) . ' GMT');

// Check if client has cached version (still handled by PHP - cheap, no file read)
if (
    (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === '"' . $etag . '"') ||
    (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $file_time)
) {
    http_response_code(304);
    exit();
}

// Determine MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file_path);
finfo_close($finfo);

// ---- HAND OFF TO LITESPEED (this is the key change) ----
// LiteSpeed will now serve the actual bytes (including Range requests
// for seeking/mobile playback) directly, without holding a PHP worker.
header('Content-Type: ' . $mime_type);
header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
header('X-LiteSpeed-Location: ' . $file_path);
exit();