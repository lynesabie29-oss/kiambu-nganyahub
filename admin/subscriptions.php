<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Subscriptions - Admin';

$sub_mode = get_setting('subscription_mode', 'OFF');
$subs = db()->query("SELECT s.*, u.full_name, u.username, u.email FROM subscriptions s JOIN users u ON u.id = s.user_id ORDER BY s.created_at DESC LIMIT 50")->fetchAll();
$payment_history = db()->query("SELECT ph.*, u.full_name, u.username FROM payment_history ph JOIN users u ON u.id = ph.user_id ORDER BY ph.created_at DESC LIMIT 20")->fetchAll();

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">💳 Subscriptions</h1>
    <div style="display:flex;align-items:center;gap:0.75rem;">
      <span style="font-size:0.85rem;font-weight:700;color:<?= $sub_mode==='ON'?'var(--neon-green)':'#888' ?>;">Mode: <?= $sub_mode ?></span>
      <form method="POST" action="<?= BASE_URL ?>/admin/api.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle_subscription_mode">
        <button type="submit" class="btn btn-sm <?= $sub_mode==='ON'?'btn-danger':'btn-success' ?>">
          <?= $sub_mode==='ON'?'Turn OFF':'Turn ON' ?>
        </button>
      </form>
    </div>
  </div>

  <!-- Mode Info -->
  <div class="glass-card" style="padding:1.25rem;margin-bottom:1.5rem;border:1px solid <?= $sub_mode==='ON'?'rgba(0,255,136,0.3)':'rgba(255,255,255,0.1)' ?>;">
    <div style="display:flex;align-items:flex-start;gap:1rem;">
      <div style="font-size:2rem;"><?= $sub_mode==='ON'?'🟢':'⚫' ?></div>
      <div>
        <div style="font-weight:700;font-size:1rem;">Subscription Mode is <?= $sub_mode ?></div>
        <?php if ($sub_mode === 'ON'): ?>
        <div style="color:var(--text-secondary);font-size:0.85rem;margin-top:0.3rem;">Premium features are enabled. The system is ready for M-Pesa Daraja API integration. <strong>Payments are NOT enforced yet.</strong></div>
        <?php else: ?>
        <div style="color:var(--text-secondary);font-size:0.85rem;margin-top:0.3rem;">Website is completely free. All features are accessible to all users without any payment requirement.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- M-Pesa Integration Info -->
  <div class="glass-card" style="padding:1.25rem;margin-bottom:1.5rem;border:1px solid rgba(0,255,136,0.1);">
    <h3 style="margin-bottom:1rem;">📱 M-Pesa Integration (Future)</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;">
      <div style="padding:1rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);">
        <div style="font-weight:700;font-size:0.88rem;margin-bottom:0.3rem;">Daraja API</div>
        <div style="font-size:0.78rem;color:var(--text-muted);">STK Push integration ready. Configure Consumer Key & Secret in config.</div>
        <span style="font-size:0.72rem;color:orange;font-weight:700;">⏳ Pending Setup</span>
      </div>
      <div style="padding:1rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);">
        <div style="font-weight:700;font-size:0.88rem;margin-bottom:0.3rem;">Webhook Handler</div>
        <div style="font-size:0.78rem;color:var(--text-muted);">Payment confirmation webhook endpoint prepared at /api/mpesa-callback.php</div>
        <span style="font-size:0.72rem;color:orange;font-weight:700;">⏳ Pending Setup</span>
      </div>
      <div style="padding:1rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);">
        <div style="font-weight:700;font-size:0.88rem;margin-bottom:0.3rem;">Payment History</div>
        <div style="font-size:0.78rem;color:var(--text-muted);">All transactions will be logged in the payment_history table.</div>
        <span style="font-size:0.72rem;color:var(--neon-green);font-weight:700;">✓ Table Ready</span>
      </div>
    </div>
  </div>

  <!-- Active Subscriptions -->
  <div class="glass-card" style="padding:1.25rem;margin-bottom:1.5rem;">
    <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">Active Subscriptions (<?= count($subs) ?>)</div>
    <?php if (!empty($subs)): ?>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>User</th><th>Plan</th><th>Status</th><th>Expires</th><th>Amount</th><th>Started</th></tr></thead>
        <tbody>
          <?php foreach ($subs as $s): ?>
          <tr>
            <td>
              <div style="font-weight:600;font-size:0.85rem;"><?= xss($s['full_name']) ?></div>
              <div style="font-size:0.72rem;color:var(--text-muted);">@<?= xss($s['username']) ?></div>
            </td>
            <td style="font-size:0.82rem;text-transform:capitalize;"><?= xss($s['plan']) ?></td>
            <td>
              <?php $sc = ['active'=>'var(--neon-green)','expired'=>'#888','cancelled'=>'#fc8181'][$s['status']] ?? '#888'; ?>
              <span style="color:<?= $sc ?>;font-size:0.82rem;font-weight:600;"><?= ucfirst($s['status']) ?></span>
            </td>
            <td style="font-size:0.82rem;"><?= $s['expires_at'] ? format_date($s['expires_at']) : 'Never' ?></td>
            <td style="font-size:0.82rem;">KES <?= number_format($s['amount'], 2) ?></td>
            <td style="font-size:0.78rem;"><?= time_ago($s['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:2rem;color:var(--text-muted);">
      <div style="font-size:2rem;margin-bottom:0.5rem;">💳</div>
      <p>No subscriptions yet. Enable subscription mode and integrate M-Pesa to start accepting payments.</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Payment History -->
  <?php if (!empty($payment_history)): ?>
  <div class="glass-card" style="padding:1.25rem;">
    <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">Payment History</div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($payment_history as $ph): ?>
          <tr>
            <td style="font-size:0.82rem;"><?= xss($ph['full_name']) ?></td>
            <td style="font-size:0.82rem;">KES <?= number_format($ph['amount'], 2) ?></td>
            <td style="font-size:0.82rem;"><?= xss($ph['payment_method']) ?></td>
            <td style="font-size:0.78rem;color:var(--text-muted);"><?= xss($ph['transaction_ref'] ?? '—') ?></td>
            <td>
              <?php $sc = ['completed'=>'var(--neon-green)','pending'=>'orange','failed'=>'#fc8181'][$ph['status']] ?? '#888'; ?>
              <span style="color:<?= $sc ?>;font-size:0.82rem;"><?= ucfirst($ph['status']) ?></span>
            </td>
            <td style="font-size:0.78rem;"><?= time_ago($ph['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
