<?php
// Copy this file to config.local.php and put your real values here (it is git-ignored).
return [
    'debug' => false,
    'db' => ['host' => 'localhost', 'name' => 'quickpos', 'user' => 'DB_USER', 'pass' => 'DB_PASSWORD'],
    'sms' => [
        'mode'     => 'api',           // 'api' (username/password), 'url' (esmsqk key) or 'off'
        'username' => 'YOUR_ESMS_USERNAME',
        'password' => 'YOUR_ESMS_PASSWORD',
        'esmsqk'   => '',              // only for mode 'url'
        'mask'     => '',              // your approved sender mask (max 11 chars), '' = default
    ],
];
