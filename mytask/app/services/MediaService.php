<?php
/** File uploads stored outside the web root, served through MediaController with tenant checks or signed URLs. */
class MediaService
{
    private const MIMES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf'];

    /**
     * @param array $file one entry of $_FILES
     * @return int|null media id, null if no file was uploaded
     */
    public static function upload(array $file, ?int $tenantId, string $ownerType, ?int $ownerId, bool $public, bool $imagesOnly = false, ?int $maxMb = null): ?int
    {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) throw new DomainException('Upload failed (error ' . $file['error'] . ').');
        $maxMb = $maxMb ?? (int) config('uploads.max_mb', 8);
        if ($file['size'] > $maxMb * 1048576) throw new DomainException("File is too large (max {$maxMb} MB).");
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = $imagesOnly ? ['jpg', 'jpeg', 'png', 'webp', 'gif'] : config('uploads.allowed', array_keys(self::MIMES));
        if (!in_array($ext, $allowed, true) || !isset(self::MIMES[$ext])) throw new DomainException('This file type is not allowed.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime !== self::MIMES[$ext] && !($ext === 'jpg' && $mime === 'image/jpeg')) throw new DomainException('The file content does not match its extension.');
        if ($tenantId) {
            $t = ['id' => $tenantId];
            $limit = EntitlementService::limit($t, 'storage_mb');
            if ($limit !== null && EntitlementService::usage($t, 'storage_mb') + $file['size'] / 1048576 > $limit) throw new DomainException('Storage quota reached for this plan.');
        }
        $rel = ($tenantId ?: 'platform') . '/' . gmdate('Y/m') . '/' . token(16) . '.' . $ext;
        $abs = BASE_PATH . '/storage/uploads/' . $rel;
        if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0775, true);
        $moved = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], $abs) : rename($file['tmp_name'], $abs);
        if (!$moved) throw new DomainException('Could not store the file.');
        return insert('media_files', ['tenant_id' => $tenantId, 'path' => $rel, 'original_name' => substr(basename($file['name']), 0, 255), 'mime' => $mime,
            'size_bytes' => (int) $file['size'], 'is_public' => $public ? 1 : 0, 'owner_type' => $ownerType, 'owner_id' => $ownerId,
            'uploaded_by' => current_user()['id'] ?? null]);
    }

    /** Normalise multi-file $_FILES input into a list. */
    public static function files(string $field): array
    {
        if (empty($_FILES[$field])) return [];
        $f = $_FILES[$field];
        if (!is_array($f['name'])) return [$f];
        $out = [];
        foreach ($f['name'] as $i => $n) $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        return $out;
    }

    public static function url(?int $id): ?string { return $id ? url('/media/' . $id) : null; }

    /** Expiring signed URL for private files. */
    public static function signedUrl(int $id, int $ttl = 3600): string
    {
        $exp = time() + $ttl;
        return url('/media/' . $id . '?exp=' . $exp . '&sig=' . sign_value($id . '|' . $exp));
    }

    public static function delete(int $id, int $tenantId): void
    {
        $m = row('SELECT * FROM media_files WHERE id=? AND tenant_id=?', [$id, $tenantId]);
        if (!$m) return;
        @unlink(BASE_PATH . '/storage/uploads/' . $m['path']);
        q('DELETE FROM media_files WHERE id=?', [$id]);
    }
}
