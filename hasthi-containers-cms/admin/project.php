<?php
/* Add / edit a project with photos, uploaded videos and YouTube videos */
require __DIR__ . '/inc/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$p = $id ? row('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id && !$p) go('projects.php');

/* Save uploaded files + YouTube links for a project. Returns [added, errors] */
function add_media($pid) {
    $added = 0; $errors = [];
    $sort = (int)val('SELECT COALESCE(MAX(sort),0) FROM project_media WHERE project_id = ?', [$pid]);
    foreach (files_list($_FILES['media'] ?? null) as $f) {
        $r = save_upload($f, 'media');
        if (is_string($r)) { $errors[] = $r; continue; }
        if (!$r) continue;
        q('INSERT INTO project_media (project_id, type, path, sort) VALUES (?, ?, ?, ?)', [$pid, $r[1], $r[0], ++$sort]);
        $added++;
    }
    foreach (lines($_POST['youtube'] ?? '') as $line) {
        $yid = youtube_id($line);
        if (!$yid) { $errors[] = 'Not a valid YouTube link: ' . $line; continue; }
        q('INSERT INTO project_media (project_id, type, path, sort) VALUES (?, ?, ?, ?)', [$pid, 'youtube', 'https://www.youtube.com/watch?v=' . $yid, ++$sort]);
        $added++;
    }
    return [$added, $errors];
}

if (post_guard()) {
    $action = $_POST['action'] ?? 'save';

    // Extra upload batches sent by the uploader (large uploads are split automatically)
    if ($action === 'upload_more' && $p) {
        [$n, $errs] = add_media($id);
        foreach ($errs as $er) flash($er, 'err');
        if ($n) flash("$n more file(s) uploaded.");
        go('project.php?id=' . $id);
    }

    // Delete one media item
    if (!empty($_POST['del_one']) && $p) {
        $m = row('SELECT * FROM project_media WHERE id = ? AND project_id = ?', [(int)$_POST['del_one'], $id]);
        if ($m) { q('DELETE FROM project_media WHERE id = ?', [$m['id']]); delete_upload($m['path']); flash('Item deleted.'); }
        go('project.php?id=' . $id . '#media');
    }

    $f = $_POST['f'] ?? [];
    $title = trim($f['title'] ?? '');
    if ($title === '') {
        flash('Please enter a project title.', 'err');
        go($id ? 'project.php?id=' . $id : 'project.php');
    }
    $catId = (int)($f['category_id'] ?? 0) ?: null;
    $newCat = trim($_POST['new_category'] ?? '');
    if ($newCat !== '') {
        $catId = (int)val('SELECT id FROM categories WHERE name = ?', [$newCat]);
        if (!$catId) {
            q('INSERT INTO categories (name, slug, sort) VALUES (?, ?, ?)', [$newCat, slugify($newCat), (int)val('SELECT COALESCE(MAX(sort),0)+1 FROM categories')]);
            $catId = (int)db()->lastInsertId();
        }
    }
    $data = [
        'title' => $title,
        'category_id' => $catId,
        'location' => trim($f['location'] ?? ''),
        'description' => trim(str_replace("\r\n", "\n", $f['description'] ?? '')) ?: null,
        'featured' => ($f['featured'] ?? '0') === '1' ? 1 : 0,
        'active' => ($f['active'] ?? '1') === '1' ? 1 : 0,
    ];
    if ($p) {
        q('UPDATE projects SET title = ?, category_id = ?, location = ?, description = ?, featured = ?, active = ? WHERE id = ?', array_merge(array_values($data), [$id]));
    } else {
        q('UPDATE projects SET sort = sort + 1');
        q('INSERT INTO projects (title, category_id, location, description, featured, active, sort) VALUES (?, ?, ?, ?, ?, ?, 0)', array_values($data));
        $id = (int)db()->lastInsertId();
    }

    // Existing media: captions, order, cover, delete selected
    foreach ((array)($_POST['cap'] ?? []) as $mid => $cap) q('UPDATE project_media SET caption = ? WHERE id = ? AND project_id = ?', [trim($cap), (int)$mid, $id]);
    foreach ((array)($_POST['morder'] ?? []) as $i => $mid) q('UPDATE project_media SET sort = ? WHERE id = ? AND project_id = ?', [$i + 1, (int)$mid, $id]);
    $cover = (int)($_POST['cover'] ?? 0);
    q('UPDATE projects SET cover_media_id = ? WHERE id = ?', [$cover ?: null, $id]);
    $del = array_map('intval', (array)($_POST['del'] ?? []));
    foreach ($del as $mid) {
        $m = row('SELECT * FROM project_media WHERE id = ? AND project_id = ?', [$mid, $id]);
        if ($m) { q('DELETE FROM project_media WHERE id = ?', [$mid]); delete_upload($m['path']); }
    }
    if (in_array($cover, $del, true)) q('UPDATE projects SET cover_media_id = NULL WHERE id = ?', [$id]);

    [$n, $errs] = add_media($id);
    foreach ($errs as $er) flash($er, 'err');
    flash('Project saved.' . ($n ? " $n new photo(s)/video(s) added." : '') . ($del ? ' ' . count($del) . ' item(s) deleted.' : ''));
    go('project.php?id=' . $id);
}

$cats = rows('SELECT * FROM categories ORDER BY sort, name');
$media = $p ? rows('SELECT * FROM project_media WHERE project_id = ? ORDER BY sort, id', [$id]) : [];
$maxFile = max_upload();
$maxPost = ini_bytes(ini_get('post_max_size')) ?: $maxFile;
$maxCount = (int)ini_get('max_file_uploads') ?: 20;

admin_header($p ? 'Edit Project' : 'Add New Project', $p ? 'projects' : 'project-new');
?>
<p><a href="projects.php" class="back"><i class="fa-solid fa-arrow-left"></i> Back to projects</a>
<?php if ($p): ?> &nbsp; <a href="../work.php?id=<?= $id ?>" target="_blank" class="back"><i class="fa-solid fa-arrow-up-right-from-square"></i> View on website</a><?php endif; ?></p>

<form method="post" enctype="multipart/form-data" class="js-upload-form" id="projectForm"
      data-max-file="<?= $maxFile ?>" data-max-post="<?= $maxPost ?>" data-max-count="<?= $maxCount ?>" data-id="<?= $id ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <div class="cols">
    <section class="card">
      <h2 class="card-title"><i class="fa-regular fa-file-lines"></i> Project details</h2>
      <div class="form-grid">
        <div class="field"><label for="title">Project title <span class="req">*</span></label><input id="title" name="f[title]" required value="<?= e($p['title'] ?? '') ?>" placeholder="e.g. Container Café – Negombo"></div>
        <div class="field">
          <label for="cat">Category</label>
          <select id="cat" name="f[category_id]"><option value="">— No category —</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($p['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
          <input name="new_category" placeholder="…or type a new category" style="margin-top:.5rem">
        </div>
        <div class="field"><label for="loc">Location <small class="muted">(optional)</small></label><input id="loc" name="f[location]" value="<?= e($p['location'] ?? '') ?>" placeholder="e.g. Negombo"></div>
        <div class="field"><label for="desc">Description <small class="muted">(optional – leave empty if not needed)</small></label><textarea id="desc" name="f[description]" rows="4"><?= e($p['description'] ?? '') ?></textarea></div>
        <?php field('featured', ['Show on home page', 'toggle'], (string)($p['featured'] ?? '1')); ?>
        <?php field('active', ['Visible on website', 'toggle'], (string)($p['active'] ?? '1')); ?>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title"><i class="fa-solid fa-cloud-arrow-up"></i> Add photos &amp; videos</h2>
      <label class="dropzone" id="dropzone">
        <input type="file" name="media[]" id="mediaInput" multiple accept="image/*,video/mp4,video/webm,video/ogg,video/quicktime,.mov,.m4v">
        <i class="fa-solid fa-images"></i>
        <b>Click to select or drag &amp; drop</b>
        <span>Select many photos and videos at once – they all upload together.<br>JPG, PNG, WEBP, GIF · MP4, WEBM, MOV · up to <?= e(human_size($maxFile)) ?> each</span>
      </label>
      <div class="pending" id="pending"></div>
      <div class="field" style="margin-top:1.2rem">
        <label for="yt"><i class="fa-brands fa-youtube" style="color:#FF0000"></i> YouTube videos <small class="muted">(one link per line)</small></label>
        <textarea id="yt" name="youtube" rows="3" placeholder="https://www.youtube.com/watch?v=…&#10;https://youtu.be/…"></textarea>
      </div>
    </section>
  </div>

  <?php if ($p): ?>
  <section class="card" id="media">
    <h2 class="card-title"><i class="fa-regular fa-images"></i> Photos &amp; videos in this project <small class="muted">(<?= count($media) ?>)</small></h2>
    <?php if (!$media): ?>
      <p class="empty">No photos or videos yet. Add some above and click Save.</p>
    <?php else: ?>
      <p class="help" style="margin-bottom:1rem"><i class="fa-solid fa-grip"></i> Drag to reorder · <i class="fa-solid fa-star"></i> choose the cover photo · tick <i class="fa-regular fa-square-check"></i> to delete several at once.</p>
      <div class="media-grid js-sortable-grid">
        <?php foreach ($media as $m): ?>
        <div class="media-tile" draggable="true">
          <input type="hidden" name="morder[]" value="<?= (int)$m['id'] ?>">
          <div class="mt-thumb">
            <?php if ($m['type'] === 'image'): ?><img src="<?= e(url($m['path'], '../')) ?>" alt="" loading="lazy">
            <?php elseif ($m['type'] === 'youtube'): ?><img src="<?= e(media_thumb($m)) ?>" alt="" loading="lazy"><span class="mt-play yt"><i class="fa-brands fa-youtube"></i></span>
            <?php else: ?><video src="<?= e(url($m['path'], '../')) ?>#t=0.5" preload="metadata" muted></video><span class="mt-play"><i class="fa-solid fa-play"></i></span><?php endif; ?>
            <span class="mt-type"><?= $m['type'] === 'image' ? 'Photo' : ($m['type'] === 'youtube' ? 'YouTube' : 'Video') ?></span>
            <label class="mt-del" title="Select to delete"><input type="checkbox" name="del[]" value="<?= (int)$m['id'] ?>"><i class="fa-regular fa-square-check"></i></label>
          </div>
          <input type="text" name="cap[<?= (int)$m['id'] ?>]" value="<?= e($m['caption']) ?>" placeholder="Caption (optional)" class="mt-cap">
          <div class="mt-actions">
            <?php if ($m['type'] !== 'video'): ?>
            <label class="mt-cover" title="Use as cover"><input type="radio" name="cover" value="<?= (int)$m['id'] ?>" <?= (int)$p['cover_media_id'] === (int)$m['id'] ? 'checked' : '' ?>><span><i class="fa-solid fa-star"></i> Cover</span></label>
            <?php else: ?><span></span><?php endif; ?>
            <button type="button" class="icon-btn danger js-del-one" data-id="<?= (int)$m['id'] ?>" title="Delete"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <label class="chk" style="margin-top:1rem"><input type="radio" name="cover" value="0" <?= empty($p['cover_media_id']) ? 'checked' : '' ?>> Automatic cover (first photo)</label>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <div class="save-bar">
    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $p ? 'Save project' : 'Create project &amp; upload' ?></button>
    <a href="projects.php" class="btn btn-light">Cancel</a>
  </div>
</form>

<div class="upload-overlay" id="uploadOverlay" hidden>
  <div class="upload-box">
    <i class="fa-solid fa-cloud-arrow-up"></i>
    <h3 id="upTitle">Uploading…</h3>
    <div class="bar"><span id="upBar"></span></div>
    <p id="upText">0%</p>
    <small class="muted">Please keep this page open until the upload finishes.</small>
  </div>
</div>
<?php admin_footer();
