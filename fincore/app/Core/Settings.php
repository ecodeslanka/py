<?php
declare(strict_types=1);

namespace App\Core;

/** Tenant and platform key/value settings. */
final class Settings
{
    private static array $cache = [];

    public const DEFAULTS = [
        'prefix_customer'      => 'CUS',
        'prefix_application'   => 'APP',
        'prefix_loan'          => 'LN',
        'prefix_receipt'       => 'RCP',
        'prefix_journal'       => 'JV',
        'prefix_savings'       => 'SAV',    // savings account numbers
        'prefix_savings_receipt' => 'SVR',  // savings deposit / withdrawal receipts
        'savings_auto_create'  => '0',      // open a savings account when a customer is registered
        'reversal_threshold'   => '0',      // reversals above this amount need approval (0 = all need approval)
        'nic_validation'       => 'strict', // strict | warn | off
        'dup_match_nic'        => '1',
        'dup_match_mobile'     => '1',
        'dup_match_name'       => '1',
        'ageing_bands'         => '1-7,8-30,31-60,61-90,91+',
        'reminder_days_before' => '2',
        'sms_enabled'          => '0',
        'sms_use_platform'     => '0',      // each company uses its own eSMS account by default
        'sms_username'         => '',
        'sms_password'         => '',
        'sms_mask'             => '',
        'sms_on_payment'       => '1',
        'sms_on_disbursement'  => '1',
        'sms_on_approval'      => '0',
        'sms_due_reminder'     => '1',
        'sms_overdue_notice'   => '1',
        'receipt_footer'       => 'Thank you for your payment.',
        'app_auto_print'       => '0',      // FINCORE Field: print a receipt after each payment (phones can change it)
        'email_enabled'        => '1',
        'email_own_smtp'       => '0',
    ];

    public static function get(int $tenantId, string $key, ?string $default = null): ?string
    {
        $all = self::all($tenantId);
        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function all(int $tenantId): array
    {
        if (!isset(self::$cache[$tenantId])) {
            $rows = DB::all('SELECT skey, svalue FROM tenant_settings WHERE tenant_id = ?', [$tenantId]);
            self::$cache[$tenantId] = self::DEFAULTS;
            foreach ($rows as $r) {
                self::$cache[$tenantId][$r['skey']] = $r['svalue'];
            }
        }
        return self::$cache[$tenantId];
    }

    public static function set(int $tenantId, string $key, ?string $value): void
    {
        DB::query('INSERT INTO tenant_settings (tenant_id, skey, svalue) VALUES (?,?,?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$tenantId, $key, $value]);
        unset(self::$cache[$tenantId]);
    }

    /** Drop cached settings (all companies, or one). */
    public static function forget(?int $tenantId = null): void
    {
        if ($tenantId === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$tenantId]);
        }
    }

    public static function platform(string $key, ?string $default = null): ?string
    {
        $v = DB::value('SELECT svalue FROM platform_settings WHERE skey = ?', [$key]);
        return $v ?? $default;
    }

    public static function setPlatform(string $key, ?string $value): void
    {
        DB::query('INSERT INTO platform_settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
    }
}
