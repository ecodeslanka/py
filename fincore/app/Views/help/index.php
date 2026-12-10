<?php
use App\Controllers\HelpController;
use App\Services\HelpService;

/** @var string $lang @var array $chapters @var array $text @var string $page @var array $index @var array $reports */
$ui = $text['_ui'];
$f = fn(string $s) => HelpService::format($s, $lang);
$link = fn(array $p = []) => url('help', $p + ['lang' => $lang]);
$groups = ['company' => $ui['for_company'], 'platform' => $ui['for_platform']];
$ids = array_keys($chapters);
?>
<div class="fc-page-head no-print">
 <h1><i class="bi bi-book"></i> <?= e($ui['manual']) ?></h1>
 <div class="fc-actions">
  <div class="btn-group btn-group-sm" role="group" aria-label="<?= e($ui['language']) ?>">
   <?php foreach (HelpService::LANGS as $l => $name): ?><a class="btn <?= $l === $lang ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= url('help', array_filter(['page' => $page, 'lang' => $l])) ?>"><?= e($name) ?></a><?php endforeach; ?>
  </div>
  <button class="btn btn-sm btn-light" onclick="window.print()"><i class="bi bi-printer"></i> <?= e($ui['print']) ?></button>
 </div>
</div>

<div class="row g-3 help lang-<?= e($lang) ?>">
 <aside class="col-lg-3 no-print">
  <div class="help-toc card">
   <form class="p-2 border-bottom" method="get" action="index.php"><input type="hidden" name="r" value="help"><input type="hidden" name="lang" value="<?= e($lang) ?>">
    <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" type="search" name="q" id="helpQ" value="<?= e((string)get('q')) ?>" placeholder="<?= e($ui['search']) ?>" autocomplete="off"></div></form>
   <nav class="p-2">
    <a class="help-toc-link <?= $page === '' ? 'active' : '' ?>" href="<?= $link() ?>"><i class="bi bi-house"></i> <?= e($ui['contents']) ?></a>
    <?php foreach ($groups as $g => $gname):
        $in = array_filter($chapters, fn($c) => $c['for'] === $g);
        if (!$in) continue; ?>
     <?php if (count($groups) > 1 && array_filter($chapters, fn($c) => $c['for'] === 'platform')): ?><div class="help-toc-group"><?= e($gname) ?></div><?php endif; ?>
     <?php foreach ($in as $cid => $c): ?>
      <a class="help-toc-link <?= $cid === $page ? 'active' : '' ?>" href="<?= $link(['page' => $cid]) ?>"><i class="bi <?= e($c['icon']) ?>"></i> <?= e($text[$cid]['title'] ?? $cid) ?></a>
      <?php if ($cid === $page): ?><div class="help-toc-sub">
       <?php foreach ($c['sections'] as $sid => $sec): $st = HelpController::section($text, $cid, $sid); ?><a href="#s-<?= e($sid) ?>"><?= strip_tags($f((string)($st['t'] ?? $sid))) ?></a><?php endforeach; ?>
      </div><?php endif; ?>
     <?php endforeach; ?>
    <?php endforeach; ?>
   </nav>
  </div>
 </aside>

 <div class="col-lg-9">
 <?php if ($page === ''): ?>
  <div class="card mb-3 help-hero"><div class="card-body">
   <h2 class="h5"><?= e($ui['welcome']) ?></h2>
   <p class="mb-2"><?= $f($ui['welcome_text']) ?></p>
   <p class="small text-muted mb-0"><i class="bi bi-question-circle"></i> <?= $f($ui['welcome_tip']) ?></p>
  </div></div>
  <div id="helpResults" class="card mb-3" hidden><div class="card-header"><?= e($ui['results']) ?></div><div class="list-group list-group-flush" id="helpList"></div></div>
  <div id="helpCards">
  <?php foreach ($groups as $g => $gname):
      $in = array_filter($chapters, fn($c) => $c['for'] === $g);
      if (!$in) continue; ?>
   <?php if (array_filter($chapters, fn($c) => $c['for'] === 'platform')): ?><h2 class="h6 text-uppercase text-muted mt-2"><?= e($gname) ?></h2><?php endif; ?>
   <div class="row g-3 mb-3">
    <?php foreach ($in as $cid => $c): ?>
     <div class="col-md-6 col-xl-4"><a class="card h-100 help-card text-reset text-decoration-none" href="<?= $link(['page' => $cid]) ?>"><div class="card-body">
      <div class="d-flex align-items-center gap-2 mb-1"><i class="bi <?= e($c['icon']) ?> help-ic"></i><strong><?= e($text[$cid]['title'] ?? $cid) ?></strong></div>
      <div class="small text-muted"><?= $f((string)($text[$cid]['intro'] ?? '')) ?></div>
      <div class="small mt-2 text-primary"><?= count($c['sections']) ?> <?= e($ui['topics']) ?> <i class="bi bi-arrow-right"></i></div>
     </div></a></div>
    <?php endforeach; ?>
   </div>
  <?php endforeach; ?>
  </div>
  <script>
  (() => {
    const IDX = <?= json_encode($index, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const q = document.getElementById('helpQ'), box = document.getElementById('helpResults'), list = document.getElementById('helpList'), cards = document.getElementById('helpCards');
    const base = <?= json_encode(url('help', ['lang' => $lang])) ?>;
    const none = <?= json_encode($ui['no_results'], JSON_UNESCAPED_UNICODE) ?>;
    const run = () => {
      const words = q.value.toLowerCase().split(/\s+/).filter((w) => w.length > 1);
      if (!words.length) { box.hidden = true; cards.hidden = false; return; }
      const hits = IDX.map((x) => { const hay = (x.t + ' ' + x.ct + ' ' + x.b).toLowerCase(); let sc = 0;
        for (const w of words) { if (!hay.includes(w)) return null; sc += (x.t.toLowerCase().includes(w) ? 5 : 0) + (x.ct.toLowerCase().includes(w) ? 2 : 0) + 1; } return [sc, x]; })
        .filter(Boolean).sort((a, b) => b[0] - a[0]).slice(0, 30);
      list.innerHTML = '';
      for (const [, x] of hits) {
        const a = document.createElement('a'); a.className = 'list-group-item list-group-item-action';
        a.href = base + '&page=' + encodeURIComponent(x.c) + '#s-' + encodeURIComponent(x.s);
        const t = document.createElement('div'); t.className = 'fw-semibold'; t.textContent = x.t;
        const c = document.createElement('div'); c.className = 'small text-muted'; c.textContent = x.ct + ' · ' + x.b.slice(0, 140) + (x.b.length > 140 ? '…' : '');
        a.append(t, c); list.append(a);
      }
      if (!hits.length) { const d = document.createElement('div'); d.className = 'list-group-item text-muted'; d.textContent = none; list.append(d); }
      box.hidden = false; cards.hidden = true;
    };
    q.addEventListener('input', run); q.form.addEventListener('submit', (e) => { e.preventDefault(); run(); });
    if (q.value) run();
  })();
  </script>

 <?php else:
     $c = $chapters[$page];
     $ct = $text[$page] ?? [];
     $pos = array_search($page, $ids, true);
     $n = 0; ?>
  <nav class="small mb-2 no-print"><a href="<?= $link() ?>"><?= e($ui['contents']) ?></a> / <?= e($ct['title'] ?? $page) ?></nav>
  <div class="card mb-3 help-hero"><div class="card-body">
   <h2 class="h4 mb-1"><i class="bi <?= e($c['icon']) ?> help-ic"></i> <?= e($ct['title'] ?? $page) ?></h2>
   <p class="mb-0"><?= $f((string)($ct['intro'] ?? '')) ?></p>
  </div></div>

  <?php foreach ($c['sections'] as $sid => [$shot, $routes]):
      $s = HelpController::section($text, $page, $sid);
      $n++;
      $img = HelpService::shot($lang, $shot);
      $open = HelpService::openRoute($routes);
      $isReport = $page === 'reports' && isset($reports[$sid]); ?>
   <section class="card mb-3 help-sec" id="s-<?= e($sid) ?>"><div class="card-body">
    <h3 class="h5"><span class="help-n"><?= $n ?></span> <?= $f((string)($s['t'] ?? $sid)) ?></h3>
    <?php if (!empty($s['p'])): ?><p><?= $f((string)$s['p']) ?></p><?php endif; ?>
    <?php
    $steps = $s['steps'] ?? [];
    if ($isReport) {
        $names = array_map(fn($k) => $ui['f_' . $k], $reports[$sid][3]);
        $steps = array_merge([str_replace('{report}', $s['t'] ?? $sid, $ui['rep_open'])], [str_replace('{filters}', implode(', ', $names), $ui['rep_filter'])], $ui['rep_more'], $steps);
        $s['tips'] = array_merge($s['tips'] ?? [], [$ui['rep_tip']]);
    }
    ?>
    <?php if ($steps): ?><div class="help-label"><?= e($ui['steps']) ?></div><ol class="help-steps"><?php foreach ($steps as $st): ?><li><?= $f((string)$st) ?></li><?php endforeach; ?></ol><?php endif; ?>
    <?php if (!empty($s['read'])): ?><div class="help-label"><?= e($ui['read']) ?></div><p><?= $f((string)$s['read']) ?></p><?php endif; ?>
    <?php if ($img): ?><figure class="help-shot"><a href="<?= e($img) ?>" target="_blank" rel="noopener" title="<?= e($ui['enlarge']) ?>"><img src="<?= e($img) ?>" alt="<?= e(strip_tags($f((string)($s['t'] ?? '')))) ?>" loading="lazy"></a></figure><?php endif; ?>
    <?php if (!empty($s['tips'])): ?><div class="help-tips"><i class="bi bi-lightbulb"></i><div><?php foreach ($s['tips'] as $tip): ?><p><?= $f((string)$tip) ?></p><?php endforeach; ?></div></div><?php endif; ?>
    <?php if ($open || $isReport): ?><div class="mt-2 no-print"><a class="btn btn-sm btn-outline-primary" href="<?= $isReport ? url('reports/view', ['type' => $sid]) : url($open) ?>"><i class="bi bi-box-arrow-up-right"></i> <?= e($ui['open']) ?></a> <a class="btn btn-sm btn-link" href="#"><?= e($ui['top']) ?></a></div><?php endif; ?>
   </div></section>
  <?php endforeach; ?>

  <div class="d-flex justify-content-between no-print mb-3">
   <?php $prev = $ids[$pos - 1] ?? null; $next = $ids[$pos + 1] ?? null; ?>
   <?php if ($prev): ?><a class="btn btn-light" href="<?= $link(['page' => $prev]) ?>"><i class="bi bi-arrow-left"></i> <?= e($text[$prev]['title'] ?? $prev) ?></a><?php else: ?><span></span><?php endif; ?>
   <?php if ($next): ?><a class="btn btn-light" href="<?= $link(['page' => $next]) ?>"><?= e($text[$next]['title'] ?? $next) ?> <i class="bi bi-arrow-right"></i></a><?php endif; ?>
  </div>
 <?php endif; ?>
 </div>
</div>
<script>
// Jump to the section again once pictures and fonts have loaded (the page grows while they load).
window.addEventListener('load', () => { const h = location.hash.slice(1); const el = h && document.getElementById(h); if (el) el.scrollIntoView(); });
</script>
