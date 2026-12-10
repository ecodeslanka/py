<?php
use App\Services\SiteService;

$tabs = ['requests' => ['bi-inbox', 'Requests' . ($newCount ? ' (' . $newCount . ' new)' : '')], 'settings' => ['bi-gear', 'Settings & contact'], 'notices' => ['bi-megaphone', 'Notices'], 'shots' => ['bi-images', 'Screenshots'], 'links' => ['bi-link-45deg', 'Links']];
$langNames = ['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'];
$chk = fn($v) => $v ? ' checked' : '';
$val = fn(?array $r, string $k, $d = '') => e((string)($r[$k] ?? $d));
/** Three inputs (English, Sinhala, Tamil) for one text. */
$tri = function (string $field, string $label, ?array $row, bool $area = false, int $max = 200) use ($langNames, $val): string {
    $h = '';
    foreach ($langNames as $l => $name) {
        $id = $field . '_' . $l;
        $h .= '<div class="col-md-4"><label class="form-label small' . ($l === 'en' ? ' req' : '') . '" for="' . $id . '">' . e($label) . ' · ' . e($name) . '</label>';
        $h .= $area
            ? '<textarea class="form-control" rows="3" id="' . $id . '" name="' . $id . '" maxlength="' . $max . '"' . ($l === 'en' ? '' : ' lang="' . $l . '"') . '>' . $val($row, $id) . '</textarea>'
            : '<input class="form-control" id="' . $id . '" name="' . $id . '" maxlength="' . $max . '" value="' . $val($row, $id) . '"' . ($l === 'en' ? ' required' : ' lang="' . $l . '"') . '>';
        $h .= '</div>';
    }
    return $h;
};
?>
<div class="fc-page-head"><h1>Website</h1><span class="fc-sub">The public FINCORE website in English, Sinhala and Tamil. Changes here show on the site straight away.</span>
 <div class="ms-auto d-flex gap-2"><a class="btn btn-primary" href="site/" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Open website</a></div>
</div>
<?php if ($s['site_enabled'] !== '1'): ?><div class="alert alert-warning small">The website is <strong>off</strong>. Visitors to <code>/site</code> go to the login page. You can still preview it while you are signed in.</div><?php endif; ?>

<ul class="nav nav-tabs mb-3">
<?php foreach ($tabs as $k => [$ic, $label]): ?>
 <li class="nav-item"><a class="nav-link<?= $tab === $k ? ' active' : '' ?>" href="<?= e(url('admin/website', ['tab' => $k])) ?>"><i class="bi <?= $ic ?>"></i> <?= e($label) ?></a></li>
<?php endforeach; ?>
</ul>

<?php if ($tab === 'requests'): ?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-2">
 <span class="small text-muted">Account requests sent from the website form<?= $s['site_email'] !== '' ? ' (also emailed to ' . e($s['site_email']) . ' when email is set up)' : '' ?>.</span>
 <form class="ms-auto d-flex gap-2" method="get"><input type="hidden" name="r" value="admin/website"><input type="hidden" name="tab" value="requests">
  <select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><?php foreach (['open' => 'New and contacted', 'all' => 'All'] + SiteService::REQUEST_STATUS as $k => $label): ?><option value="<?= e($k) ?>"<?= $reqStatus === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></form>
</div>
<div class="row g-3">
<?php foreach ($requests as $r): $badge = ['new' => 'text-bg-warning', 'contacted' => 'text-bg-info', 'account_created' => 'text-bg-success', 'closed' => 'text-bg-secondary'][$r['status']] ?? 'text-bg-light'; ?>
 <div class="col-lg-6"><div class="card h-100"><div class="card-body">
  <div class="d-flex gap-2 align-items-start"><div><strong><?= e($r['company']) ?></strong><div class="small text-muted"><?= e($r['created_at']) ?> · #<?= (int)$r['id'] ?> · <?= e(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'][$r['lang']] ?? $r['lang']) ?></div></div>
   <span class="badge <?= $badge ?> ms-auto"><?= e(SiteService::REQUEST_STATUS[$r['status']] ?? $r['status']) ?></span></div>
  <div class="small mt-2"><i class="bi bi-person"></i> <?= e($r['contact_name']) ?> · <i class="bi bi-telephone"></i> <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a>
   <?php if ($r['email']): ?> · <i class="bi bi-envelope"></i> <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php endif; ?>
   <?php if ($r['city']): ?> · <i class="bi bi-geo-alt"></i> <?= e($r['city']) ?><?php endif; ?>
   <?php if ($r['branches']): ?> · <?= (int)$r['branches'] ?> branch<?= (int)$r['branches'] === 1 ? '' : 'es' ?><?php endif; ?></div>
  <?php if ($r['message']): ?><div class="small border-start border-3 ps-2 mt-2" style="white-space:pre-line"><?= e($r['message']) ?></div><?php endif; ?>
  <form method="post" class="d-flex flex-wrap gap-2 mt-3"><?= csrf_field() ?><input type="hidden" name="do" value="request_update"><input type="hidden" name="tab" value="requests"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
   <select class="form-select form-select-sm" name="status" style="max-width:11rem" aria-label="Status"><?php foreach (SiteService::REQUEST_STATUS as $k => $label): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
   <input class="form-control form-control-sm" name="admin_note" value="<?= e((string)$r['admin_note']) ?>" maxlength="500" placeholder="Note (only you see this)" style="flex:1;min-width:10rem" aria-label="Note">
   <button class="btn btn-sm btn-light">Save</button>
  </form>
 </div>
 <div class="card-footer d-flex gap-2">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="request_company"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-primary"><i class="bi bi-building-add"></i> Create company</button></form>
  <form method="post" class="ms-auto" data-confirm="Delete this request?"><?= csrf_field() ?><input type="hidden" name="do" value="request_delete"><input type="hidden" name="tab" value="requests"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
 </div></div></div>
<?php endforeach; ?>
<?php if (!$requests): ?><div class="col-12"><div class="card"><div class="card-body text-muted text-center py-4">No requests here yet. They appear when someone sends the <em>Ask for an account or a free demo</em> form on the website.</div></div></div><?php endif; ?>
</div>

<?php elseif ($tab === 'settings'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="settings">
<div class="row g-3">
 <div class="col-lg-5"><div class="card h-100"><div class="card-header">Website</div><div class="card-body">
  <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="site_enabled" name="site_enabled" value="1"<?= $chk($s['site_enabled'] === '1') ?>><label class="form-check-label" for="site_enabled">Website is on</label></div>
  <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" role="switch" id="site_home" name="site_home" value="1"<?= $chk($s['site_home'] === '1') ?>><label class="form-check-label" for="site_home">Show the website as the home page</label></div>
  <div class="form-text mb-2">Visitors who open the FINCORE address see the website. Staff use its <strong>Log in</strong> button. Signed-in users still go straight to their dashboard.</div>
  <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" role="switch" id="site_show_releases" name="site_show_releases" value="1"<?= $chk($s['site_show_releases'] === '1') ?>><label class="form-check-label" for="site_show_releases">Show the latest release notes (from System updates)</label></div>
  <div class="form-text mb-3">Release notes are written for the platform admin, so they are off by default.</div>
  <div class="small text-muted">Website address: <code>site/</code> next to your FINCORE address. Add <code>?lang=si</code> or <code>?lang=ta</code> to open it in Sinhala or Tamil.</div>
 </div></div></div>
 <div class="col-lg-7"><div class="card h-100"><div class="card-header">Contact details <span class="text-muted small">(the Contact section appears when any of these is filled)</span></div><div class="card-body row g-2">
  <div class="col-md-6"><label class="form-label" for="site_phone">Phone</label><input class="form-control" id="site_phone" name="site_phone" value="<?= e($s['site_phone']) ?>" maxlength="30" placeholder="+94 ..."></div>
  <div class="col-md-6"><label class="form-label" for="site_whatsapp">WhatsApp number</label><input class="form-control" id="site_whatsapp" name="site_whatsapp" value="<?= e($s['site_whatsapp']) ?>" maxlength="30" placeholder="+94 ..."></div>
  <div class="col-md-6"><label class="form-label" for="site_email">Email</label><input class="form-control" type="email" id="site_email" name="site_email" value="<?= e($s['site_email']) ?>" maxlength="150"></div>
  <div class="col-md-6"><label class="form-label" for="site_hours">Open hours</label><input class="form-control" id="site_hours" name="site_hours" value="<?= e($s['site_hours']) ?>" maxlength="120" placeholder="Mon–Fri 8.30 am – 5.00 pm"></div>
  <div class="col-12"><label class="form-label" for="site_address">Address</label><input class="form-control" id="site_address" name="site_address" value="<?= e($s['site_address']) ?>" maxlength="255"></div>
  <div class="col-12"><label class="form-label" for="site_contact_note">Message above the contact details <span class="text-muted small">(optional; replaces the standard sentence in all languages)</span></label><input class="form-control" id="site_contact_note" name="site_contact_note" value="<?= e($s['site_contact_note']) ?>" maxlength="300"></div>
 </div></div></div>
</div>
<div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save</button></div>
</form>

<?php elseif ($tab === 'notices'): $n = $editNotice; ?>
<div class="card mb-3"><div class="card-header"><?= $n ? 'Edit notice' : 'New notice' ?></div><div class="card-body">
<form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="do" value="notice_save"><input type="hidden" name="tab" value="notices"><input type="hidden" name="id" value="<?= (int)($n['id'] ?? 0) ?>">
 <?= $tri('title', 'Title', $n, false, 200) ?>
 <?= $tri('body', 'Message', $n, true, 2000) ?>
 <div class="col-md-3"><label class="form-label small" for="kind">Type</label><select class="form-select" id="kind" name="kind"><?php foreach (SiteService::NOTICE_KINDS as $k => $label): ?><option value="<?= e($k) ?>"<?= ($n['kind'] ?? 'news') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label small" for="link_url">Link (optional)</label><input class="form-control" id="link_url" name="link_url" value="<?= $val($n, 'link_url') ?>" placeholder="https://..."></div>
 <div class="col-md-3"><label class="form-label small" for="start_date">Show from</label><input class="form-control" type="date" id="start_date" name="start_date" value="<?= $val($n, 'start_date') ?>"></div>
 <div class="col-md-3"><label class="form-label small" for="end_date">Show until</label><input class="form-control" type="date" id="end_date" name="end_date" value="<?= $val($n, 'end_date') ?>"></div>
 <div class="col-12 d-flex flex-wrap gap-3 align-items-center">
  <div class="form-check"><input class="form-check-input" type="checkbox" id="show_bar" name="show_bar" value="1"<?= $chk($n['show_bar'] ?? 0) ?>><label class="form-check-label" for="show_bar">Also show in the bar at the top of the website</label></div>
  <div class="form-check"><input class="form-check-input" type="checkbox" id="n_active" name="active" value="1"<?= $chk($n['active'] ?? 1) ?>><label class="form-check-label" for="n_active">Shown</label></div>
  <button class="btn btn-primary ms-auto"><i class="bi bi-check-lg"></i> <?= $n ? 'Save notice' : 'Publish notice' ?></button>
  <?php if ($n): ?><a class="btn btn-light" href="<?= e(url('admin/website', ['tab' => 'notices'])) ?>">Cancel</a><?php endif; ?>
 </div>
 <div class="col-12 form-text">Leave Sinhala or Tamil empty to show the English text in that language. Empty dates mean "from now" and "no end".</div>
</form></div></div>
<div class="card"><div class="table-wrap"><table class="table table-sm align-middle mb-0">
 <thead><tr><th>Notice</th><th>Type</th><th>Dates</th><th>Status</th><th></th></tr></thead><tbody>
 <?php foreach ($notices as $r): ?>
  <tr><td><strong><?= e($r['title_en']) ?></strong><?= $r['show_bar'] ? ' <span class="badge text-bg-warning">Top bar</span>' : '' ?><div class="small text-muted"><?= e(mb_strimwidth((string)$r['body_en'], 0, 140, '…')) ?></div>
   <div class="small"><?= $r['title_si'] ? 'සිං ✓' : '<span class="text-muted">සිං –</span>' ?> · <?= $r['title_ta'] ? 'தமி ✓' : '<span class="text-muted">தமி –</span>' ?></div></td>
   <td><?= e(SiteService::NOTICE_KINDS[$r['kind']] ?? $r['kind']) ?></td>
   <td class="small nowrap"><?= e($r['start_date'] ?: substr((string)$r['created_at'], 0, 10)) ?><?= $r['end_date'] ? ' → ' . e($r['end_date']) : '' ?></td>
   <td><?= status_badge($r['active'] ? 'active' : 'inactive') ?></td>
   <td class="text-end nowrap"><a class="btn btn-sm btn-light py-0" href="<?= e(url('admin/website', ['tab' => 'notices', 'edit' => $r['id']])) ?>">Edit</a>
    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="notice_toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0"><?= $r['active'] ? 'Hide' : 'Show' ?></button></form>
    <form method="post" class="d-inline" data-confirm="Delete this notice?"><?= csrf_field() ?><input type="hidden" name="do" value="notice_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0 text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
 <?php endforeach; ?>
 <?php if (!$notices): ?><tr><td colspan="5" class="text-muted text-center py-3">No notices yet.</td></tr><?php endif; ?>
 </tbody></table></div></div>

<?php elseif ($tab === 'shots'): $x = $editShot; ?>
<div class="card mb-3"><div class="card-header"><?= $x ? 'Change screenshot' : 'Add a screenshot' ?></div><div class="card-body">
<form method="post" enctype="multipart/form-data" class="row g-2"><?= csrf_field() ?><input type="hidden" name="do" value="shot_save"><input type="hidden" name="tab" value="shots"><input type="hidden" name="id" value="<?= (int)($x['id'] ?? 0) ?>">
 <?php if ($x): ?><div class="col-md-3"><img src="<?= e(SiteService::adminShotUrl($x)) ?>" alt="" class="img-fluid border rounded" style="max-height:160px"></div><?php endif; ?>
 <div class="<?= $x ? 'col-md-9' : 'col-12' ?>"><label class="form-label small<?= $x ? '' : ' req' ?>" for="picture"><?= $x ? 'New picture (leave empty to keep the current one)' : 'Picture' ?></label>
  <input class="form-control" type="file" id="picture" name="picture" accept="image/jpeg,image/png,image/webp"<?= $x ? '' : ' required' ?>>
  <div class="form-text">JPG, PNG or WEBP up to 5 MB. Computer screens look best at 1440 × 900; phone screens at about 390 × 844.<?= $x && $x['code'] ? ' This picture is also used in the screen tour on the website.' : '' ?></div></div>
 <?= $tri('caption', 'Caption', $x, false, 160) ?>
 <div class="col-md-3"><label class="form-label small" for="skind">Type</label><select class="form-select" id="skind" name="kind"><option value="desktop"<?= ($x['kind'] ?? '') !== 'phone' ? ' selected' : '' ?>>Computer screen</option><option value="phone"<?= ($x['kind'] ?? '') === 'phone' ? ' selected' : '' ?>>Phone screen</option></select></div>
 <div class="col-md-2"><label class="form-label small" for="ssort">Order</label><input class="form-control" type="number" id="ssort" name="sort" value="<?= (int)($x['sort'] ?? ((int)max(array_column($shots, 'sort') ?: [0]) + 10)) ?>"></div>
 <div class="col-md-7 d-flex flex-wrap gap-3 align-items-end">
  <div class="form-check"><input class="form-check-input" type="checkbox" id="in_gallery" name="in_gallery" value="1"<?= $chk($x['in_gallery'] ?? 1) ?>><label class="form-check-label" for="in_gallery">In the Screenshots gallery</label></div>
  <div class="form-check"><input class="form-check-input" type="checkbox" id="s_active" name="active" value="1"<?= $chk($x['active'] ?? 1) ?>><label class="form-check-label" for="s_active">Shown</label></div>
  <button class="btn btn-primary ms-auto"><i class="bi bi-upload"></i> <?= $x ? 'Save' : 'Upload' ?></button>
  <?php if ($x): ?><a class="btn btn-light" href="<?= e(url('admin/website', ['tab' => 'shots'])) ?>">Cancel</a><?php endif; ?>
 </div>
</form></div></div>
<div class="row g-3">
<?php foreach ($shots as $r): ?>
 <div class="col-6 col-md-4 col-xl-3"><div class="card h-100<?= $r['active'] ? '' : ' opacity-50' ?>">
  <a href="<?= e(SiteService::adminShotUrl($r)) ?>" target="_blank" rel="noopener" class="d-block bg-light text-center" style="height:140px;overflow:hidden"><img src="<?= e(SiteService::adminShotUrl($r)) ?>" alt="" loading="lazy" style="<?= $r['kind'] === 'phone' ? 'height:140px;width:auto' : 'width:100%;height:auto' ?>"></a>
  <div class="card-body p-2 small">
   <div class="fw-semibold"><?= e($r['caption_en']) ?></div>
   <div class="text-muted"><?= $r['kind'] === 'phone' ? 'Phone' : 'Computer' ?> · order <?= (int)$r['sort'] ?><?= $r['code'] ? ' · built-in' : '' ?><?= str_starts_with((string)$r['file'], 'up/') ? ' · uploaded' : '' ?><?= $r['in_gallery'] ? '' : ' · not in gallery' ?></div>
  </div>
  <div class="card-footer p-2 d-flex flex-wrap gap-1">
   <a class="btn btn-sm btn-light py-0" href="<?= e(url('admin/website', ['tab' => 'shots', 'edit' => $r['id']])) ?>">Change</a>
   <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="shot_toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0"><?= $r['active'] ? 'Hide' : 'Show' ?></button></form>
   <?php if ($r['code'] && !str_starts_with((string)$r['file'], 'img/')): ?><form method="post" data-confirm="Put back the original picture?"><?= csrf_field() ?><input type="hidden" name="do" value="shot_restore"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0">Original</button></form><?php endif; ?>
   <?php if (!$r['code']): ?><form method="post" data-confirm="Delete this screenshot?"><?= csrf_field() ?><input type="hidden" name="do" value="shot_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0 text-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?>
  </div>
 </div></div>
<?php endforeach; ?>
</div>

<?php else: $k = $editLink; ?>
<div class="card mb-3"><div class="card-header"><?= $k ? 'Edit link' : 'Add a link' ?></div><div class="card-body">
<form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="do" value="link_save"><input type="hidden" name="tab" value="links"><input type="hidden" name="id" value="<?= (int)($k['id'] ?? 0) ?>">
 <?= $tri('label', 'Text', $k, false, 80) ?>
 <div class="col-md-5"><label class="form-label small req" for="lurl">Address</label><input class="form-control" id="lurl" name="url" value="<?= $val($k, 'url') ?>" required placeholder="https://www.facebook.com/..."></div>
 <div class="col-md-3"><label class="form-label small" for="place">Where</label><select class="form-select" id="place" name="place"><?php foreach (SiteService::PLACES as $p => $label): ?><option value="<?= e($p) ?>"<?= ($k['place'] ?? 'footer') === $p ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-1"><label class="form-label small" for="lsort">Order</label><input class="form-control" type="number" id="lsort" name="sort" value="<?= (int)($k['sort'] ?? 0) ?>"></div>
 <div class="col-md-3 d-flex flex-wrap gap-3 align-items-end">
  <div class="form-check"><input class="form-check-input" type="checkbox" id="new_tab" name="new_tab" value="1"<?= $chk($k['new_tab'] ?? 1) ?>><label class="form-check-label" for="new_tab">New tab</label></div>
  <div class="form-check"><input class="form-check-input" type="checkbox" id="l_active" name="active" value="1"<?= $chk($k['active'] ?? 1) ?>><label class="form-check-label" for="l_active">Shown</label></div>
 </div>
 <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save link</button><?php if ($k): ?><a class="btn btn-light" href="<?= e(url('admin/website', ['tab' => 'links'])) ?>">Cancel</a><?php endif; ?>
  <span class="form-text ms-2">Examples: your Facebook page, a YouTube video, a price list, a brochure, <code>#contact</code>.</span></div>
</form></div></div>
<div class="card"><div class="table-wrap"><table class="table table-sm align-middle mb-0">
 <thead><tr><th>Text</th><th>Address</th><th>Where</th><th>Status</th><th></th></tr></thead><tbody>
 <?php foreach ($links as $r): ?>
  <tr><td><strong><?= e($r['label_en']) ?></strong><div class="small text-muted"><?= e(trim(($r['label_si'] ?? '') . ' · ' . ($r['label_ta'] ?? ''), ' ·')) ?></div></td>
   <td class="small text-break"><?= e($r['url']) ?></td><td class="small"><?= e(SiteService::PLACES[$r['place']] ?? $r['place']) ?></td>
   <td><?= status_badge($r['active'] ? 'active' : 'inactive') ?></td>
   <td class="text-end nowrap"><a class="btn btn-sm btn-light py-0" href="<?= e(url('admin/website', ['tab' => 'links', 'edit' => $r['id']])) ?>">Edit</a>
    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="link_toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0"><?= $r['active'] ? 'Hide' : 'Show' ?></button></form>
    <form method="post" class="d-inline" data-confirm="Delete this link?"><?= csrf_field() ?><input type="hidden" name="do" value="link_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light py-0 text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
 <?php endforeach; ?>
 <?php if (!$links): ?><tr><td colspan="5" class="text-muted text-center py-3">No links yet. The website already links to the FINCORE login.</td></tr><?php endif; ?>
 </tbody></table></div></div>
<?php endif; ?>
