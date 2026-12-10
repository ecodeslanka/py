<?php
/**
 * v1.5.0 - Cloudflare R2 storage and CDN (Platform admin > Cloudflare CDN & R2) and the built-in
 * user manual in English, Sinhala and Tamil (Help in the menu).
 */
use App\Core\DB;

return function (): void {
    $has = DB::value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_documents' AND COLUMN_NAME = 'storage'");
    if (!$has) {
        // where the file is kept: on this server (storage/documents) or in the private R2 bucket
        DB::pdo()->exec("ALTER TABLE customer_documents ADD COLUMN storage VARCHAR(10) NOT NULL DEFAULT 'local' AFTER size_bytes");
    }

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.5.0'")) {
        DB::insert('system_updates', [
            'version' => '1.5.0', 'from_version' => '1.4.1', 'title' => 'User manual and Cloudflare R2 / CDN',
            'notes' => "- New Help menu: a user manual inside FINCORE in English, Sinhala and Tamil, with step-by-step instructions and screenshots for every part of the system and every report. The ? button on each page opens the matching chapter.\n- Platform admin > Cloudflare CDN & R2: serve styles, icons, website pictures and manual screenshots from Cloudflare, keep uploaded documents in a private R2 bucket, move existing files to R2 and back, and clear the Cloudflare cache.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
