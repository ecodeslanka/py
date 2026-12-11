<?php
declare(strict_types=1);

namespace App\Core;

/** Secure upload handling: type sniffing, size limits, random names, storage outside the web root. */
final class Upload
{
    public static function store(array $file, int $tenantId, bool $local = false): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed (code ' . ($file['error'] ?? '?') . ').');
        }
        if ($file['size'] > config('upload_max_bytes')) {
            throw new \RuntimeException('File is too large. Maximum ' . (config('upload_max_bytes') / 1048576) . ' MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, config('upload_allowed_mime'), true)) {
            throw new \RuntimeException('File type not allowed. Use JPG, PNG, WEBP or PDF.');
        }

        // Plan storage limit
        $limitMb = (int)DB::value('SELECT p.max_storage_mb FROM tenants t JOIN subscription_plans p ON p.id = t.plan_id WHERE t.id = ?', [$tenantId]);
        if ($limitMb > 0) {
            $used = (int)DB::value('SELECT COALESCE(SUM(size_bytes),0) FROM customer_documents WHERE tenant_id = ?', [$tenantId]);
            if ($used + $file['size'] > $limitMb * 1048576) {
                throw new \RuntimeException('Storage limit of your plan has been reached.');
            }
        }

        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime];
        $dir = config('storage_path') . '/documents/' . $tenantId;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Storage not writable.');
        }
        $name = bin2hex(random_bytes(20)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            // Allows CLI tests where the file was not uploaded via HTTP
            if ((PHP_SAPI !== 'cli' && !$local) || !rename($file['tmp_name'], $dir . '/' . $name)) {
                throw new \RuntimeException('Could not save the uploaded file.');
            }
        }
        return [
            'original_name' => mb_substr(basename((string)$file['name']), 0, 255),
            'stored_name' => $name,
            'mime' => $mime,
            'size_bytes' => (int)$file['size'],
            // kept here, or moved to the private Cloudflare R2 bucket when that is switched on
            'storage' => \App\Services\CdnService::storeDocument($tenantId, $name, $mime),
        ];
    }

    /** Store file bytes received from the FINCORE Field app (base64 photos), with the same checks as an upload. */
    public static function storeData(string $bytes, string $name, int $tenantId): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'fca');
        file_put_contents($tmp, $bytes);
        try {
            return self::store(['error' => UPLOAD_ERR_OK, 'size' => strlen($bytes), 'tmp_name' => $tmp, 'name' => $name], $tenantId, true);
        } finally {
            @unlink($tmp);
        }
    }

    public static function path(int $tenantId, string $stored): string
    {
        if (!preg_match('/^[a-f0-9]{40}\.(jpg|png|webp|pdf)$/', $stored)) {
            throw new \RuntimeException('Invalid file reference.');
        }
        return config('storage_path') . '/documents/' . $tenantId . '/' . $stored;
    }
}
