<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Drivers - Admin';

$drivers = db()->query("SELECT u.*, d.vehicle_reg, d.position, d.is_approved, d.can_track, d.can_post_news, d.can_create_events, n.name AS nganya_name, n.id AS nganya_id_val FROM users u JOIN drivers d ON d.user_id = u.id LEFT JOIN nganyas n ON n.id = d.nganya_id ORDER BY u.created_at DESC")->fetchAll();
$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">🚌 Driver Management</h1>
    <span style="color:var(--text-muted);font-size:0.85rem;"><?= count($drivers) ?> drivers</span>
  </div>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>Driver</th><th>Nganya</th><th>Vehicle</th><th>Position</th><th>Status</th><th>Approved</th><th>Permissions</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($drivers as $d): ?>
        <tr id="driver-row-<?= $d['id'] ?>">
          <td>
            <div style="display:flex;align-items:center;gap:0.5rem;">
              <img src="<?= $d['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($d['avatar']) : BASE_URL . '/assets/images/default-avatar.svg' ?>" class="avatar avatar-sm rounded-full" alt="">
              <div>
                <div style="font-weight:600;font-size:0.85rem;"><?= xss($d['full_name']) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted);">@<?= xss($d['username']) ?></div>
              </div>
            </div>
          </td>
          <td style="font-size:0.82rem;"><?= xss($d['nganya_name'] ?? '—') ?></td>
          <td style="font-size:0.82rem;"><?= xss($d['vehicle_reg']) ?></td>
          <td style="font-size:0.82rem;text-transform:capitalize;"><?= $d['position'] ?></td>
          <td>
            <?php $sc = ['active'=>'var(--neon-green)','pending'=>'orange','banned'=>'#fc8181'][$d['account_status']] ?? '#888'; ?>
            <span style="color:<?= $sc ?>;font-size:0.82rem;font-weight:600;"><?= ucfirst($d['account_status']) ?></span>
          </td>
          <td><?= $d['is_approved'] ? '<span style="color:var(--neon-green);">✓</span>' : '<span style="color:orange;">Pending</span>' ?></td>
          <td>
            <div style="font-size:0.72rem;display:flex;flex-direction:column;gap:0.15rem;">
              <span style="color:<?= $d['can_track']?'var(--neon-green)':'#555' ?>;"><?= $d['can_track']?'✓':'✗' ?> Track</span>
              <span style="color:<?= $d['can_post_news']?'var(--neon-green)':'#555' ?>;"><?= $d['can_post_news']?'✓':'✗' ?> News</span>
              <span style="color:<?= $d['can_create_events']?'var(--neon-green)':'#555' ?>;"><?= $d['can_create_events']?'✓':'✗' ?> Events</span>
            </div>
          </td>
          <td>
            <div style="display:flex;gap:0.3rem;flex-wrap:wrap;">
              <?php if (!$d['is_approved']): ?>
              <button class="btn btn-success btn-sm" data-admin-action="approve_driver" data-id="<?= $d['id'] ?>" data-type="driver">Approve</button>
              <?php endif; ?>
              <button class="btn btn-ghost btn-sm" onclick="openAssignModal(<?= $d['id'] ?>, '<?= xss($d['full_name']) ?>', <?= $d['nganya_id_val'] ?? 0 ?>)">Assign</button>
              <?php if ($d['account_status'] !== 'banned'): ?>
              <button class="btn btn-danger btn-sm" data-admin-action="ban_user" data-id="<?= $d['id'] ?>" data-type="user">Ban</button>
              <?php else: ?>
              <button class="btn btn-ghost btn-sm" data-admin-action="unban_user" data-id="<?= $d['id'] ?>" data-type="user">Unban</button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Assign Modal -->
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
          <select name="nganya_id" class="form-control" id="assignNganyaSelect">
            <option value="">-- Remove Assignment --</option>
            <?php foreach ($nganyas as $n): ?>
            <option value="<?= $n['id'] ?>"><?= xss($n['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Save Assignment</button>
      </form>
    </div>
  </div>
</div>

<script>
function openAssignModal(userId, name, currentNganya) {
  document.getElementById('assignUserId').value = userId;
  document.getElementById('assignModalTitle').textContent = 'Assign Nganya to ' + name;
  const sel = document.getElementById('assignNganyaSelect');
  if (currentNganya) sel.value = currentNganya;
  openModal('assignModal');
}
document.getElementById('assignForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('_csrf_token', CSRF_TOKEN);
  const res = await fetch('<?= BASE_URL ?>/admin/api.php', {method:'POST',body:fd});
  const data = await res.json();
  if (data.success) { ToastManager.show('Driver assigned!', 'success'); closeModal('assignModal'); setTimeout(()=>location.reload(),1000); }
  else ToastManager.show(data.message, 'error');
});
</script>

<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
