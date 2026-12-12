<div class="page-head"><h1>Gallery / portfolio</h1><span class="muted"><?= count($items) ?><?= $limit !== null ? ' / ' . $limit : '' ?> images</span></div>
<?php if (can('profile.edit')): ?><form method="post" enctype="multipart/form-data" class="card flex"><?= csrf_field() ?><input type="file" name="images[]" accept="image/*" multiple required><input name="category" placeholder="Category (e.g. Bridal, Weddings)"><button class="btn btn-primary">Upload</button><span class="small muted">JPG, PNG or WebP, max <?= (int) config('uploads.max_mb', 8) ?> MB each.</span></form><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="captions">
<div class="grid grid-4"><?php foreach ($items as $g): ?><div class="card" style="padding:.6rem">
  <img src="<?= e(MediaService::url((int) $g['media_file_id'])) ?>" alt="" style="width:100%;height:150px;object-fit:cover;border-radius:8px">
  <input name="caption[<?= $g['id'] ?>]" value="<?= e($g['caption']) ?>" placeholder="Caption"><input name="category[<?= $g['id'] ?>]" value="<?= e($g['category']) ?>" placeholder="Category">
  <div class="flex between"><input type="number" name="order[<?= $g['id'] ?>]" value="<?= (int) $g['display_order'] ?>" style="width:70px;margin:0" title="Order">
    <button class="btn btn-sm btn-danger" formaction="<?= url('/app/gallery/' . $g['id'] . '/delete') ?>" data-confirm="Delete image?"><?= icon('x') ?></button></div></div><?php endforeach; ?></div>
<?php if ($items): ?><button class="btn mt">Save captions & order</button><?php else: ?><div class="card empty">No images yet.</div><?php endif; ?>
</form>
