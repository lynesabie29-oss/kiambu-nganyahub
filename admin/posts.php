<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Posts - Admin';

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;
$nganya_filter = (int)($_GET['nganya'] ?? 0);

$where = "1=1";
$params = [];
if ($nganya_filter) { $where .= " AND p.nganya_id = ?"; $params[] = $nganya_filter; }

$total_stmt = db()->prepare("SELECT COUNT(*) FROM posts p WHERE $where");
$total_stmt->execute($params);
$total = (int) $total_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

$stmt = db()->prepare("SELECT p.*, u.username, u.full_name, n.name AS nganya_name FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN nganyas n ON n.id = p.nganya_id WHERE $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$per_page, $offset]));
$posts = $stmt->fetchAll();

$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">📸 Posts Moderation</h1>
    <span style="color:var(--text-muted);font-size:0.85rem;"><?= number_format($total) ?> total posts</span>
  </div>

  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <a href="<?= BASE_URL ?>/admin/posts.php" class="btn btn-sm <?= !$nganya_filter?'btn-primary':'btn-ghost' ?>">All</a>
    <?php foreach ($nganyas as $n): ?>
    <a href="?nganya=<?= $n['id'] ?>" class="btn btn-sm <?= $nganya_filter==$n['id']?'btn-primary':'btn-ghost' ?>"><?= xss($n['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>Content</th><th>Author</th><th>Nganya</th><th>Type</th><th>Likes</th><th>Comments</th><th>Status</th><th>Posted</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($posts as $p): ?>
        <tr id="post-row-<?= $p['id'] ?>">
          <td style="max-width:200px;">
            <div style="font-size:0.82rem;"><?= xss(mb_substr($p['content'],0,80)) ?>...</div>
            <?php if ($p['media_type'] !== 'none' && $p['media_path']): ?>
            <span style="font-size:0.72rem;color:var(--neon-pink);"><?= $p['media_type'] === 'photo' ? '📷' : '🎬' ?> Media attached</span>
            <?php endif; ?>
          </td>
          <td style="font-size:0.82rem;">
            <div style="font-weight:600;"><?= xss($p['full_name']) ?></div>
            <div style="color:var(--text-muted);">@<?= xss($p['username']) ?></div>
          </td>
          <td style="font-size:0.82rem;"><?= xss($p['nganya_name'] ?? '—') ?></td>
          <td style="font-size:0.82rem;text-transform:capitalize;"><?= $p['post_type'] ?></td>
          <td>❤️ <?= $p['likes_count'] ?></td>
          <td>💬 <?= $p['comments_count'] ?></td>
          <td>
            <?php $sc = $p['is_approved'] ? 'var(--neon-green)' : 'orange'; ?>
            <span style="color:<?= $sc ?>;font-size:0.82rem;"><?= $p['is_approved'] ? 'Approved' : 'Pending' ?></span>
          </td>
          <td style="font-size:0.78rem;"><?= time_ago($p['created_at']) ?></td>
          <td>
            <button class="btn btn-danger btn-sm" data-admin-action="delete_post" data-id="<?= $p['id'] ?>" data-type="post">Delete</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?page=<?= $i ?><?= $nganya_filter ? '&nganya='.$nganya_filter : '' ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
