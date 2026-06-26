<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');
if (!is_logged_in()) json_response(false, 'login');
csrf_check();

$user_id  = (int) $_SESSION['user_id'];
$event_id = (int)($_POST['event_id'] ?? 0);
if (!$event_id) json_response(false, 'Invalid event.', [], 400);

$stmt = db()->prepare("SELECT id FROM rsvps WHERE event_id = ? AND user_id = ?");
$stmt->execute([$event_id, $user_id]);
$existing = $stmt->fetch();

if ($existing) {
    db()->prepare("DELETE FROM rsvps WHERE id = ?")->execute([$existing['id']]);
    db()->prepare("UPDATE events SET rsvp_count = GREATEST(rsvp_count - 1, 0) WHERE id = ?")->execute([$event_id]);
    $rsvped = false;
} else {
    db()->prepare("INSERT INTO rsvps (event_id, user_id) VALUES (?,?)")->execute([$event_id, $user_id]);
    db()->prepare("UPDATE events SET rsvp_count = rsvp_count + 1 WHERE id = ?")->execute([$event_id]);
    $rsvped = true;
}

$count_stmt = db()->prepare("SELECT rsvp_count FROM events WHERE id = ?");
$count_stmt->execute([$event_id]);
$count = (int) $count_stmt->fetchColumn();

json_response(true, '', ['rsvped' => $rsvped, 'count' => $count]);
