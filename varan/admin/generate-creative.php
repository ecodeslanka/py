<?php
require_once __DIR__ . '/../functions.php';
requireAdmin();
require_once __DIR__ . '/../includes/ad-creative.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$conn = db();
$stmt = $conn->prepare("SELECT * FROM ads WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$ad = $result ? $result->fetch_assoc() : null;

if (!$ad) {
    http_response_code(404);
    echo 'Ad not found.';
    exit;
}

$adNo = $ad['ad_no'] ?: formatAdNo($ad['id']);

$image = buildAdCreativeImage($ad, $adNo);

if (!$image) {
    http_response_code(500);
    echo 'Could not generate the creative image — the GD PHP extension is not enabled on this server. Please ask your hosting provider to enable "php-gd".';
    exit;
}

$filename = 'varan-' . preg_replace('/[^A-Za-z0-9\-]/', '', $adNo) . '.jpg';

header('Content-Type: image/jpeg');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Transfer-Encoding: binary');
header('Cache-Control: no-store, no-cache, must-revalidate');

imagejpeg($image, null, 92);
imagedestroy($image);
exit;
