<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');

if (!is_logged_in()) json_response(false, 'login');
csrf_check();

$user_id     = (int) $_SESSION['user_id'];
$target_type = sanitize_input($_POST['target_type'] ?? '');
$target_id   = (int)($_POST['target_id'] ?? 0);

$valid_types = ['post','comment','photo','video','event'];
if (!in_array($target_type, $valid_types) || !$target_id) json_response(false, 'Invalid request.', [], 400);

// Check existing like
$stmt = db()->prepare("SELECT id FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?");
$stmt->execute([$user_id, $target_type, $target_id]);
$existing = $stmt->fetch();

if ($existing) {
    db()->prepare("DELETE FROM likes WHERE id = ?")->execute([$existing['id']]);
    $liked = false;
} else {
    db()->prepare("INSERT INTO likes (user_id, target_type, target_id) VALUES (?,?,?)")->execute([$user_id, $target_type, $target_id]);
    $liked = true;
}

// Update count cache
$count_stmt = db()->prepare("SELECT COUNT(*) FROM likes WHERE target_type = ? AND target_id = ?");
$count_stmt->execute([$target_type, $target_id]);
$count = (int) $count_stmt->fetchColumn();

// Update likes_count on posts/photos/videos
if ($target_type === 'post') {
    db()->prepare("UPDATE posts SET likes_count = ? WHERE id = ?")->execute([$count, $target_id]);
} elseif ($target_type === 'photo') {
    db()->prepare("UPDATE photos SET likes_count = ? WHERE id = ?")->execute([$count, $target_id]);
} elseif ($target_type === 'video') {
    db()->prepare("UPDATE videos SET likes_count = ? WHERE id = ?")->execute([$count, $target_id]);
}

json_response(true, '', ['liked' => $liked, 'count' => $count]);
