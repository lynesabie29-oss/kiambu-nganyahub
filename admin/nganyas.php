<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Nganyas - Admin';

$nganyas = db()->query("SELECT n.*, (SELECT COUNT(*) FROM followers f WHERE f.nganya_id = n.id) AS fc, (SELECT COUNT(*) FROM posts p WHERE p.nganya_id = n.id) AS pc, (SELECT COUNT(*) FROM tracking t WHERE t.nganya_id = n.id AND t.is_active = 1) AS is_live FROM nganyas n ORDER BY n.name")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title"> Nganyas</h1>
    <button class="btn btn-primary neon-btn" onclick="openModal('addNganyaModal')">+ Add Nganya</button>
  </div>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>Name</th><th>Slug</th><th>Route</th><th>Status</th><th>Followers</th><th>Posts</th><th>Live</th><th>Views</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($nganyas as $ng): ?>
        <tr>
          <td>
            <div style="font-weight:700;"><?= xss($ng['name']) ?></div>
            <?php if ($ng['status_note']): ?>
            <div style="font-size:0.72rem;color:var(--text-muted);font-style:italic;"><?= xss(mb_substr($ng['status_note'],0,40)) ?></div>
            <?php endif; ?>
          </td>
          <td style="font-size:0.82rem;color:var(--text-muted);"><?= xss($ng['slug']) ?></td>
          <td style="font-size:0.82rem;"><?= xss(mb_substr($ng['route'],0,40)) ?>...</td>
          <td>
            <?php $sc = ['active'=>'var(--neon-green)','at_garage'=>'orange','offline'=>'#888','mechanical_issue'=>'#fc8181','not_operating'=>'#888'][$ng['status']] ?? '#888'; ?>
            <span style="color:<?= $sc ?>;font-size:0.82rem;font-weight:600;"><?= ucfirst(str_replace('_',' ',$ng['status'])) ?></span>
          </td>
          <td>👥 <?= number_format($ng['fc']) ?></td>
          <td>📸 <?= $ng['pc'] ?></td>
          <td><?= $ng['is_live'] ? '<span style="color:var(--neon-green);">● LIVE</span>' : '<span style="color:#555;">●</span>' ?></td>
          <td><?= number_format($ng['views']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/admin/nganya-edit.php?id=<?= $ng['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
            <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" class="btn btn-outline btn-sm" target="_blank">View</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Nganya Modal -->
<div class="modal-overlay" id="addNganyaModal">
  <div class="modal">
    <div class="modal-header"><span class="modal-title">🚐 Add Nganya</span><button class="modal-close">✕</button></div>
    <div class="modal-body">
      <form method="POST" action="<?= BASE_URL ?>/admin/nganya-save.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required placeholder="e.g. B613"></div>
        <div class="form-group"><label>Slug (URL)</label><input type="text" name="slug" class="form-control" required placeholder="e.g. b613"></div>
        <div class="form-group"><label>Route</label><input type="text" name="route" class="form-control" required placeholder="e.g. Githurai 45 - CBD - Westlands"></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3" placeholder="About this nganya..."></textarea></div>
        <div class="form-group"><label>Cover Image</label><input type="file" name="cover_image" class="form-control" accept="image/*"></div>
        <button type="submit" class="btn btn-primary btn-full neon-btn">Add Nganya</button>
      </form>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
