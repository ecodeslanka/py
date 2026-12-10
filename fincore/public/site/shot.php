<?php
/** Serves screenshots the platform admin uploaded for the website (kept in storage/site, outside the web folder). */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

$path = \App\Services\SiteService::uploadedPath((string)($_GET['f'] ?? ''));
if ($path === null) {
    http_response_code(404);
    exit;
}
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($path, PATHINFO_EXTENSION)];
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=604800');
readfile($path);
