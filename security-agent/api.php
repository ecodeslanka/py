<?php
/** For sites not written in PHP: POST the request details as JSON, get back allow or block. */
require __DIR__ . '/src/bootstrap.php';

header('Content-Type: application/json');
$reply = static function (int $status, array $body) {
    http_response_code($status);
    echo json_encode($body);
    exit;
};
try {
    $c = SecurityAgent\load_config();
    if (strlen($c['api_token']) < 32 || !hash_equals($c['api_token'], $_SERVER['HTTP_X_AGENT_TOKEN'] ?? '')) {
        $reply(401, ['error' => 'Bad or missing X-Agent-Token']);
    }
    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $reply(400, ['error' => 'JSON object expected']);
    }
    $agent = new SecurityAgent\Agent($c, new SecurityAgent\Db($c));
    $reply(200, $agent->inspect(SecurityAgent\Request::fromArray($data)));
} catch (InvalidArgumentException $e) {
    $reply(400, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('security-agent api: ' . $e->getMessage());
    $reply(500, ['error' => 'Agent error']);
}
