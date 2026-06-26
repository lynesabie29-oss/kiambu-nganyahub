<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Users - Admin';

$search = sanitize_input($_GET['search'] ?? '');
$role_filter = sanitize_input($_GET['role'] ?? '');
$status_filter = sanitize_input($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }
if ($role_filter) { $where .= " AND role = ?"; $params[] = $role_filter; }
if ($status_filter) { $where .= " AND account_status = ?"; $params[] = $status_filter; }

$total_stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE $where");
$total_stmt->execute($params);
$total = (int) $total_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

$stmt = db()->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$per_page, $offset]));
$users = $stmt->fetchAll();

$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">👤 User Management</h1>
    <span style="color:var(--text-muted);font-size:0.85rem;"><?= number_format($total) ?> total users</span>
  </div>

  <!-- Search & Filters -->
  <form method="GET" style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <input type="text" name="search" class="form-control" style="max-width:250px;" placeholder="Search name, email, username..." value="<?= xss($search) ?>">
    <select name="role" class="form-control" style="max-width:150px;">
      <option value="">All Roles</option>
      <option value="fan" <?= $role_filter==='fan'?'selected':'' ?>>Fan</option>
      <option value="driver" <?= $role_filter==='driver'?'selected':'' ?>>Driver</option>
      <option value="admin" <?= $role_filter==='admin'?'selected':'' ?>>Admin</option>
    </select>
    <select name="status" class="form-control" style="max-width:150px;">
      <option value="">All Status</option>
      <option value="active" <?= $status_filter==='active'?'selected':'' ?>>Active</option>
      <option value="pending" <?= $status_filter==='pending'?'selected':'' ?>>Pending</option>
      <option value="banned" <?= $status_filter==='banned'?'selected':'' ?>>Banned</option>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>
    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-ghost">Reset</a>
  </form>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Last Seen</th><th>Online</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:0.5rem;">
              <img src="<?= $u['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($u['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
              <div>
                <div style="font-weight:600;font-size:0.85rem;"><?= xss($u['full_name']) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted);">@<?= xss($u['username']) ?></div>
              </div>
            </div>
          </td>
          <td style="font-size:0.82rem;"><?= xss($u['email']) ?></td>
          <td><span style="text-transform:capitalize;font-size:0.82rem;"><?= $u['role'] ?></span></td>
          <td>
            <?php $sc = ['active'=>'var(--neon-green)','pending'=>'orange','banned'=>'#fc8181','suspended'=>'#888'][$u['account_status']] ?? '#888'; ?>
            <span style="color:<?= $sc ?>;font-size:0.82rem;font-weight:600;"><?= ucfirst($u['account_status']) ?></span>
          </td>
          <td style="font-size:0.78rem;"><?= format_date($u['created_at']) ?></td>
          <td style="font-size:0.78rem;"><?= $u['last_seen'] ? time_ago($u['last_seen']) : 'Never' ?></td>
          <td><?= $u['is_online'] ? '<span style="color:var(--neon-green);">●</span>' : '<span style="color:#555;">●</span>' ?></td>
          <td>
            <div style="display:flex;gap:0.3rem;flex-wrap:wrap;">
              <?php if ($u['role'] === 'driver' && $u['account_status'] === 'pending'): ?>
              <button class="btn btn-success btn-sm" data-admin-action="approve_driver" data-id="<?= $u['id'] ?>" data-type="driver">Approve</button>
              <?php endif; ?>
              <?php if ($u['account_status'] !== 'banned' && $u['id'] != $_SESSION['user_id']): ?>
              <button class="btn btn-danger btn-sm" data-admin-action="ban_user" data-id="<?= $u['id'] ?>" data-type="user">Ban</button>
              <?php elseif ($u['account_status'] === 'banned'): ?>
              <button class="btn btn-ghost btn-sm" data-admin-action="unban_user" data-id="<?= $u['id'] ?>" data-type="user">Unban</button>
              <?php endif; ?>
              <?php if ($u['role'] === 'driver'): ?>
              <button class="btn btn-ghost btn-sm" onclick="openAssignModal(<?= $u['id'] ?>, '<?= xss($u['full_name']) ?>')">Assign</button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= $role_filter ?>&status=<?= $status_filter ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Assign Nganya Modal -->
<div class="modal-overlay" id="assignModal">
  <div class="modal">
    <div class="modal-header"><span class="modal-title" id="assignModalTitle">Assign Nganya</span><button class="modal-close">✕</button></div>
    <div class="modal-body">
      <form id="assignForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="assign_driver">
        <input type="hidden" name="id" id="assignUserId">
        <div class="form-group">
          <label>Select Nganya</label>
          <select name="nganya_id" class="form-control">
            <option value="">-- Remove Assignment --</option>
            <?php foreach ($nganyas as $n): ?>
            <option value="<?= $n['id'] ?>"><?= xss($n['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Assign</button>
      </form>
    </div>
  </div>
</div>

<script>
function openAssignModal(userId, name) {
  document.getElementById('assignUserId').value = userId;
  document.getElementById('assignModalTitle').textContent = 'Assign Nganya to ' + name;
  openModal('assignModal');
}
document.getElementById('assignForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('_csrf_token', CSRF_TOKEN);
  const res = await fetch('<?= BASE_URL ?>/admin/api.php', {method:'POST',body:fd});
  const data = await res.json();
  if (data.success) { ToastManager.show('Driver assigned!', 'success'); closeModal('assignModal'); }
  else ToastManager.show(data.message, 'error');
});
</script>

<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
