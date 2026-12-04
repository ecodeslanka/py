<?php
require __DIR__ . '/inc/bootstrap.php';

function delete_project($id) {
    $media = rows('SELECT path FROM project_media WHERE project_id = ?', [$id]);
    q('DELETE FROM project_media WHERE project_id = ?', [$id]);
    q('DELETE FROM projects WHERE id = ?', [$id]);
    foreach ($media as $m) delete_upload($m['path']);
}

if (post_guard()) {
    $a = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($a === 'reorder') {
        foreach ((array)($_POST['order'] ?? []) as $i => $rid) q('UPDATE projects SET sort = ? WHERE id = ?', [$i + 1, (int)$rid]);
        header('Content-Type: application/json'); echo json_encode(['ok' => true]); exit;
    }
    if ($a === 'toggle') { q('UPDATE projects SET active = 1 - active WHERE id = ?', [$id]); flash('Visibility updated.'); }
    if ($a === 'feature') { q('UPDATE projects SET featured = 1 - featured WHERE id = ?', [$id]); flash('Home page setting updated.'); }
    if ($a === 'delete') { delete_project($id); flash('Project deleted with all its photos and videos.'); }
    if ($a === 'bulk_delete') { $n = 0; foreach ((array)($_POST['ids'] ?? []) as $d) { delete_project((int)$d); $n++; } flash("$n project(s) deleted."); }
    go('projects.php' . (isset($_GET['cat']) ? '?cat=' . (int)$_GET['cat'] : ''));
}

$cat = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
$cats = rows('SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS n FROM categories c ORDER BY sort, name');
$list = rows("SELECT p.*, c.name AS cat,
    (SELECT COUNT(*) FROM project_media m WHERE m.project_id = p.id AND m.type = 'image') AS n_img,
    (SELECT COUNT(*) FROM project_media m WHERE m.project_id = p.id AND m.type <> 'image') AS n_vid
    FROM projects p LEFT JOIN categories c ON c.id = p.category_id" . ($cat ? ' WHERE p.category_id = ' . $cat : '') . ' ORDER BY p.sort, p.id DESC');

admin_header('Our Work – Projects', 'projects');
?>
<div class="toolbar">
  <p class="intro">Each project is shown on the <b>Our Work</b> page with its photos and videos. Drag rows to change the order.</p>
  <a href="project.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Project</a>
</div>
<div class="tabs tabs-links">
  <a href="projects.php" class="<?= $cat ? '' : 'on' ?>">All</a>
  <?php foreach ($cats as $c): ?><a href="projects.php?cat=<?= (int)$c['id'] ?>" class="<?= $cat === (int)$c['id'] ? 'on' : '' ?>"><?= e($c['name']) ?> <small>(<?= (int)$c['n'] ?>)</small></a><?php endforeach; ?>
  <a href="manage.php?t=categories"><i class="fa-solid fa-tags"></i> Edit categories</a>
</div>

<form method="post" class="card list-card">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="">
  <?php if (!$list): ?>
    <p class="empty">No projects yet. <a href="project.php">Add your first project</a> and upload photos & videos.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th class="w1"><input type="checkbox" class="js-check-all"></th><th class="w1"></th><th>Cover</th><th>Project</th><th>Category</th><th>Media</th><th class="w1">Home page</th><th class="w1">Visible</th><th class="w1"></th></tr></thead>
    <tbody class="<?= $cat ? '' : 'js-sortable' ?>" data-url="projects.php">
    <?php foreach ($list as $p): ?>
      <tr data-id="<?= (int)$p['id'] ?>">
        <td><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>"></td>
        <td class="drag"><i class="fa-solid fa-grip-vertical"></i></td>
        <td><a href="project.php?id=<?= (int)$p['id'] ?>"><img class="thumb" src="<?= e(project_cover($p, '../')) ?>" alt=""></a></td>
        <td><a href="project.php?id=<?= (int)$p['id'] ?>" class="strong"><?= e($p['title']) ?></a><?php if ($p['location']): ?><br><small class="muted"><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></small><?php endif; ?></td>
        <td><?= $p['cat'] ? '<span class="pill">' . e($p['cat']) . '</span>' : '<span class="muted">—</span>' ?></td>
        <td class="nowrap"><span title="Photos"><i class="fa-regular fa-image"></i> <?= (int)$p['n_img'] ?></span> &nbsp; <span title="Videos"><i class="fa-solid fa-video"></i> <?= (int)$p['n_vid'] ?></span></td>
        <td><button class="pill-btn <?= $p['featured'] ? 'on' : '' ?>" name="action" value="feature" onclick="this.form.elements['id'].value=<?= (int)$p['id'] ?>"><?= $p['featured'] ? '<i class="fa-solid fa-star"></i> Yes' : '<i class="fa-regular fa-star"></i> No' ?></button></td>
        <td><button class="pill-btn <?= $p['active'] ? 'on' : '' ?>" name="action" value="toggle" onclick="this.form.elements['id'].value=<?= (int)$p['id'] ?>"><?= $p['active'] ? '<i class="fa-solid fa-eye"></i> Yes' : '<i class="fa-solid fa-eye-slash"></i> No' ?></button></td>
        <td class="actions nowrap">
          <a class="icon-btn" href="../work.php?id=<?= (int)$p['id'] ?>" target="_blank" title="View"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
          <a class="icon-btn" href="project.php?id=<?= (int)$p['id'] ?>" title="Edit / add media"><i class="fa-solid fa-pen"></i></a>
          <button class="icon-btn danger" name="action" value="delete" onclick="this.form.elements['id'].value=<?= (int)$p['id'] ?>;return confirm('Delete this project and ALL its photos and videos?')" title="Delete"><i class="fa-solid fa-trash"></i></button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="list-foot">
    <button class="btn btn-sm btn-danger" name="action" value="bulk_delete" onclick="return confirm('Delete all selected projects and their media?')"><i class="fa-solid fa-trash"></i> Delete selected</button>
  </div>
  <?php endif; ?>
</form>
<?php admin_footer();
