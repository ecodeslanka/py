<?php
// QuickPOS Cloud configuration.
// Values are read from environment variables first, so you can keep secrets out of this file.
// On shared hosting you can simply edit the default values below.

return [
    'app_name' => getenv('QP_APP_NAME') ?: 'QuickPOS Cloud',
    'debug'    => (getenv('QP_DEBUG') ?: '0') === '1',   // 1 = show OTP in API response when SMS is not configured
    'timezone' => getenv('QP_TZ') ?: 'Asia/Colombo',

    'db' => [
        'host' => getenv('QP_DB_HOST') ?: 'localhost',
        'port' => getenv('QP_DB_PORT') ?: '3306',
        'name' => getenv('QP_DB_NAME') ?: 'quickpos',
        'user' => getenv('QP_DB_USER') ?: 'root',
        'pass' => getenv('QP_DB_PASS') ?: '',
    ],

    // Dialog eSMS (https://e-sms.dialog.lk) - used to send registration / reset OTPs.
    // mode: 'api'  -> login + POST /api/v1/sms (username/password)
    //       'url'  -> GET /api/v1/message-via-url/create/url-campaign (esmsqk key)
    //       'off'  -> no SMS is sent (development only)
    'sms' => [
        'mode'      => getenv('QP_SMS_MODE') ?: 'off',
        'base_url'  => 'https://e-sms.dialog.lk',
        'username'  => getenv('QP_SMS_USER') ?: '',
        'password'  => getenv('QP_SMS_PASS') ?: '',
        'esmsqk'    => getenv('QP_SMS_KEY') ?: '',
        'mask'      => getenv('QP_SMS_MASK') ?: '',      // source address, max 11 chars ('' = default mask)
    ],

    'otp_ttl_minutes'   => 5,
    'otp_max_attempts'  => 5,
    'otp_resend_seconds'=> 60,
    'token_ttl_days'    => 30,
];
