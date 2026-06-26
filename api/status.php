<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
header('Content-Type: application/json');
require_login();
csrf_check();

$user = current_user();
$nganya_id = (int)($_POST['nganya_id'] ?? 0);
$status    = sanitize_input($_POST['status'] ?? '');
$note      = sanitize_input($_POST['status_note'] ?? '');

$valid_statuses = ['active','at_garage','not_operating','mechanical_issue','route_changed','sampling_event','parked_at_stage','offline'];
if (!in_array($status, $valid_statuses)) json_response(false, 'Invalid status.', [], 400);
if (!driver_owns_nganya($nganya_id)) json_response(false, 'Permission denied.', [], 403);

$stmt = db()->prepare("UPDATE nganyas SET status = ?, status_note = ?, status_updated_at = NOW() WHERE id = ?");
$stmt->execute([$status, $note ?: null, $nganya_id]);

$ng = db()->prepare("SELECT name, slug FROM nganyas WHERE id = ? LIMIT 1");
$ng->execute([$nganya_id]);
$ng = $ng->fetch();

$labels = ['active'=>'Active','at_garage'=>'At Garage','not_operating'=>'Not Operating','mechanical_issue'=>'Mechanical Issue','route_changed'=>'Route Changed','sampling_event'=>'Sampling Event','parked_at_stage'=>'Parked at Stage','offline'=>'Offline'];
$label = $labels[$status] ?? $status;

$msg = xss($ng['name']) . ' is now: ' . $label . ($note ? ' — ' . $note : '');
notify_nganya_followers($nganya_id, 'status_update', 'Status Update: ' . xss($ng['name']), $msg, BASE_URL . '/pages/nganya.php?slug=' . $ng['slug']);
log_activity($user['id'], 'status_update', "Updated status of nganya $nganya_id to $status");

json_response(true, 'Status updated.', ['status_label' => $label]);
