<?php
declare(strict_types=1);

/** Serves uploaded images from storage/uploads (outside the public asset folder). */
final class FileController extends Controller
{
    protected array $public = ['show'];
    protected bool $needsShop = false;

    public function show(): void
    {
        $f = (string)($_GET['f'] ?? '');
        if (!preg_match('#^(logos|slides|clients)/[a-f0-9]{32}\.(png|jpg|webp|gif)$#', $f, $m)) {
            View::abort(404);
        }
        $path = STORAGE_PATH . '/uploads/' . $f;
        if (!is_file($path)) {
            View::abort(404);
        }
        $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'];
        header('Content-Type: ' . $types[$m[2]]);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=604800');
        readfile($path);
        exit;
    }
}
