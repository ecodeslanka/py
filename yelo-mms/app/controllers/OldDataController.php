<?php
declare(strict_types=1);

/**
 * Import of the old system's data (items, categories, customers, samples, orders, stock). Super Admin only.
 * Long work (reading an export, importing, restoring a backup) runs as a job in short steps that the
 * page calls one after another, so the web server never times out.
 */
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
        $job = $_SESSION['old_job'] ?? null;
        $src = $_SESSION['old_import'] ?? null;
        $preview = null;
        $error = null;
        if ($src && !$job) {
            try {
                $preview = $this->importer($src)->preview();
            } catch (Throwable $e) {
                $error = $e instanceof UserError ? $e->getMessage() : 'Could not read the old data: ' . $e->getMessage();
                unset($_SESSION['old_import']);
                $src = null;
            }
        }
        $runs = DB::all('SELECT r.*, u.name user, (SELECT COUNT(*) FROM old_import_rows x WHERE x.run_id=r.id) rows_added
            FROM old_import_runs r LEFT JOIN users u ON u.id=r.started_by ORDER BY r.id DESC LIMIT 20');
        view('system/old_data', ['src' => $src, 'preview' => $preview, 'error' => $error, 'job' => $job, 'progress' => $job ? OldImport::progress($job) : null,
            'result' => $_SESSION['old_import_result'] ?? null, 'runs' => $runs, 'serverFiles' => OldImport::serverFiles(),
            'fmRefs' => $job ? [] : OldImport::fmRefNames(), 'title' => 'Import old data']);
        unset($_SESSION['old_import_result']);
    }

    /** Step 1: connect to the old database, or get an export file ready to be read. */
    public function check(): void
    {
        $this->noJob();
        $source = input('source');
        if ($source === 'file' || $source === 'server') {
            if ($source === 'file') {
                $f = $_FILES['sqlfile'] ?? null;
                if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
                    throw new UserError('Choose the .sql file exported from the old database (phpMyAdmin → Export). Upload limit: ' . ini_get('upload_max_filesize') . '. For a bigger file use the File Manager (see below).');
                }
                $name = basename((string)$f['name']);
                if (!preg_match('/\.(sql|gz)$/i', $name)) throw new UserError('Upload a .sql (or .sql.gz) file.');
                $job = OldImport::stageJob($f['tmp_name'], $name, true);
            } else {
                $name = basename((string)input('file'));
                $path = OldImport::importDir() . '/' . $name;
                if ($name === '' || !preg_match('/\.(sql|gz)$/i', $name) || !is_file($path)) throw new UserError('Choose one of the files in storage/import.');
                $job = OldImport::stageJob($path, $name, false);
            }
            unset($_SESSION['old_import']);
            $_SESSION['old_job'] = $job;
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

    /** Step 2: check the choices and start the import job. */
    public function start(): void
    {
        $this->noJob();
        $src = $_SESSION['old_import'] ?? null;
        if (!$src) throw new UserError('Connect to the old data first.');
        $this->checkPassword();
        $parts = array_values(array_intersect((array)($_POST['parts'] ?? []), array_keys(OldImport::PARTS)));
        if (!$parts) throw new UserError('Tick at least one part to import.');
        $wipe = !empty($_POST['wipe']);
        if ($wipe && strtoupper(trim((string)input('confirm'))) !== 'DELETE') throw new UserError('Type DELETE to confirm that the data in the new system may be deleted first.');
        $_SESSION['old_job'] = OldImport::newJob($parts, $wipe, $this->sourceName($src));
        audit('Started import from the old system: ' . implode(', ', $parts) . ($wipe ? ' (after deleting existing data)' : ''), 'old_import_runs', $_SESSION['old_job']['run_id'], [], 'system');
        redirect('old-data');
    }

    /** One step of the running job (called again and again by the page). */
    public function step(): void
    {
        $job = $_SESSION['old_job'] ?? null;
        if (!$job) json_out(['ok' => true, 'done' => true]);
        $until = microtime(true) + OldImport::BUDGET;
        $logFrom = count($job['log']);
        try {
            if ($job['kind'] === 'stage') {
                $done = OldImport::stageStep($job, $until);
            } elseif ($job['kind'] === 'restore') {
                $done = OldImport::restoreStep($job, $until);
            } else {
                $src = $_SESSION['old_import'] ?? null;
                if (!$src) throw new UserError('The connection to the old data was lost. Stop and connect again.');
                if ($src['type'] === 'file' && empty($job['indexed'])) {
                    OldImport::indexStage(); // exports read by 2.0.6 have no indexes yet
                    $job['indexed'] = true;
                }
                $done = $this->importer($src)->importStep($job, $until);
            }
        } catch (Throwable $e) {
            $_SESSION['old_job'] = $job; // keep what was finished: "Try again" goes on from here
            app_log('error', 'Old data ' . $job['kind'] . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            json_out(['ok' => false, 'message' => ($e instanceof UserError ? '' : 'The step stopped: ') . $e->getMessage(), 'log' => array_slice($job['log'], $logFrom)]);
        }
        $_SESSION['old_job'] = $job;
        if ($done) {
            $this->finish($job);
        }
        [$pct, $text] = OldImport::progress($job);
        json_out(['ok' => true, 'done' => $done, 'pct' => $done ? 100 : $pct, 'text' => $done ? 'Finished' : $text, 'log' => array_slice($job['log'], $logFrom)]);
    }

    private function finish(array $job): void
    {
        unset($_SESSION['old_job']);
        if ($job['kind'] === 'stage') {
            if ($job['own']) @unlink($job['file']);
            $_SESSION['old_import'] = ['type' => 'file', 'name' => $job['name'], 'tables' => count($job['tables'])];
            audit('Loaded old system export ' . $job['name'] . ' (' . count($job['tables']) . ' tables)', 'system', null, [], 'system');
            flash('success', 'The export was read. Check the counts and choose what to import.');
        } elseif ($job['kind'] === 'restore') {
            audit('Restored the data from backup ' . $job['name'] . ' (before old import #' . $job['run_id'] . ')', 'old_import_runs', $job['run_id'], [], 'system');
            flash('success', 'The data was put back as it was before the import (backup ' . $job['name'] . ').');
        } else {
            OldImport::finishRun($job, 'done');
            audit('Imported data from the old system (run #' . $job['run_id'] . ')', 'old_import_runs', $job['run_id'], ['log' => $job['log']], 'system');
            $_SESSION['old_import_result'] = ['log' => $job['log'], 'backup' => $job['backup'], 'run_id' => $job['run_id']];
            $this->forget();
            flash('success', 'Import finished. Check the result below.');
        }
    }

    /** Stops the running job (an import stopped part way can still be undone). */
    public function cancel(): void
    {
        $job = $_SESSION['old_job'] ?? null;
        if ($job) {
            if ($job['kind'] === 'restore') throw new UserError('A restore cannot be stopped half way. Let it finish (press "Try again" if it stopped).');
            unset($_SESSION['old_job']);
            if ($job['kind'] === 'stage') {
                if ($job['own']) @unlink($job['file']);
                OldImport::dropStage();
            } else {
                $job['log'][] = 'Stopped by the user.';
                OldImport::finishRun($job, 'stopped');
                $this->forget();
            }
        }
        flash('success', 'Stopped.');
        redirect('old-data');
    }

    /** Removes the rows an import added. */
    public function undo(): void
    {
        $this->noJob();
        $this->checkPassword();
        $id = (int)input('id');
        $log = OldImport::undo($id);
        audit('Undid old system import #' . $id, 'old_import_runs', $id, ['log' => $log], 'system');
        $_SESSION['old_import_result'] = ['log' => $log, 'title' => "Import #$id was undone"];
        flash('success', "Import #$id was undone.");
        redirect('old-data');
    }

    /** Puts back the data tables from the backup made before an import (in steps). */
    public function restore(): void
    {
        $this->noJob();
        $this->checkPassword();
        if (strtoupper(trim((string)input('confirm'))) !== 'RESTORE') throw new UserError('Type RESTORE to confirm.');
        $_SESSION['old_job'] = OldImport::restoreJob((int)input('id'));
        redirect('old-data');
    }

    /** Changes item reference names still in FM letters to Unicode Sinhala. */
    public function fixRefNames(): void
    {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        if (!$ids) throw new UserError('Tick the items to change.');
        $n = 0;
        foreach (OldImport::fmRefNames() as $r) {
            if (in_array($r['id'], $ids, true)) {
                DB::run('UPDATE items SET ref_name=?, updated_at=? WHERE id=?', [$r['new'], now(), $r['id']]);
                $n++;
            }
        }
        audit("Changed $n item reference name(s) from FM letters to Unicode Sinhala", 'items', null, [], 'system');
        flash('success', "$n reference name(s) changed to Sinhala.");
        redirect('old-data');
    }

    public function discard(): void
    {
        $this->forget();
        flash('success', 'The old data connection was closed.');
        redirect('old-data');
    }

    private function noJob(): void
    {
        if (!empty($_SESSION['old_job'])) throw new UserError('A job is still running. Let it finish or stop it first.');
    }

    private function checkPassword(): void
    {
        if (!password_verify((string)($_POST['password'] ?? ''), (string)DB::val('SELECT password FROM users WHERE id=?', [Auth::id()]))) {
            throw new UserError('Your password is not correct. Nothing was changed.');
        }
    }

    private function sourceName(array $src): string
    {
        return $src['type'] === 'file' ? 'Export ' . $src['name'] : 'Database ' . $src['db'] . ' @ ' . $src['host'];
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
