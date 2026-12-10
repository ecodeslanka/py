<?php
/**
 * v1.4.1 - the website is for customers who rent FINCORE: "Get started" with an account request form
 * (requests are listed under Platform admin > Website > Requests) instead of install instructions.
 */
use App\Core\DB;
use App\Core\Settings;

return function (): void {
    DB::pdo()->exec("CREATE TABLE IF NOT EXISTS site_requests (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      company VARCHAR(150) NOT NULL,
      contact_name VARCHAR(120) NOT NULL,
      phone VARCHAR(30) NOT NULL,
      email VARCHAR(150) NULL,
      city VARCHAR(100) NULL,
      branches INT NULL,
      message TEXT NULL,
      lang CHAR(2) NOT NULL DEFAULT 'en',
      ip VARCHAR(45) NULL,
      status ENUM('new','contacted','account_created','closed') NOT NULL DEFAULT 'new',
      admin_note VARCHAR(500) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_site_req_status (status, created_at),
      KEY idx_site_req_ip (ip, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Screens only the platform owner uses are not shown to customers.
    DB::query("UPDATE site_shots SET active = 0 WHERE code IN ('platform','updates','demo-data','setup-wizard') AND file LIKE 'img/%'");
    // The 1.4.0 sample notice was about managing the site, not for customers.
    DB::query("DELETE FROM site_notices WHERE title_en = 'New in FINCORE 1.4: a website you manage from the system'");
    // Release notes describe admin changes; the platform admin can turn them on under Website.
    Settings::setPlatform('site_show_releases', '0');
    DB::query("DELETE FROM platform_settings WHERE skey = 'site_show_demo'");

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.4.1'")) {
        DB::insert('system_updates', [
            'version' => '1.4.1', 'from_version' => '1.4.0', 'title' => 'Website: account requests instead of install steps',
            'notes' => "- The website now speaks to customers who rent FINCORE: a Get started section and an account request form replace the install instructions and demo logins.\n- New requests are listed under Platform admin > Website > Requests (and emailed to the website email if SMTP is set up). Turn a request into a company with one click.\n- Admin-only screenshots and release notes are no longer shown on the website by default.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
