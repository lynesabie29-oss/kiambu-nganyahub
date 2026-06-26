<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$username = sanitize_input($_GET['username'] ?? '');
if (!$username) redirect(BASE_URL . '/');

$stmt = db()->prepare("SELECT * FROM users WHERE username = ? AND account_status = 'active' LIMIT 1");
$stmt->execute([$username]);
$profile_user = $stmt->fetch();
if (!$profile_user) { http_response_code(404); include dirname(__DIR__) . '/pages/404.php'; exit; }

$is_own_profile = is_logged_in() && (int)$_SESSION['user_id'] === (int)$profile_user['id'];

// Posts
$posts_stmt = db()->prepare("SELECT p.*, n.name AS nganya_name, n.slug AS nganya_slug FROM posts p LEFT JOIN nganyas n ON n.id = p.nganya_id WHERE p.user_id = ? AND p.is_approved = 1 ORDER BY p.created_at DESC LIMIT 20");
$posts_stmt->execute([$profile_user['id']]);
$user_posts = $posts_stmt->fetchAll();

// Following nganyas
$following_stmt = db()->prepare("SELECT n.* FROM followers f JOIN nganyas n ON n.id = f.nganya_id WHERE f.user_id = ? ORDER BY f.created_at DESC");
$following_stmt->execute([$profile_user['id']]);
$following = $following_stmt->fetchAll();

// Stats
$post_count = count($user_posts);
$following_count = count($following);

$page_title = xss($profile_user['full_name']) . ' - NganyaHub Kenya';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <!-- Profile Header -->
  <div class="glass-card" style="padding:2rem;margin-bottom:1.5rem;position:relative;overflow:hidden;">
    <div style="position:absolute;top:0;left:0;right:0;height:120px;background:linear-gradient(135deg,rgba(255,45,120,0.2),rgba(180,0,255,0.2));"></div>
    <div style="position:relative;display:flex;align-items:flex-end;gap:1.5rem;flex-wrap:wrap;">
      <div style="position:relative;">
        <img src="<?= $profile_user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($profile_user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>"
          style="width:90px;height:90px;border-radius:50%;border:3px solid var(--neon-pink);object-fit:cover;" alt="">
        <?php if ($profile_user['is_online']): ?>
        <span style="position:absolute;bottom:4px;right:4px;width:14px;height:14px;border-radius:50%;background:var(--neon-green);border:2px solid var(--bg-primary);"></span>
        <?php endif; ?>
      </div>
      <div style="flex:1;min-width:200px;">
        <div style="font-size:1.4rem;font-weight:900;"><?= xss($profile_user['full_name']) ?></div>
        <div style="color:var(--text-muted);font-size:0.88rem;">@<?= xss($profile_user['username']) ?> · <?= ucfirst($profile_user['role']) ?></div>
        <?php if ($profile_user['bio']): ?>
        <div style="font-size:0.88rem;color:var(--text-secondary);margin-top:0.5rem;"><?= xss($profile_user['bio']) ?></div>
        <?php endif; ?>
        <div style="display:flex;gap:1.5rem;margin-top:0.75rem;flex-wrap:wrap;">
          <div style="text-align:center;">
            <div style="font-weight:800;font-size:1.1rem;color:var(--neon-pink);"><?= $post_count ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Posts</div>
          </div>
          <div style="text-align:center;">
            <div style="font-weight:800;font-size:1.1rem;color:var(--neon-pink);"><?= $following_count ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Following</div>
          </div>
          <div style="text-align:center;">
            <div style="font-weight:800;font-size:1.1rem;color:var(--neon-pink);"><?= time_ago($profile_user['created_at']) ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Joined</div>
          </div>
        </div>
      </div>
      <?php if ($is_own_profile): ?>
      <a href="<?= BASE_URL ?>/pages/edit-profile.php" class="btn btn-outline">Edit Profile</a>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 280px;gap:1.5rem;" class="profile-grid">
    <!-- Posts -->
    <div>
      <h3 style="margin-bottom:1rem;"> Posts</h3>
      <?php if (!empty($user_posts)): ?>
      <?php foreach ($user_posts as $post): ?>
      <div class="post-card">
        <div class="post-header">
          <img src="<?= $profile_user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($profile_user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="post-avatar" alt="">
          <div class="post-meta">
            <div class="post-author"><?= xss($profile_user['full_name']) ?></div>
            <div class="post-time"><?= time_ago($post['created_at']) ?></div>
          </div>
          <?php if ($post['nganya_name']): ?>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($post['nganya_slug']) ?>" class="post-nganya-tag"><?= xss($post['nganya_name']) ?></a>
          <?php endif; ?>
        </div>
        <div class="post-content"><?= nl2br(xss($post['content'])) ?></div>
        <?php if ($post['media_type'] === 'photo' && $post['media_path']): ?>
        <div class="post-media"><img src="<?= BASE_URL ?>/uploads/photos/<?= xss($post['media_path']) ?>" alt="" loading="lazy"></div>
        <?php elseif ($post['media_type'] === 'video' && $post['media_path']): ?>
        <div class="post-media"><video controls preload="metadata"><source src="<?= BASE_URL ?>/uploads/videos/<?= xss($post['media_path']) ?>"></video></div>
        <?php endif; ?>
        <div class="post-actions">
          <button class="action-btn like-btn" data-type="post" data-id="<?= $post['id'] ?>">🤍 <span class="like-count"><?= $post['likes_count'] ?></span></button>
          <button class="action-btn">💬 <?= $post['comments_count'] ?></button>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <div style="text-align:center;padding:3rem;color:var(--text-muted);">
        <div style="font-size:3rem;margin-bottom:1rem;">📸</div>
        <p>No posts yet.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div>
      <?php if (!empty($following)): ?>
      <div class="glass-card" style="padding:1.25rem;">
        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🚌 Following</div>
        <?php foreach ($following as $f): ?>
        <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($f['slug']) ?>" style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 0;border-bottom:1px solid var(--border-glass);text-decoration:none;">
          <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--neon-pink),var(--neon-purple));display:flex;align-items:center;justify-content:center;font-size:0.9rem;">🚌</div>
          <div>
            <div style="font-weight:700;font-size:0.85rem;color:var(--text-primary);"><?= xss($f['name']) ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted);"><?= xss(mb_substr($f['route'],0,30)) ?>...</div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
if (window.innerWidth < 768) document.querySelector('.profile-grid').style.gridTemplateColumns = '1fr';
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
