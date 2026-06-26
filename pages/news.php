<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$page_title = 'News - NganyaHub Kenya';
$nganya_filter = (int)($_GET['nganya'] ?? 0);
$category = sanitize_input($_GET['category'] ?? '');

$where = "n.is_published = 1";
$params = [];
if ($nganya_filter) { $where .= " AND n.nganya_id = ?"; $params[] = $nganya_filter; }
if ($category) { $where .= " AND n.category = ?"; $params[] = $category; }

$stmt = db()->prepare("SELECT n.*, ng.name AS nganya_name, ng.slug AS nganya_slug, u.full_name, u.username, u.avatar FROM news n LEFT JOIN nganyas ng ON ng.id = n.nganya_id JOIN users u ON u.id = n.author_id WHERE $where ORDER BY n.created_at DESC LIMIT 30");
$stmt->execute($params);
$articles = $stmt->fetchAll();

$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

$categories = ['general' => 'General', 'route_change' => 'Route Change', 'event' => 'Event', 'garage' => 'Garage', 'mechanical' => 'Mechanical', 'launch' => 'Launch', 'announcement' => 'Announcement'];

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <h2 class="section-title">📰 <span class="neon-text">News</span></h2>
    <?php if (is_logged_in() && (is_admin() || is_approved_driver())): ?>
    <button class="btn btn-primary neon-btn" onclick="openModal('createNewsModal')">+ Post News</button>
    <?php endif; ?>
  </div>

  <!-- Filters -->
  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <a href="<?= BASE_URL ?>/pages/news.php" class="btn btn-sm <?= !$nganya_filter && !$category ? 'btn-primary' : 'btn-ghost' ?>">All</a>
    <?php foreach ($nganyas as $n): ?>
    <a href="?nganya=<?= $n['id'] ?>" class="btn btn-sm <?= $nganya_filter == $n['id'] ? 'btn-primary' : 'btn-ghost' ?>"><?= xss($n['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!empty($articles)): ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.25rem;">
    <?php foreach ($articles as $a): ?>
    <div class="glass-card" style="overflow:hidden;transition:var(--transition);" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
      <?php if ($a['image']): ?>
      <img src="<?= BASE_URL ?>/uploads/news/<?= xss($a['image']) ?>" style="width:100%;height:180px;object-fit:cover;" alt="">
      <?php else: ?>
      <div style="width:100%;height:120px;background:linear-gradient(135deg,rgba(255,45,120,0.2),rgba(180,0,255,0.2));display:flex;align-items:center;justify-content:center;font-size:3rem;">📰</div>
      <?php endif; ?>
      <div style="padding:1.25rem;">
        <?php if ($a['nganya_name']): ?>
        <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($a['nganya_slug']) ?>" class="post-nganya-tag" style="margin-bottom:0.5rem;display:inline-flex;"><?= xss($a['nganya_name']) ?></a>
        <?php endif; ?>
        <span style="display:inline-block;padding:0.15rem 0.5rem;background:rgba(255,45,120,0.1);border-radius:50px;font-size:0.7rem;font-weight:700;color:var(--neon-pink);margin-left:0.3rem;"><?= xss($categories[$a['category']] ?? $a['category']) ?></span>
        <h3 style="font-size:1rem;margin:0.5rem 0;"><a href="<?= BASE_URL ?>/pages/news-article.php?slug=<?= xss($a['slug']) ?>" style="color:var(--text-primary);"><?= xss($a['title']) ?></a></h3>
        <p style="font-size:0.82rem;color:var(--text-secondary);line-height:1.6;"><?= xss(mb_substr(strip_tags($a['content']), 0, 120)) ?>...</p>
        <div style="display:flex;align-items:center;gap:0.75rem;margin-top:0.75rem;">
          <img src="<?= $a['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($a['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
          <div>
            <div style="font-size:0.8rem;font-weight:600;"><?= xss($a['full_name']) ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted);"><?= time_ago($a['created_at']) ?></div>
          </div>
          <a href="<?= BASE_URL ?>/pages/news-article.php?slug=<?= xss($a['slug']) ?>" class="btn btn-ghost btn-sm" style="margin-left:auto;">Read →</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div style="text-align:center;padding:4rem;color:var(--text-muted);">
    <div style="font-size:4rem;margin-bottom:1rem;">📰</div>
    <h3>No news yet</h3>
    <p>Official news from drivers and admin will appear here.</p>
  </div>
  <?php endif; ?>
</div>

<!-- Create News Modal -->
<?php if (is_logged_in() && (is_admin() || is_approved_driver())): ?>
<div class="modal-overlay" id="createNewsModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📰 Post News</span>
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" action="<?= BASE_URL ?>/api/news.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Title</label>
          <input type="text" name="title" class="form-control" required placeholder="News headline">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Category</label>
            <select name="category" class="form-control">
              <?php foreach ($categories as $k => $v): ?>
              <option value="<?= $k ?>"><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Nganya</label>
            <select name="nganya_id" class="form-control">
              <option value="">General</option>
              <?php foreach ($nganyas as $n): ?>
              <option value="<?= $n['id'] ?>"><?= xss($n['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Content</label>
          <textarea name="content" class="form-control" rows="6" required placeholder="News content..."></textarea>
        </div>
        <div class="form-group">
          <label>Cover Image</label>
          <input type="file" name="image" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary btn-full neon-btn">Publish News</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
