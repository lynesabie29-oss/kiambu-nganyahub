<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('admin');
$page_title = 'Settings - Admin';

$settings = [];
$rows = db()->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

$sub_mode = $settings['subscription_mode'] ?? 'OFF';

include dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-main">
  <div class="admin-header">
    <h1 class="admin-title">⚙️ Site Settings</h1>
  </div>

  <?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success">Settings saved successfully.</div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="settings-grid">

    <!-- Subscription Mode -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">💳 Subscription Mode</h3>
      <div style="margin-bottom:1.5rem;">
        <div style="display:flex;align-items:center;gap:1rem;padding:1rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);border:1px solid var(--border-glass);">
          <div style="flex:1;">
            <div style="font-weight:700;">Subscription Mode: <span style="color:<?= $sub_mode==='ON'?'var(--neon-green)':'#888' ?>;"><?= $sub_mode ?></span></div>
            <div style="font-size:0.82rem;color:var(--text-muted);margin-top:0.3rem;">
              <?php if ($sub_mode === 'ON'): ?>
              Premium features are enabled. Future M-Pesa integration ready.
              <?php else: ?>
              Website is free. All features accessible without payment.
              <?php endif; ?>
            </div>
          </div>
          <form method="POST" action="<?= BASE_URL ?>/admin/api.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_subscription_mode">
            <button type="submit" class="btn <?= $sub_mode==='ON'?'btn-danger':'btn-success' ?> neon-btn">
              <?= $sub_mode==='ON'?'Turn OFF':'Turn ON' ?>
            </button>
          </form>
        </div>
      </div>

      <div class="glass-card-sm" style="padding:1rem;border:1px solid rgba(255,165,0,0.2);">
        <div style="font-size:0.8rem;font-weight:700;color:orange;margin-bottom:0.5rem;">⚠️ M-Pesa Integration (Future)</div>
        <div style="font-size:0.8rem;color:var(--text-muted);line-height:1.6;">
          When Subscription Mode is ON, the system is ready for M-Pesa Daraja API integration. 
          Payment enforcement is NOT active yet — this is a preparation phase only.
          Enable subscription mode to test the subscription UI without charging users.
        </div>
      </div>
    </div>

    <!-- Site Settings -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">🌐 Site Settings</h3>
      <form id="siteSettingsForm">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Site Name</label>
          <input type="text" class="form-control" id="setting_site_name" value="<?= xss($settings['site_name'] ?? 'NganyaHub Kenya') ?>">
        </div>
        <div class="form-group">
          <label>Site Tagline</label>
          <input type="text" class="form-control" id="setting_site_tagline" value="<?= xss($settings['site_tagline'] ?? 'Kenya\'s #1 Matatu Fan Platform') ?>">
        </div>
        <div class="form-group">
          <label>Contact Email</label>
          <input type="email" class="form-control" id="setting_contact_email" value="<?= xss($settings['contact_email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Posts Per Page</label>
          <input type="number" class="form-control" id="setting_posts_per_page" value="<?= xss($settings['posts_per_page'] ?? '10') ?>" min="5" max="50">
        </div>
        <button type="submit" class="btn btn-primary neon-btn">Save Settings</button>
      </form>
    </div>

    <!-- Subscription Plans (Future) -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">📋 Subscription Plans (Future)</h3>
      <div style="opacity:0.6;">
        <div style="padding:1rem;background:rgba(255,255,255,0.04);border-radius:var(--radius-md);margin-bottom:0.75rem;border:1px solid var(--border-glass);">
          <div style="font-weight:700;">Free Plan</div>
          <div style="font-size:0.82rem;color:var(--text-muted);">Basic access — always available when subscription mode is OFF</div>
        </div>
        <div style="padding:1rem;background:rgba(255,45,120,0.05);border-radius:var(--radius-md);margin-bottom:0.75rem;border:1px solid rgba(255,45,120,0.2);">
          <div style="font-weight:700;color:var(--neon-pink);">Premium Plan <span style="font-size:0.75rem;color:var(--text-muted);">(Future)</span></div>
          <div style="font-size:0.82rem;color:var(--text-muted);">M-Pesa integration, premium features, priority notifications</div>
          <div style="font-size:0.82rem;color:var(--neon-pink);margin-top:0.3rem;">KES 299/month</div>
        </div>
      </div>
      <div style="font-size:0.78rem;color:var(--text-muted);font-style:italic;">Payment enforcement is not active. This section is for future M-Pesa integration setup.</div>
    </div>

    <!-- Security Settings -->
    <div class="glass-card" style="padding:1.5rem;">
      <h3 style="margin-bottom:1rem;">🔒 Security</h3>
      <div style="display:flex;flex-direction:column;gap:0.75rem;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">Password Hashing</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">bcrypt (cost 12)</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">CSRF Protection</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">Token-based on all forms</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">SQL Injection Protection</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">PDO Prepared Statements</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">XSS Protection</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">htmlspecialchars on all output</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">Secure File Uploads</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">MIME validation, size limits</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem;background:rgba(0,255,136,0.05);border-radius:var(--radius-sm);border:1px solid rgba(0,255,136,0.2);">
          <div>
            <div style="font-weight:600;font-size:0.88rem;">Role-Based Access Control</div>
            <div style="font-size:0.75rem;color:var(--text-muted);">admin / driver / fan</div>
          </div>
          <span style="color:var(--neon-green);font-weight:700;">✓ Active</span>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
document.getElementById('siteSettingsForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const keys = ['site_name','site_tagline','contact_email','posts_per_page'];
  let allOk = true;
  for (const key of keys) {
    const val = document.getElementById('setting_' + key)?.value;
    if (val === undefined) continue;
    const fd = new FormData();
    fd.append('action', 'update_setting');
    fd.append('key', key);
    fd.append('value', val);
    fd.append('_csrf_token', CSRF_TOKEN);
    const res = await fetch('<?= BASE_URL ?>/admin/api.php', {method:'POST',body:fd});
    const data = await res.json();
    if (!data.success) { allOk = false; ToastManager.show('Error saving ' + key, 'error'); }
  }
  if (allOk) ToastManager.show('Settings saved!', 'success');
});
if (window.innerWidth < 768) document.querySelector('.settings-grid').style.gridTemplateColumns = '1fr';
</script>

<?php include dirname(__DIR__) . '/includes/admin-footer.php'; ?>
