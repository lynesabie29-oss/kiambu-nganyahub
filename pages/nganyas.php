<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$page_title = 'Nganyas - NganyaHub Kenya';

$nganyas = db()->query("SELECT n.*, (SELECT COUNT(*) FROM followers f WHERE f.nganya_id = n.id) AS fc, (SELECT COUNT(*) FROM tracking t WHERE t.nganya_id = n.id AND t.is_active = 1) AS is_live FROM nganyas n WHERE n.is_active = 1 ORDER BY n.name")->fetchAll();

$user_follows = [];
if (is_logged_in()) {
    $fstmt = db()->prepare("SELECT nganya_id FROM followers WHERE user_id = ?");
    $fstmt->execute([$_SESSION['user_id']]);
    $user_follows = array_column($fstmt->fetchAll(), 'nganya_id');
}

$nganya_colors = ['b613' => 'rgb(252, 249, 250)', 'delirium' => '#7c0303c4', 'dethrone' => 'rgb(255, 123, 0)'];
$status_labels = ['active'=>'Active','at_garage'=>'At Garage','not_operating'=>'Not Operating','mechanical_issue'=>'Mechanical Issue','route_changed'=>'Route Changed','sampling_event'=>'Sampling Event','parked_at_stage'=>'Parked at Stage','offline'=>'Offline'];
$status_classes = ['active'=>'status-active','at_garage'=>'status-garage','not_operating'=>'status-offline','mechanical_issue'=>'status-issue','route_changed'=>'status-garage','sampling_event'=>'status-active','parked_at_stage'=>'status-garage','offline'=>'status-offline'];

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <h2 class="section-title">🚌 <span class="neon-text">The Nganyas</span></h2>
    <p style="color:var(--text-muted);font-size:0.88rem;">Kenya's most iconic matatus — follow your favourite</p>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1.5rem;">
    <?php foreach ($nganyas as $ng):
      $color = $nganya_colors[$ng['slug']] ?? '#ff2d78';
      $st_label = $status_labels[$ng['status']] ?? ucfirst($ng['status']);
      $st_class = $status_classes[$ng['status']] ?? 'status-offline';
      $following = in_array($ng['id'], $user_follows);
    ?>
    <div class="nganya-card" style="border:1px solid <?= $color ?>33;transition:var(--transition);" onmouseover="this.style.borderColor='<?= $color ?>88';this.style.transform='translateY(-4px)'" onmouseout="this.style.borderColor='<?= $color ?>33';this.style.transform=''">
      <!-- Cover Image / Banner -->
      <div style="height:160px;overflow:hidden;position:relative;border-radius:var(--radius-lg) var(--radius-lg) 0 0;">
        <?php if ($ng['cover_image']): ?>
        <img src="<?= BASE_URL ?>/uploads/photos/<?= xss($ng['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="<?= xss($ng['name']) ?>">
        <?php else: ?>
        <div style="width:100%;height:100%;background:linear-gradient(135deg,<?= $color ?>44,<?= $color ?>11);display:flex;align-items:center;justify-content:center;font-size:5rem;">🚌</div>
        <?php endif; ?>
        <!-- Live indicator -->
        <?php if ($ng['is_live']): ?>
        <div style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,0.7);padding:0.3rem 0.75rem;border-radius:50px;display:flex;align-items:center;gap:0.4rem;font-size:0.75rem;font-weight:700;">
          <span style="width:7px;height:7px;border-radius:50%;background:var(--neon-green);animation:pulse 1.5s infinite;"></span>
          <span style="color:var(--neon-green);">LIVE</span>
        </div>
        <?php endif; ?>
        <!-- Gradient overlay -->
        <div style="position:absolute;bottom:0;left:0;right:0;height:60px;background:linear-gradient(transparent,rgba(10,10,20,0.9));"></div>
      </div>

      <div style="padding:1.25rem;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.75rem;">
          <div>
            <h3 style="font-size:1.4rem;font-weight:900;color:<?= $color ?>;text-shadow:0 0 15px <?= $color ?>66;margin-bottom:0.2rem;"><?= xss($ng['name']) ?></h3>
            <div style="font-size:0.8rem;color:var(--text-muted);">📍 <?= xss(mb_substr($ng['route'],0,50)) ?>...</div>
          </div>
          <span class="status-badge <?= $st_class ?>"><?= $st_label ?></span>
        </div>

        <?php if ($ng['description']): ?>
        <p style="font-size:0.85rem;color:var(--text-secondary);line-height:1.6;margin-bottom:1rem;"><?= xss(mb_substr($ng['description'],0,100)) ?>...</p>
        <?php endif; ?>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:0.75rem;">
          <div style="display:flex;gap:1rem;">
            <div style="text-align:center;">
              <div style="font-weight:800;font-size:1rem;color:<?= $color ?>;" class="followers-count" data-nganya="<?= $ng['id'] ?>"><?= number_format($ng['fc']) ?></div>
              <div style="font-size:0.7rem;color:var(--text-muted);">Followers</div>
            </div>
            <div style="text-align:center;">
              <div style="font-weight:800;font-size:1rem;color:<?= $color ?>;"><?= number_format($ng['views']) ?></div>
              <div style="font-size:0.7rem;color:var(--text-muted);">Views</div>
            </div>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <button class="btn btn-sm follow-btn <?= $following ? 'following' : '' ?>" data-nganya="<?= $ng['id'] ?>"
              style="border:1px solid <?= $color ?>;color:<?= $following ? 'white' : $color ?>;background:<?= $following ? $color : 'transparent' ?>;">
              <?= $following ? '✓ Following' : '+ Follow' ?>
            </button>
            <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" class="btn btn-sm" style="border:1px solid <?= $color ?>33;color:var(--text-secondary);">View →</a>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
