<?php
/**
 * Copy this file to config.local.php and fill in your database details
 * (or simply open /install.php in the browser — the setup wizard writes it for you).
 * Keep config.local.php private; it is never overwritten by system updates.
 */
return [
    'app_url'     => '',            // e.g. https://loans.example.lk (blank = detect automatically)
    'env'         => 'production',  // production | development
    'force_https' => false,         // true when the site has an SSL certificate
    'db' => [
        'host' => 'localhost',
        'port' => '3306',
        'name' => 'fincore',        // database name created in cPanel / phpMyAdmin
        'user' => 'fincore_user',
        'pass' => 'your-db-password',
    ],
];
