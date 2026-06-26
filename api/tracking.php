<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
header('Content-Type: application/json');

$action = sanitize_input($_GET['action'] ?? $_POST['action'] ?? '');

// ---- GET: single nganya tracking ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $nganya_id = (int)($_GET['nganya_id'] ?? 0);
    $stmt = db()->prepare("SELECT t.*, n.name AS nganya_name FROM tracking t JOIN nganyas n ON n.id = t.nganya_id WHERE t.nganya_id = ? AND t.is_active = 1 ORDER BY t.last_update DESC LIMIT 1");
    $stmt->execute([$nganya_id]);
    $track = $stmt->fetch();
    if ($track) {
        json_response(true, '', [
            'active'       => true,
            'lat'          => $track['latitude'],
            'lng'          => $track['longitude'],
            'speed'        => $track['speed'],
            'nganya_name'  => $track['nganya_name'],
            'last_update'  => time_ago($track['last_update']),
        ]);
    } else {
        json_response(true, '', ['active' => false]);
    }
}

// ---- GET: all active sessions ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'all') {
    $stmt = db()->query("SELECT t.*, n.name AS nganya_name, n.slug AS nganya_slug, u.full_name AS driver FROM tracking t JOIN nganyas n ON n.id = t.nganya_id JOIN drivers d ON d.id = t.driver_id JOIN users u ON u.id = d.user_id WHERE t.is_active = 1 ORDER BY t.last_update DESC");
    $sessions = $stmt->fetchAll();
    $result = array_map(fn($s) => [
        'nganya_id'   => $s['nganya_id'],
        'nganya_name' => $s['nganya_name'],
        'slug'        => $s['nganya_slug'],
        'lat'         => $s['latitude'],
        'lng'         => $s['longitude'],
        'driver'      => $s['driver'],
        'last_update' => time_ago($s['last_update']),
    ], $sessions);
    json_response(true, '', ['sessions' => $result]);
}

// ---- POST: start/stop/update (requires driver auth) ----
require_login();
csrf_check();

$user = current_user();
if (!$user || $user['role'] !== 'driver' || !$user['is_approved']) {
    json_response(false, 'Unauthorized.', [], 403);
}
if (!$user['can_track']) {
    json_response(false, 'Tracking permission not enabled. Contact admin.', [], 403);
}
if (!$user['nganya_id']) {
    json_response(false, 'Not assigned to a nganya.', [], 400);
}

$driver_id = (int) $user['driver_id'];
$nganya_id = (int) $user['nganya_id'];

if ($action === 'start') {
    // Stop any existing session first
    db()->prepare("UPDATE tracking SET is_active = 0, ended_at = NOW() WHERE driver_id = ? AND is_active = 1")->execute([$driver_id]);
    $session_id = bin2hex(random_bytes(16));
    $stmt = db()->prepare("INSERT INTO tracking (driver_id, nganya_id, latitude, longitude, is_active, session_id) VALUES (?,?,?,?,1,?)");
    $stmt->execute([$driver_id, $nganya_id, -1.2921, 36.8219, $session_id]);
    // Notify followers
    notify_nganya_followers($nganya_id, 'tracking_started', xss($user['full_name']) . ' started tracking', 'Live tracking has started for this nganya.', BASE_URL . '/pages/nganya.php?slug=' . urlencode($user['nganya_id']));
    log_activity($user['id'], 'tracking_start', 'Started tracking for nganya ' . $nganya_id);
    json_response(true, 'Tracking started.', ['session_id' => $session_id]);
}

if ($action === 'update') {
    $lat = (float)($_POST['lat'] ?? 0);
    $lng = (float)($_POST['lng'] ?? 0);
    $speed = (float)($_POST['speed'] ?? 0);
    $heading = (float)($_POST['heading'] ?? 0);
    $accuracy = (float)($_POST['accuracy'] ?? 0);
    if (!$lat || !$lng) json_response(false, 'Invalid coordinates.', [], 400);
    $stmt = db()->prepare("UPDATE tracking SET latitude = ?, longitude = ?, speed = ?, heading = ?, accuracy = ?, last_update = NOW() WHERE driver_id = ? AND is_active = 1");
    $stmt->execute([$lat, $lng, $speed, $heading, $accuracy, $driver_id]);
    json_response(true, 'Position updated.');
}

if ($action === 'stop') {
    db()->prepare("UPDATE tracking SET is_active = 0, ended_at = NOW() WHERE driver_id = ? AND is_active = 1")->execute([$driver_id]);
    notify_nganya_followers($nganya_id, 'tracking_stopped', 'Tracking stopped', 'Live tracking has ended.', BASE_URL . '/pages/nganya.php?slug=' . urlencode($user['nganya_id']));
    log_activity($user['id'], 'tracking_stop', 'Stopped tracking for nganya ' . $nganya_id);
    json_response(true, 'Tracking stopped.');
}

json_response(false, 'Invalid action.', [], 400);
