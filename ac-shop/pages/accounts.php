<?php
/* Accounts — profit summary linked to sales / GRN / supplier payments, expenses, petty cash and cash book */

$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));
$cats = fn() => rows("SELECT * FROM expense_categories ORDER BY name");
$tabs = function (string $on) use ($from, $to) {
    $qs = '?from=' . urlencode($from) . '&to=' . urlencode($to);
    $t = ['accounts' => ['accounts', 'Summary'], 'expenses' => ['accounts/expenses', 'Expenses'], 'petty' => ['accounts/petty', 'Petty cash'], 'cashbook' => ['accounts/cashbook', 'Cash book']];
    if (is_admin()) $t['cats'] = ['accounts/categories', 'Categories'];
    $h = '<div class="chips" style="margin-bottom:12px">';
    foreach ($t as $k => [$u, $l]) $h .= '<a href="' . e(url($u . ($k === 'cats' ? '' : $qs))) . '" class="' . ($k === $on ? 'on' : '') . '">' . $l . '</a>';
    return $h . '</div>';
};
$period = function (string $act, array $extra = []) use ($from, $to) {
    $h = '<form class="filters card-b">';
    foreach ($extra as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<div class="field"><label>From</label><input type="date" name="from" value="' . e($from) . '"></div><div class="field"><label>To</label><input type="date" name="to" value="' . e($to) . '"></div>';
};

/* ---------------- expense categories ---------------- */
if ($action === 'categories') {
    require_admin();
    if (is_post()) {
        check_csrf();
        $eid = (int)post('id');
        if (post('do') === 'delete') {
            if (val("SELECT COUNT(*) FROM expenses WHERE category_id=?", [$eid])) flash('error', 'This category has expenses and cannot be deleted.');
            else { q("DELETE FROM expense_categories WHERE id=?", [$eid]); flash('success', 'Category deleted.'); }
        } elseif (post('name') !== '') {
            if (val("SELECT COUNT(*) FROM expense_categories WHERE name=? AND id<>?", [post('name'), $eid])) flash('error', 'That category already exists.');
            else {
                if ($eid) q("UPDATE expense_categories SET name=? WHERE id=?", [post('name'), $eid]);
                else q("INSERT INTO expense_categories (name) VALUES (?)", [post('name')]);
                flash('success', 'Category saved.');
            }
        }
        redirect('accounts/categories');
    }
    $list = rows("SELECT c.*, (SELECT COUNT(*) FROM expenses e WHERE e.category_id=c.id) n FROM expense_categories c ORDER BY name");
    $ed = $id ? row("SELECT * FROM expense_categories WHERE id=?", [$id]) : null;
    layout_start('Expense Categories', 'expenses', ['back' => 'accounts/expenses']);
    echo $tabs('cats');
    ?>
    <div class="grid split">
      <div class="card"><div class="card-h"><h2>Categories</h2></div>
        <ul class="list"><?php foreach ($list as $r): ?>
          <li><div class="grow"><b><?= e($r['name']) ?></b><small><?= (int)$r['n'] ?> expense(s)</small></div>
            <a class="btn sm" href="<?= e(url('accounts/categories/' . $r['id'])) ?>"><?= icon('edit', 15) ?></a>
            <form method="post" class="inline" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm ghost danger"><?= icon('trash', 15) ?></button></form></li>
        <?php endforeach; ?></ul>
      </div>
      <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($ed['id'] ?? 0) ?>">
        <div class="card-h"><h2><?= $ed ? 'Edit' : 'Add' ?> category</h2></div>
        <div class="card-b"><div class="field"><label>Name *</label><input type="text" name="name" required value="<?= e($ed['name'] ?? '') ?>"></div><button class="btn primary">Save</button></div>
      </form>
    </div>
    <?php
    layout_end('expenses');
    return;
}

/* ---------------- expense add / edit / delete ---------------- */
if ($action === 'expense-delete' && is_post()) {
    check_csrf();
    require_admin();
    delete_expense($id);
    flash('success', 'Expense deleted.');
    redirect('accounts/expenses');
}
if (in_array($action, ['expense-add', 'expense-edit'], true)) {
    $x = $action === 'expense-edit' ? row("SELECT * FROM expenses WHERE id=?", [$id]) : [
        'exp_date' => date('Y-m-d'), 'category_id' => null, 'description' => '', 'amount' => '', 'method' => get('method') === 'petty_cash' ? 'petty_cash' : 'cash',
        'reference' => '', 'job_id' => (int)get('job') ?: null, 'third_party_id' => (int)get('tp') ?: null,
    ];
    if (!$x) redirect('accounts/expenses');
    if (is_post()) {
        check_csrf();
        $d = ['exp_date' => post('exp_date') ?: date('Y-m-d'), 'category_id' => (int)post('category_id'), 'description' => post('description'), 'amount' => num(post('amount')),
              'method' => array_key_exists(post('method'), EXP_METHODS) ? post('method') : 'cash', 'reference' => post('reference'), 'job_id' => (int)post('job_id'), 'third_party_id' => (int)post('third_party_id')];
        if ($d['description'] === '' || $d['amount'] <= 0) flash('error', 'Enter a description and amount.');
        else {
            db()->beginTransaction();
            $eid = save_expense($d, $action === 'expense-edit' ? $id : 0);
            db()->commit();
            $warn = $d['method'] === 'petty_cash' && petty_cash_balance() < 0 ? ' Petty cash is now negative — add a top-up.' : '';
            flash($warn ? 'info' : 'success', 'Expense saved.' . $warn);
            redirect(get('back') === 'petty' ? 'accounts/petty' : ($d['job_id'] && $action === 'expense-add' ? 'jobs/view/' . $d['job_id'] : 'accounts/expenses'));
        }
        $x = array_merge($x, $_POST);
    }
    $jobs = rows("SELECT id, CONCAT(job_no, ' · ', title) name FROM jobs WHERE status NOT IN ('cancelled') OR id=? ORDER BY id DESC LIMIT 300", [(int)$x['job_id']]);
    layout_start($action === 'expense-add' ? 'New Expense' : 'Edit Expense', 'expenses', ['back' => 'accounts/expenses']);
    ?>
    <form class="card" method="post" style="max-width:720px"><?= csrf_field() ?>
      <div class="card-b grid g2">
        <div class="field span2"><label>Description *</label><input type="text" name="description" required value="<?= e($x['description']) ?>" placeholder="e.g. Electricity bill – June, Lorry hire"></div>
        <div class="field"><label>Amount *</label><input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount" required value="<?= e($x['amount']) ?>"></div>
        <div class="field"><label>Date</label><input type="date" name="exp_date" value="<?= e($x['exp_date']) ?>"></div>
        <div class="field"><label>Category</label><select name="category_id"><?= options($cats(), $x['category_id'], 'id', 'name', '— Uncategorised —') ?></select></div>
        <div class="field"><label>Paid by</label><select name="method"><?php foreach (EXP_METHODS as $k => $v): ?><option value="<?= $k ?>" <?= $x['method'] === $k ? 'selected' : '' ?>><?= $v ?><?= $k === 'petty_cash' ? ' (balance ' . money(petty_cash_balance(), false) . ')' : '' ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Link to job (optional)</label><select name="job_id" data-search><?= options($jobs, $x['job_id'], 'id', 'name', '— None —') ?></select></div>
        <div class="field"><label>Third-party company (optional)</label><select name="third_party_id"><?= options(third_parties_list(), $x['third_party_id'], 'id', 'name', '— None —') ?></select></div>
        <div class="field span2"><label>Reference / bill no</label><input type="text" name="reference" value="<?= e($x['reference']) ?>"></div>
        <div class="btns span2"><button class="btn primary"><?= icon('check', 16) ?> Save expense</button><a class="btn" href="<?= e(url('accounts/expenses')) ?>">Cancel</a></div>
      </div>
    </form>
    <?php
    layout_end('expenses');
    return;
}

/* ---------------- expenses list ---------------- */
if ($action === 'expenses') {
    $cat = (int)get('cat'); $m = get('method'); $s = get('s');
    $where = ['e.exp_date BETWEEN ? AND ?']; $p = [$from, $to];
    if ($cat) { $where[] = 'e.category_id=?'; $p[] = $cat; }
    if ($m !== '') { $where[] = 'e.method=?'; $p[] = $m; }
    if ($s !== '') { $where[] = '(e.description LIKE ? OR e.reference LIKE ? OR j.job_no LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    $w = implode(' AND ', $where);
    $pg = paginate((int)val("SELECT COUNT(*) FROM expenses e LEFT JOIN jobs j ON j.id=e.job_id WHERE $w", $p), 40);
    $list = rows("SELECT e.*, c.name cat, j.job_no, t.name tpname FROM expenses e LEFT JOIN expense_categories c ON c.id=e.category_id LEFT JOIN jobs j ON j.id=e.job_id LEFT JOIN third_parties t ON t.id=e.third_party_id WHERE $w ORDER BY e.exp_date DESC, e.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    $byCat = rows("SELECT COALESCE(c.name,'Uncategorised') name, SUM(e.amount) t FROM expenses e LEFT JOIN expense_categories c ON c.id=e.category_id LEFT JOIN jobs j ON j.id=e.job_id WHERE $w GROUP BY c.name ORDER BY t DESC", $p);
    $total = array_sum(array_column($byCat, 't'));
    layout_start('Expenses', 'expenses');
    echo $tabs('expenses');
    ?>
    <div class="stats">
      <div class="stat"><small>Expenses (period)</small><b><?= money($total) ?></b></div>
      <?php foreach (array_slice($byCat, 0, 3) as $c): ?><div class="stat"><small><?= e($c['name']) ?></small><b><?= money($c['t']) ?></b></div><?php endforeach; ?>
    </div>
    <div class="card">
      <div class="card-h"><h2>Expenses</h2><a class="btn primary" href="<?= e(url('accounts/expense-add')) ?>"><?= icon('plus', 16) ?> New expense</a></div>
      <?= $period('expenses') ?>
        <div class="field"><label>Category</label><select name="cat"><?= options($cats(), $cat, 'id', 'name', 'All') ?></select></div>
        <div class="field"><label>Paid by</label><select name="method"><option value="">All</option><?php foreach (EXP_METHODS as $k => $v): ?><option value="<?= $k ?>" <?= $m === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <div class="field grow"><label>Search</label><input type="search" name="s" value="<?= e($s) ?>" placeholder="Description, ref, job no"></div>
        <button class="btn"><?= icon('search', 16) ?> Filter</button>
      </form>
      <table class="tbl cards">
        <thead><tr><th>Expense</th><th>Date</th><th>Category</th><th>Paid by</th><th>Job</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody><?php foreach ($list as $x): ?>
          <tr>
            <td class="t-main"><b><?= e($x['description']) ?></b><small><?= e(trim($x['reference'] . ($x['tpname'] ? ' · ' . $x['tpname'] : ''), ' ·')) ?></small></td>
            <td data-l="Date"><?= fdate($x['exp_date']) ?></td>
            <td data-l="Category"><?= e($x['cat'] ?: '-') ?></td>
            <td data-l="Paid by"><span class="badge <?= $x['method'] === 'petty_cash' ? 'amber' : 'grey' ?>"><?= e(EXP_METHODS[$x['method']] ?? $x['method']) ?></span></td>
            <td data-l="Job"><?= $x['job_id'] ? '<a href="' . e(url('jobs/view/' . $x['job_id'])) . '">' . e($x['job_no']) . '</a>' : '-' ?></td>
            <td data-l="Amount" class="num b"><?= money($x['amount'], false) ?></td>
            <td class="acts"><a class="btn sm ghost" href="<?= e(url('accounts/expense-edit/' . $x['id'])) ?>"><?= icon('edit', 15) ?></a><?= is_admin() ? ' ' . delete_btn('accounts/expense-delete/' . $x['id']) : '' ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
      <?= $list ? pager_links($pg) : '<div class="empty">' . icon('money', 34) . 'No expenses in this period.</div>' ?>
    </div>
    <?php
    layout_end('expenses');
    return;
}

/* ---------------- petty cash ---------------- */
if ($action === 'petty-delete' && is_post()) {
    check_csrf();
    require_admin();
    $r = row("SELECT * FROM petty_cash WHERE id=?", [$id]);
    if ($r && $r['expense_id']) delete_expense((int)$r['expense_id']);
    elseif ($r) q("DELETE FROM petty_cash WHERE id=?", [$id]);
    flash('success', 'Entry deleted.');
    redirect('accounts/petty');
}
if ($action === 'petty') {
    if (is_post()) {
        check_csrf();
        $amt = num(post('amount'));
        if ($amt <= 0) flash('error', 'Enter an amount.');
        elseif (post('kind') === 'in') {
            q("INSERT INTO petty_cash (entry_date, entry_type, amount, description, created_by) VALUES (?,?,?,?,?)", [post('entry_date') ?: date('Y-m-d'), 'in', $amt, post('description') ?: 'Petty cash top-up', user()['id']]);
            flash('success', 'Petty cash topped up by ' . money($amt) . '.');
        } else {
            if (post('description') === '') flash('error', 'Enter what the money was spent on.');
            else {
                save_expense(['exp_date' => post('entry_date') ?: date('Y-m-d'), 'category_id' => (int)post('category_id'), 'description' => post('description'), 'amount' => $amt, 'method' => 'petty_cash', 'reference' => '', 'job_id' => (int)post('job_id'), 'third_party_id' => 0]);
                flash('success', 'Petty cash expense saved.');
            }
        }
        redirect('accounts/petty?from=' . urlencode($from) . '&to=' . urlencode($to));
    }
    $opening = (float)val("SELECT COALESCE(SUM(CASE WHEN entry_type='in' THEN amount ELSE -amount END),0) FROM petty_cash WHERE entry_date < ?", [$from]);
    $list = rows("SELECT p.*, u.username, c.name cat, j.job_no, e.job_id FROM petty_cash p LEFT JOIN users u ON u.id=p.created_by LEFT JOIN expenses e ON e.id=p.expense_id LEFT JOIN expense_categories c ON c.id=e.category_id LEFT JOIN jobs j ON j.id=e.job_id
        WHERE p.entry_date BETWEEN ? AND ? ORDER BY p.entry_date, p.id", [$from, $to]);
    $in = array_sum(array_map(fn($r) => $r['entry_type'] === 'in' ? (float)$r['amount'] : 0, $list));
    $out = array_sum(array_map(fn($r) => $r['entry_type'] === 'out' ? (float)$r['amount'] : 0, $list));
    $balNow = petty_cash_balance();
    $openJobs = rows("SELECT id, CONCAT(job_no, ' · ', title) name FROM jobs WHERE status NOT IN ('billed','cancelled') ORDER BY id DESC LIMIT 200");
    layout_start('Petty Cash', 'petty');
    echo $tabs('petty');
    ?>
    <div class="stats">
      <div class="stat"><small>Petty cash in hand</small><b class="<?= $balNow < 0 ? 'text-red' : '' ?>"><?= money($balNow) ?></b></div>
      <div class="stat"><small>Opening (<?= fdate($from) ?>)</small><b><?= money($opening) ?></b></div>
      <div class="stat"><small>Top-ups</small><b><?= money($in) ?></b></div>
      <div class="stat"><small>Spent</small><b><?= money($out) ?></b></div>
    </div>
    <div class="grid split">
      <div class="card"><div class="card-h"><h2>Petty cash book</h2></div>
        <?= $period('petty') ?><button class="btn"><?= icon('search', 16) ?> Show</button></form>
        <table class="tbl cards ledger">
          <thead><tr><th>Details</th><th>Date</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th><th></th></tr></thead>
          <tbody>
            <tr class="tot-row"><td class="t-main"><b>Opening balance</b></td><td data-l="Date"><?= fdate($from) ?></td><td data-l="In" class="num">-</td><td data-l="Out" class="num">-</td><td data-l="Balance" class="num"><?= money($opening, false) ?></td><td></td></tr>
            <?php $bal = $opening; foreach ($list as $r): $bal += $r['entry_type'] === 'in' ? $r['amount'] : -$r['amount']; ?>
            <tr>
              <td class="t-main"><b><?= e($r['description']) ?></b><small><?= e(trim(($r['cat'] ?: '') . ($r['job_no'] ? ' · ' . $r['job_no'] : '') . ' · ' . $r['username'], ' ·')) ?></small></td>
              <td data-l="Date"><?= fdate($r['entry_date']) ?></td>
              <td data-l="In" class="num text-green"><?= $r['entry_type'] === 'in' ? money($r['amount'], false) : '-' ?></td>
              <td data-l="Out" class="num"><?= $r['entry_type'] === 'out' ? money($r['amount'], false) : '-' ?></td>
              <td data-l="Balance" class="num b"><?= money($bal, false) ?></td>
              <td class="acts"><?php if ($r['expense_id']): ?><a class="btn sm ghost" href="<?= e(url('accounts/expense-edit/' . $r['expense_id'])) ?>"><?= icon('edit', 15) ?></a><?php endif; ?><?= is_admin() ? ' ' . delete_btn('accounts/petty-delete/' . $r['id']) : '' ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="tot-row"><td class="t-main"><b>Closing balance</b></td><td data-l="Date"><?= fdate($to) ?></td><td data-l="In" class="num"><?= money($in, false) ?></td><td data-l="Out" class="num"><?= money($out, false) ?></td><td data-l="Balance" class="num"><?= money($bal, false) ?></td><td></td></tr>
          </tbody>
        </table>
      </div>
      <div>
        <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="kind" value="out">
          <div class="card-h"><h2>Spend from petty cash</h2></div>
          <div class="card-b">
            <div class="field"><label>Spent on *</label><input type="text" name="description" required placeholder="e.g. Tea, bus fare, screws"></div>
            <div class="grid g2"><div class="field"><label>Amount *</label><input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount" required></div>
            <div class="field"><label>Date</label><input type="date" name="entry_date" value="<?= date('Y-m-d') ?>"></div></div>
            <div class="field"><label>Category</label><select name="category_id"><?= options($cats(), '', 'id', 'name', '— Uncategorised —') ?></select></div>
            <div class="field"><label>Job (optional)</label><select name="job_id" data-search><?= options($openJobs, '', 'id', 'name', '— None —') ?></select></div>
            <button class="btn primary"><?= icon('out', 16) ?> Save spending</button>
          </div>
        </form>
        <form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="kind" value="in">
          <div class="card-h"><h2>Top up petty cash</h2></div>
          <div class="card-b">
            <div class="grid g2"><div class="field"><label>Amount *</label><input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount" required></div>
            <div class="field"><label>Date</label><input type="date" name="entry_date" value="<?= date('Y-m-d') ?>"></div></div>
            <div class="field"><label>Note</label><input type="text" name="description" placeholder="Petty cash top-up"></div>
            <button class="btn"><?= icon('in', 16) ?> Add to petty cash</button>
          </div>
        </form>
      </div>
    </div>
    <?php
    layout_end('petty');
    return;
}

/* ---------------- shared period figures ---------------- */
$sales = (float)val("SELECT COALESCE(SUM(total),0) FROM invoices WHERE doc_type='invoice' AND doc_date BETWEEN ? AND ?", [$from, $to]);
$cogs = (float)val("SELECT COALESCE(SUM(ii.qty*ii.cost_price),0) FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.doc_type='invoice' AND i.doc_date BETWEEN ? AND ?", [$from, $to]);
$collBy = rows("SELECT p.method, SUM(p.amount) t FROM invoice_payments p JOIN invoices i ON i.id=p.invoice_id WHERE i.doc_type='invoice' AND COALESCE(p.paid_date, i.doc_date) BETWEEN ? AND ? GROUP BY p.method", [$from, $to]);
$coll = array_sum(array_column($collBy, 't'));
$expBy = rows("SELECT COALESCE(c.name,'Uncategorised') name, SUM(e.amount) t FROM expenses e LEFT JOIN expense_categories c ON c.id=e.category_id WHERE e.exp_date BETWEEN ? AND ? GROUP BY c.name ORDER BY t DESC", [$from, $to]);
$exp = array_sum(array_column($expBy, 't'));
$purch = (float)val("SELECT COALESCE(SUM(total),0) FROM grns WHERE grn_date BETWEEN ? AND ?", [$from, $to]);
$supPaid = (float)val("SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE pay_date BETWEEN ? AND ?", [$from, $to]);

/* ---------------- cash book ---------------- */
if ($action === 'cashbook') {
    $tx = [];
    foreach (rows("SELECT p.*, i.doc_no, i.id iid, COALESCE(p.paid_date, i.doc_date) d, c.name cname FROM invoice_payments p JOIN invoices i ON i.id=p.invoice_id LEFT JOIN customers c ON c.id=i.customer_id WHERE i.doc_type='invoice' AND COALESCE(p.paid_date, i.doc_date) BETWEEN ? AND ?", [$from, $to]) as $r)
        $tx[] = ['d' => $r['d'], 'k' => 'a' . $r['id'], 'what' => 'Sale receipt ' . $r['doc_no'], 'sub' => $r['cname'] ?: 'Walk-in', 'url' => 'invoices/view/' . $r['iid'], 'm' => $r['method'], 'in' => (float)$r['amount'], 'out' => 0];
    foreach (rows("SELECT p.*, s.name sname, g.grn_no FROM supplier_payments p JOIN suppliers s ON s.id=p.supplier_id LEFT JOIN grns g ON g.id=p.grn_id WHERE p.pay_date BETWEEN ? AND ?", [$from, $to]) as $r)
        $tx[] = ['d' => $r['pay_date'], 'k' => 'b' . $r['id'], 'what' => 'Supplier payment · ' . $r['sname'], 'sub' => $r['grn_no'] ?: ($r['reference'] ?: ''), 'url' => 'suppliers/view/' . $r['supplier_id'], 'm' => $r['method'], 'in' => 0, 'out' => (float)$r['amount']];
    foreach (rows("SELECT e.*, c.name cat FROM expenses e LEFT JOIN expense_categories c ON c.id=e.category_id WHERE e.method<>'petty_cash' AND e.exp_date BETWEEN ? AND ?", [$from, $to]) as $r)
        $tx[] = ['d' => $r['exp_date'], 'k' => 'c' . $r['id'], 'what' => 'Expense · ' . $r['description'], 'sub' => $r['cat'] ?: '', 'url' => 'accounts/expense-edit/' . $r['id'], 'm' => $r['method'], 'in' => 0, 'out' => (float)$r['amount']];
    foreach (rows("SELECT * FROM petty_cash WHERE entry_type='in' AND entry_date BETWEEN ? AND ?", [$from, $to]) as $r)
        $tx[] = ['d' => $r['entry_date'], 'k' => 'd' . $r['id'], 'what' => 'Petty cash top-up', 'sub' => $r['description'], 'url' => 'accounts/petty', 'm' => 'cash', 'in' => 0, 'out' => (float)$r['amount']];
    $m = get('method');
    if ($m !== '') $tx = array_values(array_filter($tx, fn($t) => $t['m'] === $m));
    usort($tx, fn($a, $b) => [$a['d'], $a['k']] <=> [$b['d'], $b['k']]);
    $tin = array_sum(array_column($tx, 'in')); $tout = array_sum(array_column($tx, 'out'));
    layout_start('Cash Book', 'accounts');
    echo $tabs('cashbook');
    ?>
    <div class="stats">
      <div class="stat"><small>Money in</small><b class="text-green"><?= money($tin) ?></b></div>
      <div class="stat"><small>Money out</small><b><?= money($tout) ?></b></div>
      <div class="stat"><small>Net movement</small><b class="<?= $tin - $tout < 0 ? 'text-red' : '' ?>"><?= money($tin - $tout) ?></b></div>
    </div>
    <div class="card">
      <?= $period('cashbook') ?>
        <div class="field"><label>Method</label><select name="method"><option value="">All</option><?php foreach (PAY_METHODS as $k => $v): ?><option value="<?= $k ?>" <?= $m === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <button class="btn"><?= icon('search', 16) ?> Show</button></form>
      <table class="tbl cards ledger">
        <thead><tr><th>Details</th><th>Date</th><th>Method</th><th class="num">In</th><th class="num">Out</th><th class="num">Running</th></tr></thead>
        <tbody><?php $run = 0; foreach ($tx as $t): $run += $t['in'] - $t['out']; ?>
          <tr><td class="t-main"><a href="<?= e(url($t['url'])) ?>"><b><?= e($t['what']) ?></b></a><small><?= e($t['sub']) ?></small></td>
            <td data-l="Date"><?= fdate($t['d']) ?></td><td data-l="Method"><?= e(EXP_METHODS[$t['m']] ?? $t['m']) ?></td>
            <td data-l="In" class="num text-green"><?= $t['in'] ? money($t['in'], false) : '-' ?></td><td data-l="Out" class="num"><?= $t['out'] ? money($t['out'], false) : '-' ?></td>
            <td data-l="Running" class="num b"><?= money($run, false) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      <?= $tx ? '' : '<div class="empty">No money movement in this period.</div>' ?>
    </div>
    <?php
    layout_end('accounts');
    return;
}

/* ---------------- summary ---------------- */
$recv = (float)val("SELECT COALESCE(SUM(balance),0) FROM invoices WHERE doc_type='invoice'");
$pay = (float)val("SELECT COALESCE(SUM(s.opening_balance + COALESCE((SELECT SUM(total) FROM grns g WHERE g.supplier_id=s.id),0) - COALESCE((SELECT SUM(amount) FROM supplier_payments p WHERE p.supplier_id=s.id),0)),0) FROM suppliers s");
$stockVal = (float)val("SELECT COALESCE(SUM(stock_qty*cost_price),0) FROM items WHERE is_service=0 AND stock_qty>0");
$gross = $sales - $cogs;
$net = $gross - $exp;
$jobsBilled = (int)val("SELECT COUNT(*) FROM jobs j JOIN invoices i ON i.id=j.invoice_id WHERE i.doc_date BETWEEN ? AND ?", [$from, $to]);
layout_start('Accounts', 'accounts');
echo $tabs('accounts');
?>
<div class="card"><?= $period('accounts') ?><button class="btn"><?= icon('search', 16) ?> Show</button></form></div>
<div class="stats">
  <div class="stat"><small>Sales</small><b><?= money($sales) ?></b></div>
  <div class="stat"><small>Gross profit</small><b><?= money($gross) ?></b></div>
  <div class="stat"><small>Expenses</small><b><?= money($exp) ?></b></div>
  <div class="stat"><small>Net profit</small><b class="<?= $net < 0 ? 'text-red' : 'text-green' ?>"><?= money($net) ?></b></div>
</div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>Profit &amp; loss</h2><small><?= fdate($from) ?> – <?= fdate($to) ?></small></div>
    <div class="card-b"><dl class="kv">
      <dt>Sales (invoices)</dt><dd><a href="<?= e(url('invoices?from=' . $from . '&to=' . $to)) ?>"><?= money($sales) ?></a></dd>
      <dt>Cost of goods sold</dt><dd>- <?= money($cogs) ?></dd>
      <dt><b>Gross profit</b></dt><dd><b><?= money($gross) ?></b> <small><?= $sales > 0 ? round($gross / $sales * 100, 1) . '%' : '' ?></small></dd>
      <?php foreach ($expBy as $c): ?><dt><?= e($c['name']) ?></dt><dd>- <?= money($c['t']) ?></dd><?php endforeach; ?>
      <dt><b>Total expenses</b></dt><dd><a href="<?= e(url('accounts/expenses?from=' . $from . '&to=' . $to)) ?>">- <?= money($exp) ?></a></dd>
      <dt><b>Net profit</b></dt><dd class="<?= $net < 0 ? 'text-red' : 'text-green' ?>"><b><?= money($net) ?></b></dd>
    </dl></div>
  </div>
  <div class="card"><div class="card-h"><h2>Cash flow</h2><a class="btn sm" href="<?= e(url('accounts/cashbook?from=' . $from . '&to=' . $to)) ?>">Cash book</a></div>
    <div class="card-b"><dl class="kv">
      <dt>Collections from sales</dt><dd class="text-green"><?= money($coll) ?></dd>
      <?php foreach ($collBy as $c): ?><dt>&nbsp;&nbsp;<?= e(PAY_METHODS[$c['method']] ?? $c['method']) ?></dt><dd><?= money($c['t']) ?></dd><?php endforeach; ?>
      <dt>Purchases (GRN)</dt><dd><a href="<?= e(url('grn?from=' . $from . '&to=' . $to)) ?>"><?= money($purch) ?></a></dd>
      <dt>Paid to suppliers</dt><dd>- <?= money($supPaid) ?></dd>
      <dt>Expenses paid</dt><dd>- <?= money($exp) ?></dd>
      <dt><b>Net cash</b></dt><dd><b><?= money($coll - $supPaid - $exp) ?></b></dd>
      <dt>Jobs billed</dt><dd><?= $jobsBilled ?></dd>
    </dl></div>
  </div>
  <div class="card"><div class="card-h"><h2>Position today</h2></div>
    <div class="card-b"><dl class="kv">
      <dt>Customer receivables</dt><dd class="<?= $recv > 0 ? 'text-red' : '' ?>"><a href="<?= e(url('invoices?status=unpaid')) ?>"><?= money($recv) ?></a></dd>
      <dt>Supplier payables</dt><dd class="<?= $pay > 0 ? 'text-red' : '' ?>"><a href="<?= e(url('suppliers?f=due')) ?>"><?= money($pay) ?></a></dd>
      <dt>Stock value (cost)</dt><dd><?= money($stockVal) ?></dd>
      <dt>Petty cash in hand</dt><dd><a href="<?= e(url('accounts/petty')) ?>"><?= money(petty_cash_balance()) ?></a></dd>
    </dl></div>
  </div>
  <div class="card"><div class="card-h"><h2>Quick actions</h2></div>
    <div class="card-b btns">
      <a class="btn primary" href="<?= e(url('accounts/expense-add')) ?>"><?= icon('plus', 16) ?> Expense</a>
      <a class="btn" href="<?= e(url('accounts/petty')) ?>"><?= icon('card', 16) ?> Petty cash</a>
      <a class="btn" href="<?= e(url('grn/new')) ?>"><?= icon('inbox', 16) ?> New GRN</a>
      <a class="btn" href="<?= e(url('suppliers?f=due')) ?>"><?= icon('truck', 16) ?> Pay suppliers</a>
    </div>
  </div>
</div>
<?php layout_end('accounts');
