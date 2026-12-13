<?php
declare(strict_types=1);

/** System update from ZIP, database backups and system info. Super Admin only. */
final class SystemController
{
    public function __construct()
    {
        if (!Auth::isSuperAdmin()) {
            abort(403, 'Only the Super Admin can update the system.');
        }
    }

    public function index(): void
    {
        $history = DB::all('SELECT h.*, u.name user FROM update_history h LEFT JOIN users u ON u.id=h.applied_by ORDER BY h.id DESC LIMIT 30');
        $pending = [];
        foreach (glob(Updater::updatesDir() . '/*.zip') ?: [] as $f) {
            $pending[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($pending, fn($a, $b) => $b['time'] <=> $a['time']);
        $info = [
            'version' => app_version(),
            'php' => PHP_VERSION,
            'mysql' => (string)DB::val('SELECT VERSION()'),
            'zip' => class_exists('ZipArchive'),
            'writable' => [
                'App folder' => is_writable(BASE_PATH . '/app'),
                'storage/updates' => is_writable(Updater::updatesDir()),
                'storage/backups' => is_writable(Updater::backupsDir()),
            ],
            'upload_max' => ini_get('upload_max_filesize'),
            'migrations' => (int)DB::val('SELECT COUNT(*) FROM schema_migrations'),
            'pending_migrations' => count(Migrator::pending()),
            'config' => basename(dirname((string)config('_file'))) === 'config' ? 'config/config.php (inside the web folder)' : 'outside the web folder ✓',
        ];
        view('system/index', ['history' => $history, 'pending' => $pending, 'backups' => Updater::backups(), 'info' => $info, 'title' => 'System update']);
    }

    public function upload(): void
    {
        $name = Updater::storeUpload($_FILES['package'] ?? []);
        audit('Uploaded update package ' . $name, 'system', null, [], 'system');
        redirect('system/review', ['f' => $name]);
    }

    public function review(): void
    {
        $name = basename((string)input('f'));
        try {
            $p = Updater::inspect($name);
        } catch (UserError $e) {
            @unlink(Updater::updatesDir() . '/' . $name);
            flash('error', $e->getMessage() . ' The file was removed.');
            redirect('system');
        }
        view('system/review', ['p' => $p, 'title' => 'Review update']);
    }

    public function apply(): void
    {
        $name = basename((string)input('f'));
        if (!password_verify((string)($_POST['password'] ?? ''), (string)DB::val('SELECT password FROM users WHERE id=?', [Auth::id()]))) {
            flash('error', 'Your password is not correct. The update was not applied.');
            redirect('system/review', ['f' => $name]);
        }
        $id = Updater::apply($name, isset($_POST['db_backup']));
        @unlink(Updater::updatesDir() . '/' . $name);
        $h = DB::row('SELECT * FROM update_history WHERE id=?', [$id]);
        flash('success', 'Updated to version ' . $h['version_to'] . '. ' . $h['files_count'] . ' file(s) changed' . ($h['migrations_run'] ? ', database changes: ' . $h['migrations_run'] : '') . '.');
        redirect('system');
    }

    public function discard(): void
    {
        if (!is_post()) abort(404);
        $name = basename((string)input('f'));
        @unlink(Updater::updatesDir() . '/' . $name);
        flash('success', 'Package removed.');
        redirect('system');
    }

    public function rollback(): void
    {
        if (!password_verify((string)($_POST['password'] ?? ''), (string)DB::val('SELECT password FROM users WHERE id=?', [Auth::id()]))) {
            throw new UserError('Your password is not correct. Nothing was rolled back.');
        }
        Updater::rollback(input_int('id'));
        flash('success', 'Files restored from the backup taken before that update. Database changes are not undone automatically; restore the matching database backup if needed.');
        redirect('system');
    }

    public function migrate(): void
    {
        if (!is_post()) abort(404);
        $ran = Migrator::run();
        audit('Ran database migrations', 'system', null, ['migrations' => $ran], 'system');
        flash('success', $ran ? 'Ran: ' . implode(', ', $ran) : 'Database is already up to date.');
        redirect('system');
    }

    public function backup(): void
    {
        $name = Updater::databaseBackup();
        audit('Created database backup ' . $name, 'system', null, [], 'system');
        flash('success', "Database backup $name created.");
        redirect('system');
    }

    public function download(): void
    {
        $name = basename((string)input('f'));
        $path = Updater::backupsDir() . '/' . $name;
        if (!preg_match('/^[A-Za-z0-9_.-]+\.(sql|zip)$/', $name) || !is_file($path)) {
            abort(404);
        }
        audit('Downloaded backup ' . $name, 'system', null, [], 'system');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function deleteBackup(): void
    {
        $name = basename((string)input('f'));
        $path = Updater::backupsDir() . '/' . $name;
        if (is_file($path)) {
            unlink($path);
            audit('Deleted backup ' . $name, 'system', null, [], 'system');
        }
        flash('success', 'Backup deleted.');
        redirect('system');
    }
}
