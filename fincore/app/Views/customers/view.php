<?php
use App\Core\Money;
$tab = get('tab', 'overview');
$tabs = ['overview' => 'Profile', 'loans' => 'Loans (' . count($loans) . ')', 'apps' => 'Applications (' . count($apps) . ')', 'payments' => 'Repayments', 'docs' => 'Documents (' . count($docs) . ')', 'guarantees' => 'Guarantees', 'notes' => 'Notes (' . count($notes) . ')', 'comms' => 'Communications', 'recovery' => 'Recovery'];
if (!can('customers.documents')) unset($tabs['docs']);
$outstanding = array_sum(array_map(fn($l) => $l['status'] === 'active' ? $l['pos']['total'] : 0, $loans));
$arrears = array_sum(array_map(fn($l) => $l['status'] === 'active' ? $l['pos']['arrears'] : 0, $loans));
?>
<div class="fc-page-head">
  <?php if ($photo): ?><img src="<?= url('customers/doc', ['id' => $photo['id'], 'inline' => 1]) ?>" class="rounded-circle border" style="width:44px;height:44px;object-fit:cover" alt=""><?php endif; ?>
  <div><h1><?= e($c['full_name']) ?></h1><span class="fc-sub"><?= e($c['customer_no']) ?> · <?= e($c['nic']) ?> · <?= e($c['mobile']) ?> · <?= e($c['branch_name']) ?></span></div>
  <?= status_badge($c['status']) ?>
  <div class="fc-actions">
    <?php if (can('applications.create') && $c['status'] === 'active'): ?><a class="btn btn-sm btn-violet" href="<?= url('applications/new', ['customer_id' => $c['id']]) ?>"><i class="bi bi-file-earmark-plus"></i> New loan application</a><?php endif; ?>
    <?php if (can('customers.edit')): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('customers/edit', ['id' => $c['id']]) ?>"><i class="bi bi-pencil"></i> <?= e(t('common.edit')) ?></a><?php endif; ?>
  </div>
</div>
<div class="row g-2 mb-3">
  <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Active loans</div><div class="kpi-value"><?= count(array_filter($loans, fn($l) => $l['status'] === 'active')) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="kpi k-violet"><div class="kpi-label">Outstanding</div><div class="kpi-value"><?= money($outstanding) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($arrears) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="kpi k-green"><div class="kpi-label">Settled loans</div><div class="kpi-value"><?= count(array_filter($loans, fn($l) => $l['status'] === 'settled')) ?></div></div></div>
</div>
<?php if (\App\Services\SavingsService::enabled((int)$c['tenant_id']) && can('savings.view')): $sav = \App\Core\DB::all('SELECT * FROM savings_accounts WHERE customer_id = ? AND tenant_id = ? ORDER BY status, id', [$c['id'], $c['tenant_id']]); ?>
<div class="card mb-3" id="savingsCard"><div class="card-body py-2 d-flex flex-wrap align-items-center gap-3"><i class="bi bi-piggy-bank fs-3 text-success"></i>
 <?php foreach ($sav as $sa): ?><div><div class="small text-muted">Savings <?= $sa['status'] !== 'active' ? '(' . e($sa['status']) . ')' : '' ?></div><a class="fw-semibold" href="<?= url('savings/view', ['id' => $sa['id']]) ?>"><?= e($sa['account_no']) ?></a> · <span class="fw-bold text-success"><?= money($sa['balance'], true) ?></span></div><?php endforeach; ?>
 <?php if (!array_filter($sav, fn($x) => $x['status'] === 'active')): ?><div class="small text-muted">No savings account.</div><?php if (can('savings.deposit')): ?><form method="post" action="<?= url('savings/open') ?>" class="ms-auto"><?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-success"><i class="bi bi-plus-lg"></i> Open savings account</button></form><?php endif; ?>
 <?php else: $act = array_values(array_filter($sav, fn($x) => $x['status'] === 'active'))[0]; ?><a class="btn btn-sm btn-outline-success ms-auto" href="<?= url('savings/view', ['id' => $act['id']]) ?>"><i class="bi bi-box-arrow-in-down"></i> Deposit / withdraw</a><?php endif; ?>
</div></div>
<?php endif; ?>
<?php $cs = \App\Services\CreditScoreService::forCustomer((int)$c['id']); $ringC = ['A' => '#198754', 'B' => '#0d6efd', 'C' => '#e0a800', 'D' => '#fd7e14', 'E' => '#dc3545'][$cs['grade']]; ?>
<div class="card mb-3" id="creditScore"><div class="card-body py-2"><div class="d-flex flex-wrap align-items-center gap-3">
  <div class="fc-score"><div class="ring" style="--v:<?= (int)$cs['score'] ?>;--c:<?= $ringC ?>"><span><?= (int)$cs['score'] ?></span></div>
   <div><div class="small text-muted">Credit score</div><div class="fw-semibold"><span class="badge fc-grade fc-grade-<?= e($cs['grade']) ?>"><?= e($cs['grade']) ?></span> <?= e($cs['band']) ?></div>
   <div class="small text-muted"><?= $cs['ontime_pct'] === null ? 'No instalments due yet' : 'On time: ' . (int)$cs['ontime_pct'] . '% of instalments' ?></div></div></div>
  <a class="small ms-auto" data-bs-toggle="collapse" href="#csFactors">How is this worked out?</a>
 </div>
 <div class="collapse" id="csFactors"><table class="table table-sm mt-2 mb-1"><thead><tr><th>Factor</th><th>Value</th><th class="num">Points</th></tr></thead><tbody>
  <?php foreach ($cs['factors'] as [$label, $val, $pts]): ?><tr><td><?= e($label) ?></td><td><?= e($val) ?></td><td class="num <?= $pts < 0 ? 'text-danger' : '' ?>"><?= $pts > 0 && $label !== 'Starting score' ? '+' : '' ?><?= (int)$pts ?></td></tr><?php endforeach; ?>
  <tr class="fw-bold"><td colspan="2">Score (0 to 100)</td><td class="num"><?= (int)$cs['score'] ?></td></tr></tbody></table>
  <div class="small text-muted">A 80+ very low risk · B 65-79 low · C 50-64 medium · D 35-49 high · E below 35 very high. Based only on this customer's history with your company.</div></div>
</div></div>
<ul class="nav nav-tabs mb-0">
<?php foreach ($tabs as $k => $label): ?><li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url('customers/view', ['id' => $c['id'], 'tab' => $k]) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
</ul>
<div class="card border-top-0" style="border-top-left-radius:0;border-top-right-radius:0"><div class="card-body">
<?php if ($tab === 'overview'): ?>
  <div class="row">
    <div class="col-md-4"><dl class="dl-compact">
      <dt>Full name</dt><dd><?= e(trim(($c['title'] ? $c['title'] . '. ' : '') . $c['full_name'])) ?></dd>
      <dt>Initials / preferred</dt><dd><?= e($c['initials']) ?> / <?= e($c['preferred_name']) ?></dd>
      <dt>Name (local)</dt><dd><?= e($c['name_local']) ?: '—' ?></dd>
      <dt>ID</dt><dd><?= e(strtoupper($c['id_type'])) ?>: <?= e($c['nic']) ?></dd>
      <dt>Date of birth / gender</dt><dd><?= e($c['dob']) ?> <?= $c['dob'] ? '(' . (int)((time() - strtotime($c['dob'])) / 31557600) . ' yrs)' : '' ?> · <?= e(ucfirst((string)$c['gender'])) ?></dd>
    </dl></div>
    <div class="col-md-4"><dl class="dl-compact">
      <dt>Mobile</dt><dd><?= e($c['mobile']) ?> <?= $c['mobile2'] ? ' / ' . e($c['mobile2']) : '' ?></dd>
      <dt>Email</dt><dd><?= e($c['email']) ?: '—' ?></dd>
      <dt>Permanent address</dt><dd><?= e($c['perm_address']) ?></dd>
      <dt>Current address</dt><dd><?= e($c['curr_address']) ?></dd>
      <dt>District / DS / GN</dt><dd><?= e($c['district']) ?> / <?= e($c['ds_division']) ?> / <?= e($c['gn_division']) ?></dd>
      <dt>Language / SMS consent</dt><dd><?= e(['en' => 'English', 'si' => 'Sinhala', 'ta' => 'Tamil'][$c['language']]) ?> · <?= $c['sms_opt_in'] ? 'Opted in' : '<span class="text-danger">Opted out</span>' ?></dd>
    </dl></div>
    <div class="col-md-4"><dl class="dl-compact">
      <dt>Occupation / employer</dt><dd><?= e($c['occupation']) ?> <?= $c['employer'] ? '· ' . e($c['employer']) : '' ?></dd>
      <dt>Monthly income / expenses</dt><dd><?= money($c['monthly_income']) ?> / <?= money($c['monthly_expenses']) ?></dd>
      <dt>Emergency contact</dt><dd><?= e($c['emergency_name']) ?> <?= e($c['emergency_phone']) ?> <?= $c['emergency_relation'] ? '(' . e($c['emergency_relation']) . ')' : '' ?></dd>
      <dt>Branch / officer</dt><dd><?= e($c['branch_name']) ?> · <?= e($c['officer_name']) ?></dd>
      <dt>Center / group</dt><dd><?php if ($c['center']): ?><a href="<?= url('centers/view', ['id' => $c['center']['id']]) ?>"><?= e($c['center']['code'] . ' · ' . $c['center']['name']) ?></a><?= $c['group_name'] ? ' · ' . e($c['group_name']) : '' ?><?php else: ?>—<?php endif; ?></dd>
      <dt>Registered</dt><dd><?= e($c['created_at']) ?></dd>
    </dl></div>
  </div>
  <?php $hasGeo = $c['geo_lat'] !== null && $c['geo_lng'] !== null; $ll = $hasGeo ? rtrim(rtrim((string)$c['geo_lat'], '0'), '.') . ',' . rtrim(rtrim((string)$c['geo_lng'], '0'), '.') : ''; ?>
  <div class="fc-geo mt-3">
    <div class="fc-geo-head"><i class="bi bi-geo-alt-fill"></i> <strong>Home location</strong>
      <?php if ($hasGeo): ?><span class="text-muted small"><?= e($ll) ?><?= $c['geo_accuracy'] ? ' · ±' . (int)$c['geo_accuracy'] . ' m' : '' ?><?= $c['geo_at'] ? ' · ' . e(substr((string)$c['geo_at'], 0, 16)) : '' ?><?= $c['geo_by_name'] ? ' · ' . e($c['geo_by_name']) : '' ?></span>
      <span class="ms-auto d-flex gap-1 flex-wrap">
        <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($ll) ?>"><i class="bi bi-sign-turn-right"></i> Directions</a>
        <a class="btn btn-sm btn-light" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e($ll) ?>"><i class="bi bi-map"></i> Google Maps</a>
      </span>
      <?php else: ?><span class="text-muted small">Not set yet. Field officers set it with one tap in the FINCORE Field app at the customer's home.</span><?php endif; ?>
    </div>
    <?php if ($hasGeo): ?><div id="custMap" class="fc-geo-map" data-lat="<?= e((string)$c['geo_lat']) ?>" data-lng="<?= e((string)$c['geo_lng']) ?>"></div><?php endif; ?>
    <?php if (can('customers.edit')): ?>
    <form method="post" action="<?= url('customers/geo', ['id' => $c['id']]) ?>" class="d-flex gap-2 flex-wrap mt-2"><?= csrf_field() ?>
      <input class="form-control form-control-sm" style="max-width:420px" name="geo" placeholder="Paste a Google Maps link or type 7.2906, 80.6337">
      <button class="btn btn-sm btn-outline-primary"><i class="bi bi-pin-map"></i> <?= $hasGeo ? 'Change location' : 'Set location' ?></button>
      <?php if ($hasGeo): ?><button class="btn btn-sm btn-outline-danger" name="clear" value="1" onclick="return confirm('Remove this location?')"><i class="bi bi-x-lg"></i> Remove</button><?php endif; ?>
    </form>
    <?php endif; ?>
  </div>
  <?php if ($hasGeo): ?>
  <link rel="stylesheet" href="app/vendor/leaflet/leaflet.css">
  <script src="app/vendor/leaflet/leaflet.js"></script>
  <script>
  (function () {
    var el = document.getElementById('custMap'); if (!el || !window.L) return;
    var p = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
    var m = L.map(el, { scrollWheelZoom: false }).setView(p, 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
    L.marker(p).addTo(m);
  })();
  </script>
  <?php endif; ?>
<?php elseif ($tab === 'loans'): ?>
  <div class="table-wrap"><table class="table table-hover"><thead><tr><th>Loan No</th><th>Product</th><th>Disbursed</th><th class="num">Principal</th><th class="num">Outstanding</th><th class="num">Arrears</th><th>Next due</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($loans as $l): ?><tr><td><a href="<?= url('loans/view', ['id' => $l['id']]) ?>"><?= e($l['loan_no']) ?></a></td><td><?= e($l['product']) ?></td><td><?= e($l['disbursed_on']) ?></td><td class="num"><?= money($l['principal']) ?></td><td class="num"><?= money($l['pos']['total']) ?></td><td class="num text-danger"><?= $l['pos']['arrears'] ? money($l['pos']['arrears']) : '' ?></td><td><?= e($l['pos']['next_due']) ?></td><td><?= status_badge($l['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$loans): ?><tr><td colspan="8" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table></div>
<?php elseif ($tab === 'apps'): ?>
  <div class="table-wrap"><table class="table table-hover"><thead><tr><th>Application</th><th>Product</th><th>Date</th><th class="num">Requested</th><th class="num">Approved</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($apps as $a): ?><tr><td><a href="<?= url('applications/view', ['id' => $a['id']]) ?>"><?= e($a['application_no']) ?></a></td><td><?= e($a['product']) ?></td><td><?= e(substr($a['created_at'], 0, 10)) ?></td><td class="num"><?= money($a['requested_amount']) ?></td><td class="num"><?= $a['approved_amount'] ? money($a['approved_amount']) : '' ?></td><td><?= status_badge($a['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$apps): ?><tr><td colspan="6" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table></div>
<?php elseif ($tab === 'payments'): ?>
  <div class="table-wrap"><table class="table table-hover"><thead><tr><th>Date</th><th>Ref</th><th>Loan</th><th>Type</th><th class="num">Amount</th><th class="num">Balance after</th><th></th></tr></thead><tbody>
  <?php foreach ($txns as $t): ?><tr class="<?= $t['is_reversed'] ? 'text-decoration-line-through text-muted' : '' ?>"><td><?= e($t['txn_date']) ?></td><td><?= e($t['txn_no']) ?></td><td><?= e($t['loan_no']) ?></td><td><?= e(ucfirst($t['txn_type'])) ?></td><td class="num"><?= money($t['amount']) ?></td><td class="num"><?= $t['balance_after'] !== null ? money($t['balance_after']) : '' ?></td>
  <td><?php if (in_array($t['txn_type'], ['repayment', 'settlement', 'recovery'], true)): ?><a href="<?= url('loans/receipt', ['id' => $t['id']]) ?>">Receipt</a><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$txns): ?><tr><td colspan="7" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table></div>
<?php elseif ($tab === 'docs'): ?>
  <form class="row g-2 mb-3" method="post" action="<?= url('customers/upload', ['id' => $c['id']]) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="col-md-3"><select class="form-select form-select-sm" name="doc_type"><?= options(['photo' => 'Customer photograph', 'nic_front' => 'NIC front', 'nic_back' => 'NIC back', 'utility_bill' => 'Utility bill', 'income_proof' => 'Income proof', 'business_reg' => 'Business registration', 'bank_statement' => 'Bank statement', 'other' => 'Other']) ?></select></div>
    <div class="col-md-5"><input class="form-control form-control-sm" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload"></i> Upload</button></div>
    <div class="col-12 form-text">JPG, PNG, WEBP or PDF up to <?= (int)(config('upload_max_bytes') / 1048576) ?> MB. Files are stored privately and only served to authorised users.</div>
  </form>
  <table class="table table-hover"><thead><tr><th>Type</th><th>File</th><th>Size</th><th>Uploaded</th><th>Verified</th><th></th></tr></thead><tbody>
  <?php foreach ($docs as $d): ?><tr><td><?= e(ucwords(str_replace('_', ' ', $d['doc_type']))) ?></td><td><a target="_blank" href="<?= url('customers/doc', ['id' => $d['id']]) ?>"><?= e($d['original_name']) ?></a></td><td><?= number_format($d['size_bytes'] / 1024) ?> KB</td><td><?= e($d['created_at']) ?> · <?= e($d['uploader']) ?></td>
  <td><?= $d['verified'] ? '<span class="text-success"><i class="bi bi-check-circle"></i> Verified</span>' : '<form method="post" action="' . url('customers/verify_doc', ['id' => $d['id']]) . '">' . csrf_field() . '<button class="btn btn-sm btn-outline-success py-0">Mark verified</button></form>' ?></td>
  <td><a href="<?= url('customers/doc', ['id' => $d['id'], 'download' => 1]) ?>"><i class="bi bi-download"></i></a></td></tr><?php endforeach; ?>
  <?php if (!$docs): ?><tr><td colspan="6" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table>
<?php elseif ($tab === 'guarantees'): ?>
  <p class="small text-muted">Applications where this customer is recorded as a guarantor.</p>
  <table class="table"><thead><tr><th>Application</th><th>Relationship</th><th>Verification</th></tr></thead><tbody>
  <?php foreach ($guarantees as $g): ?><tr><td><?= e($g['application_no']) ?></td><td><?= e($g['relationship']) ?></td><td><?= status_badge($g['verification_status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$guarantees): ?><tr><td colspan="3" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table>
<?php elseif ($tab === 'notes'): ?>
  <form method="post" action="<?= url('customers/note', ['id' => $c['id']]) ?>" class="mb-3"><?= csrf_field() ?>
    <textarea class="form-control mb-2" name="note" rows="2" required placeholder="Internal note…"></textarea>
    <?php if (can('customers.notes_restricted')): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_restricted" id="rs"><label class="form-check-label small" for="rs">Restricted (managers only)</label></div><?php endif; ?>
    <button class="btn btn-sm btn-primary">Add note</button></form>
  <?php foreach ($notes as $n): ?><div class="border-bottom py-2"><div class="small text-muted"><?= e($n['created_at']) ?> · <?= e($n['author']) ?> <?= $n['is_restricted'] ? '<span class="badge text-bg-warning">Restricted</span>' : '' ?></div><?= nl2br(e($n['note'])) ?></div><?php endforeach; ?>
<?php elseif ($tab === 'comms'): ?>
  <table class="table"><thead><tr><th>Date</th><th>Event</th><th>Message</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($comms as $s): ?><tr><td class="text-nowrap"><?= e($s['created_at']) ?></td><td><?= e($s['event_key']) ?></td><td class="small"><?= e($s['message']) ?></td><td><?= status_badge($s['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$comms): ?><tr><td colspan="4" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table>
<?php elseif ($tab === 'recovery'): ?>
  <table class="table"><thead><tr><th>Date</th><th>Loan</th><th>Action</th><th>Outcome</th><th>Promise to pay</th><th>By</th></tr></thead><tbody>
  <?php foreach ($recovery as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['loan_no']) ?></td><td><?= e(ucfirst($r['action_type'])) ?></td><td><?= e($r['outcome']) ?></td><td><?= $r['ptp_date'] ? e($r['ptp_date']) . ' · ' . money($r['ptp_amount']) . ' ' . status_badge($r['ptp_status']) : '' ?></td><td><?= e($r['by_name']) ?></td></tr><?php endforeach; ?>
  <?php if (!$recovery): ?><tr><td colspan="6" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
  </tbody></table>
<?php endif; ?>
</div></div>
