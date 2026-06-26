<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_role('driver', 'admin');

$user = current_user();
if ($user['role'] === 'driver' && !$user['is_approved']) {
    include dirname(__DIR__) . '/includes/header.php';
    echo '<div class="container section"><div class="glass-card" style="padding:3rem;text-align:center;"><h2 class="neon-text">Account Pending Approval</h2><p style="color:var(--text-muted);margin-top:1rem;">Your driver account is awaiting admin approval. You will be notified once approved.</p></div></div>';
    include dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$page_title = 'Driver Dashboard - NganyaHub Kenya';

// Get driver's nganya
$nganya = null;
if ($user['nganya_id']) {
    $stmt = db()->prepare("SELECT * FROM nganyas WHERE id = ? LIMIT 1");
    $stmt->execute([$user['nganya_id']]);
    $nganya = $stmt->fetch();
}

// Active tracking session
$active_track = null;
if ($user['driver_id'] && $nganya) {
    $stmt = db()->prepare("SELECT * FROM tracking WHERE driver_id = ? AND is_active = 1 ORDER BY started_at DESC LIMIT 1");
    $stmt->execute([$user['driver_id']]);
    $active_track = $stmt->fetch();
}

// Recent posts by this driver
$my_posts = db()->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$my_posts->execute([$user['id']]);
$my_posts = $my_posts->fetchAll();

// Stats
$stats = [
    'posts'    => db()->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?")->execute([$user['id']]) ? db()->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?")->execute([$user['id']]) : 0,
    'followers' => $nganya ? (int) db()->prepare("SELECT COUNT(*) FROM followers WHERE nganya_id = ?")->execute([$nganya['id']]) : 0,
];
$posts_count_stmt = db()->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$posts_count_stmt->execute([$user['id']]);
$posts_count = (int) $posts_count_stmt->fetchColumn();

$followers_count = 0;
if ($nganya) {
    $fc = db()->prepare("SELECT COUNT(*) FROM followers WHERE nganya_id = ?");
    $fc->execute([$nganya['id']]);
    $followers_count = (int) $fc->fetchColumn();
}

$nganyas_all = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

$status_options = [
    'active'           => 'Active',
    'at_garage'        => 'At Garage',
    'not_operating'    => 'Not Operating Today',
    'mechanical_issue' => 'Mechanical Issue',
    'route_changed'    => 'Route Changed',
    'sampling_event'   => 'Sampling Event',
    'parked_at_stage'  => 'Parked at Stage',
    'offline'          => 'Offline',
];

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="admin-header">
    <div>
      <h1 class="admin-title">🚌 Driver Dashboard</h1>
      <p style="color:var(--text-muted);font-size:0.88rem;">Welcome back, <?= xss($user['full_name']) ?> <?= $nganya ? '· ' . xss($nganya['name']) : '' ?></p>
    </div>
    <?php if ($nganya): ?>
    <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($nganya['slug']) ?>" class="btn btn-outline">View <?= xss($nganya['name']) ?> Page</a>
    <?php endif; ?>
  </div>

  <!-- Stats -->
  <div class="stats-grid" style="margin-bottom:2rem;">
    <div class="stat-card">
      <div class="stat-icon">🚌</div>
      <div class="stat-value neon-text"><?= $nganya ? xss($nganya['name']) : 'N/A' ?></div>
      <div class="stat-label">My Nganya</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-value neon-text"><?= number_format($followers_count) ?></div>
      <div class="stat-label">Followers</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📸</div>
      <div class="stat-value neon-text"><?= $posts_count ?></div>
      <div class="stat-label">My Posts</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📍</div>
      <div class="stat-value" style="color:<?= $active_track ? 'var(--neon-green)' : '#888' ?>;"><?= $active_track ? 'LIVE' : 'OFF' ?></div>
      <div class="stat-label">Tracking</div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="driver-grid">

    <!-- Live Tracking Panel -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">📍 Live Tracking</h3>
      <?php if (!$nganya): ?>
      <div class="alert alert-warning">You are not assigned to a nganya yet. Contact admin.</div>
      <?php elseif (!$user['can_track']): ?>
      <div class="alert alert-warning">Tracking permission not enabled. Contact admin.</div>
      <?php else: ?>
      <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem;">
        <div class="tracking-dot <?= $active_track ? 'active' : '' ?>"></div>
        <div>
          <div style="font-weight:700;"><?= $active_track ? 'Tracking Active' : 'Tracking Inactive' ?></div>
          <?php if ($active_track): ?>
          <div style="font-size:0.78rem;color:var(--text-muted);">Started <?= time_ago($active_track['started_at']) ?> · Updated <?= time_ago($active_track['last_update']) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <div style="display:flex;gap:0.75rem;">
        <button id="startTracking" class="btn btn-success neon-btn" <?= $active_track ? 'style="display:none"' : '' ?>>▶ Start Tracking</button>
        <button id="stopTracking" class="btn btn-danger" <?= !$active_track ? 'style="display:none"' : '' ?>>⏹ Stop Tracking</button>
      </div>
      <div id="trackingMap" style="height:250px;border-radius:var(--radius-md);overflow:hidden;border:1px solid var(--border-glass);margin-top:1rem;"></div>
      <?php endif; ?>
    </div>

    <!-- Status Update Panel -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">🔄 Update Status</h3>
      <?php if (!$nganya): ?>
      <div class="alert alert-warning">No nganya assigned.</div>
      <?php else: ?>
      <div style="margin-bottom:1rem;">
        <div style="font-size:0.78rem;color:var(--text-muted);">Current Status:</div>
        <div style="font-weight:700;font-size:1rem;"><?= xss($status_options[$nganya['status']] ?? $nganya['status']) ?></div>
        <?php if ($nganya['status_note']): ?>
        <div style="font-size:0.82rem;color:var(--text-secondary);font-style:italic;">"<?= xss($nganya['status_note']) ?>"</div>
        <?php endif; ?>
      </div>
      <form id="statusUpdateForm" data-nganya="<?= $nganya['id'] ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>New Status</label>
          <select name="status" class="form-control">
            <?php foreach ($status_options as $k => $v): ?>
            <option value="<?= $k ?>" <?= $nganya['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Status Note (optional)</label>
          <input type="text" name="status_note" class="form-control" value="<?= xss($nganya['status_note'] ?? '') ?>" placeholder="e.g. Parked at Thindigwa stage">
        </div>
        <button type="submit" class="btn btn-primary neon-btn">Update Status</button>
      </form>
      <?php endif; ?>
    </div>

    <!-- Post News -->
    <?php if ($user['can_post_news'] || is_admin()): ?>
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">📰 Post News</h3>
      <form method="POST" action="<?= BASE_URL ?>/api/news.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="nganya_id" value="<?= $nganya['id'] ?? '' ?>">
        <div class="form-group">
          <label>Title</label>
          <input type="text" name="title" class="form-control" required placeholder="News headline">
        </div>
        <div class="form-group">
          <label>Category</label>
          <select name="category" class="form-control">
            <option value="general">General</option>
            <option value="route_change">Route Change</option>
            <option value="garage">Garage</option>
            <option value="mechanical">Mechanical</option>
            <option value="announcement">Announcement</option>
          </select>
        </div>
        <div class="form-group">
          <label>Content</label>
          <textarea name="content" class="form-control" rows="4" required placeholder="News details..."></textarea>
        </div>
        <div class="form-group">
          <label>Image (optional)</label>
          <input type="file" name="image" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary neon-btn">Publish</button>
      </form>
    </div>
    <?php endif; ?>

    <!-- Create Event -->
    <?php if ($user['can_create_events'] || is_admin()): ?>
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">🎉 Create Event</h3>
      <form method="POST" action="<?= BASE_URL ?>/api/event.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="nganya_id" value="<?= $nganya['id'] ?? '' ?>">
        <div class="form-group">
          <label>Event Title</label>
          <input type="text" name="title" class="form-control" required placeholder="Event name">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Date</label>
            <input type="date" name="event_date" class="form-control" required min="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label>Time</label>
            <input type="time" name="event_time" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label>Location</label>
          <input type="text" name="location" class="form-control" placeholder="Venue">
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Event details..."></textarea>
        </div>
        <div class="form-group">
          <label>Poster Image</label>
          <input type="file" name="poster" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary neon-btn">Create Event</button>
      </form>
    </div>
    <?php endif; ?>

  </div>

  <!-- My Recent Posts -->
  <?php if (!empty($my_posts)): ?>
  <div class="glass-card" style="padding:1.5rem;margin-top:1.5rem;">
    <h3 style="margin-bottom:1rem;">📸 My Recent Posts</h3>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Content</th><th>Type</th><th>Likes</th><th>Comments</th><th>Posted</th></tr></thead>
        <tbody>
          <?php foreach ($my_posts as $p): ?>
          <tr>
            <td><?= xss(mb_substr($p['content'], 0, 60)) ?>...</td>
            <td><span style="text-transform:capitalize;"><?= xss($p['post_type']) ?></span></td>
            <td>❤️ <?= $p['likes_count'] ?></td>
            <td>💬 <?= $p['comments_count'] ?></td>
            <td><?= time_ago($p['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
// Init tracking map for driver
document.addEventListener('DOMContentLoaded', () => {
  const mapEl = document.getElementById('trackingMap');
  if (mapEl) {
    const driverMap = L.map('trackingMap').setView([-1.1741, 36.9352], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OpenStreetMap'}).addTo(driverMap);
    <?php if ($active_track): ?>
    const pos = [<?= $active_track['latitude'] ?>, <?= $active_track['longitude'] ?>];
    const icon = L.divIcon({html:'<div style="background:linear-gradient(135deg,#ff2d78,#b400ff);width:32px;height:32px;border-radius:50%;border:3px solid white;display:flex;align-items:center;justify-content:center;font-size:14px;">🚌</div>',iconSize:[32,32],iconAnchor:[16,16],className:''});
    L.marker(pos, {icon}).addTo(driverMap).bindPopup('Your current location');
    driverMap.setView(pos, 14);
    <?php endif; ?>
  }
});
if (window.innerWidth < 768) document.querySelector('.driver-grid').style.gridTemplateColumns = '1fr';
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
