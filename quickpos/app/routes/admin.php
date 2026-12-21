<?php
// Super admin (platform owner) API: /api/admin/*  - separate login from shop users.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function admin_auth(bool $allowMustChange = false): array
{
    static $a = null;
    if ($a === null) {
        $t = bearer_token();
        if ($t === '') fail('Please log in', 401);
        $a = row('SELECT a.* FROM admin_tokens t JOIN super_admins a ON a.id = t.admin_id
                  WHERE t.token_hash = ? AND t.expires_at > NOW() AND a.active = 1', [hash('sha256', $t)]);
        if (!$a) { $a = null; fail('Session expired. Please log in again.', 401); }
    }
    if ($a['must_change'] && !$allowMustChange) fail('Please change the default password first', 428);
    return $a;
}

function admin_log(string $action, ?int $shopId = null, string $details = ''): void
{
    $id = null;
    try { $id = (int)admin_auth(true)['id']; } catch (Throwable $e) {}
    q('INSERT INTO admin_log (admin_id, action, shop_id, details, ip) VALUES (?,?,?,?,?)',
        [$id, $action, $shopId, mb_substr($details, 0, 255), substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);
}

function admin_public(array $a): array
{
    return ['id' => (int)$a['id'], 'username' => $a['username'], 'name' => $a['name'], 'must_change' => (bool)$a['must_change']];
}

function admin_shop(int $id): array
{
    $s = row('SELECT * FROM shops WHERE id = ?', [$id]);
    if (!$s) fail('Shop not found', 404);
    return $s;
}

return [
    'admin/login' => function () {
        $user = in_str('username');
        $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
        $fails = (int)val('SELECT COUNT(*) FROM admin_log WHERE action = "login_failed" AND ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)', [$ip]);
        if ($fails >= 8) fail('Too many failed logins. Try again in 15 minutes.', 429);
        $a = row('SELECT * FROM super_admins WHERE username = ? AND active = 1', [$user]);
        if (!$a || !password_verify(in_str('password'), $a['password_hash'])) {
            q('INSERT INTO admin_log (action, details, ip) VALUES ("login_failed", ?, ?)', [mb_substr($user, 0, 50), $ip]);
            fail('Wrong username or password', 401);
        }
        $token = bin2hex(random_bytes(32));
        q('INSERT INTO admin_tokens (admin_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 12 HOUR))', [$a['id'], hash('sha256', $token)]);
        q('UPDATE super_admins SET last_login = NOW() WHERE id = ?', [$a['id']]);
        q('INSERT INTO admin_log (admin_id, action, ip) VALUES (?, "login", ?)', [$a['id'], $ip]);
        return ['token' => $token, 'admin' => admin_public($a)];
    },

    'admin/logout' => function () {
        q('DELETE FROM admin_tokens WHERE token_hash = ?', [hash('sha256', bearer_token())]);
        return [];
    },

    'admin/me' => function () {
        return ['admin' => admin_public(admin_auth(true))];
    },

    'admin/change-password' => function () {
        $a = admin_auth(true);
        if (!password_verify(in_str('current_password'), $a['password_hash'])) fail('Current password is wrong', 422);
        $pw = in_str('password');
        if (strlen($pw) < 8) fail('New password must be at least 8 characters', 422);
        if ($pw !== in_str('password_confirm')) fail('Passwords do not match', 422);
        if ($pw === in_str('current_password') || $pw === 'admin123') fail('Choose a new password', 422);
        q('UPDATE super_admins SET password_hash = ?, must_change = 0 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $a['id']]);
        admin_log('change_password');
        return ['admin' => admin_public(row('SELECT * FROM super_admins WHERE id = ?', [$a['id']]))];
    },

    'admin/dashboard' => function () {
        admin_auth();
        $m = date('Y-m-01');
        $sales = fn($where, $p) => row("SELECT COUNT(*) AS bills, COALESCE(SUM(total),0) AS total FROM sales WHERE status = 'completed' AND $where", $p);
        $days = rows('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM shops WHERE created_at >= ? GROUP BY DATE(created_at)', [date('Y-m-d', strtotime('-13 days'))]);
        $byDay = array_column($days, 'n', 'd');
        $chart = [];
        for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $chart[] = ['date' => $d, 'n' => (int)($byDay[$d] ?? 0)]; }
        return [
            'shops' => [
                'total' => (int)val('SELECT COUNT(*) FROM shops'),
                'verified' => (int)val('SELECT COUNT(*) FROM shops WHERE is_verified = 1'),
                'active' => (int)val('SELECT COUNT(*) FROM shops WHERE is_verified = 1 AND status = "active" AND (expires_at IS NULL OR expires_at >= CURDATE())'),
                'suspended' => (int)val('SELECT COUNT(*) FROM shops WHERE status = "suspended"'),
                'expired' => (int)val('SELECT COUNT(*) FROM shops WHERE expires_at < CURDATE()'),
                'expiring' => (int)val('SELECT COUNT(*) FROM shops WHERE expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'),
                'new_month' => (int)val('SELECT COUNT(*) FROM shops WHERE created_at >= ?', [$m]),
                'active_today' => (int)val('SELECT COUNT(DISTINCT shop_id) FROM sales WHERE sold_at >= CURDATE()'),
            ],
            'users' => (int)val('SELECT COUNT(*) FROM users WHERE active = 1'),
            'items' => (int)val('SELECT COUNT(*) FROM items WHERE active = 1'),
            'sales_today' => $sales('sold_at >= CURDATE()', []),
            'sales_month' => $sales('sold_at >= ?', [$m]),
            'sms' => [
                'mode' => cfg('sms.mode'),
                'sent_month' => (int)val('SELECT COUNT(*) FROM sms_log WHERE status = "success" AND created_at >= ?', [$m]),
                'failed_month' => (int)val('SELECT COUNT(*) FROM sms_log WHERE status = "failed" AND created_at >= ?', [$m]),
            ],
            'signups' => $chart,
            'recent' => rows('SELECT id, name, mobile, is_verified, status, plan, created_at FROM shops ORDER BY id DESC LIMIT 6'),
        ];
    },

    'admin/shops' => function () {
        admin_auth();
        $w = '1';
        $p = [];
        $s = in_str('search');
        if ($s !== '') { $w .= ' AND (s.name LIKE ? OR s.mobile LIKE ? OR s.address LIKE ?)'; $x = '%' . ltrim($s, '0') . '%'; array_push($p, "%$s%", $x, "%$s%"); }
        switch (in_str('filter')) {
            case 'active': $w .= ' AND s.is_verified = 1 AND s.status = "active" AND (s.expires_at IS NULL OR s.expires_at >= CURDATE())'; break;
            case 'unverified': $w .= ' AND s.is_verified = 0'; break;
            case 'suspended': $w .= ' AND s.status = "suspended"'; break;
            case 'expired': $w .= ' AND s.expires_at < CURDATE()'; break;
            case 'expiring': $w .= ' AND s.expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'; break;
        }
        $shops = rows("SELECT s.id, s.name, s.mobile, s.address, s.is_verified, s.status, s.plan, s.expires_at, s.created_at,
                         (SELECT COUNT(*) FROM users u WHERE u.shop_id = s.id AND u.active = 1) AS users,
                         (SELECT COUNT(*) FROM items i WHERE i.shop_id = s.id AND i.active = 1) AS items,
                         (SELECT MAX(sold_at) FROM sales x WHERE x.shop_id = s.id) AS last_sale,
                         (SELECT COALESCE(SUM(total),0) FROM sales x WHERE x.shop_id = s.id AND x.status = 'completed' AND x.sold_at >= ?) AS month_sales
                       FROM shops s WHERE $w ORDER BY s.id DESC LIMIT 500", array_merge([date('Y-m-01')], $p));
        return ['shops' => $shops];
    },

    'admin/shop' => function () {
        admin_auth();
        $s = admin_shop(in_int('id'));
        $id = (int)$s['id'];
        $s['users'] = rows('SELECT id, name, mobile, role, active, created_at,
                              (SELECT MAX(last_used) FROM auth_tokens t WHERE t.user_id = users.id) AS last_seen
                            FROM users WHERE shop_id = ? ORDER BY role = "owner" DESC, name', [$id]);
        $s['stats'] = [
            'items' => (int)val('SELECT COUNT(*) FROM items WHERE shop_id = ? AND active = 1', [$id]),
            'customers' => (int)val('SELECT COUNT(*) FROM customers WHERE shop_id = ?', [$id]),
            'bills_total' => (int)val('SELECT COUNT(*) FROM sales WHERE shop_id = ? AND status = "completed"', [$id]),
            'sales_today' => money(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE shop_id = ? AND status = "completed" AND sold_at >= CURDATE()', [$id])),
            'sales_month' => money(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE shop_id = ? AND status = "completed" AND sold_at >= ?', [$id, date('Y-m-01')])),
            'sales_all' => money(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE shop_id = ? AND status = "completed"', [$id])),
            'last_sale' => val('SELECT MAX(sold_at) FROM sales WHERE shop_id = ?', [$id]),
            'grns' => (int)val('SELECT COUNT(*) FROM grns WHERE shop_id = ?', [$id]),
        ];
        $s['log'] = rows('SELECT l.action, l.details, l.created_at, a.username FROM admin_log l LEFT JOIN super_admins a ON a.id = l.admin_id
                          WHERE l.shop_id = ? ORDER BY l.id DESC LIMIT 20', [$id]);
        return ['shop' => $s];
    },

    'admin/shop-update' => function () {
        admin_auth();
        $s = admin_shop(in_int('id'));
        $status = in_str('status', $s['status']) === 'suspended' ? 'suspended' : 'active';
        $exp = in_str('expires_at');
        $exp = preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp) ? $exp : null;
        $plan = mb_substr(in_str('plan', $s['plan']) ?: 'trial', 0, 30);
        $verified = in_int('is_verified', (int)$s['is_verified']) ? 1 : 0;
        q('UPDATE shops SET status = ?, plan = ?, expires_at = ?, is_verified = ?, admin_note = ? WHERE id = ?',
            [$status, $plan, $exp, $verified, mb_substr(in_str('admin_note'), 0, 255), $s['id']]);
        if ($status === 'suspended' && $s['status'] !== 'suspended') {
            q('DELETE t FROM auth_tokens t JOIN users u ON u.id = t.user_id WHERE u.shop_id = ?', [$s['id']]); // log everyone out
        }
        $changes = [];
        foreach (['status' => $status, 'plan' => $plan, 'expires_at' => $exp, 'is_verified' => $verified] as $k => $v) {
            if ((string)$s[$k] !== (string)$v) $changes[] = "$k: " . ($s[$k] ?? '-') . ' → ' . ($v ?? '-');
        }
        admin_log('shop_update', (int)$s['id'], implode(', ', $changes) ?: 'note updated');
        return ['shop' => admin_shop((int)$s['id'])];
    },

    'admin/reset-owner-password' => function () {
        admin_auth();
        $s = admin_shop(in_int('id'));
        $pw = in_str('password');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
        $owner = row('SELECT id FROM users WHERE shop_id = ? AND role = "owner"', [$s['id']]);
        if (!$owner) fail('Owner not found', 404);
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $owner['id']]);
        q('DELETE FROM auth_tokens WHERE user_id = ?', [$owner['id']]);
        $sms = in_int('send_sms') ? send_sms($s['mobile'], cfg('app_name') . ": your password was reset by support. New password: $pw  Please change it after login.") : false;
        admin_log('reset_owner_password', (int)$s['id'], $sms ? 'sent by SMS' : '');
        return ['sms_sent' => $sms];
    },

    'admin/shop-delete' => function () {
        admin_auth();
        $s = admin_shop(in_int('id'));
        if (in_str('confirm_name') !== $s['name']) fail('Type the exact shop name to confirm', 422);
        $id = (int)$s['id'];
        db()->beginTransaction();
        foreach (['stock_logs', 'price_changes', 'batches', 'suppliers', 'grns', 'customers', 'customer_payments', 'expenses', 'counters'] as $t) {
            if ($t === 'grns') q('DELETE gi FROM grn_items gi JOIN grns g ON g.id = gi.grn_id WHERE g.shop_id = ?', [$id]);
            q("DELETE FROM $t WHERE shop_id = ?", [$id]);
        }
        q('DELETE FROM sales WHERE shop_id = ?', [$id]);       // sale_items / sale_payments cascade
        q('DELETE FROM shops WHERE id = ?', [$id]);           // users, tokens, items cascade
        q('DELETE FROM otps WHERE mobile = ?', [$s['mobile']]);
        db()->commit();
        admin_log('shop_delete', $id, $s['name'] . ' (0' . $s['mobile'] . ')');
        return [];
    },

    'admin/sms-log' => function () {
        admin_auth();
        return [
            'mode' => cfg('sms.mode'),
            'mask' => cfg('sms.mask'),
            'rows' => rows('SELECT id, mobile, message, transaction_id, status, LEFT(response, 300) AS response, created_at FROM sms_log ORDER BY id DESC LIMIT 200'),
        ];
    },

    'admin/sms-test' => function () {
        admin_auth();
        $m = norm_mobile(in_str('mobile'));
        if (!$m) fail('Enter a valid mobile number', 422);
        $ok = send_sms($m, in_str('message') ?: cfg('app_name') . ' SMS test');
        admin_log('sms_test', null, "0$m " . ($ok ? 'ok' : 'failed'));
        $last = row('SELECT status, response FROM sms_log ORDER BY id DESC LIMIT 1');
        return ['sent' => $ok, 'status' => $last['status'] ?? '', 'response' => $last['response'] ?? ''];
    },

    'admin/admins' => function () {
        admin_auth();
        return ['admins' => rows('SELECT id, username, name, active, must_change, last_login, created_at FROM super_admins ORDER BY id')];
    },

    'admin/admin-save' => function () {
        $me = admin_auth();
        $id = in_int('id');
        $username = strtolower(preg_replace('/[^A-Za-z0-9_.]/', '', in_str('username')));
        $name = mb_substr(in_str('name') ?: $username, 0, 100);
        if (strlen($username) < 3) fail('Username must be at least 3 letters', 422);
        if (val('SELECT id FROM super_admins WHERE username = ? AND id <> ?', [$username, $id])) fail('Username already used', 409);
        $pw = in_str('password');
        if ($id) {
            if ($id === (int)$me['id'] && !in_int('active', 1)) fail('You cannot disable yourself', 422);
            q('UPDATE super_admins SET username = ?, name = ?, active = ? WHERE id = ?', [$username, $name, in_int('active', 1) ? 1 : 0, $id]);
            if (!in_int('active', 1)) q('DELETE FROM admin_tokens WHERE admin_id = ?', [$id]);
            if ($pw !== '') {
                if (strlen($pw) < 8) fail('Password must be at least 8 characters', 422);
                q('UPDATE super_admins SET password_hash = ?, must_change = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            }
        } else {
            if (strlen($pw) < 8) fail('Password must be at least 8 characters', 422);
            q('INSERT INTO super_admins (username, name, password_hash, must_change) VALUES (?,?,?,1)', [$username, $name, password_hash($pw, PASSWORD_DEFAULT)]);
        }
        admin_log('admin_save', null, $username);
        return [];
    },

    'admin/activity' => function () {
        admin_auth();
        return ['rows' => rows('SELECT l.*, a.username, s.name AS shop_name FROM admin_log l LEFT JOIN super_admins a ON a.id = l.admin_id
                                LEFT JOIN shops s ON s.id = l.shop_id ORDER BY l.id DESC LIMIT 200')];
    },
];
