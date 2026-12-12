<?php
class MediaController
{
    public function show(string $id): void
    {
        $m = row('SELECT * FROM media_files WHERE id=?', [(int) $id]);
        if (!$m) abort(404);
        if (!$m['is_public']) {
            $okSig = isset($_GET['exp'], $_GET['sig']) && (int) $_GET['exp'] > time() && hash_equals(sign_value($m['id'] . '|' . (int) $_GET['exp']), (string) $_GET['sig']);
            $u = current_user();
            $okMember = $u && ($u['is_super_admin'] || val('SELECT id FROM tenant_users WHERE tenant_id=? AND user_id=? AND status="active"', [$m['tenant_id'], $u['id']]));
            if (!$okSig && !$okMember) abort(403);
        }
        $file = BASE_PATH . '/storage/uploads/' . $m['path'];
        if (!is_file($file)) abort(404);
        header('Content-Type: ' . $m['mime']);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: ' . ($m['is_public'] ? 'public, max-age=86400' : 'private, no-store'));
        $inline = str_starts_with($m['mime'], 'image/') || $m['mime'] === 'application/pdf';
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $m['original_name']) . '"');
        readfile($file);
        exit;
    }
}
