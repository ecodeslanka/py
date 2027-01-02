<?php
/**
 * User manual — Sinhala (default) and English, with screenshots. /manual
 * Open to everyone (also from the sign-in page). Language choice is remembered on the device.
 * The text lives in app/manual_data.php, which also builds the PDF manual in docs/.
 */
require_once APP_ROOT . '/app/manual_data.php';
$pname = platform_setting('platform_name', 'AC Shop Cloud');

// show the super admin part to the super admin only; hide admin-only parts from staff
$S = array_values(array_filter(manual_sections(), function ($s) {
    if ($s[7] === 'super') return is_super();
    if (is_super()) return in_array($s[0], ['app', 'subscription', 'faq'], true);
    if ($s[7] === 'admin') return !user() || is_admin();
    return true;
}));
$pdf = is_file(APP_ROOT . '/docs/AC-Shop-User-Manual.pdf') ? 'docs/AC-Shop-User-Manual.pdf' : '';

$figs = function (array $imgs): string {
    if (!$imgs) return '';
    $h = '<div class="man-figs">';
    foreach ($imgs as [$f, $en, $si]) {
        $src = asset('assets/manual/' . $f . '.webp');
        $h .= '<figure class="man-fig' . (substr($f, -2) === '-m' ? ' phone' : '') . '"><a href="' . e($src) . '" target="_blank" rel="noopener">'
            . '<img src="' . e($src) . '" alt="' . e($en) . '" loading="lazy"></a>'
            . '<figcaption><span lang="si">' . e($si) . '</span><span lang="en">' . e($en) . '</span></figcaption></figure>';
    }
    return $h . '</div>';
};

ob_start(); ?>
<div class="manual">
  <div class="man-top">
    <div class="lang-switch" role="group" aria-label="Language">
      <button type="button" data-set-lang="si">සිංහල</button><button type="button" data-set-lang="en">English</button>
    </div>
    <p class="muted mb0"><span lang="si"><?= e($pname) ?> පරිශීලක අත්පොත</span><span lang="en"><?= e($pname) ?> user manual</span></p>
    <?php if ($pdf): ?><a class="btn sm" href="<?= e(asset($pdf)) ?>" target="_blank" rel="noopener"><?= icon('download', 16) ?> <span lang="si">PDF අත්පොත</span><span lang="en">PDF manual</span></a><?php endif; ?>
  </div>
  <input type="search" class="man-search" placeholder="Search / සොයන්න…" data-man-search>
  <nav class="man-toc">
    <?php foreach ($S as [$id, $ic, , $en, $si]): ?>
      <a href="#m-<?= $id ?>"><?= icon($ic, 18) ?><span lang="si"><?= e($si) ?></span><span lang="en"><?= e($en) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php $part = ''; foreach ($S as $i => [$id, $ic, $p, $en, $si, $enH, $siH, , $imgs]): ?>
    <?php if ($p !== $part): $part = $p; [$pe, $ps] = MANUAL_PARTS[$p]; ?>
      <h3 class="man-part"><span lang="si"><?= e($ps) ?></span><span lang="en"><?= e($pe) ?></span></h3>
    <?php endif; ?>
    <details class="card man-sec" id="m-<?= $id ?>" <?= $i === 0 ? 'open' : '' ?>>
      <summary class="card-h"><span class="dot-ic blue"><?= icon($ic, 18) ?></span><h2><span lang="si"><?= e($si) ?></span><span lang="en"><?= e($en) ?></span></h2><?= icon('arrow-left', 18) ?></summary>
      <div class="card-b"><div lang="si"><?= $siH ?></div><div lang="en"><?= $enH ?></div><?= $figs($imgs) ?></div>
    </details>
  <?php endforeach; ?>
  <p class="tc muted"><span lang="si">තවත් උදව් අවශ්‍යද?</span><span lang="en">Need more help?</span>
    <?php if (platform_setting('support_mobile')): ?> · <a href="tel:<?= e(platform_setting('support_mobile')) ?>"><?= e(platform_setting('support_mobile')) ?></a><?php endif; ?>
    <?php if (platform_setting('support_email')): ?> · <a href="mailto:<?= e(platform_setting('support_email')) ?>"><?= e(platform_setting('support_email')) ?></a><?php endif; ?>
    · <a href="https://ecodes.lk" target="_blank" rel="noopener">ecodes.lk</a></p>
</div>
<?php
$body = ob_get_clean();

if (user()) {
    layout_start('User Manual', 'manual');
    echo $body;
    layout_end('manual');
    return;
}
// not signed in: simple page with a back link to sign in
?>
<!doctype html>
<html lang="si">
<head><?php app_head('User Manual'); ?></head>
<body class="public-man">
<header class="topbar"><a class="icon-btn" href="<?= e(url('login')) ?>" aria-label="Back"><?= icon('arrow-left') ?></a><h1><span lang="si">පරිශීලක අත්පොත</span><span lang="en">User Manual</span></h1></header>
<div class="content" style="max-width:860px"><?= $body ?><?= powered_by() ?></div>
<script src="<?= asset('assets/app.js') ?>"></script>
</body>
</html>
