<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$page_title = 'Events - NganyaHub Kenya';
$nganya_filter = (int)($_GET['nganya'] ?? 0);

$where = "e.is_published = 1";
$params = [];
if ($nganya_filter) { $where .= " AND e.nganya_id = ?"; $params[] = $nganya_filter; }

$stmt = db()->prepare("SELECT e.*, n.name AS nganya_name, n.slug AS nganya_slug, u.full_name AS creator FROM events e LEFT JOIN nganyas n ON n.id = e.nganya_id JOIN users u ON u.id = e.created_by WHERE $where ORDER BY e.event_date ASC");
$stmt->execute($params);
$events = $stmt->fetchAll();

$nganyas = db()->query("SELECT id, name FROM nganyas WHERE is_active = 1 ORDER BY name")->fetchAll();

// User RSVPs
$user_rsvps = [];
if (is_logged_in()) {
    $rs = db()->prepare("SELECT event_id FROM rsvps WHERE user_id = ?");
    $rs->execute([$_SESSION['user_id']]);
    $user_rsvps = array_column($rs->fetchAll(), 'event_id');
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <h2 class="section-title">🎉 <span class="neon-text">Events</span></h2>
    <?php if (is_logged_in() && (is_admin() || is_approved_driver())): ?>
    <button class="btn btn-primary neon-btn" onclick="openModal('createEventModal')">+ Create Event</button>
    <?php endif; ?>
  </div>

  <!-- Filter -->
  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <a href="<?= BASE_URL ?>/pages/events.php" class="btn btn-sm <?= !$nganya_filter ? 'btn-primary' : 'btn-ghost' ?>">All</a>
    <?php foreach ($nganyas as $n): ?>
    <a href="?nganya=<?= $n['id'] ?>" class="btn btn-sm <?= $nganya_filter == $n['id'] ? 'btn-primary' : 'btn-ghost' ?>"><?= xss($n['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!empty($events)): ?>
  <div class="events-grid">
    <?php foreach ($events as $ev):
      $rsvped = in_array($ev['id'], $user_rsvps);
      $is_past = strtotime($ev['event_date']) < time();
    ?>
    <div class="event-card <?= $is_past ? 'opacity-60' : '' ?>">
      <div class="event-card-img">
        <?php if ($ev['poster']): ?>
        <img src="<?= BASE_URL ?>/uploads/events/<?= xss($ev['poster']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>🎉<?php endif; ?>
        <?php if ($is_past): ?>
        <div style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,0.7);padding:0.2rem 0.6rem;border-radius:50px;font-size:0.72rem;color:#888;">Past Event</div>
        <?php endif; ?>
      </div>
      <div class="event-card-body">
        <div class="event-date-badge">
          <span><?= date('d', strtotime($ev['event_date'])) ?></span>
          <span><?= date('M Y', strtotime($ev['event_date'])) ?></span>
        </div>
        <div class="event-title"><?= xss($ev['title']) ?></div>
        <?php if ($ev['nganya_name']): ?>
        <a href="<?= BASE_URL ?>/pages/nganya.php?slug=<?= xss($ev['nganya_slug']) ?>" class="post-nganya-tag" style="margin-top:0.3rem;display:inline-flex;"><?= xss($ev['nganya_name']) ?></a>
        <?php endif; ?>
        <div class="event-location mt-1">📍 <?= xss($ev['location'] ?? 'TBA') ?></div>
        <?php if ($ev['event_time']): ?>
        <div style="font-size:0.8rem;color:var(--text-muted);margin-top:0.2rem;">🕐 <?= date('g:i A', strtotime($ev['event_time'])) ?></div>
        <?php endif; ?>
        <?php if ($ev['description']): ?>
        <p style="font-size:0.82rem;color:var(--text-secondary);margin-top:0.5rem;line-height:1.6;"><?= xss(mb_substr($ev['description'], 0, 120)) ?>...</p>
        <?php endif; ?>
      </div>
      <div class="event-footer">
        <span style="font-size:0.8rem;color:var(--text-muted);">👥 <span class="rsvp-count" data-event="<?= $ev['id'] ?>"><?= $ev['rsvp_count'] ?></span> going</span>
        <?php if (!$is_past): ?>
        <button class="btn btn-sm rsvp-btn <?= $rsvped ? 'btn-success' : 'btn-primary' ?>" data-event="<?= $ev['id'] ?>">
          <?= $rsvped ? '✓ Going' : 'RSVP' ?>
        </button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div style="text-align:center;padding:4rem;color:var(--text-muted);">
    <div style="font-size:4rem;margin-bottom:1rem;">🎉</div>
    <h3>No events yet</h3>
    <p>Check back soon for upcoming nganya events!</p>
  </div>
  <?php endif; ?>
</div>

<!-- Create Event Modal -->
<?php if (is_logged_in() && (is_admin() || is_approved_driver())): ?>
<div class="modal-overlay" id="createEventModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">🎉 Create Event</span>
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" action="<?= BASE_URL ?>/api/event.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Event Title</label>
          <input type="text" name="title" class="form-control" required placeholder="Event name">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Date</label>
            <input type="date" name="event_date" class="form-control" required min="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label>Time</label>
            <input type="time" name="event_time" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label>Location</label>
          <input type="text" name="location" class="form-control" placeholder="Venue / Location">
        </div>
        <div class="form-group">
          <label>Nganya</label>
          <select name="nganya_id" class="form-control">
            <option value="">General Event</option>
            <?php foreach ($nganyas as $n): ?>
            <option value="<?= $n['id'] ?>"><?= xss($n['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" class="form-control" rows="4" placeholder="Event details..."></textarea>
        </div>
        <div class="form-group">
          <label>Event Poster</label>
          <input type="file" name="poster" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary btn-full neon-btn">Create Event</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
