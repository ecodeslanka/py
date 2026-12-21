<?php
// Shop settings and user management with permissions.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

return [
    'settings/get' => function () {
        auth();
        return ['shop' => row('SELECT * FROM shops WHERE id = ?', [shop_id()])];
    },

    'settings/save' => function () {
        need('settings');
        $name = mb_substr(in_str('name'), 0, 150);
        if ($name === '') fail('Shop name is required', 422);
        $width = in_int('printer_width', 58) === 80 ? 80 : 58;
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', in_str('invoice_prefix', 'INV'))) ?: 'INV';
        q('UPDATE shops SET name = ?, address = ?, email = ?, currency = ?, receipt_header = ?, receipt_footer = ?,
                printer_width = ?, print_sinhala = ?, allow_negative_stock = ?, invoice_prefix = ? WHERE id = ?', [
            $name, mb_substr(in_str('address'), 0, 255), mb_substr(in_str('email'), 0, 150), mb_substr(in_str('currency', 'Rs.'), 0, 10),
            mb_substr(in_str('receipt_header'), 0, 255), mb_substr(in_str('receipt_footer'), 0, 255),
            $width, in_int('print_sinhala', 1) ? 1 : 0, in_int('allow_negative_stock', 1) ? 1 : 0, substr($prefix, 0, 10), shop_id()]);
        return ['shop' => row('SELECT * FROM shops WHERE id = ?', [shop_id()])];
    },

    'users/list' => function () {
        need('users');
        $users = rows('SELECT id, name, mobile, role, permissions, active, created_at FROM users WHERE shop_id = ? ORDER BY role = "owner" DESC, name', [shop_id()]);
        foreach ($users as &$u) $u['permissions'] = json_decode($u['permissions'] ?? '[]', true) ?: [];
        return ['users' => $users, 'all_permissions' => ALL_PERMISSIONS];
    },

    'users/save' => function () {
        need('users');
        $sid = shop_id();
        $id = in_int('id');
        $name = mb_substr(in_str('name'), 0, 120);
        if ($name === '') fail('Name is required', 422);
        $mobile = norm_mobile(in_str('mobile'));
        if (!$mobile) fail('Enter a valid mobile number', 422);
        $perms = array_values(array_intersect(array_keys(ALL_PERMISSIONS), (array)(input()['permissions'] ?? [])));
        $pw = in_str('password');
        $other = row('SELECT id, shop_id FROM users WHERE mobile = ? AND id <> ?', [$mobile, $id]);
        if ($other) fail('This mobile number is already used by another account', 409);
        if ($id) {
            $u = row('SELECT * FROM users WHERE id = ? AND shop_id = ?', [$id, $sid]);
            if (!$u) fail('User not found', 404);
            if ($u['role'] === 'owner') {
                q('UPDATE users SET name = ? WHERE id = ?', [$name, $id]); // owner keeps login mobile & all permissions
            } else {
                q('UPDATE users SET name = ?, mobile = ?, permissions = ?, active = ? WHERE id = ?', [$name, $mobile, json_encode($perms), in_int('active', 1) ? 1 : 0, $id]);
                if (!in_int('active', 1)) q('DELETE FROM auth_tokens WHERE user_id = ?', [$id]);
            }
            if ($pw !== '') {
                if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            }
        } else {
            if (strlen($pw) < 6) fail('Password must be at least 6 characters', 422);
            q('INSERT INTO users (shop_id, name, mobile, password_hash, role, permissions) VALUES (?,?,?,?,?,?)',
                [$sid, $name, $mobile, password_hash($pw, PASSWORD_DEFAULT), 'staff', json_encode($perms)]);
        }
        return [];
    },

    'users/delete' => function () {
        need('users');
        $u = row('SELECT * FROM users WHERE id = ? AND shop_id = ?', [in_int('id'), shop_id()]);
        if (!$u) fail('User not found', 404);
        if ($u['role'] === 'owner') fail('The owner account cannot be removed', 422);
        q('UPDATE users SET active = 0 WHERE id = ?', [$u['id']]);
        q('DELETE FROM auth_tokens WHERE user_id = ?', [$u['id']]);
        return [];
    },
];
