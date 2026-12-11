<?php
$section = function (string $kind, string $title, array $rows, string $form) {
    ob_start(); ?>
  <div class="card">
    <div class="card-head"><h2><?= e($title) ?></h2></div>
    <div class="card-body tight"><table class="table stack"><tbody>
      <?php foreach ($rows as $r): $img = $r['image'] ?? $r['logo'] ?? null; ?>
        <tr class="<?= $r['status'] !== 'active' ? 'is-cancelled' : '' ?>">
          <td data-label="Item"><?php if ($img): ?><img src="<?= e(upload_url($img)) ?>" alt="" style="height:34px;vertical-align:middle;margin-right:8px;border-radius:4px"><?php endif; ?><span class="strong"><?= e($r['title'] ?? $r['name']) ?></span><span class="sub"><?= e($r['description'] ?? $r['website'] ?? $r['video_url'] ?? '') ?></span></td>
          <td data-label="Order" class="num"><?= (int)$r['sort_order'] ?></td>
          <td class="act">
            <form method="post" action="<?= url('admin/content_action') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="do" value="toggle"><button class="btn btn-sm"><?= $r['status'] === 'active' ? 'Hide' : 'Show' ?></button></form>
            <form method="post" action="<?= url('admin/content_action') ?>" style="display:inline" data-confirm="Delete?"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="do" value="delete"><button class="btn btn-sm btn-icon btn-danger"><?= icon('trash') ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td class="empty">None yet.</td></tr><?php endif; ?>
    </tbody></table></div>
    <form method="post" action="<?= url('admin/content_save') ?>" enctype="multipart/form-data" class="card-body" style="border-top:1px solid var(--border);background:#fafbfd">
      <?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>">
      <div class="form-grid"><?= $form ?><div class="field col-2"><label>Order</label><input type="number" name="sort_order" value="0"></div></div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-sm btn-primary"><?= icon('plus') ?>Add</button></div>
    </form>
  </div>
<?php return ob_get_clean(); };
?>
<div class="page-head"><div><h1>Login Content &amp; Training</h1><div class="sub">Slides and client logos on the sign-in page; training videos shown to every shop.</div></div></div>
<div class="grid g2">
  <?= $section('slide', 'Login slides', $slides, '<div class="field col-5"><label class="req">Title</label><input name="title" required></div><div class="field col-5"><label>Image</label><input type="file" name="image" accept="image/*" class="input" style="height:auto;padding:5px"></div><div class="field col-10"><label>Description</label><input name="description"></div>') ?>
  <?= $section('client', 'Our clients', $clients, '<div class="field col-5"><label class="req">Client name</label><input name="name" required></div><div class="field col-5"><label>Logo</label><input type="file" name="logo" accept="image/*" class="input" style="height:auto;padding:5px"></div><div class="field col-10"><label>Website</label><input name="website" placeholder="https://"></div>') ?>
</div>
<?= $section('video', 'Training videos', $videos, '<div class="field col-4"><label class="req">Title</label><input name="title" required></div><div class="field col-6"><label class="req">Video URL (YouTube / Vimeo)</label><input name="video_url" required placeholder="https://www.youtube.com/watch?v=..."></div><div class="field col-10"><label>Description</label><input name="description"></div>') ?>
