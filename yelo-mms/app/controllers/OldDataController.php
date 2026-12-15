<?php
declare(strict_types=1);

/** Import of the old system's data (items, categories, customers, samples, orders, stock). Super Admin only. */
final class OldDataController
{
    public function __construct()
    {
        if (!Auth::isSuperAdmin()) {
            abort(403, 'Only the Super Admin can import old data.');
        }
    }

    public function index(): void
    {
        $src = $_SESSION['old_import'] ?? null;
        $preview = null;
        $error = null;
        if ($src) {
            try {
                $preview = $this->importer($src)->preview();
            } catch (Throwable $e) {
                $error = $e instanceof UserError ? $e->getMessage() : 'Could not read the old data: ' . $e->getMessage();
                unset($_SESSION['old_import']);
                $src = null;
            }
        }
        view('system/old_data', ['src' => $src, 'preview' => $preview, 'error' => $error, 'result' => $_SESSION['old_import_result'] ?? null, 'title' => 'Import old data']);
        unset($_SESSION['old_import_result']);
    }

    /** Step 1: connect to the old database, or load an uploaded .sql export. */
    public function check(): void
    {
        if (input('source') === 'file') {
            $f = $_FILES['sqlfile'] ?? null;
            if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
                throw new UserError('Choose the .sql file exported from the old database (phpMyAdmin → Export). Upload limit: ' . ini_get('upload_max_filesize') . '.');
            }
            if (!preg_match('/\.(sql|gz)$/i', (string)$f['name'])) throw new UserError('Upload a .sql (or .sql.gz) file.');
            $tables = OldImport::stageSqlFile($f['tmp_name']);
            $_SESSION['old_import'] = ['type' => 'file', 'name' => basename((string)$f['name']), 'tables' => count($tables)];
            audit('Loaded old system export ' . basename((string)$f['name']) . ' (' . count($tables) . ' tables)', 'system', null, [], 'system');
        } else {
            $c = ['host' => trim((string)input('host')) ?: 'localhost', 'port' => (int)input('port') ?: 3306, 'db' => trim((string)input('db')), 'user' => trim((string)input('user')), 'pass' => (string)($_POST['pass'] ?? '')];
            if ($c['db'] === '' || $c['user'] === '') throw new UserError('Enter the old database name and user.');
            $pdo = OldImport::connect($c);
            if (!(new OldImport($pdo))->has('items')) throw new UserError('Connected, but this database has no "items" table. Is it the old Yelo database?');
            // kept only in this login session, to run the import; cleared when it finishes
            $_SESSION['old_import'] = ['type' => 'db'] + $c;
        }
        redirect('old-data');
    }

    /** Step 2: import the ticked parts. */
    public function run(): void
    {
        $src = $_SESSION['old_import'] ?? null;
        if (!$src) throw new UserError('Connect to the old data first.');
        if (!password_verify((string)($_POST['password'] ?? ''), (string)DB::val('SELECT password FROM users WHERE id=?', [Auth::id()]))) {
            throw new UserError('Your password is not correct. Nothing was imported.');
        }
        $parts = array_values(array_intersect((array)($_POST['parts'] ?? []), array_keys(OldImport::PARTS)));
        if (!$parts) throw new UserError('Tick at least one part to import.');
        $wipe = !empty($_POST['wipe']);
        if ($wipe && strtoupper(trim((string)input('confirm'))) !== 'DELETE') throw new UserError('Type DELETE to confirm that the data in the new system may be deleted first.');
        $backup = Updater::databaseBackup('db_before_old_import_' . date('Ymd_His') . '.sql');
        try {
            $log = $this->importer($src)->run($parts, $wipe);
        } catch (Throwable $e) {
            app_log('error', 'Old import: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            throw new UserError('The import stopped: ' . $e->getMessage() . ' The database backup ' . $backup . ' was made before it started (System update → Backups).');
        }
        audit('Imported data from the old system: ' . implode(', ', $parts) . ($wipe ? ' (after deleting existing data)' : ''), 'system', null, ['log' => $log, 'backup' => $backup], 'system');
        $_SESSION['old_import_result'] = ['log' => $log, 'backup' => $backup];
        $this->forget();
        flash('success', 'Import finished. Check the result below.');
        redirect('old-data');
    }

    public function discard(): void
    {
        $this->forget();
        flash('success', 'The old data connection was closed.');
        redirect('old-data');
    }

    private function forget(): void
    {
        if (($_SESSION['old_import']['type'] ?? '') === 'file') OldImport::dropStage();
        unset($_SESSION['old_import']);
    }

    private function importer(array $src): OldImport
    {
        return $src['type'] === 'file' ? new OldImport(DB::pdo(), OldImport::STAGE) : new OldImport(OldImport::connect($src));
    }
}
