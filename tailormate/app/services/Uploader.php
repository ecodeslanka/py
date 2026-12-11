<?php
declare(strict_types=1);

/** Safe image uploads: validated server-side, random names, stored outside the public assets. */
final class Uploader
{
    private const TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** @return string|null relative path inside storage/uploads, or null when no file was sent */
    public static function image(string $field, string $folder, int $maxBytes = 2097152): ?string
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new DomainException('File upload failed. Please try again.');
        }
        if ($f['size'] > $maxBytes) {
            throw new DomainException('Image is too large (max ' . round($maxBytes / 1048576, 1) . ' MB).');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            throw new DomainException('Only PNG, JPG, WEBP or GIF images are allowed.');
        }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || $info[0] < 16 || $info[1] < 16 || $info[0] > 6000 || $info[1] > 6000) {
            throw new DomainException('Invalid image dimensions.');
        }
        $folder = preg_replace('/[^a-z0-9_]/', '', strtolower($folder));
        $dir = STORAGE_PATH . '/uploads/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('Cannot create upload folder.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Cannot save uploaded file.');
        }
        return $folder . '/' . $name;
    }

    public static function delete(?string $path): void
    {
        if ($path && preg_match('#^[a-z0-9_]+/[a-f0-9]{32}\.(png|jpg|webp|gif)$#', $path)) {
            @unlink(STORAGE_PATH . '/uploads/' . $path);
        }
    }
}
