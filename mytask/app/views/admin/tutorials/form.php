<?php $v = fn($k, $d = '') => e($tu[$k] ?? $d); ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/admin/tutorials') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?><div class="form-grid">
  <label>Title<input name="title" value="<?= $v('title') ?>" required></label><label>Slug<input name="slug" value="<?= $v('slug') ?>"></label>
  <label>Category<select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= selected($tu['category_id'] ?? '', $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  <label>Language<select name="language"><?php foreach (['en' => 'English', 'si' => 'Sinhala', 'ta' => 'Tamil'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($tu['language'] ?? 'en', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <label>Type<select name="type"><?php foreach (['article', 'video', 'pdf', 'faq'] as $k): ?><option <?= selected($tu['type'] ?? 'article', $k) ?>><?= $k ?></option><?php endforeach; ?></select></label>
  <label>Audience<select name="audience"><?php foreach (['all', 'salon', 'photography', 'owner', 'staff', 'customer'] as $k): ?><option <?= selected($tu['audience'] ?? 'all', $k) ?>><?= $k ?></option><?php endforeach; ?></select></label>
  <label class="span-2">Video URL (YouTube / Vimeo)<input name="video_url" value="<?= $v('video_url') ?>"></label>
  <label class="span-2">Content (Markdown: # headings, **bold**, - lists)<textarea name="body" rows="14"><?= $v('body') ?></textarea></label>
  <label>Status<select name="status"><option value="draft">Draft</option><option value="published" <?= selected($tu['status'] ?? '', 'published') ?>>Published</option></select></label>
  <label>Publish at (optional)<input type="datetime-local" name="publish_at" value="<?= e(!empty($tu['publish_at']) ? str_replace(' ', 'T', substr($tu['publish_at'], 0, 16)) : '') ?>"></label>
  <label>Display order<input type="number" name="display_order" value="<?= $v('display_order', 0) ?>"></label><label class="check"><input type="checkbox" name="is_premium" value="1" <?= checked($tu['is_premium'] ?? 0) ?>> Premium (paid plans)</label>
</div><div class="flex"><button class="btn btn-primary">Save</button><?php if ($tu): ?><button class="btn btn-danger" name="delete" value="1" data-confirm="Delete tutorial?">Delete</button><?php endif; ?></div></form>
