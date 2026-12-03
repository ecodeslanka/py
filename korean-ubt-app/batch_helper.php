<?php
/**
 * Batch (Exam Year) helper
 * ------------------------------------------------------------------
 * - Creates the `batches` table and adds `batch_id` to students,
 *   recordings and live_classes (safe to run many times).
 * - Anything without a batch is assigned to the default batch "2026".
 * - students.category is kept in sync with the batch name so older
 *   pages/reports that read `category` keep working.
 */

if (!defined('DEFAULT_BATCH_NAME')) {
    define('DEFAULT_BATCH_NAME', '2026');
}

/** Does a column exist on a table? */
function batchColumnExists($conn, $table, $column) {
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
    return $res && $res->num_rows > 0;
}

/** Does a table exist? */
function batchTableExists($conn, $table) {
    $t = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '$t'");
    return $res && $res->num_rows > 0;
}

/** Collation-safe text comparison expression (tables may use different charsets/collations). */
function batchTxt($expr) {
    return "CONVERT($expr USING utf8mb4) COLLATE utf8mb4_unicode_ci";
}

/** Run a query; never let a migration step break the page. */
function batchQuery($conn, $sql) {
    try {
        return $conn->query($sql);
    } catch (Throwable $e) {
        error_log('[batch_helper] ' . $e->getMessage() . ' | SQL: ' . $sql);
        return false;
    }
}

/**
 * Create / migrate schema. Runs once per request, safe to repeat.
 */
function ensureBatchSchema($conn) {
    static $done = false;
    if ($done) return;
    $done = true;

    batchQuery($conn, "CREATE TABLE IF NOT EXISTS batches (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_name VARCHAR(100) NOT NULL,
        description VARCHAR(255) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        is_default TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_batch_name (batch_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Default batch 2026
    $default_id = getDefaultBatchId($conn, false);

    // ---- students ----
    if (batchTableExists($conn, 'students')) {
        if (!batchColumnExists($conn, 'students', 'batch_id')) {
            batchQuery($conn, "ALTER TABLE students ADD COLUMN batch_id INT NULL, ADD INDEX idx_students_batch (batch_id)");
        }
        if (!batchColumnExists($conn, 'students', 'category')) {
            batchQuery($conn, "ALTER TABLE students ADD COLUMN category VARCHAR(100) NULL");
        }

        // Students not yet in a batch: turn their old category value (e.g. 2025) into a batch
        batchQuery($conn, "INSERT IGNORE INTO batches (batch_name)
            SELECT DISTINCT " . batchTxt("TRIM(category)") . " FROM students
            WHERE batch_id IS NULL AND category IS NOT NULL AND TRIM(category) <> ''");
        batchQuery($conn, "UPDATE students s JOIN batches b
            ON " . batchTxt("b.batch_name") . " = " . batchTxt("TRIM(s.category)") . "
            SET s.batch_id = b.id WHERE s.batch_id IS NULL");

        // Anyone still without a batch -> default (2026)
        batchQuery($conn, "UPDATE students SET batch_id = " . (int)$default_id . " WHERE batch_id IS NULL");

        // Keep students.category = batch name (used by older pages / filters)
        batchQuery($conn, "UPDATE students s JOIN batches b ON b.id = s.batch_id
            SET s.category = b.batch_name
            WHERE s.category IS NULL OR " . batchTxt("s.category") . " <> " . batchTxt("b.batch_name"));
    }

    // ---- recordings + live_classes ----
    foreach (['recordings' => 'idx_recordings_batch', 'live_classes' => 'idx_live_batch'] as $table => $idx) {
        if (!batchTableExists($conn, $table)) continue;
        if (!batchColumnExists($conn, $table, 'batch_id')) {
            batchQuery($conn, "ALTER TABLE `$table` ADD COLUMN batch_id INT NULL, ADD INDEX $idx (batch_id)");
        }
        batchQuery($conn, "UPDATE `$table` SET batch_id = " . (int)$default_id . " WHERE batch_id IS NULL");
    }

    // ---- Multi-batch assignments (papers, packages, recordings, live classes) ----
    batchQuery($conn, "CREATE TABLE IF NOT EXISTS batch_items (
        item_type VARCHAR(20) NOT NULL,
        item_id INT NOT NULL,
        batch_id INT NOT NULL,
        PRIMARY KEY (item_type, item_id, batch_id),
        KEY idx_bi_batch (batch_id, item_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    foreach (batchItemTypes() as $type => $table) {
        if (!batchTableExists($conn, $table)) continue;
        $t = $conn->real_escape_string($type);

        // recordings / live classes: carry over the old single batch_id first
        if (batchColumnExists($conn, $table, 'batch_id')) {
            batchQuery($conn, "INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
                SELECT '$t', x.id, x.batch_id FROM `$table` x
                WHERE x.batch_id IS NOT NULL
                  AND NOT EXISTS (SELECT 1 FROM batch_items bi WHERE bi.item_type = '$t' AND bi.item_id = x.id)");
        }
        // Anything with no batch -> default batch (2026)
        batchQuery($conn, "INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
            SELECT '$t', x.id, " . (int)$default_id . " FROM `$table` x
            WHERE NOT EXISTS (SELECT 1 FROM batch_items bi WHERE bi.item_type = '$t' AND bi.item_id = x.id)");
        // Clean rows of deleted items
        batchQuery($conn, "DELETE bi FROM batch_items bi LEFT JOIN `$table` x ON x.id = bi.item_id
            WHERE bi.item_type = '$t' AND x.id IS NULL");
    }
}

/** item_type => table */
function batchItemTypes() {
    return [
        'paper'     => 'quizzes',
        'package'   => 'course_packages',
        'recording' => 'recordings',
        'live'      => 'live_classes',
    ];
}

/** Batch ids an item belongs to. */
function getItemBatchIds($conn, $type, $item_id) {
    ensureBatchSchema($conn);
    $stmt = $conn->prepare("SELECT batch_id FROM batch_items WHERE item_type = ? AND item_id = ?");
    $item_id = (int)$item_id;
    $stmt->bind_param("si", $type, $item_id);
    $stmt->execute();
    $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'batch_id'));
    $stmt->close();
    return $ids;
}

/**
 * Read selected batch ids from a form field (array of ids).
 * Invalid ones are dropped; nothing selected -> default batch.
 */
function readBatchIdsFromPost($conn, $field = 'batch_ids') {
    ensureBatchSchema($conn);
    $raw = $_POST[$field] ?? [];
    if (!is_array($raw)) $raw = [$raw];
    $valid = array_map('intval', array_column(getAllBatches($conn), 'id'));
    $ids = array_values(array_unique(array_intersect(array_map('intval', $raw), $valid)));
    return $ids ?: [getDefaultBatchId($conn)];
}

/** Replace an item's batches. Empty list -> default batch. */
function setItemBatches($conn, $type, $item_id, array $batch_ids) {
    ensureBatchSchema($conn);
    $item_id   = (int)$item_id;
    $batch_ids = array_values(array_unique(array_filter(array_map('intval', $batch_ids))));
    if (!$batch_ids) $batch_ids = [getDefaultBatchId($conn)];

    $del = $conn->prepare("DELETE FROM batch_items WHERE item_type = ? AND item_id = ?");
    $del->bind_param("si", $type, $item_id);
    $del->execute();
    $del->close();

    $ins = $conn->prepare("INSERT IGNORE INTO batch_items (item_type, item_id, batch_id) VALUES (?, ?, ?)");
    foreach ($batch_ids as $bid) {
        $ins->bind_param("sii", $type, $item_id, $bid);
        $ins->execute();
    }
    $ins->close();

    // keep legacy single column in step (first batch)
    $tables = batchItemTypes();
    if (isset($tables[$type]) && batchColumnExists($conn, $tables[$type], 'batch_id')) {
        $first = (int)$batch_ids[0];
        batchQuery($conn, "UPDATE `{$tables[$type]}` SET batch_id = $first WHERE id = $item_id");
    }
}

/** [item_id => ['ids' => [..], 'names' => [..]]] for all items of a type. */
function getBatchMap($conn, $type) {
    ensureBatchSchema($conn);
    $map = [];
    $stmt = $conn->prepare("SELECT bi.item_id, b.id, b.batch_name FROM batch_items bi
                            JOIN batches b ON b.id = bi.batch_id
                            WHERE bi.item_type = ? ORDER BY b.batch_name DESC");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $map[(int)$r['item_id']]['ids'][]   = (int)$r['id'];
        $map[(int)$r['item_id']]['names'][] = $r['batch_name'];
    }
    $stmt->close();
    return $map;
}

/** SQL condition: item (id expression) is assigned to batch $batch_id. */
function batchFilterSql($type, $id_expr, $batch_id) {
    $type = preg_replace('/[^a-z_]/', '', $type);
    return "EXISTS (SELECT 1 FROM batch_items bi_f WHERE bi_f.item_type = '$type' AND bi_f.item_id = $id_expr AND bi_f.batch_id = " . (int)$batch_id . ")";
}

/** Is an item visible to a batch? */
function itemInBatch($conn, $type, $item_id, $batch_id) {
    return in_array((int)$batch_id, getItemBatchIds($conn, $type, $item_id), true);
}

/** Batch badges HTML. */
function renderBatchBadges($names) {
    if (!$names) return '';
    $out = '';
    foreach ($names as $n) $out .= '<span class="bt-badge"><i class="fas fa-layer-group"></i> ' . htmlspecialchars($n) . '</span>';
    return '<span class="bt-badges">' . $out . '</span>';
}

/**
 * Multi-select batch picker (checkbox chips + "Select all").
 * $selected: array of batch ids pre-ticked (empty -> default batch ticked).
 */
function renderBatchPicker($conn, $selected = [], $field = 'batch_ids', $picker_id = 'batchPicker') {
    $batches = getAllBatches($conn);
    if (!$selected) $selected = [getDefaultBatchId($conn)];
    $selected = array_map('intval', $selected);
    $pid = htmlspecialchars($picker_id);
    ob_start(); ?>
    <div class="bt-picker" id="<?php echo $pid; ?>">
        <div class="bt-picker-head">
            <span><i class="fas fa-layer-group"></i> Batches *</span>
            <label class="bt-all"><input type="checkbox" class="bt-all-cb"> Select all</label>
        </div>
        <div class="bt-chips">
            <?php foreach ($batches as $b): ?>
            <label class="bt-chip <?php echo (int)$b['is_active'] ? '' : 'bt-off'; ?>">
                <input type="checkbox" name="<?php echo htmlspecialchars($field); ?>[]" value="<?php echo (int)$b['id']; ?>"
                    <?php echo in_array((int)$b['id'], $selected, true) ? 'checked' : ''; ?>>
                <span><?php echo htmlspecialchars($b['batch_name']); ?><?php echo (int)$b['is_active'] ? '' : ' (inactive)'; ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <small class="bt-hint">Only students in the ticked batches will see this. Tick more than one to share it. <a href="batches.php">Manage batches</a></small>
    </div>
    <?php
    return ob_get_clean();
}

/** CSS + JS for pickers/badges. Echo once per page. */
function renderBatchAssets() {
    static $done = false;
    if ($done) return '';
    $done = true;
    return <<<'HTML'
<style>
.bt-picker { border:1px solid #e5e7eb; border-radius:10px; padding:.75rem .85rem; background:#fafafa; }
.bt-picker-head { display:flex; justify-content:space-between; align-items:center; font-weight:600; font-size:.9rem; margin-bottom:.55rem; gap:.5rem; }
.bt-picker-head i { color:var(--primary-color,#6366f1); }
.bt-all { font-weight:500; font-size:.82rem; display:inline-flex; gap:.35rem; align-items:center; cursor:pointer; color:#4b5563; }
.bt-chips { display:flex; flex-wrap:wrap; gap:.45rem; }
.bt-chip { position:relative; cursor:pointer; margin:0 !important; }
.bt-chip input { position:absolute; opacity:0; pointer-events:none; }
.bt-chip span { display:inline-block; padding:.42rem .85rem; border-radius:999px; border:1.5px solid #d1d5db; background:#fff; font-size:.85rem; font-weight:600; color:#374151; transition:all .15s; user-select:none; }
.bt-chip input:checked + span { background:var(--primary-color,#6366f1); border-color:var(--primary-color,#6366f1); color:#fff; }
.bt-chip input:focus-visible + span { outline:2px solid #a5b4fc; outline-offset:2px; }
.bt-chip.bt-off span { border-style:dashed; }
.bt-hint { display:block; margin-top:.5rem; font-size:.78rem; color:#6b7280; }
.bt-picker.bt-error { border-color:#ef4444; background:#fef2f2; }
.bt-badges { display:inline-flex; flex-wrap:wrap; gap:.3rem; }
.bt-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.18rem .55rem; border-radius:6px; background:#eef2ff; color:#4338ca; font-size:.75rem; font-weight:700; white-space:nowrap; }
</style>
<script>
(function () {
  function sync(p) {
    var all = p.querySelector('.bt-all-cb'), cbs = p.querySelectorAll('.bt-chips input');
    var n = 0; cbs.forEach(function (c) { if (c.checked) n++; });
    if (all) all.checked = (n === cbs.length && n > 0);
    if (n > 0) p.classList.remove('bt-error');
  }
  document.addEventListener('change', function (e) {
    var p = e.target.closest && e.target.closest('.bt-picker'); if (!p) return;
    if (e.target.classList.contains('bt-all-cb')) {
      p.querySelectorAll('.bt-chips input').forEach(function (c) { c.checked = e.target.checked; });
    }
    sync(p);
  });
  // Block submit with no batch ticked
  document.addEventListener('submit', function (e) {
    var p = e.target.querySelector && e.target.querySelector('.bt-picker'); if (!p) return;
    if (!p.querySelector('.bt-chips input:checked')) {
      e.preventDefault(); p.classList.add('bt-error'); p.scrollIntoView({behavior:'smooth', block:'center'});
      alert('Please select at least one batch.');
    }
  }, true);
  window.setBatchPicker = function (pickerId, ids) {
    var p = document.getElementById(pickerId); if (!p) return;
    ids = (ids || []).map(String);
    p.querySelectorAll('.bt-chips input').forEach(function (c) { c.checked = ids.indexOf(c.value) !== -1; });
    sync(p);
  };
  document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('.bt-picker').forEach(sync); });
})();
</script>
HTML;
}

/** ID of the default batch (2026); creates it if missing. */
function getDefaultBatchId($conn, $ensure = true) {
    if ($ensure) ensureBatchSchema($conn);

    $res = $conn->query("SELECT id FROM batches WHERE is_default = 1 ORDER BY id LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) return (int)$row['id'];

    $name = DEFAULT_BATCH_NAME;
    $stmt = $conn->prepare("SELECT id FROM batches WHERE batch_name = ? LIMIT 1");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $id = (int)$row['id'];
    } else {
        $stmt = $conn->prepare("INSERT INTO batches (batch_name, description, is_active) VALUES (?, 'Default batch', 1)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $id = (int)$conn->insert_id;
        $stmt->close();
    }
    $conn->query("UPDATE batches SET is_default = (id = $id)");
    return $id;
}

/** All batches (optionally only active ones). */
function getAllBatches($conn, $active_only = false) {
    ensureBatchSchema($conn);
    $sql = "SELECT * FROM batches" . ($active_only ? " WHERE is_active = 1" : "") .
           " ORDER BY batch_name DESC";
    $res = $conn->query($sql);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/** One batch by id, or null. */
function getBatchById($conn, $id) {
    $id = (int)$id;
    if ($id <= 0) return null;
    $stmt = $conn->prepare("SELECT * FROM batches WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Turn a submitted value (id or batch name) into a valid batch id.
 * Falls back to the default 2026 batch.
 */
function resolveBatchId($conn, $value, $active_only = false) {
    ensureBatchSchema($conn);
    $value = trim((string)$value);
    if ($value !== '') {
        if (ctype_digit($value)) {
            $b = getBatchById($conn, (int)$value);
            if ($b && (!$active_only || (int)$b['is_active'] === 1)) return (int)$b['id'];
        }
        $stmt = $conn->prepare("SELECT id, is_active FROM batches WHERE batch_name = ? LIMIT 1");
        $stmt->bind_param("s", $value);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && (!$active_only || (int)$row['is_active'] === 1)) return (int)$row['id'];
    }
    return getDefaultBatchId($conn);
}

/** Batch id of a student (default batch if not set). */
function getStudentBatchId($conn, $student_id) {
    ensureBatchSchema($conn);
    $stmt = $conn->prepare("SELECT batch_id FROM students WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ($row && !empty($row['batch_id'])) ? (int)$row['batch_id'] : getDefaultBatchId($conn);
}

/** Public registration link for a batch. */
function getBatchRegistrationLink($batch_id) {
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $scheme . '://' . $host . $dir . '/stdreg2026.php?batch=' . (int)$batch_id;
}
