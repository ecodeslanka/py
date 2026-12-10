<?php
/** Account request form on the website (POST, JSON). Requests appear under Platform admin > Website > Requests. */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Services\SiteService;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$reply = static function (int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $reply(405, ['ok' => false, 'error' => 'method']);
}
// Only accept the form from this website (browsers send Origin with a cross-site POST).
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
    $reply(403, ['ok' => false, 'error' => 'origin']);
}
// Hidden field that people never fill in; robots usually do. Pretend it worked.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    $reply(200, ['ok' => true]);
}
try {
    [$ok, $err] = SiteService::saveRequest($_POST, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
} catch (\Throwable $e) {
    error_log('[site request] ' . $e->getMessage());
    $reply(500, ['ok' => false, 'error' => 'server']);
}
$reply($ok ? 200 : ($err === 'busy' ? 429 : 422), ['ok' => $ok, 'error' => $err]);
