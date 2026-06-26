<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$slug = sanitize_input($_GET['slug'] ?? '');
if (!$slug) redirect(BASE_URL . '/pages/news.php');

$stmt = db()->prepare("SELECT n.*, ng.name AS nganya_name, ng.slug AS nganya_slug, u.full_name, u.username, u.avatar FROM news n LEFT JOIN nganyas ng ON ng.id = n.nganya_id JOIN users u ON u.id = n.author_id WHERE n.slug = ? AND n.is_published = 1 LIMIT 1");
$stmt->execute([$slug]);
$article = $stmt->fetch();
if (!$article) { http_response_code(404); include dirname(__DIR__) . '/pages/404.php'; exit; }

// Increment views
db()->prepare("UPDATE news SET views = views + 1 WHERE id = ?")->execute([$article['id']]);

// Related articles
$related_stmt = db()->prepare("SELECT n.*, u.full_name FROM news n JOIN users u ON u.id = n.author_id WHERE n.is_published = 1 AND n.id != ? AND (n.nganya_id = ? OR n.category = ?) ORDER BY n.created_at DESC LIMIT 3");
$related_stmt->execute([$article['id'], $article['nganya_id'], $article['category']]);
$related = $related_stmt->fetchAll();

$page_title = xss($article['title']) . ' - NganyaHub Kenya';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div style="max-width:800px;margin:0 auto;">
    <!-- Breadcrumb -->
    <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:1.5rem;">
      <a href="<?= BASE_URL ?>/" style="color:var(--text-muted);">Home</a> →
      <a href="<?= BASE_URL ?>/pages/news.php" style="color:var(--text-muted);">News</a> →
      <span><?= xss(mb_substr($article['title'],0,40)) ?>...</span>
    </div>

    <!-- Article Header -->
    <div class="glass-card" style="padding:2rem;margin-bottom:1.5rem;">
      <?php if ($article['nganya_name']): ?>
      <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($article['nganya_slug']) ?>" class="post-nganya-tag" style="margin-bottom:0.75rem;display:inline-flex;"><?= xss($article['nganya_name']) ?></a>
      <?php endif; ?>
      <h1 style="font-size:1.8rem;font-weight:900;line-height:1.3;margin-bottom:1rem;"><?= xss($article['title']) ?></h1>
      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <img src="<?= $article['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($article['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
        <div>
          <div style="font-weight:700;font-size:0.88rem;"><?= xss($article['full_name']) ?></div>
          <div style="font-size:0.78rem;color:var(--text-muted);"><?= format_date($article['created_at'], 'M j, Y \a\t g:i A') ?></div>
        </div>
        <span style="margin-left:auto;font-size:0.78rem;color:var(--text-muted);">👁 <?= number_format($article['views']) ?> views</span>
      </div>
      <?php if ($article['image']): ?>
      <img src="<?= BASE_URL ?>/uploads/news/<?= xss($article['image']) ?>" style="width:100%;max-height:400px;object-fit:cover;border-radius:var(--radius-md);margin-bottom:1.5rem;" alt="">
      <?php endif; ?>
      <div style="font-size:1rem;line-height:1.9;color:var(--text-secondary);"><?= nl2br(xss($article['content'])) ?></div>
    </div>

    <!-- Related Articles -->
    <?php if (!empty($related)): ?>
    <div>
      <h3 style="margin-bottom:1rem;">📰 Related News</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;">
        <?php foreach ($related as $r): ?>
        <div class="glass-card-sm" style="padding:1rem;">
          <a href="<?= BASE_URL ?>/pages/news-article.php?slug=<?= xss($r['slug']) ?>" style="font-weight:700;font-size:0.88rem;color:var(--text-primary);"><?= xss($r['title']) ?></a>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.3rem;"><?= time_ago($r['created_at']) ?> · <?= xss($r['full_name']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
