<?php
/** @var array $s @var array $counts @var string $version @var ?string $active */
$kb = fn(int $b) => $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : number_format($b / 1024) . ' KB';
$published = $s['cdn_assets_version'] !== '' && $s['cdn_assets_version'] === $version;
?>
<div class="fc-page-head"><h1>Cloudflare CDN &amp; R2</h1><span class="fc-sub">Serve pictures and styles from Cloudflare and keep uploaded files in R2 storage</span>
 <a class="btn btn-sm btn-light ms-auto" href="<?= url('help', ['page' => 'cdn']) ?>"><i class="bi bi-question-circle"></i> How to set up</a></div>

<?php if ($tests): ?><div class="card mb-3"><div class="card-header">Connection test</div><ul class="list-group list-group-flush">
 <?php foreach ($tests as [$st, $msg]): ?><li class="list-group-item"><i class="bi <?= $st === 'ok' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-warning' ?>"></i> <?= e($msg) ?></li><?php endforeach; ?>
</ul></div><?php endif; ?>

<div class="row g-3">
 <div class="col-xl-6">
  <form method="post" class="card h-100" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="save">
   <div class="card-header"><span class="badge text-bg-primary me-1">1</span> Connection</div>
   <div class="card-body row g-2">
    <div class="col-12"><label class="form-label">Cloudflare account ID</label><input class="form-control font-monospace" name="cdn_account_id" value="<?= e($s['cdn_account_id']) ?>" placeholder="32 letters and numbers"></div>
    <div class="col-md-6"><label class="form-label">R2 access key ID</label><input class="form-control font-monospace" name="cdn_access_key" value="<?= e($s['cdn_access_key']) ?>"></div>
    <div class="col-md-6"><label class="form-label">R2 secret access key</label><input class="form-control font-monospace" type="password" name="cdn_secret" placeholder="<?= $hasSecret ? 'Saved (type to replace)' : '' ?>" autocomplete="new-password">
     <?php if ($hasSecret): ?><label class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="cdn_secret_clear" value="1"> Remove saved secret</label><?php endif; ?></div>
    <div class="col-md-6"><label class="form-label">Public bucket <span class="text-muted small">(pictures, styles)</span></label><input class="form-control font-monospace" name="cdn_public_bucket" value="<?= e($s['cdn_public_bucket']) ?>" placeholder="fincore-public"></div>
    <div class="col-md-6"><label class="form-label">Public address of that bucket</label><input class="form-control font-monospace" name="cdn_public_url" value="<?= e($s['cdn_public_url']) ?>" placeholder="https://cdn.yourdomain.lk"></div>
    <div class="col-md-6"><label class="form-label">Private bucket <span class="text-muted small">(customer documents)</span></label><input class="form-control font-monospace" name="cdn_private_bucket" value="<?= e($s['cdn_private_bucket']) ?>" placeholder="fincore-private"></div>
    <div class="col-md-6"><label class="form-label">Other S3 endpoint <span class="text-muted small">(leave empty for R2)</span></label><input class="form-control font-monospace" name="cdn_endpoint" value="<?= e($s['cdn_endpoint']) ?>" placeholder=""></div>
    <div class="col-12"><hr class="my-1"><div class="small text-muted mb-1">For “Clear Cloudflare cache” (optional)</div></div>
    <div class="col-md-6"><label class="form-label">Zone ID of your domain</label><input class="form-control font-monospace" name="cdn_zone_id" value="<?= e($s['cdn_zone_id']) ?>"></div>
    <div class="col-md-6"><label class="form-label">API token <span class="text-muted small">(Cache Purge)</span></label><input class="form-control font-monospace" type="password" name="cdn_api_token" placeholder="<?= $hasToken ? 'Saved (type to replace)' : '' ?>" autocomplete="new-password">
     <?php if ($hasToken): ?><label class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="cdn_api_token_clear" value="1"> Remove saved token</label><?php endif; ?></div>
    <div class="col-12 small text-muted">Keys are stored encrypted. The private bucket must <strong>not</strong> have public access: documents are opened through links that work for 5 minutes, only for staff allowed to see them.</div>
   </div>
   <div class="card-footer d-flex gap-2 flex-wrap"><button class="btn btn-primary">Save</button>
    <?php if ($configured): ?><button class="btn btn-outline-primary" name="do" value="test" formnovalidate><i class="bi bi-plug"></i> Test connection</button><?php endif; ?>
    <?php if ($s['cdn_last_test']): ?><span class="small text-muted align-self-center">Last test <?= e($s['cdn_last_test']) ?></span><?php endif; ?></div>
  </form>
 </div>

 <div class="col-xl-6 d-flex flex-column gap-3">
  <div class="card">
   <div class="card-header"><span class="badge text-bg-primary me-1">2</span> System files on the CDN <span class="small text-muted">(styles, icons, logos, website pictures, manual screenshots)</span></div>
   <div class="card-body">
    <p class="mb-2">Status:
     <?php if ($active): ?><span class="badge text-bg-success">Served from Cloudflare</span> <code class="small"><?= e($active) ?></code>
     <?php elseif ($s['cdn_assets_on'] === '1'): ?><span class="badge text-bg-warning">On, but version <?= e($version) ?> is not published: pages use this server</span>
     <?php else: ?><span class="badge text-bg-secondary">Off: pages use this server</span><?php endif; ?></p>
    <p class="small text-muted mb-2"><?= (int)$counts['static'] ?> files. Published version: <?= $s['cdn_assets_version'] !== '' ? e($s['cdn_assets_version']) : 'none' ?>. After each FINCORE update, publish again (pages keep using this server until you do).</p>
    <div class="d-flex gap-2 flex-wrap">
     <button class="btn btn-outline-primary js-job" data-job="publish" <?= $publicReady ? '' : 'disabled' ?>><i class="bi bi-cloud-upload"></i> Publish files for <?= e($version) ?></button>
     <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="assets">
      <?php if ($s['cdn_assets_on'] === '1'): ?><input type="hidden" name="on" value="0"><button class="btn btn-outline-secondary"><i class="bi bi-hdd"></i> Use this server again</button>
      <?php else: ?><input type="hidden" name="on" value="1"><button class="btn btn-success" <?= $published ? '' : 'disabled' ?>><i class="bi bi-lightning-charge"></i> Serve from Cloudflare</button><?php endif; ?>
     </form>
    </div>
   </div>
  </div>

  <div class="card">
   <div class="card-header"><span class="badge text-bg-primary me-1">3</span> Uploaded files in R2</div>
   <div class="card-body">
    <form method="post" class="mb-3"><?= csrf_field() ?><input type="hidden" name="do" value="uploads">
     <?php if ($s['cdn_uploads_r2'] === '1'): ?><span class="badge text-bg-success me-2">New uploads go to R2</span><input type="hidden" name="on" value="0"><button class="btn btn-sm btn-outline-secondary">Save new uploads on this server</button>
     <?php else: ?><span class="badge text-bg-secondary me-2">New uploads stay on this server</span><input type="hidden" name="on" value="1"><button class="btn btn-sm btn-outline-success" <?= $privateReady ? '' : 'disabled' ?>>Save new uploads in R2</button><?php endif; ?>
    </form>
    <table class="table table-sm align-middle mb-0">
     <thead><tr><th></th><th class="text-end">On this server</th><th class="text-end">In R2</th><th></th></tr></thead>
     <tbody>
      <tr><td>Customer &amp; loan documents <div class="small text-muted">private bucket</div></td>
       <td class="text-end"><?= (int)$counts['docs_local'] ?><div class="small text-muted"><?= $kb($counts['docs_local_bytes']) ?></div></td>
       <td class="text-end"><?= (int)$counts['docs_r2'] ?><div class="small text-muted"><?= $kb($counts['docs_r2_bytes']) ?></div></td>
       <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary js-job" data-job="docs_up" <?= $privateReady && $counts['docs_local'] ? '' : 'disabled' ?>>Move to R2</button>
        <button class="btn btn-sm btn-outline-secondary js-job" data-job="docs_down" <?= $privateReady && $counts['docs_r2'] ? '' : 'disabled' ?>>Move back</button></td></tr>
      <tr><td>Website pictures you uploaded <div class="small text-muted">public bucket</div></td>
       <td class="text-end"><?= (int)$counts['shots_local'] ?></td><td class="text-end"><?= (int)$counts['shots_r2'] ?></td>
       <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary js-job" data-job="shots_up" <?= $publicReady && $counts['shots_local'] ? '' : 'disabled' ?>>Move to R2</button>
        <button class="btn btn-sm btn-outline-secondary js-job" data-job="shots_down" <?= $publicReady && $counts['shots_r2'] ? '' : 'disabled' ?>>Move back</button></td></tr>
     </tbody>
    </table>
    <p class="small text-muted mt-2 mb-0">Each file is checked in R2 before the copy on this server is removed. “Move back” brings files to this server and removes them from R2.</p>
   </div>
  </div>

  <div class="card">
   <div class="card-header"><span class="badge text-bg-primary me-1">4</span> Cloudflare cache</div>
   <div class="card-body d-flex gap-2 align-items-center flex-wrap">
    <form method="post" onsubmit="return confirm('Clear everything Cloudflare has cached for this domain?')"><?= csrf_field() ?><input type="hidden" name="do" value="purge"><button class="btn btn-outline-danger" <?= $s['cdn_zone_id'] !== '' && $hasToken ? '' : 'disabled' ?>><i class="bi bi-arrow-repeat"></i> Clear Cloudflare cache</button></form>
    <span class="small text-muted"><?= $s['cdn_last_purge'] ? 'Last cleared ' . e($s['cdn_last_purge']) : 'Not needed after updates: each version has its own folder.' ?></span>
   </div>
  </div>
 </div>
</div>

<div class="modal fade" id="jobModal" data-bs-backdrop="static" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title" id="jobTitle">Working…</h5></div>
 <div class="modal-body">
  <div class="progress mb-2" style="height:20px"><div class="progress-bar progress-bar-striped progress-bar-animated" id="jobBar" style="width:0%">0%</div></div>
  <div class="small" id="jobText">Starting…</div>
  <ul class="small text-danger mt-2 mb-0" id="jobErr"></ul>
 </div>
 <div class="modal-footer"><button class="btn btn-primary" id="jobClose" disabled onclick="location.reload()">Close</button></div>
</div></div></div>

<script>
(() => {
  const names = {publish: 'Publishing system files', docs_up: 'Moving documents to R2', docs_down: 'Moving documents back', shots_up: 'Moving website pictures to R2', shots_down: 'Moving website pictures back'};
  const csrf = <?= json_encode(\App\Core\Csrf::token()) ?>;
  document.querySelectorAll('.js-job').forEach((b) => b.addEventListener('click', async () => {
    const job = b.dataset.job;
    if (!confirm(names[job] + '. Keep this page open until it finishes. Start?')) return;
    const modal = new bootstrap.Modal('#jobModal'); modal.show();
    document.getElementById('jobTitle').textContent = names[job];
    const bar = document.getElementById('jobBar'), txt = document.getElementById('jobText'), err = document.getElementById('jobErr');
    let cursor = 0, done = 0, total = null, errors = 0;
    while (true) {
      let r;
      try {
        const fd = new FormData(); fd.append('_csrf', csrf); fd.append('job', job); fd.append('cursor', cursor);
        r = await (await fetch('index.php?r=admin/cdn_step', {method: 'POST', body: fd, credentials: 'same-origin'})).json();
      } catch (e) { r = {ok: false, error: 'Connection lost. Press Close and start again: finished files are not repeated.'}; }
      if (!r.ok) { err.insertAdjacentHTML('beforeend', '<li></li>'); err.lastChild.textContent = r.error; break; }
      if (total === null) total = Math.max(r.total, 1);
      cursor = r.cursor; done += r.processed;
      (r.errors || []).forEach((m) => { if (errors++ < 20) { err.insertAdjacentHTML('beforeend', '<li></li>'); err.lastChild.textContent = m; } });
      const pct = r.done ? 100 : Math.min(99, Math.round(done * 100 / total));
      bar.style.width = pct + '%'; bar.textContent = pct + '%';
      txt.textContent = done + ' of ' + total + ' files' + (errors ? ', ' + errors + ' with problems' : '');
      if (r.message) { txt.textContent += '. ' + r.message; }
      if (r.done) { txt.textContent = 'Finished: ' + txt.textContent; break; }
    }
    bar.classList.remove('progress-bar-animated');
    document.getElementById('jobClose').disabled = false;
  }));
})();
</script>
