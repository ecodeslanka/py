<?php
declare(strict_types=1);

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'app'): void
    {
        $content = self::partial($template, $data);
        if ($layout === '') {
            echo $content;
            return;
        }
        $data['content'] = $content;
        echo self::partial('layouts/' . $layout, $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = APP_PATH . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string)ob_get_clean();
    }

    public static function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        $titles = [403 => 'Access denied', 404 => 'Not found', 419 => 'Session expired', 500 => 'Something went wrong', 503 => 'Maintenance'];
        $layout = Auth::user() && Tenant::shopId() ? 'app' : 'blank';
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            json_out(['error' => $message ?: ($titles[$code] ?? 'Error')], $code);
        }
        self::render('errors/error', [
            'title' => $titles[$code] ?? 'Error',
            'code' => $code,
            'message' => $message,
        ], $layout);
        exit;
    }
}
