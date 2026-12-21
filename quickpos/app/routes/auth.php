<?php
// Registration with SMS OTP, login, password reset.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function otp_send(string $mobile, string $purpose, string $shopName = '', bool $reuseRecent = false): array
{
    $last = row('SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM otps WHERE mobile = ? AND purpose = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$mobile, $purpose]);
    $wait = (int)cfg('otp_resend_seconds');
    // a code was sent moments ago and is still valid: just go to the code screen
    if ($reuseRecent && $last && (int)$last['age'] < $wait) return ['otp_sent' => true, 'mobile' => $mobile, 'resend_after' => $wait - (int)$last['age']];
    if ($last && (int)$last['age'] < $wait) fail('Please wait ' . ($wait - (int)$last['age']) . ' seconds before requesting a new code', 429);
    $count = (int)val('SELECT COUNT(*) FROM otps WHERE mobile = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$mobile]);
    if ($count >= 6) fail('Too many OTP requests. Try again later.', 429);

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    q('UPDATE otps SET used = 1 WHERE mobile = ? AND purpose = ? AND used = 0', [$mobile, $purpose]);
    q('INSERT INTO otps (mobile, purpose, code_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
        [$mobile, $purpose, password_hash($code, PASSWORD_DEFAULT), (int)cfg('otp_ttl_minutes')]);

    $app = cfg('app_name');
    $msg = $purpose === 'register'
        ? "$code is your $app verification code" . ($shopName ? " for $shopName" : '') . '. Valid ' . cfg('otp_ttl_minutes') . ' min. Do not share it.'
        : "$code is your $app password reset code. Valid " . cfg('otp_ttl_minutes') . ' min. Do not share it.';
    $sent = send_sms($mobile, $msg);

    $out = ['otp_sent' => $sent, 'mobile' => $mobile, 'resend_after' => $wait];
    if (!$sent) {
        if (cfg('sms.mode') === 'off' && cfg('debug')) $out['dev_otp'] = $code; // development helper only
        elseif (cfg('sms.mode') !== 'off') fail('Could not send the SMS. Please try again shortly.', 502);
    }
    return $out;
}

function otp_check(string $mobile, string $purpose, string $code): void
{
    $o = row('SELECT * FROM otps WHERE mobile = ? AND purpose = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$mobile, $purpose]);
    if (!$o || strtotime($o['expires_at']) < time()) fail('The code has expired. Please request a new one.', 422);
    if ((int)$o['attempts'] >= (int)cfg('otp_max_attempts')) fail('Too many wrong attempts. Request a new code.', 429);
    if (!password_verify($code, $o['code_hash'])) {
        q('UPDATE otps SET attempts = attempts + 1 WHERE id = ?', [$o['id']]);
        fail('Invalid code', 422);
    }
    q('UPDATE otps SET used = 1 WHERE id = ?', [$o['id']]);
}

function session_payload(int $userId): array
{
    $u = row('SELECT u.id, u.name, u.mobile, u.role, u.permissions, u.shop_id FROM users u WHERE u.id = ?', [$userId]);
    $perms = $u['role'] === 'owner' ? array_keys(ALL_PERMISSIONS) : (json_decode($u['permissions'] ?? '[]', true) ?: []);
    unset($u['permissions']);
    $shop = row('SELECT * FROM shops WHERE id = ?', [$u['shop_id']]);
    return ['user' => $u + ['perms' => $perms], 'shop' => $shop, 'all_permissions' => ALL_PERMISSIONS];
}

return [
    'auth/register' => function () {
        require_fields(['shop_name', 'mobile', 'password']);
        $mobile = norm_mobile(in_str('mobile'));
        if (!$mobile) fail('Enter a valid mobile number (07XXXXXXXX)', 422);
        $pw = in_str('password');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
        if ($pw !== in_str('password_confirm')) fail('Passwords do not match', 422);
        $shopName = mb_substr(in_str('shop_name'), 0, 150);
        $address = mb_substr(in_str('address'), 0, 255);
        $owner = mb_substr(in_str('owner_name') ?: $shopName, 0, 120);

        $exist = row('SELECT u.id, u.shop_id, s.is_verified FROM users u JOIN shops s ON s.id = u.shop_id WHERE u.mobile = ?', [$mobile]);
        if ($exist && $exist['is_verified']) fail('This mobile number is already registered. Please log in.', 409);

        db()->beginTransaction();
        if ($exist) { // unfinished registration -> update details and resend
            q('UPDATE shops SET name = ?, address = ? WHERE id = ?', [$shopName, $address, $exist['shop_id']]);
            q('UPDATE users SET name = ?, password_hash = ? WHERE id = ?', [$owner, password_hash($pw, PASSWORD_DEFAULT), $exist['id']]);
        } else {
            q('INSERT INTO shops (name, address, mobile, receipt_header) VALUES (?, ?, ?, ?)', [$shopName, $address, $mobile, $address]);
            $sid = (int)db()->lastInsertId();
            q('INSERT INTO users (shop_id, name, mobile, password_hash, role) VALUES (?, ?, ?, ?, ?)',
                [$sid, $owner, $mobile, password_hash($pw, PASSWORD_DEFAULT), 'owner']);
        }
        db()->commit();
        return otp_send($mobile, 'register', $shopName);
    },

    'auth/resend-otp' => function () {
        $mobile = norm_mobile(in_str('mobile'));
        $purpose = in_str('purpose', 'register') === 'reset' ? 'reset' : 'register';
        if (!$mobile) fail('Invalid mobile', 422);
        $u = row('SELECT u.id, s.is_verified FROM users u JOIN shops s ON s.id = u.shop_id WHERE u.mobile = ?', [$mobile]);
        if (!$u) fail('Mobile number not registered', 404);
        if ($purpose === 'register' && $u['is_verified']) fail('Already verified. Please log in.', 409);
        return otp_send($mobile, $purpose);
    },

    'auth/verify' => function () {
        $mobile = norm_mobile(in_str('mobile'));
        $u = row('SELECT u.id, u.shop_id FROM users u WHERE u.mobile = ? AND u.role = "owner"', [$mobile]);
        if (!$u) fail('Mobile number not registered', 404);
        otp_check($mobile, 'register', in_str('code'));
        q('UPDATE shops SET is_verified = 1 WHERE id = ?', [$u['shop_id']]);
        return ['token' => issue_token((int)$u['id'])] + session_payload((int)$u['id']);
    },

    'auth/login' => function () {
        $mobile = norm_mobile(in_str('mobile'));
        $u = $mobile ? row('SELECT u.*, s.is_verified FROM users u JOIN shops s ON s.id = u.shop_id WHERE u.mobile = ?', [$mobile]) : null;
        if (!$u || !password_verify(in_str('password'), $u['password_hash'])) fail('Wrong mobile number or password', 401);
        if (!$u['active']) fail('Your account is disabled. Contact the shop owner.', 403);
        shop_check((int)$u['shop_id']);
        if (!$u['is_verified']) {
            if ($u['role'] !== 'owner') fail('Shop is not verified yet. Ask the owner to verify the mobile number.', 403);
            $r = otp_send($mobile, 'register', '', true);
            return ['needs_verification' => true] + $r;
        }
        return ['token' => issue_token((int)$u['id'])] + session_payload((int)$u['id']);
    },

    'auth/forgot' => function () {
        $mobile = norm_mobile(in_str('mobile'));
        if (!$mobile || !val('SELECT id FROM users WHERE mobile = ?', [$mobile])) fail('Mobile number not registered', 404);
        return otp_send($mobile, 'reset');
    },

    'auth/reset' => function () {
        $mobile = norm_mobile(in_str('mobile'));
        $pw = in_str('password');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
        if ($pw !== in_str('password_confirm')) fail('Passwords do not match', 422);
        otp_check($mobile, 'reset', in_str('code'));
        $u = row('SELECT id, shop_id FROM users WHERE mobile = ?', [$mobile]);
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        q('DELETE FROM auth_tokens WHERE user_id = ?', [$u['id']]);
        q('UPDATE shops SET is_verified = 1 WHERE id = ? AND mobile = ?', [$u['shop_id'], $mobile]); // OTP proves ownership
        return ['token' => issue_token((int)$u['id'])] + session_payload((int)$u['id']);
    },

    'auth/me' => function () {
        return session_payload((int)auth()['id']);
    },

    'auth/logout' => function () {
        $t = bearer_token();
        if ($t) q('DELETE FROM auth_tokens WHERE token_hash = ?', [hash('sha256', $t)]);
        return [];
    },

    'auth/change-password' => function () {
        $u = auth();
        $full = row('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify(in_str('current_password'), $full['password_hash'])) fail('Current password is wrong', 422);
        $pw = in_str('password');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
        if ($pw !== in_str('password_confirm')) fail('Passwords do not match', 422);
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        return [];
    },
];
