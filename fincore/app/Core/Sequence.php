<?php
declare(strict_types=1);

namespace App\Core;

/** Tenant-aware, gap-resistant document numbering (uses row locks; call inside a transaction). */
final class Sequence
{
    public static function next(int $tenantId, string $key, string $prefix, int $pad = 6): string
    {
        return DB::transaction(function () use ($tenantId, $key, $prefix, $pad) {
            DB::query('INSERT IGNORE INTO number_sequences (tenant_id, seq_key, next_value) VALUES (?,?,1)', [$tenantId, $key]);
            $n = (int)DB::value('SELECT next_value FROM number_sequences WHERE tenant_id = ? AND seq_key = ? FOR UPDATE', [$tenantId, $key]);
            DB::query('UPDATE number_sequences SET next_value = next_value + 1 WHERE tenant_id = ? AND seq_key = ?', [$tenantId, $key]);
            return $prefix . '-' . str_pad((string)$n, $pad, '0', STR_PAD_LEFT);
        });
    }

    public static function forTenant(int $tenantId, string $type): string
    {
        $prefix = Settings::get($tenantId, 'prefix_' . $type) ?? strtoupper($type);
        return self::next($tenantId, $type, $prefix);
    }
}
