<?php
class HomeController
{
    public function index(): void
    {
        $plans = rows('SELECT * FROM plans WHERE is_active=1 AND is_public=1 ORDER BY display_order');
        $industries = rows('SELECT * FROM industries WHERE status="published" ORDER BY display_order');
        render('public/home', ['plans' => $plans, 'industries' => $industries, 'title' => 'Online booking for salons & photography studios'], 'public');
    }

    public function pricing(): void
    {
        $plans = rows('SELECT * FROM plans WHERE is_active=1 AND is_public=1 ORDER BY display_order');
        render('public/pricing', ['plans' => $plans, 'title' => 'Pricing'], 'public');
    }

    /** Web cron for hosts without CLI cron: /cron?key=CRON_KEY */
    public function cron(): void
    {
        $key = (string) config('app.cron_key', '');
        if (!$key || !hash_equals($key, (string) input('key', ''))) abort(403);
        define('WEB_CRON', true);
        header('Content-Type: text/plain');
        require BASE_PATH . '/cron/run.php';
        exit;
    }

    public function webhook(string $provider): void
    {
        // WhatsApp Cloud API verification handshake
        if (method() === 'GET' && isset($_GET['hub_challenge'])) {
            if (hash_equals((string) setting('wa_verify_token', ''), (string) ($_GET['hub_verify_token'] ?? ''))) { echo $_GET['hub_challenge']; exit; }
            abort(403);
        }
        $payload = file_get_contents('php://input') ?: jenc($_POST);
        if (strlen($payload) > 200000) abort(413);
        NotificationService::handleWebhook(preg_replace('/[^a-z0-9_]/', '', strtolower($provider)), $payload);
        json_out(['ok' => true]);
    }
}
