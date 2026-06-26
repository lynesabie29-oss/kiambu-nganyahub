<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$page_title = 'Community Feed - NganyaHub Kenya';
$page = max(1, (int)($_GET['page'] ?? 1));
$nganya_filter = (int)($_GET['nganya'] ?? 0);
$offset = ($page - 1) * POSTS_PER_PAGE;

$where = "p.is_approved = 1";
$params = [];
if ($nganya_filter) { $where .= " AND p.nganya_id = ?"; $params[] = $nganya_filter; }

$total_stmt = db()->prepare("SELECT COUNT(*) FROM posts p WHERE $where");
$total_stmt->execute($params);
$total = (int) $total_stmt->fetchColumn();
$total_pages = ceil($total / POSTS_PER_PAGE);

$params_paged = array_merge($params, [POSTS_PER_PAGE, $offset]);
$posts_stmt = db()->prepare("SELECT p.*, u.username, u.full_name, u.avatar, n.name AS nganya_name, n.slug AS nganya_slug FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN nganyas n ON n.id = p.nganya_id WHERE $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
$posts_stmt->execute($params_paged);
$posts = $posts_stmt->fetchAll();

$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

// Check user likes
$user_likes = [];
if (is_logged_in()) {
    $lk = db()->prepare("SELECT target_id FROM likes WHERE user_id = ? AND target_type = 'post'");
    $lk->execute([$_SESSION['user_id']]);
    $user_likes = array_column($lk->fetchAll(), 'target_id');
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div style="display:grid;grid-template-columns:1fr 300px;gap:2rem;align-items:start;" class="feed-layout">
    <!-- Main Feed -->
    <div>
      <div class="section-header">
        <h2 class="section-title">🎵 <span class="neon-text">Community Feed</span></h2>
      </div>

      <!-- Filter Bar -->
      <div class="glass-card-sm" style="padding:0.75rem 1rem;margin-bottom:1.25rem;display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
        <a href="<?= BASE_URL ?>/pages/feed.php" class="btn btn-sm <?= !$nganya_filter ? 'btn-primary' : 'btn-ghost' ?>">All</a>
        <?php foreach ($nganyas as $n): ?>
        <a href="<?= BASE_URL ?>/pages/feed.php?nganya=<?= $n['id'] ?>" class="btn btn-sm <?= $nganya_filter == $n['id'] ? 'btn-primary' : 'btn-ghost' ?>"><?= xss($n['name']) ?></a>
        <?php endforeach; ?>
      </div>

      <!-- Post Upload Box -->
      <?php if (is_logged_in()): ?>
      <div class="upload-box">
        <div style="display:flex;gap:0.75rem;align-items:flex-start;margin-bottom:0.75rem;">
          <img src="<?= $current_user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($current_user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
          <div style="flex:1;">
            <form id="postUploadForm" enctype="multipart/form-data">
              <select name="nganya_id" class="form-control" style="margin-bottom:0.5rem;font-size:0.85rem;">
                <option value="">No specific nganya</option>
                <?php foreach ($nganyas as $n): ?>
                <option value="<?= $n['id'] ?>"><?= xss($n['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <textarea name="content" placeholder="What's happening with the nganyas? Share a photo, video, or update..." rows="3"></textarea>
            </form>
          </div>
        </div>
        <div class="upload-box-footer">
          <div class="upload-actions">
            <label class="upload-btn" title="Add Photo/Video">
              📷 Photo/Video
              <input type="file" name="media" form="postUploadForm" accept="image/*,video/*" style="display:none;">
            </label>
          </div>
          <button type="submit" form="postUploadForm" class="btn btn-primary btn-sm neon-btn">Post</button>
        </div>
      </div>
      <?php else: ?>
      <div class="glass-card" style="padding:1.5rem;text-align:center;margin-bottom:1.25rem;">
        <p style="color:var(--text-muted);margin-bottom:1rem;">Join the community to share posts, photos, and videos.</p>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary neon-btn">Join NganyaHub</a>
      </div>
      <?php endif; ?>

      <!-- Posts Feed -->
      <div id="communityFeed">
        <?php foreach ($posts as $post):
          $liked = in_array($post['id'], $user_likes);
        ?>
        <div class="post-card animate-fade">
          <div class="post-header">
            <img src="<?= $post['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($post['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="post-avatar" alt="">
            <div class="post-meta">
              <div class="post-author"><?= xss($post['full_name']) ?> <span style="font-size:0.75rem;color:var(--text-muted);">@<?= xss($post['username']) ?></span></div>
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
            <button class="action-btn like-btn <?= $liked ? 'liked' : '' ?>" data-type="post" data-id="<?= $post['id'] ?>">
              <?= $liked ? '❤️' : '🤍' ?> <span class="like-count"><?= $post['likes_count'] ?></span>
            </button>
            <button class="action-btn" onclick="toggleComments(<?= $post['id'] ?>)">
              💬 <span class="comment-count" data-post="<?= $post['id'] ?>"><?= $post['comments_count'] ?></span>
            </button>
            <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>)">🔗 Share</button>
          </div>
          <div class="comments-list" data-post="<?= $post['id'] ?>" style="display:none;margin-top:0.75rem;padding-top:0.75rem;border-top:1px solid var(--border-glass);"></div>
          <?php if (is_logged_in()): ?>
          <form class="comment-form" data-post="<?= $post['id'] ?>" style="display:none;margin-top:0.5rem;">
            <div style="display:flex;gap:0.5rem;align-items:flex-end;">
              <textarea name="content" placeholder="Write a comment..." rows="1" style="flex:1;background:rgba(255,255,255,0.04);border:1px solid var(--border-glass);border-radius:var(--radius-sm);color:var(--text-primary);padding:0.5rem;font-size:0.85rem;resize:none;outline:none;font-family:inherit;min-height:36px;"></textarea>
              <button type="submit" class="btn btn-primary btn-sm">Send</button>
            </div>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (empty($posts)): ?>
        <div style="text-align:center;padding:4rem;color:var(--text-muted);">
          <div style="font-size:4rem;margin-bottom:1rem;">📸</div>
          <h3 style="margin-bottom:0.5rem;">No posts yet</h3>
          <p>Be the first to share something!</p>
        </div>
        <?php endif; ?>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?><?= $nganya_filter ? '&nganya=' . $nganya_filter : '' ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div style="position:sticky;top:80px;">
      <!-- Trending Nganyas -->
      <div class="glass-card" style="padding:1.25rem;margin-bottom:1.25rem;">
        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🔥 Trending Nganyas</div>
        <?php
        $trending = db()->query("SELECT n.*, (SELECT COUNT(*) FROM followers f WHERE f.nganya_id = n.id) AS fc FROM nganyas n WHERE n.is_active = 1 ORDER BY n.views DESC LIMIT 3")->fetchAll();
        foreach ($trending as $t):
        ?>
        <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($t['slug']) ?>" style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 0;border-bottom:1px solid var(--border-glass);text-decoration:none;">
          <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--neon-pink),var(--neon-purple));display:flex;align-items:center;justify-content:center;font-size:1rem;">🚌</div>
          <div style="flex:1;">
            <div style="font-weight:700;font-size:0.88rem;color:var(--text-primary);"><?= xss($t['name']) ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted);">👥 <?= number_format($t['fc']) ?> followers</div>
          </div>
          <button class="follow-btn btn btn-sm btn-outline" data-nganya="<?= $t['id'] ?>" style="font-size:0.72rem;padding:0.2rem 0.6rem;">Follow</button>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Upcoming Events -->
      <?php
      $side_events = db()->query("SELECT e.*, n.name AS nganya_name FROM events e LEFT JOIN nganyas n ON n.id = e.nganya_id WHERE e.is_published = 1 AND e.event_date >= CURDATE() ORDER BY e.event_date ASC LIMIT 3")->fetchAll();
      if (!empty($side_events)):
      ?>
      <div class="glass-card" style="padding:1.25rem;">
        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🎉 Upcoming Events</div>
        <?php foreach ($side_events as $ev): ?>
        <div style="padding:0.6rem 0;border-bottom:1px solid var(--border-glass);">
          <div style="font-weight:600;font-size:0.85rem;"><?= xss($ev['title']) ?></div>
          <div style="font-size:0.75rem;color:var(--text-muted);"><?= format_date($ev['event_date'], 'M j, Y') ?> · <?= xss($ev['nganya_name'] ?? 'General') ?></div>
        </div>
        <?php endforeach; ?>
        <a href="<?= BASE_URL ?>/pages/events.php" class="btn btn-ghost btn-sm w-full mt-2">All Events</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function toggleComments(postId) {
  const list = document.querySelector(`.comments-list[data-post="${postId}"]`);
  const form = document.querySelector(`.comment-form[data-post="${postId}"]`);
  const show = list.style.display === 'none';
  list.style.display = show ? 'block' : 'none';
  if (form) form.style.display = show ? 'flex' : 'none';
  if (show && !list.dataset.loaded) {
    list.dataset.loaded = '1';
    fetch(`<?= BASE_URL ?>/api/comment.php?post_id=${postId}`)
      .then(r => r.json())
      .then(d => { if (d.html) list.innerHTML = d.html; });
  }
}
function sharePost(id) {
  const url = `<?= BASE_URL ?>/pages/post.php?id=${id}`;
  if (navigator.share) navigator.share({ url });
  else { navigator.clipboard.writeText(url); ToastManager.show('Link copied!', 'success'); }
}
// Responsive
if (window.innerWidth < 900) document.querySelector('.feed-layout').style.gridTemplateColumns = '1fr';
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
