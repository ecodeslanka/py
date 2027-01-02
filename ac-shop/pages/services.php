<?php
$days = (int)setting('service_reminder_days', 3);

if ($action === 'sms' && is_post()) {
    check_csrf();
    $ids = $id ? [$id] : array_map('intval', (array)($_POST['ids'] ?? []));
    $sent = 0; $fail = 0; $nomob = 0;
    foreach ($ids as $sid) {
        [$mobile, $msg] = service_sms_text($sid);
        if (!$mobile) { $nomob++; continue; }
        [$ok] = sms_send($mobile, $msg, 'service');
        if ($ok) { $sent++; q("UPDATE service_schedules SET sms_sent_at=NOW() WHERE id=?", [$sid]); } else $fail++;
    }
    if (!sms_enabled()) flash('error', 'SMS is disabled. Turn it on in SMS Settings.');
    else flash($fail ? 'error' : 'success', "SMS sent: $sent" . ($fail ? ", failed: $fail" : '') . ($nomob ? ", no mobile: $nomob" : ''));
    redirect(post('back') ?: 'services');
}

if ($action === 'done' && is_post()) {
    check_csrf();
    q("UPDATE service_schedules SET status='done', done_date=CURDATE() WHERE id=?", [$id]);
    flash('success', 'Service marked as done.');
    redirect(post('back') ?: 'services');
}

if ($action === 'delete' && is_post()) {
    check_csrf();
    require_delete();
    q("DELETE FROM service_schedules WHERE id=?", [$id]);
    flash('success', 'Service deleted.');
    redirect('services');
}

if (in_array($action, ['add', 'edit'], true)) {
    $s = $action === 'edit' ? row("SELECT s.*, c.name cname, c.mobile cmobile, i.doc_no FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id LEFT JOIN invoices i ON i.id=s.invoice_id WHERE s.id=?", [$id])
        : ['customer_id' => (int)get('customer'), 'item_name' => '', 'serial_no' => '', 'label' => 'Service', 'due_date' => date('Y-m-d'), 'status' => 'pending', 'done_date' => null, 'technician' => '', 'notes' => '', 'invoice_id' => null, 'doc_no' => null, 'sms_sent_at' => null];
    if (!$s) redirect('services');
    if (is_post()) {
        check_csrf();
        $status = in_array(post('status'), ['pending', 'done', 'cancelled'], true) ? post('status') : 'pending';
        $done = $status === 'done' ? (post('done_date') ?: date('Y-m-d')) : null;
        if ($action === 'add') {
            $cid = (int)post('customer_id');
            if (!$cid && post('cust_name') !== '') { q("INSERT INTO customers (name, mobile, address) VALUES (?,?,?)", [post('cust_name'), post('cust_mobile'), post('cust_address')]); $cid = (int)db()->lastInsertId(); }
            if (!$cid || post('item_name') === '' || !post('due_date')) { flash('error', 'Customer, item and due date are required.'); redirect('services/add'); }
            q("INSERT INTO service_schedules (customer_id, item_name, serial_no, label, due_date, status, done_date, technician, notes) VALUES (?,?,?,?,?,?,?,?,?)",
                [$cid, post('item_name'), post('serial_no'), post('label') ?: 'Service', post('due_date'), $status, $done, post('technician'), post('notes')]);
            // optional repeat
            $rep = (int)post('repeat_count'); $every = (int)post('repeat_every');
            for ($k = 1; $k <= min($rep, 24) && $every > 0; $k++) {
                q("INSERT INTO service_schedules (customer_id, item_name, serial_no, label, due_date) VALUES (?,?,?,?,?)",
                    [$cid, post('item_name'), post('serial_no'), (post('label') ?: 'Service') . ' ' . ($k + 1), date('Y-m-d', strtotime(post('due_date') . " +" . ($every * $k) . " months"))]);
            }
            flash('success', 'Service scheduled.');
        } else {
            q("UPDATE service_schedules SET label=?, item_name=?, serial_no=?, due_date=?, status=?, done_date=?, technician=?, notes=? WHERE id=?",
                [post('label'), post('item_name'), post('serial_no'), post('due_date'), $status, $done, post('technician'), post('notes'), $id]);
            flash('success', 'Service updated.');
        }
        redirect('services');
    }
    $customers = $action === 'add' ? rows("SELECT id, name, mobile FROM customers ORDER BY name LIMIT 2000") : [];
    layout_start($action === 'add' ? 'Schedule Service' : 'Service', 'services', ['back' => 'services']);
    ?>
    <div class="grid split">
    <form class="card" method="post"><?= csrf_field() ?>
      <div class="card-h"><h2><?= $action === 'add' ? 'Set up service manually' : e($s['label']) . ' — ' . e($s['item_name']) ?></h2><?= status_badge($s['status']) ?></div>
      <div class="card-b grid g2">
        <?php if ($action === 'add'): ?>
          <div class="field span2"><label>Existing customer</label><select name="customer_id" id="svc_cust"><option value="0">— New customer —</option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $s['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name'] . ($c['mobile'] ? ' · ' . $c['mobile'] : '')) ?></option><?php endforeach; ?></select></div>
          <div class="field" data-show-when="svc_cust:0"><label>New customer name</label><input type="text" name="cust_name"></div>
          <div class="field" data-show-when="svc_cust:0"><label>Mobile</label><input type="tel" name="cust_mobile"></div>
          <div class="field span2" data-show-when="svc_cust:0"><label>Address</label><input type="text" name="cust_address"></div>
        <?php endif; ?>
        <div class="field"><label>Item / AC unit *</label><input type="text" name="item_name" required value="<?= e($s['item_name']) ?>"></div>
        <div class="field"><label>Serial no</label><input type="text" name="serial_no" value="<?= e($s['serial_no']) ?>"></div>
        <div class="field"><label>Service label</label><input type="text" name="label" value="<?= e($s['label']) ?>"></div>
        <div class="field"><label>Due date *</label><input type="date" name="due_date" required value="<?= e($s['due_date']) ?>"></div>
        <div class="field"><label>Status</label><select name="status" id="svc_status"><?php foreach (['pending', 'done', 'cancelled'] as $o): ?><option value="<?= $o ?>" <?= $s['status'] === $o ? 'selected' : '' ?>><?= ucfirst($o) ?></option><?php endforeach; ?></select></div>
        <div class="field" data-show-when="svc_status:done"><label>Done date</label><input type="date" name="done_date" value="<?= e($s['done_date'] ?: date('Y-m-d')) ?>"></div>
        <div class="field"><label>Technician</label><input type="text" name="technician" value="<?= e($s['technician']) ?>"></div>
        <div class="field span2"><label>Notes</label><textarea name="notes" rows="3"><?= e($s['notes']) ?></textarea></div>
        <?php if ($action === 'add'): ?>
          <div class="field"><label>Repeat: more services</label><input type="number" name="repeat_count" min="0" max="24" value="0"></div>
          <div class="field"><label>Every (months)</label><input type="number" name="repeat_every" min="0" value="3"></div>
        <?php endif; ?>
        <div class="btns span2"><button class="btn primary">Save</button><?php if ($action === 'edit' && is_admin()): ?><?php endif; ?></div>
      </div>
    </form>
    <?php if ($action === 'edit'): [$mob, $msg] = service_sms_text($id); ?>
    <div>
      <div class="card"><div class="card-h"><h2>Customer</h2></div><div class="card-b">
        <dl class="kv"><dt>Name</dt><dd><a href="<?= e(url('customers/view/' . $s['customer_id'])) ?>"><?= e($s['cname']) ?></a></dd><dt>Mobile</dt><dd><?= $s['cmobile'] ? '<a href="tel:' . e($s['cmobile']) . '">' . e($s['cmobile']) . '</a>' : '-' ?></dd>
          <?php if ($s['doc_no']): ?><dt>Invoice</dt><dd><a href="<?= e(url('invoices/view/' . $s['invoice_id'])) ?>"><?= e($s['doc_no']) ?></a></dd><?php endif; ?>
          <dt>Last SMS</dt><dd><?= fdatetime($s['sms_sent_at']) ?></dd></dl>
      </div></div>
      <form class="card" method="post" action="<?= e(url('services/sms/' . $id)) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="services/edit/<?= $id ?>">
        <div class="card-h"><h2>Reminder SMS</h2></div><div class="card-b"><p class="muted" style="margin-top:0"><?= e($msg) ?></p><button class="btn primary block" <?= $mob && sms_enabled() ? '' : 'disabled' ?>><?= icon('send', 16) ?> Send reminder</button></div></form>
      <?php if (is_admin()): ?><?= delete_btn('services/delete/' . $id, 'Delete this service') ?><?php endif; ?>
    </div>
    <?php endif; ?>
    </div>
    <?php
    layout_end('services');
    return;
}

/* ---------- waiting for installation ---------- */
$awaitN = awaiting_installation_count();
if (get('f') === 'install') {
    $list = rows("SELECT i.id, i.doc_no, i.doc_date, c.name cname, c.mobile cmobile, c.address caddress,
        GROUP_CONCAT(ii.name SEPARATOR ', ') items FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.id LEFT JOIN customers c ON c.id=i.customer_id
        WHERE i.doc_type='invoice' AND i.installation_date IS NULL AND ii.service_plan IS NOT NULL AND ii.service_plan <> '[]'
        GROUP BY i.id, i.doc_no, i.doc_date, c.name, c.mobile, c.address ORDER BY i.doc_date");
    layout_start('AC Services', 'services');
    services_chips('install', $days, $awaitN);
    ?>
    <div class="card"><div class="card-h"><h2>Waiting for installation (<?= count($list) ?>)</h2></div>
      <table class="tbl cards">
        <thead><tr><th>Invoice</th><th>Customer</th><th>Items</th><th>Sold</th><th>Installation date</th></tr></thead>
        <tbody><?php foreach ($list as $r): ?>
          <tr><td class="t-main"><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><b><?= e($r['doc_no']) ?></b></a></td>
            <td data-l="Customer"><?= e($r['cname'] ?: 'Walk-in') ?><br><small><?= $r['cmobile'] ? '<a href="tel:' . e($r['cmobile']) . '">' . e($r['cmobile']) . '</a>' : '' ?> <?= e($r['caddress']) ?></small></td>
            <td data-l="Items"><?= e($r['items']) ?></td>
            <td data-l="Sold" class="nowrap"><?= fdate($r['doc_date']) ?></td>
            <td data-l="Installed on"><form method="post" action="<?= e(url('invoices/install/' . $r['id'])) ?>" class="btns" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="back" value="services?f=install">
              <input type="date" name="installation_date" value="<?= date('Y-m-d') ?>" required style="width:160px"><button class="btn sm green"><?= icon('check', 15) ?> Set</button></form></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      <?= $list ? '' : '<div class="empty">' . icon('check', 30) . 'Every sold AC with a service plan has an installation date.</div>' ?>
    </div>
    <?php
    layout_end('services');
    return;
}

function services_chips(string $f, int $days, int $awaitN): void
{
    $nc = notif_counts();
    echo '<div class="chips" style="margin-bottom:12px">';
    foreach (['due' => 'Due now (' . ($nc['overdue'] + $nc['today'] + $nc['upcoming']) . ')', 'overdue' => 'Overdue (' . $nc['overdue'] . ')', 'today' => 'Today (' . $nc['today'] . ')', 'upcoming' => "Next $days days (" . $nc['upcoming'] . ')', 'month' => 'Next 30 days', 'pending' => 'All pending', 'done' => 'Completed', 'all' => 'All', 'install' => 'Waiting for installation (' . $awaitN . ')'] as $k => $v) {
        echo '<a href="?f=' . $k . '" class="' . ($f === $k ? 'on' : '') . '">' . e($v) . '</a>';
    }
    echo '</div>';
}

/* ---------- list ---------- */
$f = get('f', 'due');
$s = get('s');
$where = []; $p = [];
switch ($f) {
    case 'overdue': $where[] = "s.status='pending' AND s.due_date < CURDATE()"; break;
    case 'today': $where[] = "s.status='pending' AND s.due_date = CURDATE()"; break;
    case 'upcoming': $where[] = "s.status='pending' AND s.due_date > CURDATE() AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL $days DAY)"; break;
    case 'month': $where[] = "s.status='pending' AND s.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"; break;
    case 'pending': $where[] = "s.status='pending'"; break;
    case 'done': $where[] = "s.status='done'"; break;
    case 'all': $where[] = '1=1'; break;
    default: $f = 'due'; $where[] = "s.status='pending' AND s.due_date <= DATE_ADD(CURDATE(), INTERVAL $days DAY)";
}
if ($s !== '') { $where[] = '(c.name LIKE ? OR c.mobile LIKE ? OR s.serial_no LIKE ? OR s.item_name LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id WHERE $w", $p), 50);
$list = rows("SELECT s.*, c.name cname, c.mobile cmobile, c.address caddress, i.doc_no FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id LEFT JOIN invoices i ON i.id=s.invoice_id
  WHERE $w ORDER BY " . ($f === 'done' ? 's.done_date DESC' : 's.due_date ASC') . " LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$nc = notif_counts();
$back = 'services?' . http_build_query(['f' => $f, 's' => $s]);
layout_start('AC Services', 'services');
?>
<?php services_chips($f, $days, $awaitN); ?>
<div class="card">
  <div class="card-h">
    <form class="filters" style="flex:1"><input type="hidden" name="f" value="<?= e($f) ?>"><div class="field grow"><input type="search" name="s" placeholder="Customer, mobile, item or serial" value="<?= e($s) ?>"></div><button class="btn"><?= icon('search', 16) ?></button></form>
    <a class="btn" href="<?= e(url('services/add')) ?>"><?= icon('plus', 16) ?> Add service</a>
  </div>
  <form method="post" action="<?= e(url('services/sms')) ?>" id="bulk"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
  <table class="tbl cards">
    <thead><tr><th style="width:30px"><input type="checkbox" id="chkall"></th><th>Customer</th><th>Item</th><th>Service</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r):
        $late = $r['status'] === 'pending' && $r['due_date'] < date('Y-m-d');
        $tod = $r['status'] === 'pending' && $r['due_date'] === date('Y-m-d'); ?>
      <tr>
        <td data-l="Select"><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>" class="chk" style="width:18px;height:18px"></td>
        <td class="t-main"><b><?= e($r['cname'] ?: '-') ?></b><small><?= $r['cmobile'] ? '<a href="tel:' . e($r['cmobile']) . '">' . e($r['cmobile']) . '</a>' : '' ?> <?= e($r['caddress']) ?></small></td>
        <td data-l="Item"><?= e($r['item_name']) ?><?= $r['serial_no'] ? '<br><small>SN ' . e($r['serial_no']) . '</small>' : '' ?></td>
        <td data-l="Service"><?= e($r['label']) ?><?= $r['doc_no'] ? '<br><small><a href="' . e(url('invoices/view/' . $r['invoice_id'])) . '">' . e($r['doc_no']) . '</a></small>' : '' ?></td>
        <td data-l="Due" class="nowrap <?= $late ? 'text-red b' : ($tod ? 'b' : '') ?>"><?= fdate($r['due_date']) ?><?= $r['sms_sent_at'] ? '<br><small>SMS ' . fdate($r['sms_sent_at']) . '</small>' : '' ?></td>
        <td data-l="Status"><?= $late ? status_badge('overdue') : ($tod ? status_badge('today') : status_badge($r['status'])) ?></td>
        <td class="acts">
          <?php if ($r['status'] === 'pending'): ?><button class="btn sm green" formaction="<?= e(url('services/done/' . $r['id'])) ?>" title="Mark done"><?= icon('check', 16) ?></button>
          <button class="btn sm" formaction="<?= e(url('services/sms/' . $r['id'])) ?>" title="Send SMS"><?= icon('sms', 16) ?></button><?php endif; ?>
          <a class="btn sm ghost" href="<?= e(url('services/edit/' . $r['id'])) ?>"><?= icon('edit', 16) ?></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($list): ?><div class="card-b btns" style="border-top:1px solid var(--line-2)"><button class="btn primary" onclick="return document.querySelectorAll('.chk:checked').length ? confirm('Send reminder SMS to selected customers?') : (alert('Select services first'), false)"><?= icon('send', 16) ?> SMS selected</button><span class="muted"><?= $pg['total'] ?> services</span></div><?php endif; ?>
  </form>
  <?= $list ? pager_links($pg) : '<div class="empty">' . icon('wrench', 34) . 'No services here.</div>' ?>
</div>
<script>document.getElementById('chkall')?.addEventListener('change', e => document.querySelectorAll('.chk').forEach(c => c.checked = e.target.checked));</script>
<?php layout_end('services');
