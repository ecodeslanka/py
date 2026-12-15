<?php
declare(strict_types=1);

/**
 * Configuration-driven list / form / delete for master tables.
 * A subclass returns its config(); see BranchesController for the simplest example.
 */
abstract class CrudController
{
    abstract protected function config(): array;

    protected function cfg(): array
    {
        static $c = [];
        $k = static::class;
        if (!isset($c[$k])) {
            $c[$k] = $this->config() + [
                'soft' => true, 'order' => 'id DESC', 'search' => [], 'filters' => [], 'in_use' => [],
                'list_sql' => null, 'columns' => [], 'icon' => 'list', 'help' => '', 'row_actions' => null,
            ];
        }
        return $c[$k];
    }

    protected function perm(string $action): string
    {
        return $this->cfg()['module'] . '.' . $action;
    }

    protected function baseSql(): string
    {
        $c = $this->cfg();
        return $c['list_sql'] ?: 'SELECT t.* FROM `' . $c['table'] . '` t WHERE 1=1';
    }

    protected function listQuery(): array
    {
        $c = $this->cfg();
        $sql = $this->baseSql();
        $params = [];
        if ($c['soft']) {
            $sql .= ' AND t.deleted_at IS NULL';
        }
        $q = (string)input('q', '');
        if ($q !== '' && $c['search']) {
            $parts = [];
            foreach ($c['search'] as $col) {
                $parts[] = (str_contains($col, '.') ? $col : 't.' . $col) . ' LIKE ?';
                $params[] = '%' . $q . '%';
            }
            $sql .= ' AND (' . implode(' OR ', $parts) . ')';
        }
        foreach ($c['filters'] as $f => $def) {
            $v = input('f_' . $f, '');
            if ($v !== '' && $v !== null) {
                $sql .= ' AND ' . ($def['column'] ?? 't.' . $f) . ' = ?';
                $params[] = $v;
            }
        }
        $sql .= ' ORDER BY ' . $c['order'];
        return [$sql, $params];
    }

    public function index(): void
    {
        Auth::authorize($this->perm('view'));
        $c = $this->cfg();
        [$sql, $params] = $this->listQuery();
        if (input('export') && Auth::can($this->perm('export'))) {
            $rows = DB::all($sql, $params);
            $cols = $this->listColumns();
            csv_download($c['module'] . '_' . date('Ymd') . '.csv', array_column($cols, 'label'), array_map(function ($r) use ($cols) {
                $o = [];
                foreach ($cols as $k => $col) {
                    $o[] = isset($col['csv']) ? ($col['csv'])($r) : ($r[$k] ?? '');
                }
                return $o;
            }, $rows));
        }
        $page = paginate($sql, $params, input_int('per', 25));
        view('masters/crud_index', ['c' => $c, 'page' => $page, 'cols' => $this->listColumns(), 'ctrl' => $this]);
    }

    public function listColumns(): array
    {
        $c = $this->cfg();
        if ($c['columns']) {
            $out = [];
            foreach ($c['columns'] as $k => $def) {
                $def = is_string($def) ? ['label' => $def] : $def;
                if (!empty($def['perm']) && !Auth::can($def['perm'])) {
                    continue;
                }
                $out[$k] = $def;
            }
            return $out;
        }
        $out = [];
        foreach ($c['fields'] as $k => $f) {
            if (!empty($f['list'])) {
                $out[$k] = ['label' => $f['label'], 'type' => $f['type'] ?? 'text'];
            }
        }
        return $out;
    }

    public function rowActions(array $row): string
    {
        $c = $this->cfg();
        $h = '';
        if ($c['row_actions']) {
            $h .= ($c['row_actions'])($row);
        }
        if (Auth::can($this->perm('edit'))) {
            $h .= '<a class="icon-btn" title="Edit" href="' . e(url($c['route'] . '/edit', ['id' => $row['id']])) . '">' . icon('edit') . '</a>';
        }
        if (Auth::can($this->perm('delete'))) {
            $label = $row[array_key_first($c['fields'])] ?? ('#' . $row['id']);
            $h .= '<form method="post" action="' . e(url($c['route'] . '/delete')) . '" class="inline" data-confirm="Delete ' . e($c['singular']) . ' ' . e($label) . '?">'
                . csrf_field() . '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="icon-btn danger" title="Delete">' . icon('trash') . '</button></form>';
        }
        return $h;
    }

    public function create(): void
    {
        Auth::authorize($this->perm('create'));
        $row = $this->defaults();
        view('masters/crud_form', ['c' => $this->cfg(), 'row' => $row, 'ctrl' => $this, 'isNew' => true]);
    }

    public function edit(): void
    {
        Auth::authorize($this->perm('edit'));
        $row = $this->find(input_int('id'));
        view('masters/crud_form', ['c' => $this->cfg(), 'row' => $row, 'ctrl' => $this, 'isNew' => false]);
    }

    protected function defaults(): array
    {
        $row = [];
        foreach ($this->cfg()['fields'] as $k => $f) {
            $row[$k] = $f['default'] ?? '';
        }
        return $row;
    }

    protected function find(int $id): array
    {
        $c = $this->cfg();
        $row = DB::row('SELECT * FROM `' . $c['table'] . '` WHERE id=?' . ($c['soft'] ? ' AND deleted_at IS NULL' : ''), [$id]);
        if (!$row) {
            abort(404);
        }
        return $row;
    }

    /** Saves an uploaded picture under $dir (inside the web folder). Returns the relative path, or null with $err. */
    public static function storeImage(array $up, string $dir, ?string &$err = null): ?string
    {
        $ext = strtolower(pathinfo((string)$up['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || !@getimagesize($up['tmp_name'])) {
            $err = 'Upload a picture: JPG, PNG, GIF or WEBP.';
            return null;
        }
        if ($up['size'] > 4 * 1024 * 1024) {
            $err = 'The picture is larger than 4 MB.';
            return null;
        }
        $dir = trim(str_replace(['..', '\\'], '', $dir), '/');
        $abs = BASE_PATH . '/' . $dir;
        if (!is_dir($abs) && !@mkdir($abs, 0775, true)) {
            $err = "Cannot create the folder $dir.";
            return null;
        }
        $root = BASE_PATH . '/' . explode('/', $dir)[0] . '/.htaccess';
        if (!is_file($root)) {
            @file_put_contents($root, "# Uploaded files: pictures only, never run as code\nOptions -Indexes\n<FilesMatch \"\\.(php\\d?|phtml|phar|cgi|pl|py|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (!move_uploaded_file($up['tmp_name'], $abs . '/' . $name)) {
            $err = 'Could not save the picture. Check that the folder is writable.';
            return null;
        }
        return $dir . '/' . $name;
    }

    public function fieldVisible(array $f): bool
    {
        return empty($f['perm']) || Auth::can($f['perm']);
    }

    public function save(): void
    {
        $c = $this->cfg();
        $id = input_int('id');
        Auth::authorize($this->perm($id ? 'edit' : 'create'));
        $old = $id ? $this->find($id) : null;
        $data = [];
        $errors = [];
        foreach ($c['fields'] as $k => $f) {
            $type = $f['type'] ?? 'text';
            if (!$this->fieldVisible($f) || $type === 'computed' || !empty($f['readonly']) || ($old && !empty($f['locked']))) {
                continue;
            }
            if ($type === 'image') {
                // keep the current picture unless a new one is uploaded or "remove" is ticked
                $up = $_FILES[$k] ?? null;
                if ($up && ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $saved = self::storeImage($up, (string)($f['dir'] ?? 'uploads'), $err);
                    if ($saved === null) $errors[$k] = $err; else $data[$k] = $saved;
                } elseif ($up && ($up['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
                    $errors[$k] = 'The picture could not be uploaded (too large?).';
                } elseif (!empty($_POST[$k . '_remove'])) {
                    $data[$k] = null;
                }
                continue;
            }
            $raw = $_POST[$k] ?? null;
            $raw = is_string($raw) ? trim($raw) : $raw;
            switch ($type) {
                case 'checkbox':
                    $v = isset($_POST[$k]) ? 1 : 0;
                    break;
                case 'number':
                    $v = ($raw === '' || $raw === null) ? null : (int)$raw;
                    if ($v !== null && $v < 0 && empty($f['allow_negative'])) {
                        $errors[$k] = $f['label'] . ' cannot be negative.';
                    }
                    break;
                case 'decimal':
                    $v = ($raw === '' || $raw === null) ? null : round((float)str_replace(',', '', (string)$raw), $f['scale'] ?? 2);
                    if ($v !== null && $v < 0) {
                        $errors[$k] = $f['label'] . ' cannot be negative.';
                    }
                    break;
                case 'select':
                    $v = ($raw === '' || $raw === null) ? null : $raw;
                    break;
                case 'email':
                    $v = $raw === '' ? null : $raw;
                    if ($v !== null && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                        $errors[$k] = 'Enter a valid email address.';
                    }
                    break;
                case 'date':
                    $v = $raw ?: null;
                    break;
                default:
                    $v = $raw === '' ? null : $raw;
            }
            if (!empty($f['required']) && empty($f['auto']) && ($v === null || $v === '')) {
                $errors[$k] = $f['label'] . ' is required.';
            }
            if (is_string($v) && !empty($f['max']) && mb_strlen($v) > $f['max']) {
                $errors[$k] = $f['label'] . ' must be at most ' . $f['max'] . ' characters.';
            }
            if (is_string($v) && !empty($f['pattern']) && !preg_match($f['pattern'], $v)) {
                $errors[$k] = $f['pattern_msg'] ?? ($f['label'] . ' format is not valid.');
            }
            if ($v === null && in_array($type, ['number', 'decimal', 'checkbox'], true) && empty($f['nullable'])) {
                $v = $f['default'] ?? 0;
            }
            $data[$k] = $v;
        }
        if (method_exists($this, 'beforeSave')) {
            $data = $this->beforeSave($data, $old, $errors);
        }
        // Unique checks
        foreach ($c['fields'] as $k => $f) {
            if (empty($f['unique']) || !array_key_exists($k, $data) || $data[$k] === null) {
                continue;
            }
            $sql = 'SELECT COUNT(*) FROM `' . $c['table'] . '` WHERE `' . $k . '`=?';
            $p = [$data[$k]];
            foreach ((array)($f['unique_with'] ?? []) as $w) {
                $sql .= " AND `$w`<=>?";
                $p[] = $data[$w] ?? ($old[$w] ?? null);
            }
            if ($id) {
                $sql .= ' AND id<>?';
                $p[] = $id;
            }
            if ((int)DB::val($sql, $p) > 0) {
                $errors[$k] = $f['label'] . ' "' . $data[$k] . '" is already used' . (!empty($f['unique_with']) ? ' in this ' . implode('/', $f['unique_with']) : '') . '.';
            }
        }
        if ($errors) {
            keep_old();
            $_SESSION['_errors'] = $errors;
            flash('error', 'Please fix the highlighted fields.');
            redirect($c['route'] . '/' . ($id ? 'edit' : 'create'), $id ? ['id' => $id] : []);
        }
        clear_old();
        unset($_SESSION['_errors']);
        $data['updated_by'] = Auth::id();
        $data['updated_at'] = now();
        if ($id) {
            DB::update($c['table'], $data, 'id=?', [$id]);
            audit('Updated ' . $c['singular'], $c['table'], $id, diff_props($old, $data));
            flash('success', $c['singular'] . ' saved.');
        } else {
            $data['created_by'] = Auth::id();
            $data['created_at'] = now();
            $id = DB::insert($c['table'], $data);
            audit('Created ' . $c['singular'], $c['table'], $id, ['new' => $data]);
            flash('success', $c['singular'] . ' added.');
        }
        if (method_exists($this, 'afterSave')) {
            $this->afterSave($id, $data, $old);
        }
        if (input('save_new')) {
            redirect($c['route'] . '/create');
        }
        redirect($c['route']);
    }

    public function delete(): void
    {
        $c = $this->cfg();
        Auth::authorize($this->perm('delete'));
        $id = input_int('id');
        $row = $this->find($id);
        foreach ($c['in_use'] as [$sql, $msg]) {
            if ((int)DB::val($sql, [$id]) > 0) {
                flash('error', $msg);
                back();
            }
        }
        if ($c['soft']) {
            DB::run('UPDATE `' . $c['table'] . '` SET deleted_at=NOW(), updated_by=? WHERE id=?', [Auth::id(), $id]);
        } else {
            DB::run('DELETE FROM `' . $c['table'] . '` WHERE id=?', [$id]);
        }
        audit('Deleted ' . $c['singular'], $c['table'], $id, ['old' => $row]);
        flash('success', $c['singular'] . ' deleted.');
        back();
    }

    /** Import rows from a CSV file whose header row matches field names or labels. */
    public function import(): void
    {
        $c = $this->cfg();
        Auth::authorize($this->perm('create'));
        if (!is_post()) {
            view('masters/crud_import', ['c' => $c, 'ctrl' => $this]);
            return;
        }
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Choose a CSV file to import.');
            redirect($c['route'] . '/import');
        }
        $fh = fopen($f['tmp_name'], 'r');
        $head = fgetcsv($fh) ?: [];
        $head = array_map(fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$h))), $head);
        $map = [];
        foreach ($c['fields'] as $k => $fd) {
            $i = array_search($k, $head, true);
            if ($i === false) {
                $i = array_search(strtolower($fd['label']), $head, true);
            }
            if ($i !== false) {
                $map[$k] = $i;
            }
        }
        $ok = 0;
        $report = [];
        $line = 1;
        while (($r = fgetcsv($fh)) !== false) {
            $line++;
            if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) {
                continue;
            }
            $data = [];
            $err = [];
            foreach ($map as $k => $i) {
                $fd = $c['fields'][$k];
                $v = trim((string)($r[$i] ?? ''));
                if (($fd['type'] ?? '') === 'select' && $v !== '' && !ctype_digit($v) && !empty($fd['resolve'])) {
                    $v = (string)(DB::val($fd['resolve'], [$v]) ?? '');
                    if ($v === '') {
                        $err[] = $fd['label'] . ' not found';
                    }
                }
                $data[$k] = $v === '' ? null : $v;
            }
            foreach ($c['fields'] as $k => $fd) {
                if (!empty($fd['required']) && empty($fd['auto']) && empty($data[$k]) && ($fd['type'] ?? '') !== 'computed') {
                    $err[] = $fd['label'] . ' is required';
                }
                if (!empty($fd['unique']) && !empty($data[$k]) && (int)DB::val('SELECT COUNT(*) FROM `' . $c['table'] . '` WHERE `' . $k . '`=?', [$data[$k]]) > 0) {
                    $err[] = $fd['label'] . ' ' . $data[$k] . ' already exists';
                }
            }
            if (method_exists($this, 'beforeSave') && !$err) {
                $e2 = [];
                $data = $this->beforeSave($data, null, $e2);
                $err = array_merge($err, array_values($e2));
            }
            if ($err) {
                $report[] = "Row $line: " . implode('; ', $err);
                continue;
            }
            try {
                $data['created_by'] = Auth::id();
                $data['created_at'] = now();
                $id = DB::insert($c['table'], array_filter($data, fn($v) => $v !== null));
                $ok++;
            } catch (PDOException $e) {
                $report[] = "Row $line: could not be saved (" . (str_contains($e->getMessage(), 'Duplicate') ? 'duplicate' : 'invalid data') . ')';
            }
        }
        fclose($fh);
        audit("Imported $ok {$c['title']} from CSV", $c['table'], null, ['errors' => count($report)]);
        $_SESSION['import_report'] = $report;
        flash($report ? 'warning' : 'success', "$ok row(s) imported" . ($report ? ', ' . count($report) . ' row(s) skipped.' : '.'));
        redirect($c['route'] . '/import');
    }

    public function template(): void
    {
        Auth::authorize($this->perm('create'));
        $c = $this->cfg();
        $cols = [];
        foreach ($c['fields'] as $k => $f) {
            if (!in_array($f['type'] ?? '', ['computed', 'image'], true) && empty($f['readonly'])) {
                $cols[] = $k;
            }
        }
        csv_download($c['module'] . '_template.csv', $cols, []);
    }
}

function icon(string $name, string $cls = ''): string
{
    static $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'box' => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'tag' => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 01-2.8 0L3 13V3h10l7.6 7.6a2 2 0 010 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'users' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8"/>',
        'user' => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'truck' => '<rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'map' => '<path d="M1 6v16l7-4 8 4 7-4V2l-7 4-8-4-7 4z"/><path d="M8 2v16M16 6v16"/>',
        'layers' => '<path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 002 1.6h9.7a2 2 0 002-1.6L23 6H6"/>',
        'chart' => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'edit' => '<path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash' => '<path d="M3 6h18M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/>',
        'download' => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'upload' => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'printer' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'logout' => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu' => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'bell' => '<path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'refresh' => '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.5 9a9 9 0 0114.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0020.5 15"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>',
        'dollar' => '<path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
        'package' => '<path d="M16.5 9.4l-9-5.2M21 16V8a2 2 0 00-1-1.7l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.7l7 4a2 2 0 002 0l7-4a2 2 0 001-1.7z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>',
        'log' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'cloud' => '<path d="M16 16l-4-4-4 4M12 12v9"/><path d="M20.4 18.4A5 5 0 0018 9h-1.3A8 8 0 103 16.3"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.7-4 3-9 3s-9-1.3-9-3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>',
        'chevron' => '<path d="M9 18l6-6-6-6"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M9 22V12h6v10"/>',
        'alert' => '<path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'undo' => '<path d="M3 7v6h6"/><path d="M21 17a9 9 0 00-15-6.7L3 13"/>',
        'send' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>',
    ];
    return '<svg class="ic ' . e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? $p['box']) . '</svg>';
}
