<?php
/**
 * v1.6.0 - FINCORE Field mobile app: device sign-in tokens (offline-friendly sign-in),
 * customer GPS locations, and links from synced app entries to the records they created.
 */
use App\Core\DB;

return function (): void {
    $col = fn(string $t, string $c) => (bool)DB::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]);

    DB::pdo()->exec("CREATE TABLE IF NOT EXISTS app_tokens (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL,
        pw_sig CHAR(16) NOT NULL,
        device_id VARCHAR(64) NULL,
        device_name VARCHAR(120) NULL,
        ip VARCHAR(45) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_used_at DATETIME NULL,
        expires_at DATETIME NOT NULL,
        revoked_at DATETIME NULL,
        UNIQUE KEY uq_app_token (token_hash),
        KEY idx_app_token_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!$col('customers', 'geo_lat')) {
        DB::pdo()->exec('ALTER TABLE customers ADD COLUMN geo_lat DECIMAL(10,7) NULL AFTER gn_division,
            ADD COLUMN geo_lng DECIMAL(10,7) NULL AFTER geo_lat, ADD COLUMN geo_accuracy SMALLINT UNSIGNED NULL AFTER geo_lng,
            ADD COLUMN geo_at DATETIME NULL AFTER geo_accuracy, ADD COLUMN geo_by INT UNSIGNED NULL AFTER geo_at');
    }
    if (!$col('collection_sync_logs', 'kind')) {
        DB::pdo()->exec("ALTER TABLE collection_sync_logs ADD COLUMN kind VARCHAR(20) NOT NULL DEFAULT 'payment' AFTER client_uuid,
            ADD COLUMN ref_id INT UNSIGNED NULL AFTER txn_id, ADD KEY idx_sync_uuid (tenant_id, client_uuid)");
    }

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.6.0'")) {
        DB::insert('system_updates', [
            'version' => '1.6.0', 'from_version' => '1.5.0', 'title' => 'FINCORE Field mobile app, customer GPS and subdomains',
            'notes' => "- New FINCORE Field app for officers' phones: install it from the browser, sign in once and keep working without internet (sign-in, customer search, collections, center collection, new customer registration with photo and GPS). Everything syncs automatically when the phone is back online.\n- Customer locations: pin a customer's home on the phone, see customers on a map, sort by distance and get directions.\n- Platform admin > Domains: run the website, the system and the mobile app on their own subdomains.\n- Website: cleaner, smaller fonts.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
