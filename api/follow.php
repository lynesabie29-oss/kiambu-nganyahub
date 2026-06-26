<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');
if (!is_logged_in()) json_response(false, 'login');
csrf_check();

$user_id   = (int) $_SESSION['user_id'];
$nganya_id = (int)($_POST['nganya_id'] ?? 0);
if (!$nganya_id) json_response(false, 'Invalid nganya.', [], 400);

$stmt = db()->prepare("SELECT id FROM followers WHERE user_id = ? AND nganya_id = ?");
$stmt->execute([$user_id, $nganya_id]);
$existing = $stmt->fetch();

if ($existing) {
    db()->prepare("DELETE FROM followers WHERE id = ?")->execute([$existing['id']]);
    $following = false;
} else {
    db()->prepare("INSERT INTO followers (user_id, nganya_id) VALUES (?,?)")->execute([$user_id, $nganya_id]);
    $following = true;
}

$count_stmt = db()->prepare("SELECT COUNT(*) FROM followers WHERE nganya_id = ?");
$count_stmt->execute([$nganya_id]);
$count = (int) $count_stmt->fetchColumn();
db()->prepare("UPDATE nganyas SET followers_count = ? WHERE id = ?")->execute([$count, $nganya_id]);

json_response(true, '', ['following' => $following, 'count' => $count]);
