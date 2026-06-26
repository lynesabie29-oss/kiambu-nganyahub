<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$slug = sanitize_input($_GET['slug'] ?? '');
if (!$slug) redirect(BASE_URL . '/pages/nganyas.php');

$stmt = db()->prepare("SELECT * FROM nganyas WHERE slug = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$slug]);
$ng = $stmt->fetch();
if (!$ng) { http_response_code(404); include dirname(__DIR__) . '/pages/404.php'; exit; }

// Increment view count
db()->prepare("UPDATE nganyas SET views = views + 1 WHERE id = ?")->execute([$ng['id']]);

// Check if current user follows this nganya
$is_following = false;
$user_rsvps = [];
if (is_logged_in()) {
    $stmt2 = db()->prepare("SELECT id FROM followers WHERE user_id = ? AND nganya_id = ? LIMIT 1");
    $stmt2->execute([$_SESSION['user_id'], $ng['id']]);
    $is_following = (bool) $stmt2->fetch();
}

// Fetch driver info
$driver_stmt = db()->prepare("SELECT d.*, u.full_name, u.username, u.avatar FROM drivers d JOIN users u ON u.id = d.user_id WHERE d.nganya_id = ? AND d.is_approved = 1 LIMIT 5");
$driver_stmt->execute([$ng['id']]);
$drivers = $driver_stmt->fetchAll();

// Fetch photos
$photos = db()->prepare("SELECT * FROM photos WHERE nganya_id = ? AND is_approved = 1 ORDER BY created_at DESC LIMIT 20");
$photos->execute([$ng['id']]);
$photos = $photos->fetchAll();

// Fetch videos
$videos = db()->prepare("SELECT * FROM videos WHERE nganya_id = ? AND is_approved = 1 ORDER BY created_at DESC LIMIT 10");
$videos->execute([$ng['id']]);
$videos = $videos->fetchAll();

// Fetch news
$news = db()->prepare("SELECT n.*, u.full_name, u.username FROM news n JOIN users u ON u.id = n.author_id WHERE n.nganya_id = ? AND n.is_published = 1 ORDER BY n.created_at DESC LIMIT 5");
$news->execute([$ng['id']]);
$news = $news->fetchAll();

// Fetch events
$events_stmt = db()->prepare("SELECT * FROM events WHERE nganya_id = ? AND is_published = 1 ORDER BY event_date DESC LIMIT 6");
$events_stmt->execute([$ng['id']]);
$ng_events = $events_stmt->fetchAll();

// Fetch posts
$posts_stmt = db()->prepare("SELECT p.*, u.username, u.full_name, u.avatar FROM posts p JOIN users u ON u.id = p.user_id WHERE p.nganya_id = ? AND p.is_approved = 1 ORDER BY p.created_at DESC LIMIT 10");
$posts_stmt->execute([$ng['id']]);
$ng_posts = $posts_stmt->fetchAll();

// Active tracking
$tracking_stmt = db()->prepare("SELECT * FROM tracking WHERE nganya_id = ? AND is_active = 1 ORDER BY last_update DESC LIMIT 1");
$tracking_stmt->execute([$ng['id']]);
$active_track = $tracking_stmt->fetch();

// Follower count
$follower_count = db()->prepare("SELECT COUNT(*) FROM followers WHERE nganya_id = ?");
$follower_count->execute([$ng['id']]);
$follower_count = (int) $follower_count->fetchColumn();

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
$st = $status_labels[$ng['status']] ?? ['label' => ucfirst($ng['status']), 'class' => 'status-offline'];

$nganya_colors = ['b613' => '#d418188f', 'delirium' => 'rgba(255, 0, 0, 0.44)', 'dethrone' => 'rgb(255, 115, 0)'];
$color = $nganya_colors[$ng['slug']] ?? '#ff2d78';

$page_title = xss($ng['name']) . ' - NganyaHub Kenya';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <!-- Nganya Hero Banner -->
  <div class="nganya-hero" style="border:2px solid <?= $color ?>44;">
    <?php if ($ng['cover_image']): ?>
    <img src="<?= BASE_URL ?>/uploads/photos/<?= xss($ng['cover_image']) ?>" class="nganya-hero-img" alt="<?= xss($ng['name']) ?>">
    <?php else: ?>
    <div style="width:100%;height:100%;background:linear-gradient(135deg,<?= $color ?>33,<?= $color ?>11);display:flex;align-items:center;justify-content:center;font-size:8rem;">🚌</div>
    <?php endif; ?>
    <div class="nganya-hero-overlay">
      <div class="nganya-hero-info">
        <div class="nganya-hero-name" style="color:<?= $color ?>;text-shadow:0 0 20px <?= $color ?>;"><?= xss($ng['name']) ?></div>
        <div class="nganya-hero-route">📍 <?= xss($ng['route']) ?></div>
        <div style="display:flex;gap:0.75rem;align-items:center;margin-top:0.75rem;flex-wrap:wrap;">
          <span class="status-badge <?= $st['class'] ?>"><?= $st['label'] ?></span>
          <?php if ($ng['status_note']): ?>
          <span style="font-size:0.82rem;color:rgba(255,255,255,0.7);font-style:italic;">"<?= xss($ng['status_note']) ?>"</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Stats Row -->
  <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <div class="glass-card-sm" style="padding:0.85rem 1.25rem;flex:1;min-width:120px;text-align:center;">
      <div style="font-size:1.4rem;font-weight:800;color:<?= $color ?>;" class="followers-count" data-nganya="<?= $ng['id'] ?>"><?= number_format($follower_count) ?></div>
      <div style="font-size:0.75rem;color:var(--text-muted);">Followers</div>
    </div>
    <div class="glass-card-sm" style="padding:0.85rem 1.25rem;flex:1;min-width:120px;text-align:center;">
      <div style="font-size:1.4rem;font-weight:800;color:<?= $color ?>;"><?= number_format($ng['views']) ?></div>
      <div style="font-size:0.75rem;color:var(--text-muted);">Views</div>
    </div>
    <div class="glass-card-sm" style="padding:0.85rem 1.25rem;flex:1;min-width:120px;text-align:center;">
      <div style="font-size:1.4rem;font-weight:800;color:<?= $color ?>;"><?= count($photos) ?></div>
      <div style="font-size:0.75rem;color:var(--text-muted);">Photos</div>
    </div>
    <div class="glass-card-sm" style="padding:0.85rem 1.25rem;flex:1;min-width:120px;text-align:center;">
      <div style="font-size:1.4rem;font-weight:800;color:<?= $color ?>;"><?= $active_track ? '🟢 LIVE' : '⚫ Offline' ?></div>
      <div style="font-size:0.75rem;color:var(--text-muted);">Tracking</div>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;">
      <button class="btn follow-btn <?= $is_following ? 'following' : '' ?>" data-nganya="<?= $ng['id'] ?>"
        style="border:1px solid <?= $color ?>;color:<?= $is_following ? 'white' : $color ?>;background:<?= $is_following ? $color : 'transparent' ?>;">
        <?= $is_following ? '✓ Following' : '+ Follow' ?>
      </button>
    </div>
  </div>

  <!-- Tabs -->
  <div class="nganya-tabs" id="nganyaTabs">
    <button class="nganya-tab active" data-tab="overview">Overview</button>
    <button class="nganya-tab" data-tab="gallery">Gallery (<?= count($photos) ?>)</button>
    <button class="nganya-tab" data-tab="videos">Videos (<?= count($videos) ?>)</button>
    <button class="nganya-tab" data-tab="tracking" id="trackingTab">📍 Live Tracking</button>
    <button class="nganya-tab" data-tab="news">News (<?= count($news) ?>)</button>
    <button class="nganya-tab" data-tab="events">Events (<?= count($ng_events) ?>)</button>
    <button class="nganya-tab" data-tab="community">Community</button>
  </div>

  <!-- Tab: Overview -->
  <div class="tab-content" id="tab-overview">
    <div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;" class="overview-grid">
      <div>
        <?php if ($ng['description']): ?>
        <div class="glass-card" style="padding:1.5rem;margin-bottom:1.25rem;">
          <h3 style="margin-bottom:0.75rem;">About <?= xss($ng['name']) ?></h3>
          <p style="color:var(--text-secondary);line-height:1.8;"><?= xss($ng['description']) ?></p>
        </div>
        <?php endif; ?>

        <!-- Driver Info -->
        <?php if (!empty($drivers)): ?>
        <div class="glass-card" style="padding:1.5rem;margin-bottom:1.25rem;">
          <h3 style="margin-bottom:1rem;">🚌 Driver / Crew</h3>
          <?php foreach ($drivers as $d): ?>
          <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 0;border-bottom:1px solid var(--border-glass);">
            <img src="<?= $d['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($d['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-md" alt="">
            <div>
              <div style="font-weight:700;"><?= xss($d['full_name']) ?></div>
              <div style="font-size:0.8rem;color:var(--text-muted);">@<?= xss($d['username']) ?> · <?= ucfirst($d['position']) ?></div>
            </div>
            <span style="margin-left:auto;padding:0.2rem 0.6rem;background:rgba(0,255,136,0.1);border:1px solid rgba(0,255,136,0.3);border-radius:50px;font-size:0.72rem;color:var(--neon-green);">Verified</span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Latest News -->
        <?php if (!empty($news)): ?>
        <div class="glass-card" style="padding:1.5rem;">
          <h3 style="margin-bottom:1rem;">📰 Latest News</h3>
          <?php foreach (array_slice($news, 0, 3) as $n): ?>
          <div style="padding:0.75rem 0;border-bottom:1px solid var(--border-glass);">
            <a href="<?= BASE_URL ?>/pages/news-article.php?slug=<?= xss($n['slug']) ?>" style="font-weight:600;font-size:0.92rem;color:var(--text-primary);"><?= xss($n['title']) ?></a>
            <div style="font-size:0.78rem;color:var(--text-muted);margin-top:0.2rem;"><?= time_ago($n['created_at']) ?> · <?= xss($n['full_name']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Sidebar -->
      <div>
        <!-- Status Card -->
        <div class="glass-card" style="padding:1.25rem;margin-bottom:1rem;">
          <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:0.75rem;">Current Status</div>
          <span class="status-badge <?= $st['class'] ?>" style="font-size:0.85rem;padding:0.4rem 1rem;"><?= $st['label'] ?></span>
          <?php if ($ng['status_updated_at']): ?>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.5rem;">Updated <?= time_ago($ng['status_updated_at']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Route Card -->
        <div class="glass-card" style="padding:1.25rem;margin-bottom:1rem;">
          <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:0.5rem;">Route</div>
          <div style="font-size:0.88rem;color:var(--text-secondary);">📍 <?= xss($ng['route']) ?></div>
        </div>

        <!-- Tracking Status Card -->
        <div class="glass-card" style="padding:1.25rem;margin-bottom:1rem;">
          <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:0.75rem;">Live Tracking</div>
          <?php if ($active_track): ?>
          <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.5rem;">
            <span style="width:8px;height:8px;border-radius:50%;background:var(--neon-green);animation:pulse 1.5s infinite;"></span>
            <span style="color:var(--neon-green);font-weight:700;font-size:0.88rem;">LIVE NOW</span>
          </div>
          <div style="font-size:0.78rem;color:var(--text-muted);">Last updated: <?= time_ago($active_track['last_update']) ?></div>
          <button class="btn btn-primary btn-sm w-full mt-2" onclick="document.querySelector('[data-tab=tracking]').click()">View on Map</button>
          <?php else: ?>
          <div style="color:var(--text-muted);font-size:0.85rem;">⚫ Not currently tracking</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab: Gallery -->
  <div class="tab-content hidden" id="tab-gallery">
    <?php if (!empty($photos)): ?>
    <div class="gallery-grid">
      <?php foreach ($photos as $ph): ?>
      <div class="gallery-item" onclick="openLightbox('<?= BASE_URL ?>/uploads/photos/<?= xss($ph['file_path']) ?>')">
        <img src="<?= BASE_URL ?>/uploads/photos/<?= xss($ph['thumb_path'] ?: $ph['file_path']) ?>" alt="<?= xss($ph['title'] ?? '') ?>" loading="lazy">
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:3rem;color:var(--text-muted);">
      <div style="font-size:3rem;margin-bottom:1rem;">📷</div>
      <p>No photos yet. Upload some from the community feed!</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Videos -->
  <div class="tab-content hidden" id="tab-videos">
    <?php if (!empty($videos)): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.25rem;">
      <?php foreach ($videos as $v): ?>
      <div class="glass-card-sm" style="overflow:hidden;">
        <video controls style="width:100%;max-height:200px;background:#000;" preload="metadata">
          <source src="<?= BASE_URL ?>/uploads/videos/<?= xss($v['file_path']) ?>">
        </video>
        <div style="padding:0.75rem;">
          <div style="font-weight:600;font-size:0.88rem;"><?= xss($v['title'] ?? 'Untitled Video') ?></div>
          <div style="font-size:0.75rem;color:var(--text-muted);"><?= time_ago($v['created_at']) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:3rem;color:var(--text-muted);">
      <div style="font-size:3rem;margin-bottom:1rem;">🎬</div>
      <p>No videos yet.</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Live Tracking -->
  <div class="tab-content hidden" id="tab-tracking">
    <div style="display:grid;grid-template-columns:1fr 280px;gap:1.5rem;align-items:start;" class="tracking-grid">
      <div>
        <div id="nganyaMap" style="height:450px;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--border-glass);"></div>
      </div>
      <div class="tracking-panel">
        <div class="tracking-status">
          <div class="tracking-dot <?= $active_track ? 'active' : '' ?>"></div>
          <div>
            <div style="font-weight:700;font-size:0.92rem;" id="trackingStatus">
              <?= $active_track ? '<strong>LIVE</strong> — Updated ' . time_ago($active_track['last_update']) : 'Not tracking' ?>
            </div>
            <div style="font-size:0.78rem;color:var(--text-muted);"><?= xss($ng['name']) ?></div>
          </div>
        </div>
        <?php if ($active_track): ?>
        <div class="tracking-info">
          <div>📍 <strong>Lat:</strong> <?= $active_track['latitude'] ?></div>
          <div>📍 <strong>Lng:</strong> <?= $active_track['longitude'] ?></div>
          <?php if ($active_track['speed']): ?>
          <div>🚀 <strong>Speed:</strong> <?= round($active_track['speed'] * 3.6) ?> km/h</div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border-glass);">
          <div style="font-size:0.75rem;color:var(--text-muted);">Map auto-refreshes every 10 seconds</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tab: News -->
  <div class="tab-content hidden" id="tab-news">
    <?php if (!empty($news)): ?>
    <div style="display:flex;flex-direction:column;gap:1rem;">
      <?php foreach ($news as $n): ?>
      <div class="glass-card" style="padding:1.25rem;">
        <div style="display:flex;gap:1rem;align-items:flex-start;">
          <?php if ($n['image']): ?>
          <img src="<?= BASE_URL ?>/uploads/news/<?= xss($n['image']) ?>" style="width:80px;height:80px;object-fit:cover;border-radius:var(--radius-sm);flex-shrink:0;" alt="">
          <?php endif; ?>
          <div style="flex:1;">
            <a href="<?= BASE_URL ?>/pages/news-article.php?slug=<?= xss($n['slug']) ?>" style="font-size:1rem;font-weight:700;color:var(--text-primary);"><?= xss($n['title']) ?></a>
            <div style="font-size:0.8rem;color:var(--text-muted);margin-top:0.3rem;"><?= time_ago($n['created_at']) ?> · by <?= xss($n['full_name']) ?></div>
            <p style="font-size:0.85rem;color:var(--text-secondary);margin-top:0.5rem;"><?= xss(mb_substr(strip_tags($n['content']), 0, 150)) ?>...</p>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:3rem;color:var(--text-muted);">
      <div style="font-size:3rem;margin-bottom:1rem;">📰</div>
      <p>No news yet.</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Events -->
  <div class="tab-content hidden" id="tab-events">
    <?php if (!empty($ng_events)): ?>
    <div class="events-grid">
      <?php foreach ($ng_events as $ev): ?>
      <div class="event-card">
        <div class="event-card-img">
          <?php if ($ev['poster']): ?>
          <img src="<?= BASE_URL ?>/uploads/events/<?= xss($ev['poster']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>🎉<?php endif; ?>
        </div>
        <div class="event-card-body">
          <div class="event-date-badge">
            <span><?= date('d', strtotime($ev['event_date'])) ?></span>
            <span><?= date('M Y', strtotime($ev['event_date'])) ?></span>
          </div>
          <div class="event-title"><?= xss($ev['title']) ?></div>
          <div class="event-location">📍 <?= xss($ev['location'] ?? 'TBA') ?></div>
          <?php if ($ev['description']): ?>
          <p style="font-size:0.82rem;color:var(--text-muted);margin-top:0.5rem;"><?= xss(mb_substr($ev['description'], 0, 100)) ?>...</p>
          <?php endif; ?>
        </div>
        <div class="event-footer">
          <span style="font-size:0.8rem;color:var(--text-muted);">👥 <span class="rsvp-count" data-event="<?= $ev['id'] ?>"><?= $ev['rsvp_count'] ?></span> going</span>
          <button class="btn btn-primary btn-sm rsvp-btn" data-event="<?= $ev['id'] ?>">RSVP</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:3rem;color:var(--text-muted);">
      <div style="font-size:3rem;margin-bottom:1rem;">🎉</div>
      <p>No events yet.</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Community -->
  <div class="tab-content hidden" id="tab-community">
    <?php if (is_logged_in()): ?>
    <div class="upload-box mb-3">
      <form id="postUploadForm" enctype="multipart/form-data">
        <input type="hidden" name="nganya_id" value="<?= $ng['id'] ?>">
        <textarea name="content" placeholder="Share something about <?= xss($ng['name']) ?>..." rows="3"></textarea>
        <div class="upload-box-footer">
          <div class="upload-actions">
            <label class="upload-btn" title="Add Photo">📷 <input type="file" name="media" accept="image/*,video/*" style="display:none;"></label>
          </div>
          <button type="submit" class="btn btn-primary btn-sm neon-btn">Post</button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <div id="communityFeed">
      <?php foreach ($ng_posts as $post): ?>
      <div class="post-card">
        <div class="post-header">
          <img src="<?= $post['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($post['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="post-avatar" alt="">
          <div class="post-meta">
            <div class="post-author"><?= xss($post['full_name']) ?></div>
            <div class="post-time"><?= time_ago($post['created_at']) ?></div>
          </div>
        </div>
        <div class="post-content"><?= nl2br(xss($post['content'])) ?></div>
        <?php if ($post['media_type'] === 'photo' && $post['media_path']): ?>
        <div class="post-media"><img src="<?= BASE_URL ?>/uploads/photos/<?= xss($post['media_path']) ?>" alt="" loading="lazy"></div>
        <?php elseif ($post['media_type'] === 'video' && $post['media_path']): ?>
        <div class="post-media"><video controls><source src="<?= BASE_URL ?>/uploads/videos/<?= xss($post['media_path']) ?>"></video></div>
        <?php endif; ?>
        <div class="post-actions">
          <button class="action-btn like-btn" data-type="post" data-id="<?= $post['id'] ?>">❤️ <span class="like-count"><?= $post['likes_count'] ?></span></button>
          <button class="action-btn" onclick="toggleComments(<?= $post['id'] ?>)">💬 <span class="comment-count" data-post="<?= $post['id'] ?>"><?= $post['comments_count'] ?></span></button>
        </div>
        <div class="comments-list" data-post="<?= $post['id'] ?>" style="display:none;margin-top:0.75rem;padding-top:0.75rem;border-top:1px solid var(--border-glass);"></div>
        <?php if (is_logged_in()): ?>
        <form class="comment-form" data-post="<?= $post['id'] ?>" style="display:none;margin-top:0.5rem;">
          <div style="display:flex;gap:0.5rem;">
            <textarea name="content" placeholder="Write a comment..." rows="1" style="flex:1;background:rgba(255,255,255,0.04);border:1px solid var(--border-glass);border-radius:var(--radius-sm);color:var(--text-primary);padding:0.5rem;font-size:0.85rem;resize:none;outline:none;font-family:inherit;"></textarea>
            <button type="submit" class="btn btn-primary btn-sm">Send</button>
          </div>
        </form>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (empty($ng_posts)): ?>
      <div style="text-align:center;padding:3rem;color:var(--text-muted);">
        <div style="font-size:3rem;margin-bottom:1rem;">💬</div>
        <p>No community posts yet. Be the first!</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Lightbox -->
<div class="modal-overlay" id="lightboxModal">
  <div style="max-width:90vw;max-height:90vh;">
    <img id="lightboxImg" src="" style="max-width:90vw;max-height:85vh;border-radius:var(--radius-md);" alt="">
    <button class="modal-close" onclick="closeModal('lightboxModal')" style="position:absolute;top:1rem;right:1rem;background:rgba(0,0,0,0.5);border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;">✕</button>
  </div>
</div>

<script>
// Tabs
document.querySelectorAll('.nganya-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.nganya-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    tab.classList.add('active');
    document.getElementById('tab-' + tab.dataset.tab)?.classList.remove('hidden');
    // Init tracking map when tab opened
    if (tab.dataset.tab === 'tracking' && !window.nganyaMapInit) {
      window.nganyaMapInit = true;
      initTrackingMap('nganyaMap', <?= $ng['id'] ?>);
    }
  });
});

// Handle #tracking anchor
if (window.location.hash === '#tracking') {
  document.querySelector('[data-tab="tracking"]')?.click();
}

// Lightbox
function openLightbox(src) {
  document.getElementById('lightboxImg').src = src;
  openModal('lightboxModal');
}

// Toggle comments
function toggleComments(postId) {
  const list = document.querySelector(`.comments-list[data-post="${postId}"]`);
  const form = document.querySelector(`.comment-form[data-post="${postId}"]`);
  const show = list.style.display === 'none';
  list.style.display = show ? 'block' : 'none';
  if (form) form.style.display = show ? 'block' : 'none';
  if (show && !list.dataset.loaded) {
    list.dataset.loaded = '1';
    fetch(`<?= BASE_URL ?>/api/comment.php?post_id=${postId}`)
      .then(r => r.json())
      .then(d => { if (d.html) list.innerHTML = d.html; });
  }
}

// Responsive grid fix
document.querySelectorAll('.overview-grid,.tracking-grid').forEach(g => {
  if (window.innerWidth < 768) g.style.gridTemplateColumns = '1fr';
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
