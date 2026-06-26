<?php
if (!function_exists('is_logged_in')) require_once dirname(__DIR__) . '/includes/auth.php';
$page_title = '404 - Page Not Found';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="container section" style="text-align:center;padding:6rem 1rem;">
  <div style="font-size:6rem;margin-bottom:1rem;">🚌</div>
  <h1 style="font-size:4rem;font-weight:900;color:var(--neon-pink);margin-bottom:0.5rem;">404</h1>
  <h2 style="font-size:1.5rem;margin-bottom:1rem;">Page Not Found</h2>
  <p style="color:var(--text-muted);margin-bottom:2rem;">Looks like this nganya took a different route. The page you're looking for doesn't exist.</p>
  <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
    <a href="<?= BASE_URL ?>/" class="btn btn-primary neon-btn">🏠 Go Home</a>
    <a href="<?= BASE_URL ?>/pages/feed.php" class="btn btn-outline">📸 Community Feed</a>
    <a href="<?= BASE_URL ?>/pages/tracking.php" class="btn btn-outline">📍 Live Tracking</a>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
