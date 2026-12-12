<?php
/** Super Admin → System update: upload a ZIP to update the application, backups, migrations and rollback. */
class SystemController
{
    private function guard(): array
    {
        $u = require_super('system');
        if (($u['platform_role'] ?? 'super_admin') !== 'super_admin' && $u['platform_role']) abort(403, 'Only the platform owner can update the system.');
        return $u;
    }

    public function index(): void
    {
        $this->guard();
        UpdateService::ensureTables();
        $pending = [];
        $done = array_column(rows('SELECT migration FROM schema_migrations'), 'migration');
        foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $f) if (!in_array(basename($f), $done, true)) $pending[] = basename($f);
        render('admin/system', ['title' => 'System update', 'version' => UpdateService::currentVersion(), 'checks' => UpdateService::checks(),
            'updates' => rows('SELECT su.*, u.name user_name FROM system_updates su LEFT JOIN users u ON u.id=su.user_id ORDER BY su.id DESC LIMIT 30'),
            'backups' => UpdateService::backups(), 'pending' => $pending, 'preview' => $_SESSION['update_preview'] ?? null,
            'php' => PHP_VERSION, 'db' => (string) val('SELECT VERSION()')], 'admin');
    }

    /** Step 1: upload + inspect (nothing is changed yet). Step 2 (confirm) installs it. */
    public function upload(): void
    {
        $this->guard();
        $f = $_FILES['package'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $err = [UPLOAD_ERR_INI_SIZE => 'The file is larger than the server upload limit (upload_max_filesize).', UPLOAD_ERR_FORM_SIZE => 'The file is too large.', UPLOAD_ERR_NO_FILE => 'Choose a .zip file to upload.'];
            flash('error', $err[$f['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'Upload failed.'); redirect('/admin/system');
        }
        if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'zip') { flash('error', 'Only .zip packages are accepted.'); redirect('/admin/system'); }
        $dir = BASE_PATH . '/storage/updates'; if (!is_dir($dir)) mkdir($dir, 0750, true);
        foreach (glob($dir . '/upload-*.zip') ?: [] as $old) if (filemtime($old) < time() - 86400) @unlink($old);
        $dest = $dir . '/upload-' . token(16) . '.zip';
        if (!move_uploaded_file($f['tmp_name'], $dest)) { flash('error', 'Could not store the uploaded file.'); redirect('/admin/system'); }
        try {
            $info = UpdateService::inspect($dest);
        } catch (DomainException $e) { @unlink($dest); flash('error', $e->getMessage()); redirect('/admin/system'); }
        $_SESSION['update_preview'] = ['file' => basename($dest), 'name' => mb_substr((string) $f['name'], 0, 190), 'version' => $info['version'], 'count' => $info['count'],
            'skipped' => $info['skipped'], 'notes' => $info['notes'], 'pending' => $info['pending_migrations'], 'sha256' => $info['sha256'], 'min_version' => $info['min_version'],
            'downgrade' => version_compare($info['version'], UpdateService::currentVersion(), '<')];
        audit('system.update_uploaded', 'system', null, ['version' => $info['version'], 'sha256' => $info['sha256']]);
        redirect('/admin/system');
    }

    public function install(): void
    {
        $this->guard();
        $p = $_SESSION['update_preview'] ?? null;
        $file = $p ? BASE_PATH . '/storage/updates/' . basename($p['file']) : null;
        if (!$p || !is_file($file) || input('sha256') !== $p['sha256']) { unset($_SESSION['update_preview']); flash('error', 'Upload the package again.'); redirect('/admin/system'); }
        unset($_SESSION['update_preview']);
        $svc = new UpdateService();
        try {
            $id = $svc->apply($file, $p['name'], checkbox('allow_downgrade') === 1);
            flash('success', 'Updated to version ' . $p['version'] . '. Backups were saved (update #' . $id . ').');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        @unlink($file);
        redirect('/admin/system');
    }

    public function cancel(): void
    {
        $this->guard();
        if (!empty($_SESSION['update_preview']['file'])) @unlink(BASE_PATH . '/storage/updates/' . basename($_SESSION['update_preview']['file']));
        unset($_SESSION['update_preview']);
        redirect('/admin/system');
    }

    public function migrate(): void
    {
        $this->guard();
        try { $ran = (new UpdateService())->runMigrations(); flash('success', $ran ? 'Applied: ' . implode(', ', $ran) : 'No pending migrations.'); audit('system.migrated', 'system', null, ['ran' => $ran]); }
        catch (Throwable $e) { flash('error', $e->getMessage()); }
        redirect('/admin/system');
    }

    public function rollback(string $id): void
    {
        $this->guard();
        if (input('confirm') !== 'ROLLBACK') { flash('error', 'Type ROLLBACK to confirm.'); redirect('/admin/system'); }
        try { (new UpdateService())->rollback((int) $id, checkbox('with_db') === 1); flash('success', 'Rolled back update #' . (int) $id . '.'); }
        catch (Throwable $e) { flash('error', 'Rollback failed: ' . $e->getMessage()); }
        redirect('/admin/system');
    }

    public function download(string $name): void
    {
        $this->guard();
        $name = basename($name);
        $f = UpdateService::backupDir() . '/' . $name;
        if (!preg_match('/^(code|db)-[0-9A-Za-z-]+\.(zip|sql\.gz)$/', $name) || !is_file($f)) abort(404);
        audit('system.backup_downloaded', 'system', null, ['file' => $name]);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($f));
        readfile($f);
        exit;
    }

    public function deleteBackup(string $name): void
    {
        $this->guard();
        $name = basename($name);
        if (preg_match('/^(code|db)-[0-9A-Za-z-]+\.(zip|sql\.gz)$/', $name) && is_file(UpdateService::backupDir() . '/' . $name)) { @unlink(UpdateService::backupDir() . '/' . $name); audit('system.backup_deleted', 'system', null, ['file' => $name]); flash('success', 'Backup deleted.'); }
        redirect('/admin/system');
    }
}
