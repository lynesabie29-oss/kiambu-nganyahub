<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(BASE_URL . '/admin/nganyas.php');

$ng = db()->prepare("SELECT * FROM nganyas WHERE id = ? LIMIT 1");
$ng->execute([$id]);
$ng = $ng->fetch();
if (!$ng) redirect(BASE_URL . '/admin/nganyas.php');

$page_title = 'Edit ' . xss($ng['name']) . ' - Admin';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name        = sanitize_input($_POST['name'] ?? '');
    $slug        = sanitize_input($_POST['slug'] ?? '');
    $route       = sanitize_input($_POST['route'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $status      = sanitize_input($_POST['status'] ?? 'active');
    $status_note = sanitize_input($_POST['status_note'] ?? '');
    $is_active   = (int)($_POST['is_active'] ?? 1);

    $cover_image = $ng['cover_image'];
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $up = secure_upload($_FILES['cover_image'], 'photo');
        if ($up['success']) $cover_image = $up['path'];
    }

    db()->prepare("UPDATE nganyas SET name=?,slug=?,route=?,description=?,status=?,status_note=?,is_active=?,cover_image=?,updated_at=NOW() WHERE id=?")
        ->execute([$name,$slug,$route,$description,$status,$status_note,$is_active,$cover_image,$id]);

    log_activity($_SESSION['user_id'], 'edit_nganya', "Edited nganya $id: $name");
    redirect(BASE_URL . '/admin/nganyas.php?success=1');
}

$status_options = ['active'=>'Active','at_garage'=>'At Garage','not_operating'=>'Not Operating','mechanical_issue'=>'Mechanical Issue','route_changed'=>'Route Changed','sampling_event'=>'Sampling Event','parked_at_stage'=>'Parked at Stage','offline'=>'Offline'];

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">✏️ Edit Nganya: <?= xss($ng['name']) ?></h1>
    <a href="<?= BASE_URL ?>/admin/nganyas.php" class="btn btn-ghost">← Back</a>
  </div>

  <div style="max-width:700px;">
    <div class="glass-card" style="padding:1.5rem;">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" value="<?= xss($ng['name']) ?>" required></div>
          <div class="form-group"><label>Slug</label><input type="text" name="slug" class="form-control" value="<?= xss($ng['slug']) ?>" required></div>
        </div>
        <div class="form-group"><label>Route</label><input type="text" name="route" class="form-control" value="<?= xss($ng['route']) ?>" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="4"><?= xss($ng['description'] ?? '') ?></textarea></div>
        <div class="form-row">
          <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
              <?php foreach ($status_options as $k => $v): ?>
              <option value="<?= $k ?>" <?= $ng['status']===$k?'selected':'' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Status Note</label><input type="text" name="status_note" class="form-control" value="<?= xss($ng['status_note'] ?? '') ?>" placeholder="Optional note"></div>
        </div>
        <div class="form-group">
          <label>Active</label>
          <select name="is_active" class="form-control">
            <option value="1" <?= $ng['is_active']?'selected':'' ?>>Yes</option>
            <option value="0" <?= !$ng['is_active']?'selected':'' ?>>No</option>
          </select>
        </div>
        <div class="form-group">
          <label>Cover Image</label>
          <?php if ($ng['cover_image']): ?>
          <div style="margin-bottom:0.5rem;"><img src="<?= BASE_URL ?>/uploads/photos/<?= xss($ng['cover_image']) ?>" style="height:80px;border-radius:var(--radius-sm);" alt=""></div>
          <?php endif; ?>
          <input type="file" name="cover_image" class="form-control" accept="image/*">
        </div>
        <div style="display:flex;gap:0.75rem;">
          <button type="submit" class="btn btn-primary neon-btn">Save Changes</button>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" class="btn btn-outline" target="_blank">View Page</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
