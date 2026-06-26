<?php
// Ensure auth and security are loaded
if (!function_exists('is_logged_in')) {
    require_once dirname(__DIR__) . '/includes/auth.php';
}
$current_user = current_user();
$unread_notifs = ($current_user) ? get_unread_count((int)$current_user['id']) : 0;
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="base-url" content="<?= BASE_URL ?>">
<meta name="csrf-token" content="<?= xss($csrf) ?>">
<meta name="description" content="<?= xss(get_setting('site_description', 'NganyaHub Kenya - The Ultimate Kiambu Nganya Fan Platform')) ?>">
<title><?= xss($page_title ?? SITE_NAME) ?></title>
<link rel="stylesheet" href="/lyne/nganyahub/assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
  <a href="<?= BASE_URL ?>/" class="nav-brand">
    <span class="logo-text neon-text">NganyaHub</span>
    <span class="logo-sub">Kenya</span>
  </a>

  <ul class="nav-links" id="navLinks">
    <li><a href="<?= BASE_URL ?>/">Home</a></li>
    <li><a href="<?= BASE_URL ?>/pages/nganyas.php">Nganyas</a></li>
    <li><a href="<?= BASE_URL ?>/pages/feed.php">Community</a></li>
    <li><a href="<?= BASE_URL ?>/pages/events.php">Events</a></li>
    <li><a href="<?= BASE_URL ?>/pages/news.php">News</a></li>
    <li><a href="<?= BASE_URL ?>/pages/tracking.php">Live Tracking</a></li>
    <li><a href="<?= BASE_URL ?>/pages/leaderboard.php">Leaderboard</a></li>
  </ul>

  <div class="nav-right">
    <?php if ($current_user): ?>
      <!-- Notifications -->
      <div class="dropdown" style="position:relative;">
        <button class="nav-notif-btn" id="notifBtn" title="Notifications">
          🔔
          <span class="notif-badge" id="notifBadge" style="<?= $unread_notifs > 0 ? '' : 'display:none' ?>"><?= $unread_notifs > 0 ? $unread_notifs : '' ?></span>
        </button>
        <div class="notif-dropdown" id="notifDropdown">
          <div class="notif-header">
            <span class="notif-title">Notifications</span>
            <button onclick="markAllRead()" style="background:none;border:none;color:var(--neon-pink);font-size:0.78rem;cursor:pointer;">Mark all read</button>
          </div>
          <div id="notifList">
            <div style="padding:1.5rem;text-align:center;color:var(--text-muted);">Loading...</div>
          </div>
        </div>
      </div>

      <!-- User Dropdown -->
      <div class="dropdown">
        <img src="<?= $current_user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($current_user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>"
             alt="<?= xss($current_user['username']) ?>" class="nav-avatar" title="<?= xss($current_user['username']) ?>">
        <div class="dropdown-menu">
          <div style="padding:0.75rem 1rem;border-bottom:1px solid var(--border-glass);">
            <div style="font-weight:700;font-size:0.9rem;"><?= xss($current_user['full_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted);">@<?= xss($current_user['username']) ?> · <?= ucfirst($current_user['role']) ?></div>
          </div>
          <a href="<?= BASE_URL ?>/pages/profile.php">👤 My Profile</a>
          <?php if ($current_user['role'] === 'admin'): ?>
          <a href="<?= BASE_URL ?>/admin/">⚙️ Admin Panel</a>
          <?php elseif ($current_user['role'] === 'driver'): ?>
          <a href="<?= BASE_URL ?>/driver/dashboard.php">🚌 Driver Dashboard</a>
          <?php endif; ?>
          <a href="<?= BASE_URL ?>/pages/settings.php">🔧 Settings</a>
          <hr class="dropdown-divider">
          <form method="POST" action="<?= BASE_URL ?>/auth/logout.php" style="margin:0;">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= xss($csrf) ?>">
            <button type="submit">🚪 Logout</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-ghost btn-sm">Login</a>
      <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm neon-btn">Register</a>
    <?php endif; ?>

    <button class="hamburger" id="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<script>
async function markAllRead() {
  await fetch('<?= BASE_URL ?>/api/notifications.php?action=mark_all', {method:'POST',body:new URLSearchParams({_csrf_token:'<?= $csrf ?>'})});
  document.getElementById('notifBadge').style.display='none';
  document.getElementById('notifList').innerHTML='<div style="padding:1.5rem;text-align:center;color:var(--text-muted)">All caught up! ✓</div>';
}
</script>
