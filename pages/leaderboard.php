<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$page_title = 'Leaderboard - NganyaHub Kenya';

// Most followed nganyas
$most_followed = db()->query("SELECT n.*, COUNT(f.id) AS fc FROM nganyas n LEFT JOIN followers f ON f.nganya_id = n.id WHERE n.is_active = 1 GROUP BY n.id ORDER BY fc DESC")->fetchAll();

// Most viewed nganyas
$most_viewed = db()->query("SELECT * FROM nganyas WHERE is_active = 1 ORDER BY views DESC LIMIT 5")->fetchAll();

// Most liked posts
$most_liked = db()->query("SELECT p.*, u.full_name, u.username, n.name AS nganya_name FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN nganyas n ON n.id = p.nganya_id WHERE p.is_approved = 1 ORDER BY p.likes_count DESC LIMIT 5")->fetchAll();

// Top contributors
$top_contributors = db()->query("SELECT u.id, u.full_name, u.username, u.avatar, u.role, COUNT(p.id) AS post_count FROM users u LEFT JOIN posts p ON p.user_id = u.id WHERE u.account_status = 'active' GROUP BY u.id ORDER BY post_count DESC LIMIT 10")->fetchAll();

// Most active nganya (most posts)
$most_active = db()->query("SELECT n.*, COUNT(p.id) AS post_count FROM nganyas n LEFT JOIN posts p ON p.nganya_id = n.id WHERE n.is_active = 1 GROUP BY n.id ORDER BY post_count DESC")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <h2 class="section-title">🏆 <span class="neon-text">Leaderboard</span></h2>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.5rem;">

    <!-- Most Followed -->
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">👥 Most Followed Nganya</div>
      <?php foreach ($most_followed as $i => $ng): ?>
      <div class="leaderboard-item">
        <div class="leaderboard-rank rank-<?= $i+1 ?>"><?= $i < 3 ? ['🥇','🥈','🥉'][$i] : ($i+1) ?></div>
        <div class="leaderboard-info">
          <div class="leaderboard-name"><?= xss($ng['name']) ?></div>
          <div class="leaderboard-sub">📍 <?= xss(mb_substr($ng['route'], 0, 40)) ?>...</div>
        </div>
        <div class="leaderboard-score"><?= number_format($ng['fc']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Most Viewed -->
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">👁 Most Viewed Nganya</div>
      <?php foreach ($most_viewed as $i => $ng): ?>
      <div class="leaderboard-item">
        <div class="leaderboard-rank rank-<?= $i+1 ?>"><?= $i < 3 ? ['🥇','🥈','🥉'][$i] : ($i+1) ?></div>
        <div class="leaderboard-info">
          <div class="leaderboard-name"><?= xss($ng['name']) ?></div>
          <div class="leaderboard-sub">👥 <?= number_format($ng['followers_count']) ?> followers</div>
        </div>
        <div class="leaderboard-score"><?= number_format($ng['views']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Most Active -->
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🔥 Most Active Nganya</div>
      <?php foreach ($most_active as $i => $ng): ?>
      <div class="leaderboard-item">
        <div class="leaderboard-rank rank-<?= $i+1 ?>"><?= $i < 3 ? ['🥇','🥈','🥉'][$i] : ($i+1) ?></div>
        <div class="leaderboard-info">
          <div class="leaderboard-name"><?= xss($ng['name']) ?></div>
          <div class="leaderboard-sub">📸 <?= $ng['post_count'] ?> community posts</div>
        </div>
        <div class="leaderboard-score"><?= $ng['post_count'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Most Liked Posts -->
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">❤️ Most Liked Posts</div>
      <?php foreach ($most_liked as $i => $post): ?>
      <div class="leaderboard-item">
        <div class="leaderboard-rank rank-<?= $i+1 ?>"><?= $i < 3 ? ['🥇','🥈','🥉'][$i] : ($i+1) ?></div>
        <div class="leaderboard-info">
          <div class="leaderboard-name"><?= xss(mb_substr($post['content'], 0, 40)) ?>...</div>
          <div class="leaderboard-sub">by @<?= xss($post['username']) ?><?= $post['nganya_name'] ? ' · ' . xss($post['nganya_name']) : '' ?></div>
        </div>
        <div class="leaderboard-score">❤️ <?= number_format($post['likes_count']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Top Contributors -->
    <div class="glass-card" style="padding:1.25rem;grid-column:span 2;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🌟 Top Contributors</div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;">
        <?php foreach ($top_contributors as $i => $u): ?>
        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);">
          <div style="position:relative;">
            <img src="<?= $u['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($u['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-md rounded-full" alt="">
            <?php if ($i < 3): ?>
            <span style="position:absolute;bottom:-4px;right:-4px;font-size:0.9rem;"><?= ['🥇','🥈','🥉'][$i] ?></span>
            <?php endif; ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:0.88rem;"><?= xss($u['full_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted);">@<?= xss($u['username']) ?></div>
            <div style="font-size:0.75rem;color:var(--neon-pink);"><?= $u['post_count'] ?> posts</div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
