<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_role('admin');

$page_title = 'Admin Dashboard - NganyaHub Kenya';

// ---- Analytics Queries ----
$pdo = db();

$total_users    = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_fans     = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'fan'")->fetchColumn();
$total_drivers  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
$users_online   = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE is_online = 1")->fetchColumn();
$total_nganyas  = (int) $pdo->query("SELECT COUNT(*) FROM nganyas")->fetchColumn();
$total_posts    = (int) $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$total_events   = (int) $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$total_photos   = (int) $pdo->query("SELECT COUNT(*) FROM photos")->fetchColumn();
$total_videos   = (int) $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
$active_tracking= (int) $pdo->query("SELECT COUNT(*) FROM tracking WHERE is_active = 1")->fetchColumn();
$pending_drivers= (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver' AND account_status = 'pending'")->fetchColumn();
$total_comments = (int) $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$total_news     = (int) $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
$total_followers= (int) $pdo->query("SELECT COUNT(*) FROM followers")->fetchColumn();
$total_subs     = (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'")->fetchColumn();

// Subscription mode
$sub_mode = get_setting('subscription_mode', 'OFF');

// Recent users
$recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 8")->fetchAll();

// Recent activity
$recent_activity = $pdo->query("SELECT al.*, u.username FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT 10")->fetchAll();

// Pending drivers
$pending_driver_list = $pdo->query("SELECT u.*, d.vehicle_reg, d.position, n.name AS nganya_name FROM users u JOIN drivers d ON d.user_id = u.id LEFT JOIN nganyas n ON n.id = d.nganya_id WHERE u.account_status = 'pending' ORDER BY u.created_at DESC LIMIT 10")->fetchAll();

// Nganya stats
$nganya_stats = $pdo->query("SELECT n.*, (SELECT COUNT(*) FROM followers f WHERE f.nganya_id = n.id) AS fc, (SELECT COUNT(*) FROM posts p WHERE p.nganya_id = n.id) AS pc FROM nganyas n ORDER BY fc DESC")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>

<div class="admin-main">
  <div class="admin-header">
    <div>
      <h1 class="admin-title">📊 Dashboard</h1>
      <p style="color:var(--text-muted);font-size:0.85rem;"><?= date('l, F j, Y') ?> · <?= SITE_NAME ?></p>
    </div>
    <div style="display:flex;gap:0.75rem;align-items:center;">
      <!-- Subscription Mode Toggle -->
      <div class="glass-card-sm" style="padding:0.6rem 1rem;display:flex;align-items:center;gap:0.75rem;">
        <span style="font-size:0.8rem;font-weight:700;color:var(--text-muted);">Subscription Mode:</span>
        <form method="POST" action="<?= BASE_URL ?>/admin/api.php" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle_subscription_mode">
          <button type="submit" class="btn btn-sm <?= $sub_mode === 'ON' ? 'btn-success' : 'btn-ghost' ?>" style="min-width:60px;">
            <?= $sub_mode === 'ON' ? '✓ ON' : '○ OFF' ?>
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Main Analytics Stats Grid -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">👤</div>
      <div class="stat-value neon-text"><?= number_format($total_users) ?></div>
      <div class="stat-label">Total Registered Users</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🎵</div>
      <div class="stat-value neon-text"><?= number_format($total_fans) ?></div>
      <div class="stat-label">Total Fans</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🚌</div>
      <div class="stat-value neon-text"><?= number_format($total_drivers) ?></div>
      <div class="stat-label">Total Drivers</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🟢</div>
      <div class="stat-value" style="color:var(--neon-green);"><?= number_format($users_online) ?></div>
      <div class="stat-label">Users Online</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🚐</div>
      <div class="stat-value neon-text"><?= number_format($total_nganyas) ?></div>
      <div class="stat-label">Total Nganyas</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📸</div>
      <div class="stat-value neon-text"><?= number_format($total_posts) ?></div>
      <div class="stat-label">Total Posts</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"></div>
      <div class="stat-value neon-text"><?= number_format($total_events) ?></div>
      <div class="stat-label">Total Events</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📷</div>
      <div class="stat-value neon-text"><?= number_format($total_photos) ?></div>
      <div class="stat-label">Total Photos</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🎬</div>
      <div class="stat-value neon-text"><?= number_format($total_videos) ?></div>
      <div class="stat-label">Total Videos</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📍</div>
      <div class="stat-value" style="color:<?= $active_tracking > 0 ? 'var(--neon-green)' : '#888' ?>;"><?= $active_tracking ?></div>
      <div class="stat-label">Active Tracking Sessions</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💬</div>
      <div class="stat-value neon-text"><?= number_format($total_comments) ?></div>
      <div class="stat-label">Total Comments</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📰</div>
      <div class="stat-value neon-text"><?= number_format($total_news) ?></div>
      <div class="stat-label">Total News</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-value neon-text"><?= number_format($total_followers) ?></div>
      <div class="stat-label">Total Follows</div>
    </div>
    <?php if ($pending_drivers > 0): ?>
    <div class="stat-card" style="border-color:rgba(255,165,0,0.3);">
      <div class="stat-icon">⏳</div>
      <div class="stat-value" style="color:orange;"><?= $pending_drivers ?></div>
      <div class="stat-label">Pending Driver Approvals</div>
      <div class="stat-change"><a href="<?= BASE_URL ?>/admin/drivers.php" style="color:orange;">Review →</a></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Nganya Overview -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">🚌 Nganya Overview</div>
      <?php foreach ($nganya_stats as $ng):
        $status_colors = ['active'=>'var(--neon-green)','at_garage'=>'orange','offline'=>'#888','mechanical_issue'=>'#fc8181','not_operating'=>'#888'];
        $sc = $status_colors[$ng['status']] ?? '#888';
      ?>
      <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 0;border-bottom:1px solid var(--border-glass);">
        <div style="width:8px;height:8px;border-radius:50%;background:<?= $sc ?>;flex-shrink:0;<?= $ng['status']==='active'?'animation:pulse 1.5s infinite;':'' ?>"></div>
        <div style="flex:1;">
          <div style="font-weight:700;font-size:0.9rem;"><?= xss($ng['name']) ?></div>
          <div style="font-size:0.75rem;color:var(--text-muted);">👥 <?= number_format($ng['fc']) ?> followers · 📸 <?= $ng['pc'] ?> posts</div>
        </div>
        <div style="display:flex;gap:0.4rem;">
          <a href="<?= BASE_URL ?>/admin/nganya-edit.php?id=<?= $ng['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" class="btn btn-outline btn-sm" target="_blank">View</a>
        </div>
      </div>
      <?php endforeach; ?>
      <a href="<?= BASE_URL ?>/admin/nganyas.php" class="btn btn-ghost btn-sm w-full mt-2">Manage Nganyas</a>
    </div>

    <!-- Recent Activity -->
    <div class="glass-card" style="padding:1.25rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">📋 Recent Activity</div>
      <?php foreach ($recent_activity as $log): ?>
      <div style="padding:0.5rem 0;border-bottom:1px solid var(--border-glass);font-size:0.82rem;">
        <div style="font-weight:600;"><?= xss($log['action']) ?> <span style="color:var(--text-muted);">@<?= xss($log['username'] ?? 'system') ?></span></div>
        <div style="color:var(--text-muted);font-size:0.75rem;"><?= xss(mb_substr($log['description'], 0, 60)) ?> · <?= time_ago($log['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Pending Driver Approvals -->
  <?php if (!empty($pending_driver_list)): ?>
  <div class="glass-card" style="padding:1.25rem;margin-bottom:1.5rem;">
    <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:orange;margin-bottom:1rem;">⏳ Pending Driver Approvals (<?= count($pending_driver_list) ?>)</div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Name</th><th>Username</th><th>Nganya</th><th>Vehicle</th><th>Position</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($pending_driver_list as $d): ?>
          <tr>
            <td><?= xss($d['full_name']) ?></td>
            <td>@<?= xss($d['username']) ?></td>
            <td><?= xss($d['nganya_name'] ?? 'N/A') ?></td>
            <td><?= xss($d['vehicle_reg']) ?></td>
            <td><?= ucfirst($d['position']) ?></td>
            <td><?= time_ago($d['created_at']) ?></td>
            <td>
              <button class="btn btn-success btn-sm" data-admin-action="approve_driver" data-id="<?= $d['id'] ?>" data-type="driver">✓ Approve</button>
              <button class="btn btn-danger btn-sm" data-admin-action="reject_driver" data-id="<?= $d['id'] ?>" data-type="driver">✗ Reject</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Recent Users -->
  <div class="glass-card" style="padding:1.25rem;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
      <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);">👤 Recent Users</div>
      <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th>Last Seen</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($recent_users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:0.5rem;">
                <img src="<?= $u['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($u['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
                <div>
                  <div style="font-weight:600;font-size:0.85rem;"><?= xss($u['full_name']) ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted);">@<?= xss($u['username']) ?></div>
                </div>
              </div>
            </td>
            <td><span style="text-transform:capitalize;font-size:0.82rem;"><?= $u['role'] ?></span></td>
            <td>
              <?php $sc = ['active'=>'var(--neon-green)','pending'=>'orange','banned'=>'#fc8181','suspended'=>'#888'][$u['account_status']] ?? '#888'; ?>
              <span style="color:<?= $sc ?>;font-size:0.82rem;font-weight:600;"><?= ucfirst($u['account_status']) ?></span>
            </td>
            <td style="font-size:0.82rem;"><?= format_date($u['created_at']) ?></td>
            <td style="font-size:0.82rem;"><?= $u['last_seen'] ? time_ago($u['last_seen']) : 'Never' ?></td>
            <td>
              <?php if ($u['account_status'] !== 'banned'): ?>
              <button class="btn btn-danger btn-sm" data-admin-action="ban_user" data-id="<?= $u['id'] ?>" data-type="user">Ban</button>
              <?php else: ?>
              <button class="btn btn-success btn-sm" data-admin-action="unban_user" data-id="<?= $u['id'] ?>" data-type="user">Unban</button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
