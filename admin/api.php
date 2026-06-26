<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
header('Content-Type: application/json');
require_role('admin');
csrf_check();

$action = sanitize_input($_POST['action'] ?? '');
$id     = (int)($_POST['id'] ?? 0);
$type   = sanitize_input($_POST['type'] ?? '');

// ---- Toggle Subscription Mode ----
if ($action === 'toggle_subscription_mode') {
    $current = get_setting('subscription_mode', 'OFF');
    $new_val = $current === 'ON' ? 'OFF' : 'ON';
    db()->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'subscription_mode'")->execute([$new_val]);
    log_activity($_SESSION['user_id'], 'toggle_subscription_mode', "Set subscription mode to $new_val");
    redirect(BASE_URL . '/admin/');
}

// ---- Approve Driver ----
if ($action === 'approve_driver' && $id) {
    db()->prepare("UPDATE users SET account_status = 'active' WHERE id = ? AND role = 'driver'")->execute([$id]);
    db()->prepare("UPDATE drivers SET is_approved = 1, can_track = 1, can_post_news = 1, can_create_events = 1, approved_by = ?, approved_at = NOW() WHERE user_id = ?")->execute([$_SESSION['user_id'], $id]);
    notify_user($id, 'system', 'Account Approved', 'Your driver account has been approved! You can now login and start tracking.', BASE_URL . '/driver/dashboard.php');
    log_activity($_SESSION['user_id'], 'approve_driver', "Approved driver user $id");
    json_response(true, 'Driver approved successfully.');
}

// ---- Reject Driver ----
if ($action === 'reject_driver' && $id) {
    db()->prepare("UPDATE users SET account_status = 'banned' WHERE id = ? AND role = 'driver'")->execute([$id]);
    log_activity($_SESSION['user_id'], 'reject_driver', "Rejected driver user $id");
    json_response(true, 'Driver rejected.');
}

// ---- Ban User ----
if ($action === 'ban_user' && $id) {
    if ($id === (int)$_SESSION['user_id']) json_response(false, 'Cannot ban yourself.', [], 400);
    db()->prepare("UPDATE users SET account_status = 'banned', is_online = 0 WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'ban_user', "Banned user $id");
    json_response(true, 'User banned.');
}

// ---- Unban User ----
if ($action === 'unban_user' && $id) {
    db()->prepare("UPDATE users SET account_status = 'active' WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'unban_user', "Unbanned user $id");
    json_response(true, 'User unbanned.');
}

// ---- Delete Post ----
if ($action === 'delete_post' && $id) {
    db()->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'delete_post', "Deleted post $id");
    json_response(true, 'Post deleted.');
}

// ---- Delete Comment ----
if ($action === 'delete_comment' && $id) {
    db()->prepare("DELETE FROM comments WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'delete_comment', "Deleted comment $id");
    json_response(true, 'Comment deleted.');
}

// ---- Delete Event ----
if ($action === 'delete_event' && $id) {
    db()->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'delete_event', "Deleted event $id");
    json_response(true, 'Event deleted.');
}

// ---- Delete News ----
if ($action === 'delete_news' && $id) {
    db()->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);
    log_activity($_SESSION['user_id'], 'delete_news', "Deleted news $id");
    json_response(true, 'News deleted.');
}

// ---- Assign Driver to Nganya ----
if ($action === 'assign_driver') {
    $nganya_id = (int)($_POST['nganya_id'] ?? 0);
    db()->prepare("UPDATE drivers SET nganya_id = ? WHERE user_id = ?")->execute([$nganya_id ?: null, $id]);
    log_activity($_SESSION['user_id'], 'assign_driver', "Assigned user $id to nganya $nganya_id");
    json_response(true, 'Driver assigned.');
}

// ---- Update Settings ----
if ($action === 'update_setting') {
    $key   = sanitize_input($_POST['key'] ?? '');
    $value = sanitize_input($_POST['value'] ?? '');
    if (!$key) json_response(false, 'Invalid key.', [], 400);
    db()->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?")->execute([$value, $key]);
    log_activity($_SESSION['user_id'], 'update_setting', "Updated setting $key = $value");
    json_response(true, 'Setting updated.');
}

json_response(false, 'Invalid action.', [], 400);
