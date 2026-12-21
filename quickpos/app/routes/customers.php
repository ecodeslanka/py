<?php
// Customers + credit payments + expenses.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function save_customer(array $c): array
{
    $sid = shop_id();
    $name = mb_substr(trim((string)($c['name'] ?? '')), 0, 150);
    if ($name === '') fail('Customer name is required', 422);
    $mobile = trim((string)($c['mobile'] ?? ''));
    $nm = norm_mobile($mobile);
    $mobile = $nm ? '0' . $nm : mb_substr($mobile, 0, 15);
    $id = (int)($c['id'] ?? 0);
    $uuid = !empty($c['uuid']) ? substr((string)$c['uuid'], 0, 40) : null;
    if (!$id && $uuid) $id = (int)val('SELECT id FROM customers WHERE shop_id = ? AND client_uuid = ?', [$sid, $uuid]);
    if (!$id && $mobile !== '') $id = (int)val('SELECT id FROM customers WHERE shop_id = ? AND mobile = ?', [$sid, $mobile]);
    if ($id) {
        q('UPDATE customers SET name = ?, mobile = ?, address = ? WHERE id = ? AND shop_id = ?', [$name, $mobile, mb_substr((string)($c['address'] ?? ''), 0, 255), $id, $sid]);
        if ($uuid) q('UPDATE customers SET client_uuid = COALESCE(client_uuid, ?) WHERE id = ?', [$uuid, $id]);
    } else {
        q('INSERT INTO customers (shop_id, client_uuid, name, mobile, address) VALUES (?,?,?,?,?)', [$sid, $uuid, $name, $mobile, mb_substr((string)($c['address'] ?? ''), 0, 255)]);
        $id = (int)db()->lastInsertId();
    }
    return row('SELECT * FROM customers WHERE id = ?', [$id]);
}

return [
    'customers/list' => function () {
        need_any(['customers', 'billing']);
        $s = in_str('search');
        $p = [shop_id()];
        $w = 'shop_id = ?';
        if ($s !== '') { $w .= ' AND (name LIKE ? OR mobile LIKE ?)'; array_push($p, "%$s%", "%$s%"); }
        if (in_str('filter') === 'credit') $w .= ' AND credit_balance > 0';
        return ['customers' => rows("SELECT * FROM customers WHERE $w ORDER BY name LIMIT 300", $p)];
    },

    'customers/save' => function () {
        need_any(['customers', 'billing']);
        return ['customer' => save_customer(input())];
    },

    'customers/get' => function () {
        need('customers');
        $c = row('SELECT * FROM customers WHERE id = ? AND shop_id = ?', [in_int('id'), shop_id()]);
        if (!$c) fail('Customer not found', 404);
        $c['sales'] = rows('SELECT id, invoice_no, total, credit_amount, status, sold_at FROM sales WHERE customer_id = ? ORDER BY sold_at DESC LIMIT 50', [$c['id']]);
        $c['payments'] = rows('SELECT * FROM customer_payments WHERE customer_id = ? ORDER BY id DESC LIMIT 50', [$c['id']]);
        return ['customer' => $c];
    },

    'customers/pay' => function () {
        need('customers');
        $amt = money(in_num('amount'));
        if ($amt <= 0) fail('Enter an amount', 422);
        db()->beginTransaction();
        $c = row('SELECT * FROM customers WHERE id = ? AND shop_id = ? FOR UPDATE', [in_int('id'), shop_id()]);
        if (!$c) fail('Customer not found', 404);
        q('INSERT INTO customer_payments (shop_id, customer_id, amount, method, note, user_id) VALUES (?,?,?,?,?,?)',
            [shop_id(), $c['id'], $amt, in_str('method', 'cash'), in_str('note'), auth()['id']]);
        q('UPDATE customers SET credit_balance = credit_balance - ? WHERE id = ?', [$amt, $c['id']]);
        db()->commit();
        return ['customer' => row('SELECT * FROM customers WHERE id = ?', [$c['id']])];
    },

    // ------------------------------------------------------------- expenses
    'expenses/list' => function () {
        need('expenses');
        $from = in_str('from', date('Y-m-01'));
        $to = in_str('to', date('Y-m-d'));
        $rows = rows('SELECT e.*, u.name AS user_name FROM expenses e LEFT JOIN users u ON u.id = e.user_id
                      WHERE e.shop_id = ? AND e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date DESC, e.id DESC', [shop_id(), $from, $to]);
        $byCat = rows('SELECT category, SUM(amount) AS total FROM expenses WHERE shop_id = ? AND expense_date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC', [shop_id(), $from, $to]);
        return ['expenses' => $rows, 'by_category' => $byCat, 'total' => money(array_sum(array_column($rows, 'amount')))];
    },

    'expenses/save' => function () {
        need('expenses');
        $amt = money(in_num('amount'));
        if ($amt <= 0) fail('Enter an amount', 422);
        $cat = mb_substr(in_str('category') ?: 'Other', 0, 60);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', in_str('expense_date')) ? in_str('expense_date') : date('Y-m-d');
        $id = in_int('id');
        if ($id) {
            q('UPDATE expenses SET category = ?, description = ?, amount = ?, method = ?, expense_date = ? WHERE id = ? AND shop_id = ?',
                [$cat, in_str('description'), $amt, in_str('method', 'cash'), $date, $id, shop_id()]);
        } else {
            q('INSERT INTO expenses (shop_id, category, description, amount, method, expense_date, user_id) VALUES (?,?,?,?,?,?,?)',
                [shop_id(), $cat, in_str('description'), $amt, in_str('method', 'cash'), $date, auth()['id']]);
        }
        return [];
    },

    'expenses/delete' => function () {
        need('expenses');
        q('DELETE FROM expenses WHERE id = ? AND shop_id = ?', [in_int('id'), shop_id()]);
        return [];
    },

    'expenses/categories' => function () {
        need('expenses');
        $default = ['Rent', 'Electricity', 'Water', 'Salary', 'Transport', 'Telephone / Internet', 'Repairs', 'Stationery', 'Food & Tea', 'Other'];
        $used = array_column(rows('SELECT DISTINCT category FROM expenses WHERE shop_id = ?', [shop_id()]), 'category');
        return ['categories' => array_values(array_unique(array_merge($default, $used)))];
    },
];
