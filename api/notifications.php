<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
header('Content-Type: application/json');

$action = sanitize_input($_GET['action'] ?? $_POST['action'] ?? '');

if ($action === 'count') {
    if (!is_logged_in()) { echo json_encode(['count' => 0]); exit; }
    echo json_encode(['count' => get_unread_count((int)$_SESSION['user_id'])]);
    exit;
}

if ($action === 'list') {
    if (!is_logged_in()) { echo json_encode(['html' => '<div style="padding:1rem;text-align:center;color:var(--text-muted)">Please login.</div>']); exit; }
    $notifs = get_notifications((int)$_SESSION['user_id'], 20);
    // Mark all as read
    mark_all_read((int)$_SESSION['user_id']);
    $html = '';
    foreach ($notifs as $n) {
        $read_class = $n['is_read'] ? '' : 'unread';
        $html .= '<div class="notif-item ' . $read_class . '" onclick="' . ($n['link'] ? 'window.location=\'' . xss($n['link']) . '\'' : '') . '">';
        $html .= '<div class="notif-icon">' . notif_icon($n['type']) . '</div>';
        $html .= '<div class="notif-body">';
        $html .= '<div class="notif-body-title">' . xss($n['title']) . '</div>';
        $html .= '<div class="notif-body-msg">' . xss(mb_substr($n['message'], 0, 80)) . '</div>';
        $html .= '<div class="notif-time">' . time_ago($n['created_at']) . '</div>';
        $html .= '</div></div>';
    }
    if (!$html) $html = '<div style="padding:2rem;text-align:center;color:var(--text-muted);">No notifications yet.</div>';
    echo json_encode(['html' => $html]);
    exit;
}

if ($action === 'mark_all') {
    if (!is_logged_in()) json_response(false, 'Not logged in.', [], 401);
    csrf_check();
    mark_all_read((int)$_SESSION['user_id']);
    json_response(true, 'All marked as read.');
}

json_response(false, 'Invalid action.', [], 400);
