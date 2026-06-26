<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';

$page_title = SITE_NAME . ' - ' . SITE_TAGLINE;

// Fetch nganyas with follower counts
$nganyas = db()->query("SELECT n.*, (SELECT COUNT(*) FROM followers f WHERE f.nganya_id = n.id) AS follower_count FROM nganyas n WHERE is_active = 1 ORDER BY n.name")->fetchAll();

// Fetch latest posts for homepage preview
$latest_posts = db()->query("SELECT p.*, u.username, u.avatar, u.full_name, n.name AS nganya_name, n.slug AS nganya_slug FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN nganyas n ON n.id = p.nganya_id WHERE p.is_approved = 1 ORDER BY p.created_at DESC LIMIT 4")->fetchAll();

// Fetch upcoming events
$events = db()->query("SELECT e.*, n.name AS nganya_name, n.slug AS nganya_slug FROM events e LEFT JOIN nganyas n ON n.id = e.nganya_id WHERE e.is_published = 1 AND e.event_date >= CURDATE() ORDER BY e.event_date ASC LIMIT 3")->fetchAll();

// Fetch active tracking sessions
$active_tracking = db()->query("SELECT t.*, n.name AS nganya_name, n.slug AS nganya_slug FROM tracking t JOIN nganyas n ON n.id = t.nganya_id WHERE t.is_active = 1 ORDER BY t.last_update DESC")->fetchAll();

// Status labels
$status_labels = [
    'active'          => ['label' => 'Active', 'class' => 'status-active'],
    'at_garage'       => ['label' => 'At Garage', 'class' => 'status-garage'],
    'not_operating'   => ['label' => 'Not Operating', 'class' => 'status-offline'],
    'mechanical_issue'=> ['label' => 'Mechanical Issue', 'class' => 'status-issue'],
    'route_changed'   => ['label' => 'Route Changed', 'class' => 'status-garage'],
    'sampling_event'  => ['label' => 'Sampling Event', 'class' => 'status-active'],
    'parked_at_stage' => ['label' => 'Parked at Stage', 'class' => 'status-garage'],
    'offline'         => ['label' => 'Offline', 'class' => 'status-offline'],
];

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-content animate-fade">
    <div class="hero-badge">🚌 Kiambu's #1 Nganya Platform</div>
    <h1><span class="neon-text">NganyaHub</span> Kiambu</h1>
    <p>Track, follow, and connect with Kiambu's most iconic nganyas — B613, Delirium, and Dethrone. Live tracking, community feed, events, and more.</p>
    <div class="hero-btns">
      <a href="<?= BASE_URL ?>/pages/tracking.php" class="btn btn-primary btn-lg neon-btn">📍 Live Tracking</a>
      <a href="<?= BASE_URL ?>/pages/feed.php" class="btn btn-outline btn-lg">🎵 Community Feed</a>
    </div>
  </div>
</section>

<!-- Active Tracking Banner -->
<?php if (!empty($active_tracking)): ?>
<div style="background:rgba(0,255,136,0.08);border-top:1px solid rgba(0,255,136,0.2);border-bottom:1px solid rgba(0,255,136,0.2);padding:0.6rem 1.5rem;">
  <div class="container flex gap-2" style="flex-wrap:wrap;align-items:center;">
    <span style="color:var(--neon-green);font-weight:700;font-size:0.85rem;">🟢 LIVE NOW:</span>
    <?php foreach ($active_tracking as $t): ?>
    <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($t['nganya_slug']) ?>#tracking" style="display:inline-flex;align-items:center;gap:0.35rem;padding:0.2rem 0.75rem;background:rgba(0,255,136,0.12);border:1px solid rgba(0,255,136,0.3);border-radius:50px;font-size:0.8rem;font-weight:700;color:var(--neon-green);">
      <span style="width:6px;height:6px;border-radius:50%;background:var(--neon-green);animation:pulse 1.5s infinite;display:inline-block;"></span>
      <?= xss($t['nganya_name']) ?>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Nganyas Section -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">🚌 <span class="neon-text">Our Nganyas</span></h2>
      <a href="<?= BASE_URL ?>/pages/nganyas.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="nganyas-grid">
      <?php foreach ($nganyas as $ng):
        $st = $status_labels[$ng['status']] ?? ['label' => ucfirst($ng['status']), 'class' => 'status-offline'];
        $nganya_colors = ['b613' => 'rgb(255, 255, 255)', 'delirium' => 'rgba(255, 0, 13, 0.94)', 'dethrone' => 'hsl(27, 100%, 50%)'];
        $color = $nganya_colors[$ng['slug']] ?? '#ff2d78';
      ?>
      <div class="nganya-card animate-fade" onclick="window.location='<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>'">
        <div class="nganya-card-img" style="background:linear-gradient(135deg,<?= $color ?>33,<?= $color ?>11);">
          <?php if ($ng['cover_image']): ?>
          <img src="<?= BASE_URL ?>/uploads/photos/<?= xss($ng['cover_image']) ?>" alt="<?= xss($ng['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
          <span style="font-size:5rem;filter:drop-shadow(0 0 20px <?= $color ?>);"></span>
          <?php endif; ?>
        </div>
        <div class="nganya-card-body">
          <div class="nganya-card-name" style="color:<?= $color ?>;text-shadow:0 0 12px <?= $color ?>66;"><?= xss($ng['name']) ?></div>
          <div class="nganya-card-route">📍 <?= xss($ng['route']) ?></div>
          <?php if ($ng['status_note']): ?>
          <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:0.5rem;font-style:italic;">"<?= xss($ng['status_note']) ?>"</div>
          <?php endif; ?>
          <div class="nganya-card-footer">
            <span class="status-badge <?= $st['class'] ?>"><?= $st['label'] ?></span>
            <div style="display:flex;gap:1rem;font-size:0.8rem;color:var(--text-muted);">
              <span>👥 <?= number_format($ng['follower_count']) ?></span>
              <span>👁 <?= number_format($ng['views']) ?></span>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" class="btn btn-outline btn-sm w-full mt-2" style="border-color:<?= $color ?>;color:<?= $color ?>;">View <?= xss($ng['name']) ?></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Quick Stats -->
<section class="section" style="padding-top:0;">
  <div class="container">
    <?php
    $stats = db()->query("SELECT (SELECT COUNT(*) FROM users WHERE role='fan') AS fans, (SELECT COUNT(*) FROM users WHERE role='driver' AND account_status='active') AS drivers, (SELECT COUNT(*) FROM posts WHERE is_approved=1) AS posts, (SELECT COUNT(*) FROM photos WHERE is_approved=1) AS photos")->fetch();
    ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:1rem;">
      <div class="glass-card-sm" style="padding:1.25rem;text-align:center;">
        <div style="font-size:1.8rem;font-weight:800;" class="neon-text"><?= number_format($stats['fans']) ?></div>
        <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Fans</div>
      </div>
      <div class="glass-card-sm" style="padding:1.25rem;text-align:center;">
        <div style="font-size:1.8rem;font-weight:800;" class="neon-text"><?= number_format($stats['drivers']) ?></div>
        <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Drivers</div>
      </div>
      <div class="glass-card-sm" style="padding:1.25rem;text-align:center;">
        <div style="font-size:1.8rem;font-weight:800;" class="neon-text"><?= number_format($stats['posts']) ?></div>
        <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Posts</div>
      </div>
      <div class="glass-card-sm" style="padding:1.25rem;text-align:center;">
        <div style="font-size:1.8rem;font-weight:800;" class="neon-text"><?= number_format($stats['photos']) ?></div>
        <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Photos</div>
      </div>
      <div class="glass-card-sm" style="padding:1.25rem;text-align:center;">
        <div style="font-size:1.8rem;font-weight:800;color:var(--neon-green);"><?= count($active_tracking) ?></div>
        <div style="font-size:0.78rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Live Now</div>
      </div>
    </div>
  </div>
</section>

<!-- Upcoming Events -->
<?php if (!empty($events)): ?>
<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title"> <span class="neon-text">Upcoming Events</span></h2>
      <a href="<?= BASE_URL ?>/pages/events.php" class="btn btn-ghost btn-sm">All Events</a>
    </div>
    <div class="events-grid">
      <?php foreach ($events as $ev): ?>
      <div class="event-card">
        <div class="event-card-img">
          <?php if ($ev['poster']): ?>
          <img src="<?= BASE_URL ?>/uploads/events/<?= xss($ev['poster']) ?>" alt="<?= xss($ev['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?><?php endif; ?>
        </div>
        <div class="event-card-body">
          <div class="event-date-badge">
            <span><?= date('d', strtotime($ev['event_date'])) ?></span>
            <span><?= date('M', strtotime($ev['event_date'])) ?></span>
          </div>
          <div class="event-title"><?= xss($ev['title']) ?></div>
          <?php if ($ev['nganya_name']): ?>
          <span class="post-nganya-tag"><?= xss($ev['nganya_name']) ?></span>
          <?php endif; ?>
          <div class="event-location mt-1"> <?= xss($ev['location'] ?? 'TBA') ?></div>
        </div>
        <div class="event-footer">
          <span style="font-size:0.8rem;color:var(--text-muted);"> <span class="rsvp-count" data-event="<?= $ev['id'] ?>"><?= $ev['rsvp_count'] ?></span> going</span>
          <button class="btn btn-primary btn-sm rsvp-btn" data-event="<?= $ev['id'] ?>">RSVP</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Latest Community Posts -->
<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title"> <span class="neon-text">Community Feed</span></h2>
      <a href="<?= BASE_URL ?>/pages/feed.php" class="btn btn-ghost btn-sm">Full Feed</a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;">
      <?php foreach ($latest_posts as $post): ?>
      <div class="post-card">
        <div class="post-header">
          <img src="<?= $post['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($post['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="post-avatar" alt="">
          <div class="post-meta">
            <div class="post-author"><?= xss($post['full_name']) ?></div>
            <div class="post-time"><?= time_ago($post['created_at']) ?></div>
          </div>
          <?php if ($post['nganya_name']): ?>
          <span class="post-nganya-tag"><?= xss($post['nganya_name']) ?></span>
          <?php endif; ?>
        </div>
        <div class="post-content"><?= xss(mb_substr($post['content'], 0, 120)) ?><?= strlen($post['content']) > 120 ? '...' : '' ?></div>
        <?php if ($post['media_type'] === 'photo' && $post['media_path']): ?>
        <div class="post-media"><img src="<?= BASE_URL ?>/uploads/photos/<?= xss($post['media_path']) ?>" alt="Post media" loading="lazy"></div>
        <?php endif; ?>
        <div class="post-actions">
          <button class="action-btn like-btn <?= '' /* check if liked */ ?>" data-type="post" data-id="<?= $post['id'] ?>">❤️ <span class="like-count"><?= $post['likes_count'] ?></span></button>
          <a href="<?= BASE_URL ?>/pages/post.php?id=<?= $post['id'] ?>" class="action-btn">💬 <?= $post['comments_count'] ?></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (empty($latest_posts)): ?>
    <div style="text-align:center;padding:3rem;color:var(--text-muted);">
      <div style="font-size:3rem;margin-bottom:1rem;">📸</div>
      <p>No posts yet. Be the first to share!</p>
      <a href="<?= BASE_URL ?>/pages/feed.php" class="btn btn-primary mt-2">Go to Community Feed</a>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
