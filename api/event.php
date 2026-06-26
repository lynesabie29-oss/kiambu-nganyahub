<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_login();
csrf_check();

$user = current_user();
if (!is_admin() && !is_approved_driver()) {
    redirect(BASE_URL . '/pages/events.php?error=permission');
}

$title      = sanitize_input($_POST['title'] ?? '');
$event_date = sanitize_input($_POST['event_date'] ?? '');
$event_time = sanitize_input($_POST['event_time'] ?? '');
$location   = sanitize_input($_POST['location'] ?? '');
$description= sanitize_input($_POST['description'] ?? '');
$nganya_id  = (int)($_POST['nganya_id'] ?? 0);

if (!$title || !$event_date) redirect(BASE_URL . '/pages/events.php?error=missing');
if (strtotime($event_date) < strtotime('today')) redirect(BASE_URL . '/pages/events.php?error=date');

$poster = null;
if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
    $up = secure_upload($_FILES['poster'], 'event');
    if ($up['success']) $poster = $up['path'];
}

$stmt = db()->prepare("INSERT INTO events (nganya_id, created_by, title, description, poster, event_date, event_time, location) VALUES (?,?,?,?,?,?,?,?)");
$stmt->execute([$nganya_id ?: null, $user['id'], $title, $description ?: null, $poster, $event_date, $event_time ?: null, $location ?: null]);
$event_id = (int) db()->lastInsertId();

if ($nganya_id) {
    $ng = db()->prepare("SELECT name, slug FROM nganyas WHERE id = ? LIMIT 1");
    $ng->execute([$nganya_id]);
    $ng = $ng->fetch();
    if ($ng) {
        notify_nganya_followers($nganya_id, 'new_event', 'New Event: ' . $title, 'A new event has been announced for ' . $ng['name'] . '.', BASE_URL . '/pages/events.php');
    }
}

log_activity($user['id'], 'create_event', "Created event $event_id: $title");
redirect(BASE_URL . '/pages/events.php?success=1');
