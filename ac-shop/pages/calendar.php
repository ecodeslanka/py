<?php
/* Smart calendar — jobs, AC services and installations on one month view + day agenda */

$ym = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : date('Y-m');
$first = $ym . '-01';
$last = date('Y-m-t', strtotime($first));
$show = get('show', 'all');                       // all | jobs | services | installs | agreements
$tech = get('tech');
$today = date('Y-m-d');

// grid range: Monday before the 1st -> Sunday after the last day
$gStart = date('Y-m-d', strtotime($first . ' -' . ((int)date('N', strtotime($first)) - 1) . ' days'));
$gEnd = date('Y-m-d', strtotime($last . ' +' . (7 - (int)date('N', strtotime($last))) . ' days'));

$ev = [];   // date => list of events
$add = function (string $d, array $e) use (&$ev) { $ev[$d][] = $e; };

if ($show === 'all' || $show === 'jobs') {
    $p = [$gStart, $gEnd, $gStart, $gEnd];
    $tw = '';
    if ($tech !== '') { $tw = ' AND j.technician=?'; $p[] = $tech; }
    foreach (rows("SELECT j.id, j.job_no, j.title, j.job_date, j.due_date, j.status, j.technician, j.location, c.name cname, c.mobile cmobile, t.name tpname
        FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id LEFT JOIN third_parties t ON t.id=j.third_party_id
        WHERE j.status<>'cancelled' AND (j.job_date BETWEEN ? AND ? OR j.due_date BETWEEN ? AND ?)$tw", $p) as $j) {
        $base = ['kind' => 'job', 'url' => 'jobs/view/' . $j['id'], 'title' => $j['title'], 'no' => $j['job_no'], 'who' => $j['cname'], 'mobile' => $j['cmobile'],
                 'extra' => trim(($j['tpname'] ? $j['tpname'] . ' · ' : '') . ($j['technician'] ?: '') . ($j['location'] ? ' · ' . $j['location'] : ''), ' ·'), 'status' => $j['status']];
        if ($j['job_date'] >= $gStart && $j['job_date'] <= $gEnd) $add($j['job_date'], $base + ['label' => 'Job']);
        if ($j['due_date'] && $j['due_date'] !== $j['job_date'] && $j['due_date'] >= $gStart && $j['due_date'] <= $gEnd)
            $add($j['due_date'], array_merge($base, ['label' => 'Job due', 'late' => !in_array($j['status'], ['billed', 'completed'], true) && $j['due_date'] < $today]));
    }
}
if ($show === 'all' || $show === 'services') {
    $p = [$gStart, $gEnd];
    $tw = '';
    if ($tech !== '') { $tw = ' AND s.technician=?'; $p[] = $tech; }
    foreach (rows("SELECT s.id, s.item_name, s.label, s.due_date, s.status, s.serial_no, s.technician, c.name cname, c.mobile cmobile, i.doc_no
        FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id LEFT JOIN invoices i ON i.id=s.invoice_id
        WHERE s.status<>'cancelled' AND s.due_date BETWEEN ? AND ?$tw", $p) as $s) {
        $add($s['due_date'], ['kind' => 'service', 'label' => 'Service', 'url' => 'services/edit/' . $s['id'], 'title' => trim($s['item_name'] . ' — ' . $s['label'], ' —'), 'no' => $s['doc_no'],
            'who' => $s['cname'], 'mobile' => $s['cmobile'], 'extra' => trim(($s['serial_no'] ? 'SN ' . $s['serial_no'] : '') . ($s['technician'] ? ' · ' . $s['technician'] : ''), ' ·'),
            'status' => $s['status'], 'late' => $s['status'] === 'pending' && $s['due_date'] < $today]);
    }
}
if ($show === 'all' || $show === 'agreements') {
    $p = [$gStart, $gEnd];
    $tw = '';
    if ($tech !== '') { $tw = ' AND v.technician=?'; $p[] = $tech; }
    foreach (rows("SELECT v.*, a.agr_no, a.site, c.name cname, c.mobile cmobile, (SELECT SUM(qty) FROM agreement_units u WHERE u.agreement_id=a.id) nunits
        FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id LEFT JOIN customers c ON c.id=a.customer_id
        WHERE a.status<>'cancelled' AND v.status<>'cancelled' AND v.due_date BETWEEN ? AND ?$tw", $p) as $v) {
        $add($v['due_date'], ['kind' => 'agr', 'label' => 'Agreement visit', 'url' => 'agreements/view/' . $v['agreement_id'], 'title' => ($v['cname'] ?: $v['agr_no']) . ' — ' . ($v['kind'] === 'chemical' ? 'chemical' : 'regular') . ' service',
            'no' => $v['agr_no'], 'who' => '', 'mobile' => $v['cmobile'], 'extra' => trim((int)$v['nunits'] . ' unit(s)' . ($v['site'] ? ' · ' . $v['site'] : '') . ($v['technician'] ? ' · ' . $v['technician'] : '')),
            'status' => $v['status'], 'late' => $v['status'] === 'pending' && $v['due_date'] < $today]);
    }
}
$awaiting = [];
if ($show === 'all' || $show === 'installs') {
    foreach (rows("SELECT i.id, i.doc_no, i.installation_date, i.total, c.name cname, c.mobile cmobile, c.address caddress, j.technician,
        (SELECT GROUP_CONCAT(ii.name SEPARATOR ', ') FROM invoice_items ii WHERE ii.invoice_id=i.id) items
        FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN jobs j ON j.id=i.job_id
        WHERE i.doc_type='invoice' AND i.installation_date BETWEEN ? AND ?", [$gStart, $gEnd]) as $r) {
        if ($tech !== '' && $r['technician'] !== $tech) continue;
        $add($r['installation_date'], ['kind' => 'install', 'label' => $r['installation_date'] > $today ? 'Installation (planned)' : 'Installation', 'url' => 'invoices/view/' . $r['id'],
            'title' => mb_strimwidth((string)$r['items'], 0, 80, '…'), 'no' => $r['doc_no'], 'who' => $r['cname'], 'mobile' => $r['cmobile'], 'extra' => (string)$r['caddress'], 'status' => '']);
    }
    $awaiting = rows("SELECT i.id, i.doc_no, i.doc_date, c.name cname, c.mobile cmobile FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id
        WHERE i.doc_type='invoice' AND i.installation_date IS NULL ORDER BY i.doc_date LIMIT 30");
}
$techs = array_column(rows("SELECT DISTINCT technician t FROM jobs WHERE technician<>'' UNION SELECT DISTINCT technician FROM service_schedules WHERE technician<>'' UNION SELECT DISTINCT technician FROM agreement_visits WHERE technician<>'' ORDER BY 1"), 't');
$prev = date('Y-m', strtotime($first . ' -1 month'));
$next = date('Y-m', strtotime($first . ' +1 month'));
$qs = fn(array $o) => url('calendar?' . http_build_query(array_filter(array_merge(['m' => $ym, 'show' => $show !== 'all' ? $show : null, 'tech' => $tech ?: null], $o), fn($v) => $v !== null && $v !== '')));
$cnt = ['job' => 0, 'service' => 0, 'install' => 0, 'agr' => 0];
foreach ($ev as $d => $l) if ($d >= $first && $d <= $last) foreach ($l as $e) $cnt[$e['kind']]++;
$selDay = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('day')) ? get('day') : ($today >= $first && $today <= $last ? $today : $first);
layout_start('Calendar', 'calendar');
?>
<div class="chips" style="margin-bottom:12px">
  <?php foreach (['all' => 'Everything', 'jobs' => 'Jobs', 'services' => 'AC services', 'installs' => 'Installations', 'agreements' => 'Agreements'] as $k => $v): ?>
    <a href="<?= e($qs(['show' => $k === 'all' ? null : $k])) ?>" class="<?= $show === $k ? 'on' : '' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>
<div class="grid split cal-wrap">
  <div class="card">
    <div class="card-h cal-h">
      <a class="btn sm" href="<?= e($qs(['m' => $prev])) ?>" aria-label="Previous month">‹</a>
      <h2><?= date('F Y', strtotime($first)) ?></h2>
      <a class="btn sm" href="<?= e($qs(['m' => $next])) ?>" aria-label="Next month">›</a>
      <?php if ($ym !== date('Y-m')): ?><a class="btn sm ghost" href="<?= e($qs(['m' => date('Y-m')])) ?>">Today</a><?php endif; ?>
      <?php if ($techs): ?><form class="cal-tech"><input type="hidden" name="m" value="<?= e($ym) ?>"><?php if ($show !== 'all'): ?><input type="hidden" name="show" value="<?= e($show) ?>"><?php endif; ?>
        <select name="tech" onchange="this.form.submit()"><option value="">All technicians</option><?php foreach ($techs as $t): ?><option <?= $tech === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></form><?php endif; ?>
    </div>
    <div class="cal-legend"><span class="dot job"></span>Jobs <?= $cnt['job'] ?> <span class="dot service"></span>Services <?= $cnt['service'] ?> <span class="dot install"></span>Installations <?= $cnt['install'] ?> <span class="dot agr"></span>Agreements <?= $cnt['agr'] ?></div>
    <div class="cal">
      <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $w): ?><div class="cal-wd"><?= $w ?></div><?php endforeach; ?>
      <?php for ($d = $gStart; $d <= $gEnd; $d = date('Y-m-d', strtotime($d . ' +1 day'))):
        $list = $ev[$d] ?? [];
        $cls = ['cal-d'];
        if (substr($d, 0, 7) !== $ym) $cls[] = 'out';
        if ($d === $today) $cls[] = 'today';
        if ($d === $selDay) $cls[] = 'sel';
        if (array_filter($list, fn($e) => !empty($e['late']))) $cls[] = 'late'; ?>
        <button type="button" class="<?= implode(' ', $cls) ?>" data-day="<?= $d ?>">
          <span class="n"><?= (int)substr($d, 8) ?></span>
          <span class="evs"><?php foreach (array_slice($list, 0, 3) as $e): ?><span class="ev <?= $e['kind'] ?>"><?= e($e['label'] === 'Job due' ? 'Due: ' . $e['title'] : $e['title']) ?></span><?php endforeach; ?>
            <?php if (count($list) > 3): ?><span class="more">+<?= count($list) - 3 ?></span><?php endif; ?></span>
          <span class="dots"><?php foreach (array_slice($list, 0, 4) as $e): ?><i class="dot <?= $e['kind'] ?>"></i><?php endforeach; ?></span>
        </button>
      <?php endfor; ?>
    </div>
  </div>
  <div>
    <div class="card"><div class="card-h"><h2 id="agenda-title"><?= fdate($selDay) ?></h2><a class="btn sm primary" id="agenda-add" href="<?= e(url('jobs/add?date=' . $selDay)) ?>"><?= icon('plus', 15) ?> Job</a></div>
      <?php for ($d = $gStart; $d <= $gEnd; $d = date('Y-m-d', strtotime($d . ' +1 day'))): $list = $ev[$d] ?? []; ?>
        <div class="agenda" data-agenda="<?= $d ?>" <?= $d === $selDay ? '' : 'hidden' ?>>
          <?php if (!$list): ?><div class="empty">Nothing scheduled.</div><?php endif; ?>
          <ul class="list"><?php foreach ($list as $e): ?>
            <li class="ag-<?= $e['kind'] ?>"><span class="dot <?= $e['kind'] ?>"></span><div class="grow"><a href="<?= e(url($e['url'])) ?>"><b><?= e($e['title'] ?: $e['label']) ?></b></a>
              <small><?= e($e['label']) ?><?= $e['no'] ? ' · ' . e($e['no']) : '' ?><?= $e['who'] ? ' · ' . e($e['who']) : '' ?><?= $e['extra'] ? ' · ' . e($e['extra']) : '' ?></small></div>
              <?= !empty($e['late']) ? '<span class="badge red">Overdue</span>' : ($e['kind'] === 'job' ? job_badge($e['status']) : ($e['status'] ? status_badge($e['status']) : '')) ?>
              <?php if ($e['mobile']): ?><a class="btn sm ghost" href="tel:<?= e($e['mobile']) ?>" title="Call">📞</a><?php endif; ?></li>
          <?php endforeach; ?></ul>
        </div>
      <?php endfor; ?>
    </div>
    <?php if ($awaiting): ?>
    <div class="card"><div class="card-h"><h2>Awaiting installation</h2><span class="badge amber"><?= count($awaiting) ?></span></div>
      <ul class="list"><?php foreach ($awaiting as $a): ?>
        <li><div class="grow"><a href="<?= e(url('invoices/view/' . $a['id'])) ?>"><b><?= e($a['doc_no']) ?></b></a><small><?= e($a['cname'] ?: 'Walk-in') ?> · sold <?= fdate($a['doc_date']) ?></small></div><?php if ($a['cmobile']): ?><a class="btn sm ghost" href="tel:<?= e($a['cmobile']) ?>">📞</a><?php endif; ?></li>
      <?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
  </div>
</div>
<script>
(function () {
  const days = document.querySelectorAll('.cal-d');
  const fmt = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
  days.forEach(b => b.addEventListener('click', () => {
    days.forEach(x => x.classList.toggle('sel', x === b));
    document.querySelectorAll('[data-agenda]').forEach(a => a.hidden = a.dataset.agenda !== b.dataset.day);
    document.getElementById('agenda-title').textContent = fmt(b.dataset.day);
    const add = document.getElementById('agenda-add'); add.href = add.href.replace(/date=[\d-]+/, 'date=' + b.dataset.day);
    if (window.innerWidth < 1024) document.getElementById('agenda-title').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }));
  document.getElementById('agenda-title').textContent = fmt(<?= json_encode($selDay) ?>);
})();
</script>
<?php layout_end('calendar');
