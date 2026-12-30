<?php
/**
 * මෙම ගොනුව config.php ලෙස copy කර ඔබේ විස්තර ඇතුළත් කරන්න.
 * Copy this file to config.php and fill in your details.
 */
return [
    // ---- MySQL ----
    'db_host'   => 'localhost',
    'db_port'   => 3306,
    'db_name'   => 'security_agent',
    'db_user'   => '',
    'db_pass'   => '',
    'db_prefix' => 'sa_',

    // Long random strings. Make each with: php -r "echo bin2hex(random_bytes(32));"
    'setup_key' => '',   // asked for once by install.php
    'secret'    => '',   // signs form tokens
    'api_token' => '',   // for non-PHP sites calling api.php; empty = API off

    // 'block'   = stop attacks.
    // 'monitor' = only record them. Use this for the first days on a busy site.
    'mode' => 'block',

    'language' => 'si',  // dashboard language: 'si' or 'en'

    // ---- Real visitor IP ----
    // Only these proxies are believed when they send X-Forwarded-For.
    'trusted_proxies'  => [],      // e.g. ['10.0.0.5', '192.168.1.0/24']
    'trust_cloudflare' => true,

    // ---- Limits: [requests, seconds] ----
    'rate_limit'  => [180, 60],
    'login_limit' => [10, 300],    // POSTs to login_paths
    'login_paths' => ['/login', '/login.php', '/wp-login.php', '/admin/login', '/xmlrpc.php'],

    // ---- Automatic IP blocking ----
    // An IP is blocked when its events in strike_window add up to strike_limit.
    // Attack 40, bad upload 50, scanner/probe 30, spam 20, too many requests 10.
    'strike_limit'  => 100,
    'strike_window' => 3600,
    'ban_seconds'   => 3600,       // doubles for each repeat, up to 30 days

    // ---- Exceptions ----
    'exclude_paths'  => [],        // path prefixes not content-checked, e.g. ['/wp-admin/']
    'exclude_fields' => [],        // form fields that may hold HTML, e.g. ['content']

    // ---- Spam ----
    'spam_check_all_posts' => true,
    'spam_threshold'       => 60,
    'spam_words' => [
        'viagra', 'cialis', 'online casino', 'casino bonus', 'payday loan', 'crypto giveaway',
        'double your bitcoin', 'buy followers', 'buy backlinks', 'seo backlinks', 'porn',
        'forex signals', 'work from home and earn', 'click here to claim',
    ],

    // ---- Uploads and virus scan ----
    'blocked_extensions' => ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar',
        'phps', 'cgi', 'pl', 'asp', 'aspx', 'jsp', 'jspx', 'sh', 'exe', 'bat', 'cmd', 'com', 'scr',
        'msi', 'vbs', 'ps1', 'htaccess', 'user.ini'],
    'clamav_socket' => '',         // e.g. 'unix:///var/run/clamav/clamd.ctl' or 'tcp://127.0.0.1:3310'
    'scan_root'     => dirname(__DIR__),
    'scan_exclude'  => ['.git', 'node_modules', 'cache'],   // directory names

    // ---- Other ----
    'security_headers' => true,
    'alert_email'      => '',      // cron sends a summary here when something new is found
    'keep_events_days' => 30,
];
