<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');

$post_id = (int)($_GET['post_id'] ?? $_POST['post_id'] ?? 0);

// GET: load comments
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$post_id) json_response(false, 'Invalid post.', [], 400);
    $stmt = db()->prepare("SELECT c.*, u.username, u.full_name, u.avatar FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? AND c.is_approved = 1 ORDER BY c.created_at ASC LIMIT 50");
    $stmt->execute([$post_id]);
    $comments = $stmt->fetchAll();
    $html = '';
    foreach ($comments as $c) {
        $avatar = $c['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($c['avatar']) : BASE_URL . '/assets/images/default-avatar.svg';
        $html .= '<div style="display:flex;gap:0.6rem;margin-bottom:0.75rem;">';
        $html .= '<img src="' . $avatar . '" style="width:30px;height:30px;border-radius:50%;object-fit:cover;flex-shrink:0;" alt="">';
        $html .= '<div style="flex:1;background:rgba(255,255,255,0.04);border-radius:8px;padding:0.5rem 0.75rem;">';
        $html .= '<div style="font-weight:700;font-size:0.82rem;">' . xss($c['full_name']) . ' <span style="color:var(--text-muted);font-weight:400;">· ' . time_ago($c['created_at']) . '</span></div>';
        $html .= '<div style="font-size:0.85rem;margin-top:0.2rem;">' . nl2br(xss($c['content'])) . '</div>';
        $html .= '</div></div>';
    }
    if (!$html) $html = '<div style="color:var(--text-muted);font-size:0.85rem;padding:0.5rem 0;">No comments yet. Be the first!</div>';
    json_response(true, '', ['html' => $html]);
}

// POST: add comment
if (!is_logged_in()) json_response(false, 'login');
csrf_check();

$content = sanitize_input($_POST['content'] ?? '');
if (!$post_id || strlen($content) < 1) json_response(false, 'Comment cannot be empty.', [], 400);
if (strlen($content) > 1000) json_response(false, 'Comment too long.', [], 400);
if (!rate_limit('comment', 10, 60)) json_response(false, 'Too many comments. Please slow down.', [], 429);

$user_id = (int) $_SESSION['user_id'];
$stmt = db()->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?,?,?)");
$stmt->execute([$post_id, $user_id, $content]);
db()->prepare("UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?")->execute([$post_id]);

$user = current_user();
$avatar = $user['avatar'] ? BASE_URL . '/uploads/avatars/' . xss($user['avatar']) : BASE_URL . '/assets/images/default-avatar.svg';
$html  = '<div style="display:flex;gap:0.6rem;margin-bottom:0.75rem;">';
$html .= '<img src="' . $avatar . '" style="width:30px;height:30px;border-radius:50%;object-fit:cover;flex-shrink:0;" alt="">';
$html .= '<div style="flex:1;background:rgba(255,255,255,0.04);border-radius:8px;padding:0.5rem 0.75rem;">';
$html .= '<div style="font-weight:700;font-size:0.82rem;">' . xss($user['full_name']) . ' <span style="color:var(--text-muted);font-weight:400;">· just now</span></div>';
$html .= '<div style="font-size:0.85rem;margin-top:0.2rem;">' . nl2br(xss($content)) . '</div>';
$html .= '</div></div>';

json_response(true, 'Comment posted.', ['html' => $html]);
