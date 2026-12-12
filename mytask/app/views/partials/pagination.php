<?php if (($list['pages'] ?? 1) > 1): ?><div class="pagination">
  <?php for ($i = max(1, $list['page'] - 4); $i <= min($list['pages'], $list['page'] + 4); $i++): ?>
    <?= $i === $list['page'] ? "<span class='active'>$i</span>" : '<a href="' . e(page_url($i)) . '">' . $i . '</a>' ?>
  <?php endfor; ?><span class="muted"><?= (int) $list['total'] ?> total</span></div><?php endif; ?>
