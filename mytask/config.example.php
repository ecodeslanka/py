<?php
// Copy this file to config.php (or run /install.php) and fill in your values.
return [
    'app' => [
        'name' => 'MyTask',
        'url' => 'http://localhost:8000',      // no trailing slash
        'key' => 'CHANGE-ME-to-a-long-random-string', // used for encryption & signatures
        'debug' => false,
        'timezone' => 'Asia/Colombo',
        'default_country_code' => '94',
        'cron_key' => 'CHANGE-ME-cron-secret', // allows web cron: /cron?key=...
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'mytask',
        'user' => 'mytask',
        'pass' => 'secret',
    ],
    'uploads' => [
        'max_mb' => 8,
        'allowed' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'],
    ],
];
