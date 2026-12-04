<?php
// Audit log: who did what, when, with a detailed description and field changes.

/**
 * Record an audit event.
 * @param string $action  create|update|delete|login|logout|payment|attendance|activate|deactivate|assign|sms|print|export|open|failed
 * @param array  $changes list of [field label, old value, new value]
 */
function audit(string $action, string $entity, $entityId, string $description, array $changes = [], ?int $inst = null, ?array $actor = null): void
{
    $u = $actor ?? current_user(); // $actor: who acted when nobody is logged in yet (login screen)
    $who = $u ? $u['name'] . (!empty($u['is_super']) ? ' (super admin)' : '') : null;
    try {
        q('INSERT INTO audit_log (institute_id, user_id, user_name, action, entity, entity_id, description, changes, ip, user_agent, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
            $inst ?? iid(), $u['id'] ?? null, $who, $action, $entity, $entityId ?: null, mb_substr($description, 0, 1000),
            $changes ? json_encode(array_values($changes), JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null, mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250), date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        error_log('audit failed: ' . $e->getMessage());
    }
}

/** Compare two arrays by the given field => label map. Returns [label, old, new] rows for changed fields. */
function audit_diff(array $old, array $new, array $labels): array
{
    $out = [];
    foreach ($labels as $field => $label) {
        if (!array_key_exists($field, $new)) continue;
        $o = $old[$field] ?? null;
        $n = $new[$field];
        $norm = function ($v) {
            if ($v === null) return '';
            if (is_bool($v)) return $v ? 'Yes' : 'No';
            if (is_numeric($v) && strpos((string)$v, '.') !== false) return rtrim(rtrim((string)$v, '0'), '.');
            return trim((string)$v);
        };
        if ($norm($o) !== $norm($n)) $out[] = [$label, $norm($o), $norm($n)];
    }
    return $out;
}

/** "Mobile: 077… → 071…; Fee: 2000 → 2500" */
function changes_text(array $changes, int $max = 6): string
{
    $parts = [];
    foreach (array_slice($changes, 0, $max) as [$f, $o, $n]) {
        $parts[] = $f . ': ' . ($o === '' ? '(empty)' : mb_strimwidth($o, 0, 40, '…')) . ' → ' . ($n === '' ? '(empty)' : mb_strimwidth($n, 0, 40, '…'));
    }
    if (count($changes) > $max) $parts[] = '+' . (count($changes) - $max) . ' more';
    return implode('; ', $parts);
}

function yesno($v): string
{
    return $v ? 'Yes' : 'No';
}

function lookup_name(string $table, $id): string
{
    if (!$id) return '';
    return (string)qv("SELECT name FROM `$table` WHERE id = ?", [$id]);
}
