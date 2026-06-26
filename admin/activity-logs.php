<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Activity Logs - Admin';

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 30;
$offset = ($page - 1) * $per_page;

$total = (int) db()->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
$total_pages = ceil($total / $per_page);

$logs = db()->prepare("SELECT al.*, u.username, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT ? OFFSET ?");
$logs->execute([$per_page, $offset]);
$logs = $logs->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">📋 Activity Logs</h1>
    <span style="color:var(--text-muted);font-size:0.85rem;"><?= number_format($total) ?> total entries</span>
  </div>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>User</th><th>Action</th><th>Description</th><th>IP Address</th><th>Time</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
          <td style="font-size:0.82rem;">
            <div style="font-weight:600;"><?= xss($log['full_name'] ?? 'System') ?></div>
            <div style="color:var(--text-muted);">@<?= xss($log['username'] ?? 'system') ?></div>
          </td>
          <td><span style="font-size:0.82rem;font-weight:600;color:var(--neon-pink);"><?= xss($log['action']) ?></span></td>
          <td style="font-size:0.82rem;max-width:300px;"><?= xss(mb_substr($log['description'], 0, 100)) ?></td>
          <td style="font-size:0.78rem;color:var(--text-muted);"><?= xss($log['ip_address'] ?? '—') ?></td>
          <td style="font-size:0.78rem;"><?= time_ago($log['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?page=<?= $i ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
