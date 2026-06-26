<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$page_title = 'Live Tracking - NganyaHub Kenya';

$active_sessions = db()->query("SELECT t.*, n.name AS nganya_name, n.slug AS nganya_slug, u.full_name FROM tracking t JOIN nganyas n ON n.id = t.nganya_id JOIN drivers d ON d.id = t.driver_id JOIN users u ON u.id = d.user_id WHERE t.is_active = 1 ORDER BY t.last_update DESC")->fetchAll();

$nganyas = db()->query("SELECT n.*, (SELECT COUNT(*) FROM tracking tr WHERE tr.nganya_id = n.id AND tr.is_active = 1) AS is_live FROM nganyas n WHERE n. is_active = 1 ORDER BY n. name")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <h2 class="section-title">📍 <span class="neon-text">Live Tracking</span></h2>
    <div style="display:flex;align-items:center;gap:0.5rem;">
      <span style="width:8px;height:8px;border-radius:50%;background:var(--neon-green);animation:pulse 1.5s infinite;"></span>
      <span style="font-size:0.85rem;color:var(--neon-green);font-weight:700;"><?= count($active_sessions) ?> Active</span>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;align-items:start;" class="tracking-layout">
    <!-- Map -->
    <div>
      <div id="mainTrackingMap" style="height:500px;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--border-glass);"></div>
      <div style="margin-top:0.75rem;font-size:0.78rem;color:var(--text-muted);text-align:center;">Map auto-refreshes every 10 seconds. Click a marker for details.</div>
    </div>

    <!-- Sidebar: Nganya Status List -->
    <div>
      <div class="glass-card" style="padding:1.25rem;margin-bottom:1rem;">
        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">Nganya Status</div>
        <?php foreach ($nganyas as $ng): ?>
        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 0;border-bottom:1px solid var(--border-glass);">
          <div style="width:10px;height:10px;border-radius:50%;background:<?= $ng['is_live'] ? 'var(--neon-green)' : '#555' ?>;<?= $ng['is_live'] ? 'animation:pulse 1.5s infinite;box-shadow:0 0 6px var(--neon-green)' : '' ?>;flex-shrink:0;"></div>
          <div style="flex:1;">
            <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>" style="font-weight:700;font-size:0.88rem;color:var(--text-primary);"><?= xss($ng['name']) ?></a>
            <div style="font-size:0.72rem;color:var(--text-muted);"><?= $ng['is_live'] ? '🟢 LIVE NOW' : '⚫ Not tracking' ?></div>
          </div>
          <?php if ($ng['is_live']): ?>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ng['slug']) ?>#tracking" class="btn btn-sm btn-primary" style="font-size:0.72rem;padding:0.2rem 0.6rem;">View</a>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Active Sessions -->
      <?php if (!empty($active_sessions)): ?>
      <div class="glass-card" style="padding:1.25rem;">
        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:1rem;">Active Sessions</div>
        <?php foreach ($active_sessions as $s): ?>
        <div style="padding:0.75rem 0;border-bottom:1px solid var(--border-glass);">
          <div style="font-weight:700;font-size:0.88rem;"><?= xss($s['nganya_name']) ?></div>
          <div style="font-size:0.75rem;color:var(--text-muted);">Driver: <?= xss($s['full_name']) ?></div>
          <div style="font-size:0.72rem;color:var(--neon-green);margin-top:0.2rem;">Updated <?= time_ago($s['last_update']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
let mainMap = null;
const markers = {};

function initMainMap() {
  mainMap = L.map('mainTrackingMap').setView([-1.1741, 36.9352], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors', maxZoom: 19
  }).addTo(mainMap);

  const nganyaColors = { 'b613': '#ff2d78', 'delirium': '#b400ff', 'dethrone': '#00d4ff' };

  async function refreshAll() {
    try {
      const res = await fetch('<?= BASE_URL ?>/api/tracking.php?action=all');
      const data = await res.json();
      data.sessions?.forEach(s => {
        const color = nganyaColors[s.slug] || '#ff2d78';
        const icon = L.divIcon({
          html: `<div style="background:${color};width:36px;height:36px;border-radius:50%;border:3px solid white;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 0 15px ${color}88;cursor:pointer;">🚌</div>`,
          iconSize: [36,36], iconAnchor: [18,18], className: ''
        });
        if (markers[s.nganya_id]) {
          markers[s.nganya_id].setLatLng([s.lat, s.lng]);
        } else {
          markers[s.nganya_id] = L.marker([s.lat, s.lng], {icon}).addTo(mainMap);
          markers[s.nganya_id].bindPopup(`<strong style="color:${color}">${s.nganya_name}</strong><br>Driver: ${s.driver}<br><small>Updated: ${s.last_update}</small><br><a href="<?= BASE_URL ?>/pages/nganya.php?slug=${s.slug}#tracking" style="color:${color}">View Details →</a>`);
        }
      });
    } catch(e) {}
  }

  refreshAll();
  setInterval(refreshAll, 10000);
}

document.addEventListener('DOMContentLoaded', initMainMap);
if (window.innerWidth < 900) document.querySelector('.tracking-layout').style.gridTemplateColumns = '1fr';
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
