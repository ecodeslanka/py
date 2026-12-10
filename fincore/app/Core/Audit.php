<?php
declare(strict_types=1);

namespace App\Core;

/** Append-only audit trail. There is no update/delete path for audit rows in the application. */
final class Audit
{
    /** True while sample (demo) data is generated: those generated steps are not real user actions. */
    public static bool $muted = false;

    public static function log(string $action, ?string $entity = null, $entityId = null, $before = null, $after = null, ?int $tenantId = null): void
    {
        if (self::$muted) {
            return;
        }
        try {
            DB::insert('audit_logs', [
                'tenant_id'   => $tenantId ?? Auth::tenantIdOrNull(),
                'user_id'     => Auth::id(),
                'branch_id'   => Auth::user()['primary_branch_id'] ?? null,
                'action'      => $action,
                'entity'      => $entity,
                'entity_id'   => $entityId !== null ? (int)$entityId : null,
                'before_json' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                'after_json'  => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
                'ip'          => client_ip(),
                'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? 'cli', 0, 255),
            ]);
        } catch (\Throwable $e) {
            error_log('Audit failure: ' . $e->getMessage());
        }
    }
}
