<section class="wrap" style="padding:2rem 1.2rem">
  <h1>Help centre</h1>
  <p class="muted">Free step-by-step guides for getting the most out of MyTask.</p>
  <div class="grid grid-3">
  <?php foreach ($grouped as $cat => $items): ?>
    <div class="card"><h3><?= e($cat) ?></h3><ul class="list-plain">
      <?php foreach ($items as $t): ?><li><a href="<?= url('/help/' . $t['slug']) ?>"><?= e($t['title']) ?></a>
        <?php if (in_array((int) $t['id'], $done ?? [], true)): ?><span class="badge badge-completed">done</span><?php endif; ?>
        <?php if ($t['type'] !== 'article'): ?><span class="tag"><?= e($t['type']) ?></span><?php endif; ?></li><?php endforeach; ?>
    </ul></div>
  <?php endforeach; ?>
  </div>
</section>
