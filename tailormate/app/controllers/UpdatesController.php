<?php
declare(strict_types=1);

/** Superadmin: upload a zip update package, preview it, install it, roll back. */
final class UpdatesController extends Controller
{
    protected bool $needsShop = false;

    public function __construct()
    {
        if (Auth::user() && !Auth::isSuperadmin()) {
            View::abort(403, 'Superadmin access only.');
        }
    }

    public function index(): void
    {
        $pending = $this->pending();
        $preview = null;
        if ($pending) {
            try {
                $preview = Updater::inspect($pending['path']);
            } catch (DomainException $e) {
                $this->discard();
                flash('error', $e->getMessage());
            }
        }
        $history = DB::all('SELECT u.*, us.name AS by_name FROM system_updates u LEFT JOIN users us ON us.id = u.applied_by ORDER BY u.id DESC LIMIT 30');
        $this->render('updates/index', [
            'title' => 'System Updates',
            'current' => Updater::currentVersion(),
            'pending' => $pending,
            'preview' => $preview,
            'history' => $history,
            'latestId' => (int)DB::value('SELECT MAX(id) FROM system_updates WHERE status = "installed"'),
            'maxUpload' => ini_get('upload_max_filesize'),
            'zipOk' => class_exists('ZipArchive'),
        ]);
    }

    public function upload(): void
    {
        $this->requirePost();
        if (!class_exists('ZipArchive')) {
            throw new DomainException('The PHP zip extension is not enabled on this server.');
        }
        $f = $_FILES['package'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
            throw new DomainException($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE
                ? 'The file is larger than the server upload limit (' . ini_get('upload_max_filesize') . ').'
                : 'Choose an update .zip file to upload.');
        }
        if (strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) !== 'zip' || !is_uploaded_file($f['tmp_name'])) {
            throw new DomainException('Only .zip update packages are accepted.');
        }
        $this->discard();
        $path = Updater::workDir() . '/pending-' . bin2hex(random_bytes(8)) . '.zip';
        if (!move_uploaded_file($f['tmp_name'], $path)) {
            throw new DomainException('Could not save the uploaded file. Check that storage/updates is writable.');
        }
        try {
            Updater::inspect($path);
        } catch (DomainException $e) {
            @unlink($path);
            throw $e;
        }
        $_SESSION['update_pending'] = ['path' => $path, 'name' => preg_replace('/[^A-Za-z0-9_. -]/', '', basename((string)$f['name'])), 'uploaded_at' => now()];
        flash('info', 'Package uploaded. Review the details below, then click Install update.');
        redirect(url('updates'));
    }

    public function install(): void
    {
        $this->requirePost();
        $pending = $this->pending();
        if (!$pending) {
            throw new DomainException('No uploaded package to install. Upload the zip first.');
        }
        try {
            $log = Updater::install($pending['path'], $pending['name'], input('backup_db') === '1');
        } finally {
            $this->discard();
        }
        $_SESSION['update_log'] = $log;
        flash('success', 'Update installed. TailorMate is now on version ' . Updater::currentVersion() . '.');
        redirect(url('updates'));
    }

    public function cancel(): void
    {
        $this->requirePost();
        $this->discard();
        flash('info', 'Uploaded package removed.');
        redirect(url('updates'));
    }

    public function rollback(): void
    {
        $this->requirePost();
        Updater::rollback(input_int('id'));
        flash('success', 'Application files restored to version ' . Updater::currentVersion() . '. Database changes are not reverted; restore the pre-update database backup if needed.');
        redirect(url('updates'));
    }

    public function log(): void
    {
        $u = DB::one('SELECT * FROM system_updates WHERE id = ?', [input_int('id')]);
        if (!$u) {
            View::abort(404);
        }
        $this->render('updates/log', ['title' => 'Update log', 'u' => $u]);
    }

    private function pending(): ?array
    {
        $p = $_SESSION['update_pending'] ?? null;
        if (!$p || !is_file($p['path'] ?? '') || dirname($p['path']) !== Updater::workDir()) {
            unset($_SESSION['update_pending']);
            return null;
        }
        return $p;
    }

    private function discard(): void
    {
        $p = $_SESSION['update_pending'] ?? null;
        if ($p && is_file($p['path'] ?? '') && dirname($p['path']) === Updater::workDir()) {
            @unlink($p['path']);
        }
        unset($_SESSION['update_pending']);
    }
}
