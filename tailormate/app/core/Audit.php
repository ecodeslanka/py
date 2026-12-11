<?php
declare(strict_types=1);

final class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, array $details = [], ?int $shopId = null): void
    {
        try {
            DB::insert('audit_logs', [
                'shop_id' => $shopId ?? ($_SESSION['shop_id'] ?? null),
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => substr($action, 0, 60),
                'entity' => $entity,
                'entity_id' => $entityId,
                'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip' => client_ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            error_log('Audit failed: ' . $e->getMessage());
        }
    }
}
