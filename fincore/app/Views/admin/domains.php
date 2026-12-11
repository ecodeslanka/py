<?php
/** @var array $d @var string $here */
$parts = [
    'site' => ['bi-globe2', 'Website', 'The product website that shows your plans and takes account requests.', 'www.yourcompany.lk or yourcompany.lk', 'site/'],
    'system' => ['bi-speedometer2', 'Loan system', 'Sign-in and the full loan system for office staff.', 'system.yourcompany.lk', 'index.php?r=login'],
    'app' => ['bi-phone', 'FINCORE Field app', 'The phone app for field officers: collections, customer registration and GPS. Works offline.', 'app.yourcompany.lk', 'app/'],
];
$scheme = (($_SERVER['HTTPS'] ?? '') === 'on' || config('force_https')) ? 'https' : 'http';
?>
<div class="fc-page-head"><h1>Domains</h1><span class="fc-sub">Give the website, the loan system and the phone app their own (sub)domains</span></div>

<div class="row g-3">
 <div class="col-xl-7">
  <form method="post" class="card" autocomplete="off"><?= csrf_field() ?>
   <div class="card-body">
    <?php foreach ($parts as $k => [$icon, $name, $desc, $ph, $path]): ?>
     <div class="mb-3">
      <label class="form-label fw-semibold"><i class="bi <?= $icon ?> me-1"></i><?= e($name) ?></label>
      <div class="input-group"><span class="input-group-text"><?= $scheme ?>://</span>
       <input class="form-control font-monospace" name="domain_<?= $k ?>" value="<?= e($d[$k]) ?>" placeholder="<?= e($ph) ?>"></div>
      <div class="form-text"><?= e($desc) ?> Empty: <code><?= e($here . '/' . $path) ?></code></div>
     </div>
    <?php endforeach; ?>
   </div>
   <div class="card-footer"><button class="btn btn-primary">Save</button></div>
  </form>
 </div>
 <div class="col-xl-5">
  <div class="card"><div class="card-header"><i class="bi bi-info-circle"></i> How to set up</div><div class="card-body small">
   <ol class="ps-3 mb-2">
    <li class="mb-1">In your hosting control panel (cPanel &gt; Domains / Subdomains), add each subdomain and set its <strong>document root to the same <code>public</code> folder</strong> as this system.</li>
    <li class="mb-1">At your DNS provider (or Cloudflare), point each name to this server (an <code>A</code> record, or a <code>CNAME</code> to the main domain).</li>
    <li class="mb-1">Turn on SSL (AutoSSL / Let's Encrypt) for every name. The phone app needs <strong>https</strong> for offline sign-in, GPS and the camera.</li>
    <li class="mb-1">Open each address once to check it, then type it here and save.</li>
   </ol>
   <p class="mb-1">FINCORE decides what to show from the address the visitor used. System pages opened on the website or app address are sent to the system address.</p>
   <p class="mb-0 text-muted">Leave a field empty to keep using the folder on the main address. You are on <code><?= e($here) ?></code> now.</p>
  </div></div>
 </div>
</div>
