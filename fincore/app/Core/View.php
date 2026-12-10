<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Render a view inside the main layout (or the auth layout). */
    public static function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $content = self::partial($view, $data);
        if ($layout === '') {
            echo $content;
            return;
        }
        $data['content'] = $content;
        echo self::partial($layout, $data);
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = FC_APP . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string)ob_get_clean();
    }
}
