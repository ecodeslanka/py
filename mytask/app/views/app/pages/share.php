<div class="page-head"><h1>Share & QR codes</h1></div>
<?php if (($profile['status'] ?? '') !== 'published'): ?><div class="alert alert-warn">Your business profile is not published yet. <a href="<?= url('/app/profile') ?>">Publish it</a> so customers can see it.</div><?php endif; ?>
<div class="grid grid-2"><?php foreach ($links as $label => $u): $slug = slugify(current_tenant()['slug'] . '-' . $label); ?>
  <div class="card"><h3><?= e($label) ?></h3>
    <div class="flex"><code style="word-break:break-all"><?= e($u) ?></code></div>
    <div class="flex mt"><button class="btn btn-sm" data-copy="<?= e($u) ?>">Copy link</button>
      <a class="btn btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode(current_tenant()['name'] . ' – ' . $u) ?>">WhatsApp</a>
      <a class="btn btn-sm" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($u) ?>">Facebook</a>
      <a class="btn btn-sm" target="_blank" href="<?= e($u) ?>">Open ↗</a></div>
    <div class="qr-box mt" data-qr="<?= e($u) ?>" data-download="<?= e($slug) ?>"></div></div>
<?php endforeach; ?></div>
<div class="card"><h3>Embed a "Book now" button on your website</h3>
  <textarea readonly rows="3" onclick="this.select()"><a href="<?= e(url('/book/' . current_tenant()['slug'])) ?>" style="background:#16a34a;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-family:sans-serif">Book now</a></textarea></div>
