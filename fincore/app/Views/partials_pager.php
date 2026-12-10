<?php $pages = (int)ceil($total / $per); if ($pages > 1): $qs = $_GET; ?>
<nav class="mt-2"><ul class="pagination pagination-sm mb-0">
<?php for ($i = max(1, $page - 4); $i <= min($pages, $page + 4); $i++): $qs['page'] = $i; ?>
  <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="index.php?<?= e(http_build_query($qs)) ?>"><?= $i ?></a></li>
<?php endfor; ?>
</ul></nav>
<?php endif; ?>
