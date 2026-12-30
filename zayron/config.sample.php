<?php
/**
 * මෙය config.php ලෙස rename (හෝ copy) කර ඔබේ විස්තර පුරවන්න.
 * Rename or copy to config.php and fill in. Never publish config.php.
 */
return [
    'base_url'  => 'https://security.example.com',   // address of this platform, with the folder if any: https://my-site.com/zayron

    'db_host'   => 'localhost',
    'db_port'   => 3306,
    'db_name'   => '',
    'db_user'   => '',
    'db_pass'   => '',
    'db_prefix' => 'zy_',

    // Make each with:  php -r "echo bin2hex(random_bytes(32));"
    'setup_key'  => '',    // asked for once by install.php
    'app_secret' => '',    // signs site keys and robot checks. Changing it disconnects every site.

    // AI. Key from https://platform.claude.com . Empty = AI features are off, everything else works.
    'ai_api_key' => '',
    'ai_model'   => 'claude-opus-5-6',
    'ai_base_url' => null,

    'mail_from' => 'no-reply@example.com',
    'language'  => 'si',             // 'si' or 'en'
    'allow_registration' => true,

    // Plans: number of websites and AI reports per day.
    'plans' => [
        'free'   => ['sites' => 1,   'ai' => 3],
        'pro'    => ['sites' => 10,  'ai' => 50],
        'agency' => ['sites' => 100, 'ai' => 300],
    ],

    // Automatic IP blocking on customer sites
    'strike_limit'  => 100,          // attack 40, upload 50, scanner/probe/fake bot 30, spam 20 ...
    'strike_window' => 3600,
    'ban_seconds'   => 3600,         // doubles each time, up to 30 days

    'trusted_proxies'  => [],
    'trust_cloudflare' => true,
    'keep_events_days' => 90,

    'allow_updates' => true,          // admin may update the system with a zip file

    'allow_private_targets' => false, // tests only: lets the checker visit local addresses
];
