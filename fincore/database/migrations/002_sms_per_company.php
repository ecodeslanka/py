<?php
/**
 * v1.2.0 - every company has its own eSMS account by default.
 * Companies that already existed keep their current behaviour (platform account) until changed.
 */
use App\Core\DB;

return function (): void {
    DB::query("INSERT IGNORE INTO tenant_settings (tenant_id, skey, svalue) SELECT id, 'sms_use_platform', '1' FROM tenants");
    DB::query("INSERT IGNORE INTO platform_settings (skey, svalue) VALUES ('sms_allow_platform', '1')");
    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.2.0'")) {
        DB::insert('system_updates', [
            'version' => '1.2.0', 'from_version' => '1.1.0', 'title' => 'Own SMS account per company, richer demo data',
            'notes' => "- Every company can use its own Dialog eSMS account (username, password, sender mask) with sending status and monthly counts.\n- The platform admin can set a company's SMS account from the company page and can require every company to use its own account.\n- Three demo companies with customers, centers, groups, loans, payments, recovery cases and SMS history; demo data can be created, refreshed or removed from Platform -> Demo data.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
