<?php
if (!function_exists('is_logged_in')) {
    require_once dirname(__DIR__) . '/includes/auth.php';
}
$current_user = current_user();
$csrf = csrf_token();
$unread_notifs = $current_user ? get_unread_count((int)$current_user['id']) : 0;
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="base-url" content="<?= BASE_URL ?>">
<meta name="csrf-token" content="<?= xss($csrf) ?>">
<title><?= xss($page_title ?? 'Admin - ' . SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="admin-layout">
  <!-- Sidebar -->
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-logo">
      <a href="<?= BASE_URL ?>/admin/" style="text-decoration:none;">
        <div class="neon-text" style="font-size:1.2rem;font-weight:900;">NganyaHub</div>
        <div style="font-size:0.7rem;color:var(--text-muted);letter-spacing:2px;">ADMIN PANEL</div>
      </a>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-section">Overview</div>
      <a href="<?= BASE_URL ?>/admin/" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">📊 Dashboard</a>
      <a href="<?= BASE_URL ?>/admin/analytics.php" class="<?= $current_page === 'analytics.php' ? 'active' : '' ?>">📈 Analytics</a>

      <div class="sidebar-section">Users</div>
      <a href="<?= BASE_URL ?>/admin/users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>">👤 All Users</a>
      <a href="<?= BASE_URL ?>/admin/drivers.php" class="<?= $current_page === 'drivers.php' ? 'active' : '' ?>">🚌 Drivers</a>

      <div class="sidebar-section">Content</div>
      <a href="<?= BASE_URL ?>/admin/nganyas.php" class="<?= $current_page === 'nganyas.php' ? 'active' : '' ?>">🚐 Nganyas</a>
      <a href="<?= BASE_URL ?>/admin/posts.php" class="<?= $current_page === 'posts.php' ? 'active' : '' ?>">📸 Posts</a>
      <a href="<?= BASE_URL ?>/admin/comments.php" class="<?= $current_page === 'comments.php' ? 'active' : '' ?>">💬 Comments</a>
      <a href="<?= BASE_URL ?>/admin/media.php" class="<?= $current_page === 'media.php' ? 'active' : '' ?>">🖼 Media</a>
      <a href="<?= BASE_URL ?>/admin/events.php" class="<?= $current_page === 'events.php' ? 'active' : '' ?>">🎉 Events</a>
      <a href="<?= BASE_URL ?>/admin/news.php" class="<?= $current_page === 'news.php' ? 'active' : '' ?>">📰 News</a>

      <div class="sidebar-section">System</div>
      <a href="<?= BASE_URL ?>/admin/tracking.php" class="<?= $current_page === 'tracking.php' ? 'active' : '' ?>">📍 Tracking</a>
      <a href="<?= BASE_URL ?>/admin/subscriptions.php" class="<?= $current_page === 'subscriptions.php' ? 'active' : '' ?>">💳 Subscriptions</a>
      <a href="<?= BASE_URL ?>/admin/activity-logs.php" class="<?= $current_page === 'activity-logs.php' ? 'active' : '' ?>">📋 Activity Logs</a>
      <a href="<?= BASE_URL ?>/admin/settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>">⚙️ Settings</a>

      <div class="sidebar-section">Navigation</div>
      <a href="<?= BASE_URL ?>/" target="_blank">🌐 View Site</a>
      <form method="POST" action="<?= BASE_URL ?>/auth/logout.php" style="margin:0;">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= xss($csrf) ?>">
        <button type="submit" style="width:100%;text-align:left;padding:0.7rem 1.5rem;color:var(--text-secondary);font-size:0.88rem;font-weight:500;background:none;border:none;cursor:pointer;border-left:3px solid transparent;transition:var(--transition);">🚪 Logout</button>
      </form>
    </nav>
  </aside>

  <!-- Main Content Wrapper -->
  <div style="display:flex;flex-direction:column;min-height:100vh;">
    <!-- Top Bar -->
    <div style="background:rgba(10,10,20,0.95);backdrop-filter:blur(20px);border-bottom:1px solid var(--border-glass);padding:0 1.5rem;height:56px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;">
      <div style="display:flex;align-items:center;gap:1rem;">
        <button id="sidebarToggle" style="background:none;border:none;color:var(--text-secondary);font-size:1.2rem;cursor:pointer;display:none;">☰</button>
        <span style="font-size:0.88rem;color:var(--text-muted);">Admin Panel</span>
      </div>
      <div style="display:flex;align-items:center;gap:1rem;">
        <span style="font-size:0.82rem;color:var(--text-muted);">👤 <?= xss($current_user['full_name']) ?></span>
        <a href="<?= BASE_URL ?>/" class="btn btn-ghost btn-sm" target="_blank">View Site</a>
      </div>
    </div>
